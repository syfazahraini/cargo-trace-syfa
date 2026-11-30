<?php

namespace Database\Factories;

use App\Models\Carrier;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Carrier> */
class CarrierFactory extends Factory
{
    protected $model = Carrier::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Logistics',
            'code' => strtoupper(fake()->unique()->lexify('???')).fake()->numerify('##'),
            'mode' => 'SEA',
            'contact_email' => fake()->safeEmail(),
            'is_active' => true,
        ];
    }
}
