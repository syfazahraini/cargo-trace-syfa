<?php

namespace Database\Factories;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        $departure = now()->addDay()->startOfHour();
        $arrival = $departure->copy()->addDays(14);

        return [
            'shipment_number' => 'CT-'.now()->format('Y').'-'.fake()->unique()->numerify('#####'),
            'customer_id' => User::factory(),
            'carrier_id' => Carrier::factory(),
            'origin_id' => Location::factory(),
            'destination_id' => Location::factory(),
            'transport_mode' => 'SEA',
            'cargo_type' => 'Electronics',
            'weight_kg' => 1200,
            'volume_cbm' => 8.5,
            'expected_departure_at' => $departure,
            'expected_arrival_at' => $arrival,
            'estimated_arrival_at' => $arrival,
            'status' => 'CREATED',
        ];
    }

    public function status(string $status): static
    {
        return $this->state(['status' => $status]);
    }
}
