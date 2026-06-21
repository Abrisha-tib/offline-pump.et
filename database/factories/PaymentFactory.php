<?php

namespace Database\Factories;

use App\Enums\ChannelType;
use App\Enums\PaymentStatus;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'bill_id' => Bill::factory(),
            'biller_id' => null,
            'customer_id' => null,
            'amount_paid' => $this->faker->randomFloat(2, 10, 5000),
            'channel' => ChannelType::CASH,
            'status' => PaymentStatus::SUCCESS,
            'paid_at' => Carbon::now()->subDay(),
            'receipt_number' => $this->faker->uuid(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Payment $payment): void {
            $bill = $payment->bill ?? ($payment->bill_id ? Bill::find($payment->bill_id) : null);
            if ($bill) {
                $payment->setRelation('bill', $bill);
                $payment->biller_id = $bill->biller_id;
                $payment->customer_id = $bill->customer_id;
            }
        })->afterCreating(function (Payment $payment): void {
            $bill = $payment->bill ?? ($payment->bill_id ? Bill::find($payment->bill_id) : null);
            if ($bill) {
                $payment->updateQuietly([
                    'biller_id' => $bill->biller_id,
                    'customer_id' => $bill->customer_id,
                ]);
            }
        });
    }
}
