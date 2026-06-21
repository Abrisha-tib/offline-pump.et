<?php

namespace Database\Factories;

use App\Models\Biller;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'biller_id' => Biller::factory(),
            'reference_code' => Str::upper(Str::random(8)),
            'name' => $this->faker->name(),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->safeEmail(),
            'address' => $this->faker->address(),
            'meter_no' => Str::upper(Str::random(10)),
            'status' => 'active',
            'customer_type' => 'personnel',
        ];
    }

    public function company(): static
    {
        return $this->state(fn (array $attributes) => [
            'customer_type' => 'company',
        ]);
    }

    public function personnel(): static
    {
        return $this->state(fn (array $attributes) => [
            'customer_type' => 'personnel',
        ]);
    }
}
