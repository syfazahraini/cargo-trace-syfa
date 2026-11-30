<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'status' => $this->status->value,
            'transport_mode' => $this->transport_mode->value,
            'cargo_type' => $this->cargo_type,
            'weight_kg' => $this->weight_kg,
            'volume_cbm' => $this->volume_cbm,
            'expected_departure_at' => $this->expected_departure_at?->toIso8601String(),
            'expected_arrival_at' => $this->expected_arrival_at?->toIso8601String(),
            'estimated_arrival_at' => $this->estimated_arrival_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'delay' => [
                'is_delayed' => $this->is_delayed,
                'hours' => $this->delay_hours,
                'severity' => $this->delay_severity?->value,
            ],
            'notes' => $this->notes,
            'customer' => new UserResource($this->whenLoaded('customer')),
            'carrier' => new CarrierResource($this->whenLoaded('carrier')),
            'origin' => new LocationResource($this->whenLoaded('origin')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id, 'description' => $i->description, 'quantity' => $i->quantity, 'weight_kg' => $i->weight_kg,
            ])),
            'current_location' => $this->when(
                $this->relationLoaded('trackingEvents'),
                fn () => $this->lastKnownPosition($this->trackingEvents)
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
