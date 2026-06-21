<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\Log;

class CustomerService
{
    public function __construct(
        private readonly CustomerQrService $qrService,
    ) {}

    public function create(array $data): Customer
    {
        // Assign a QR token at creation time so every customer has one immediately.
        $data['qr_token'] = bin2hex(random_bytes(32));

        $customer = Customer::create($data);
        Log::info('customer_created', ['customer_id' => $customer->id]);

        return $customer;
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);
        Log::info('customer_updated', ['customer_id' => $customer->id]);

        return $customer;
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
        Log::info('customer_deleted', ['customer_id' => $customer->id]);
    }
}
