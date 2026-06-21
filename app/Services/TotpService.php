<?php

namespace App\Services;

class TotpService
{
    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes($bytes));
    }

    public function verify(string $secretBase32, string $code, int $window = 1, int $period = 30, int $digits = 6): bool
    {
        $code = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($code) !== $digits) {
            return false;
        }

        $timeStep = intdiv(time(), $period);
        for ($i = -$window; $i <= $window; $i++) {
            $expected = $this->generateCode($secretBase32, $timeStep + $i, $digits);
            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    public function provisioningUri(string $issuer, string $accountName, string $secretBase32): string
    {
        $issuerEnc = rawurlencode($issuer);
        $accountEnc = rawurlencode($accountName);

        return "otpauth://totp/{$issuerEnc}:{$accountEnc}?secret={$secretBase32}&issuer={$issuerEnc}";
    }

    public function maskSecret(string $secretBase32): string
    {
        $len = strlen($secretBase32);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }

        return substr($secretBase32, 0, 4).str_repeat('*', $len - 8).substr($secretBase32, -4);
    }

    private function generateCode(string $secretBase32, int $timeStep, int $digits): string
    {
        $key = $this->base32Decode($secretBase32);
        $binTime = pack('N*', 0).pack('N*', $timeStep);

        $hash = hash_hmac('sha1', $binTime, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $part = substr($hash, $offset, 4);
        $value = unpack('N', $part)[1] & 0x7FFFFFFF;

        $mod = 10 ** $digits;

        return str_pad((string) ($value % $mod), $digits, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split($data) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }

        $chunks = str_split($bits, 5);
        $out = '';
        foreach ($chunks as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $out .= $alphabet[bindec($chunk)];
        }

        return $out;
    }

    private function base32Decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper($secret);
        $secret = preg_replace('/[^A-Z2-7]/', '', $secret) ?? '';

        $bits = '';
        foreach (str_split($secret) as $c) {
            $pos = strpos($alphabet, $c);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $bytes = str_split($bits, 8);
        $out = '';
        foreach ($bytes as $byte) {
            if (strlen($byte) < 8) {
                continue;
            }
            $out .= chr(bindec($byte));
        }

        return $out;
    }
}
