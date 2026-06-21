<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ReceiptController extends Controller
{
    public function show(Request $request, Receipt $receipt)
    {
        $payment = $receipt->payment;
        if (! $payment) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $tenantId = Tenant::id();
        if ($tenantId && (int) $payment->biller_id !== (int) $tenantId) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if (! $request->user()?->hasRole('admin')) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $path = $receipt->pdf_path;
        if (! $path || ! Storage::exists($path)) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $disk = Storage::disk(config('filesystems.receipt_disk', config('filesystems.default')));
        try {
            if (method_exists($disk, 'temporaryUrl')) {
                $expires = now()->addMinutes((int) config('filesystems.receipt_url_ttl', 15));
                $url = $disk->temporaryUrl($path, $expires);

                return redirect()->away($url);
            }
        } catch (\Throwable $e) {
            Log::warning('receipt_temporary_url_failed', ['path' => $path, 'error' => $e->getMessage()]);
        }

        return Storage::download($path, basename($path));
    }
}
