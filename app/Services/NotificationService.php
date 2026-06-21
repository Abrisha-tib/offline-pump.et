<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Customer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class NotificationService
{
    /**
     * Send bill notification to customer via SMS
     */
    public function sendBillNotification(Bill $bill): bool
    {
        $customer = $bill->customer;

        if (! $customer || ! $customer->phone) {
            Log::warning('bill_notification_skipped_no_phone', [
                'bill_id' => $bill->id,
                'customer_id' => $bill->customer_id,
            ]);

            return false;
        }

        $message = $this->buildBillMessage($bill, $customer);

        return $this->sendSms($customer->phone, $message, [
            'bill_id' => $bill->id,
            'customer_id' => $customer->id,
            'type' => 'bill_generated',
        ]);
    }

    /**
     * Send payment confirmation notification
     */
    public function sendPaymentConfirmation(Bill $bill, float $amountPaid): bool
    {
        $customer = $bill->customer;

        if (! $customer || ! $customer->phone) {
            return false;
        }

        $message = sprintf(
            "Dear %s, your payment of %.2f ETB for water bill %s has been received. Thank you! - %s",
            $customer->name,
            $amountPaid,
            $bill->billing_month->format('M Y'),
            config('app.name')
        );

        return $this->sendSms($customer->phone, $message, [
            'bill_id' => $bill->id,
            'type' => 'payment_confirmation',
        ]);
    }

    /**
     * Send overdue bill reminder
     */
    public function sendOverdueReminder(Bill $bill): bool
    {
        $customer = $bill->customer;

        if (! $customer || ! $customer->phone) {
            return false;
        }

        $daysOverdue = $bill->due_date->diffInDays(now());
        $paymentUrl = $this->generatePaymentUrl($bill);

        $message = sprintf(
            "URGENT: Your water bill for %s (%.2f ETB) is %d days overdue. Pay now to avoid disconnection: %s - %s",
            $bill->billing_month->format('M Y'),
            $bill->total_amount,
            $daysOverdue,
            $paymentUrl,
            config('app.name')
        );

        return $this->sendSms($customer->phone, $message, [
            'bill_id' => $bill->id,
            'type' => 'overdue_reminder',
            'days_overdue' => $daysOverdue,
        ]);
    }

    /**
     * Build the bill notification message
     */
    private function buildBillMessage(Bill $bill, Customer $customer): string
    {
        $month = $bill->billing_month->format('F Y');
        $amount = number_format($bill->total_amount, 2);
        $paymentUrl = $this->generatePaymentUrl($bill);
        $dueDate = $bill->due_date->format('M d');

        // Keep under 160 chars for single SMS, or 320 for concatenated
        return sprintf(
            "Dear %s, your water bill for %s is %s ETB. Due: %s. Pay via Telebirr: %s - %s",
            $this->truncateName($customer->name, 15),
            $month,
            $amount,
            $dueDate,
            $paymentUrl,
            config('app.name')
        );
    }

    /**
     * Generate a short payment URL for the bill
     */
    private function generatePaymentUrl(Bill $bill): string
    {
        // Generate a short, signed URL for Telebirr payment
        // This would typically route to your payment initiation endpoint
        $baseUrl = config('app.url');
        $token = hash('sha256', $bill->id . $bill->customer_id . config('app.key'));
        
        return "{$baseUrl}/pay/{$bill->id}?t=" . substr($token, 0, 16);
    }

    /**
     * Send SMS via configured gateway
     */
    private function sendSms(string $phone, string $message, array $meta = []): bool
    {
        $gateway = config('services.sms.default', 'log');

        try {
            $result = match ($gateway) {
                'ethio_telecom' => $this->sendViaEthioTelecom($phone, $message),
                'hiwot' => $this->sendViaHiwot($phone, $message),
                'telegram' => $this->sendViaTelegram($phone, $message),
                'log' => $this->logOnly($phone, $message),
                default => $this->logOnly($phone, $message),
            };

            Log::info('sms_notification_sent', [
                'gateway' => $gateway,
                'phone' => substr($phone, -4), // Log only last 4 digits for privacy
                'type' => $meta['type'] ?? 'unknown',
                'success' => $result,
            ]);

            return $result;

        } catch (\Throwable $e) {
            Log::error('sms_notification_failed', [
                'gateway' => $gateway,
                'error' => $e->getMessage(),
                'meta' => $meta,
            ]);

            return false;
        }
    }

    /**
     * Ethio Telecom SMS API integration
     * (Placeholder - requires actual API credentials and endpoint)
     */
    private function sendViaEthioTelecom(string $phone, string $message): bool
    {
        $apiUrl = config('services.sms.ethio_telecom.api_url');
        $apiKey = config('services.sms.ethio_telecom.api_key');
        $senderId = config('services.sms.ethio_telecom.sender_id');

        if (! $apiUrl || ! $apiKey) {
            Log::warning('ethio_telecom_not_configured');
            return $this->logOnly($phone, $message);
        }

        // Format phone number (remove +251 prefix if present, add 0)
        $phone = $this->formatEthiopianPhone($phone);

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiKey,
            'Content-Type' => 'application/json',
        ])->post($apiUrl, [
            'to' => $phone,
            'message' => $message,
            'from' => $senderId,
        ]);

        return $response->successful();
    }

    /**
     * Hiwot Technologies or other local gateway
     */
    private function sendViaHiwot(string $phone, string $message): bool
    {
        // Similar implementation for Hiwot or other local provider
        // Placeholder for actual integration
        Log::info('hiwot_sms_placeholder', ['phone' => $phone, 'message' => substr($message, 0, 50)]);
        return true;
    }

    /**
     * Telegram bot notification (alternative for testing)
     */
    private function sendViaTelegram(string $phone, string $message): bool
    {
        $botToken = config('services.telegram.bot_token');
        $chatId = config('services.telegram.notifications_chat_id');

        if (! $botToken || ! $chatId) {
            return $this->logOnly($phone, $message);
        }

        $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => "To: {$phone}\n\n{$message}",
            'parse_mode' => 'HTML',
        ]);

        return $response->successful();
    }

    /**
     * Log-only mode for development/testing
     */
    private function logOnly(string $phone, string $message): bool
    {
        Log::channel('daily')->info('SMS_WOULD_BE_SENT', [
            'phone' => $phone,
            'message' => $message,
            'length' => strlen($message),
        ]);

        return true;
    }

    /**
     * Format Ethiopian phone number
     */
    private function formatEthiopianPhone(string $phone): string
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // Convert +251 or 251 prefix to 0
        if (str_starts_with($phone, '251')) {
            $phone = '0' . substr($phone, 3);
        } elseif (str_starts_with($phone, '9')) {
            $phone = '0' . $phone;
        }

        return $phone;
    }

    /**
     * Truncate name to fit SMS
     */
    private function truncateName(string $name, int $maxLength): string
    {
        if (strlen($name) <= $maxLength) {
            return $name;
        }

        return substr($name, 0, $maxLength - 3) . '...';
    }
}
