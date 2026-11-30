<?php

namespace Tests\Concerns;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;

trait MakesShipments
{
    /** A valid payload for POST /api/shipments (creates its own customer, carrier and locations). */
    protected function shipmentPayload(array $override = []): array
    {
        return array_merge([
            'customer_id' => User::factory()->customer()->create()->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'origin_id' => Location::factory()->create()->id,
            'destination_id' => Location::factory()->create()->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'Electronics',
            'weight_kg' => 1500,
            'volume_cbm' => 12.5,
            'expected_departure_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'expected_arrival_at' => now()->addDays(18)->format('Y-m-d H:i:s'),
            'items' => [['description' => 'Laptops', 'quantity' => 20, 'weight_kg' => 300]],
        ], $override);
    }

    protected function makeShipment(array $attributes = []): Shipment
    {
        return Shipment::factory()->create($attributes);
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function operator(): User
    {
        return User::factory()->operator()->create();
    }

    protected function customer(): User
    {
        return User::factory()->customer()->create();
    }
}
