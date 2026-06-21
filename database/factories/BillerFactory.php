<?php

namespace Database\Factories;

use App\Models\Biller;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Biller> */
class BillerFactory extends Factory
{
    protected $model = Biller::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'biller_code' => Str::upper(Str::random(6)),
            'merchant_id' => Str::random(10),
            'active' => true,
        ];
    }
}
