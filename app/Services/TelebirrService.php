<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TelebirrService
{
    public function fetchFabricToken(): string
    {
        try {
            $resp = Http::withOptions([
                    'verify' => config('tls.http_client.verify', true),
                    'verify_peer_name' => config('tls.http_client.verify_peer_name', true),
                    'allow_self_signed' => config('tls.http_client.allow_self_signed', false),
                ])
                ->timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-APP-Key' => config('services.telebirr.app_key'),
                ])->post(rtrim(config('services.telebirr.base_url'), '/').'/payment/v1/token', [
                    'appSecret' => config('services.telebirr.app_secret'),
                ]);
        } catch (\Throwable $e) {
            Log::error('telebirr_token_http_error', ['error' => $e->getMessage()]);
            throw $e;
        }

        if (! $resp->ok()) {
            Log::error('telebirr_token_failed', [
                'status' => $resp->status(),
                'body' => $resp->body(),
            ]);
            throw new \RuntimeException('Telebirr token request failed');
        }

        $token = $resp->json('token');
        if (! $token) {
            throw new \RuntimeException('Telebirr token missing in response');
        }

        return $token;
    }

    public function createPreOrder(string $token, array $billData): array
    {
        $request = $this->buildPreOrderRequest($billData);
        $signed = $this->signRequest($request);

        Log::info('telebirr_preorder_request_prepared', [
            'merch_order_id' => $billData['merch_order_id'] ?? null,
            'title'          => $signed['biz_content']['title'] ?? null,
            'total_amount'   => $signed['biz_content']['total_amount'] ?? null,
        ]);

        $resp = Http::withOptions([
                'verify' => config('tls.http_client.verify', true),
                'verify_peer_name' => config('tls.http_client.verify_peer_name', true),
                'allow_self_signed' => config('tls.http_client.allow_self_signed', false),
            ])
            ->withHeaders([
                'Content-Type' => 'application/json',
                'X-APP-Key' => config('services.telebirr.app_key'),
                'Authorization' => $token,
            ])->post(rtrim(config('services.telebirr.base_url'), '/').'/payment/v1/merchant/preOrder', $signed);

        if (! $resp->ok()) {
            Log::error('telebirr_preorder_failed', ['status' => $resp->status(), 'body' => $resp->body()]);
            throw new \RuntimeException('Telebirr preorder request failed');
        }

        $json = $resp->json();
        if (($json['result'] ?? '') !== 'SUCCESS' || ($json['code'] ?? '') !== '0') {
            Log::error('telebirr_preorder_error', ['resp' => $json]);
            throw new \RuntimeException($json['msg'] ?? 'Telebirr preorder error');
        }

        return $json;
    }

    public function buildRawRequest(string $prepayId): string
    {
        $map = [
            'appid' => config('services.telebirr.app_id'),
            'merch_code' => config('services.telebirr.merchant_code'),
            'nonce_str' => Str::upper(Str::random(24)),
            'prepay_id' => $prepayId,
            'timestamp' => (string) now()->timestamp,
        ];
        $sign = $this->signFlat($map);
        $map['sign'] = $sign;
        $map['sign_type'] = 'SHA256WithRSA';

        return collect($map)
            ->map(fn ($v, $k) => $k.'='.$v)
            ->implode('&');
    }

    private function buildPreOrderRequest(array $billData): array
    {
        $biz = [
            'notify_url' => config('services.telebirr.callback_url'),
            'trade_type' => 'InApp',
            'appid' => config('services.telebirr.app_id'),
            'merch_code' => config('services.telebirr.merchant_code'),
            'merch_order_id' => $billData['merch_order_id'],
            'title' => preg_replace('/[^A-Za-z0-9 ]/', '', $billData['title'] ?? 'Water bill'),
            'total_amount' => number_format($billData['total_amount'], 2, '.', ''),
            'trans_currency' => 'ETB',
            'timeout_express' => '120m',
            'business_type' => 'BuyGoods',
            'payee_identifier' => config('services.telebirr.merchant_code'),
            'payee_identifier_type' => '04',
            'payee_type' => '3000',
        ];

        return [
            'timestamp' => (string) now()->timestamp,
            'nonce_str' => Str::upper(Str::random(32)),
            'method' => 'payment.preorder',
            'version' => '1.0',
            'biz_content' => $biz,
            'sign_type' => 'SHA256WithRSA',
        ];
    }

    private function signRequest(array $request): array
    {
        $request['sign'] = $this->signFlat($request);

        return $request;
    }

    private function signFlat(array $request): string
    {
        $exclude = ['sign', 'sign_type', 'method'];
        $pairs = [];

        // Top-level fields
        foreach ($request as $k => $v) {
            if (in_array($k, $exclude, true)) {
                continue;
            }
            if ($k === 'biz_content' && is_array($v)) {
                continue;
            }
            $pairs[] = $k.'='.$v;
        }

        // biz_content fields — must be flattened and sorted together with top-level fields
        if (isset($request['biz_content']) && is_array($request['biz_content'])) {
            foreach ($request['biz_content'] as $k => $v) {
                if (in_array($k, $exclude, true)) {
                    continue;
                }
                // Ensure numeric values are formatted consistently
                if (is_float($v)) {
                    $v = number_format($v, 2, '.', '');
                } elseif (is_int($v)) {
                    $v = (string) $v;
                }
                $pairs[] = $k.'='.$v;
            }
        }

        sort($pairs, SORT_STRING);
        $origin = implode('&', $pairs);

        Log::debug('telebirr_sign_string', ['origin' => $origin]);

        $privateKey = config('services.telebirr.private_key');
        if (! $privateKey) {
            throw new \RuntimeException('Telebirr private key missing');
        }

        $pkey = openssl_get_privatekey($privateKey);
        if (! $pkey) {
            throw new \RuntimeException('Invalid private key: ' . openssl_error_string());
        }

        openssl_sign($origin, $signature, $pkey, OPENSSL_ALGO_SHA256);
        openssl_free_key($pkey);

        return base64_encode($signature);
    }
}
