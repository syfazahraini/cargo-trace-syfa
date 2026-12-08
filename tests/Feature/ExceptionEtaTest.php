<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ExceptionEtaTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_reporting_an_exception_can_move_the_estimated_arrival(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        $eta = now()->addDays(30)->startOfMinute();
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'estimated_arrival_at' => $eta->toIso8601String(),
        ])->assertCreated();

        $this->assertSame($eta->getTimestamp(), $shipment->fresh()->estimated_arrival_at->getTimestamp());
    }

    public function test_a_past_estimated_arrival_is_rejected(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'LOW', 'estimated_arrival_at' => now()->subDay()->toIso8601String(),
        ])->assertUnprocessable()->assertJsonValidationErrors(['estimated_arrival_at']);
    }
}
