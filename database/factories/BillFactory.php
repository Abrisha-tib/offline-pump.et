<?php

namespace Database\Factories;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Biller;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/** @extends Factory<Bill> */
class BillFactory extends Factory
{
    protected $model = Bill::class;

    public function definition(): array
    {
        $biller = Biller::factory();
        $customer = Customer::factory();

        return [
            'biller_id' => $biller,
            'customer_id' => $customer,
            'billing_month' => Carbon::now()->startOfMonth(),
            'amount' => $this->faker->randomFloat(2, 10, 5000),
            'penalty_amount' => 0,
            'total_amount' => null,
            'status' => BillStatus::PENDING,
            'due_date' => Carbon::now()->addDays(10),
            'issued_by' => null,
        ];
    }
}
