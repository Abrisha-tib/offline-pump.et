<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Mpdf\Mpdf;

class ReceiptService
{
    /**
     * Generate a receipt PDF and persist the Receipt record.
     */
    public function createForPayment(Payment $payment): Receipt
    {
        $data = $this->generate($payment);

        return Receipt::create([
            'payment_id' => $payment->id,
            'html' => $data['html'],
            'pdf_path' => $data['pdf_path'],
            'issued_at' => now(),
        ]);
    }

    public function generate(Payment $payment): array
    {
        $setting = $payment->biller?->setting;

        $logoPath = null;
        $stampPath = null;
        if ($setting?->org_logo_path) {
            $logoPath = Storage::disk('public')->path($setting->org_logo_path);
        }
        if ($setting?->org_stamp_path) {
            $stampPath = Storage::disk('public')->path($setting->org_stamp_path);
        }

        $html = View::make('receipts.default', [
            'payment' => $payment,
            'orgNameEn' => $setting?->org_name_en,
            'orgNameAm' => $setting?->org_name_am,
            'orgPhone' => $setting?->org_phone,
            'orgEmail' => $setting?->org_email,
            'orgAddressEn' => $setting?->org_address_en,
            'orgAddressAm' => $setting?->org_address_am,
            'orgTin' => $setting?->org_tin,
            'logoPath' => $logoPath,
            'stampPath' => $stampPath,
        ])->render();

        $fileName = 'receipts/'.Str::uuid().'.pdf';
        $pdf = new Mpdf(['tempDir' => storage_path('app/temp')]);
        $pdf->WriteHTML($html);
        $pdf->Output(Storage::path($fileName), \Mpdf\Output\Destination::FILE);

        return [
            'html' => $html,
            'pdf_path' => $fileName,
        ];
    }
}
