<?php

namespace Tests\Feature;

use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ExceptionApiTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_operator_reports_an_exception(): void
    {
        $customer = $this->customer();
        $operator = $this->operator();
        $shipment = $this->makeShipment(['customer_id' => $customer->id, 'operator_id' => $operator->id, 'status' => 'IN_TRANSIT']);
        Sanctum::actingAs($operator);

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", [
            'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Documents under review',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'CUSTOMS_HOLD')
            ->assertJsonPath('data.status', 'OPEN')
            ->assertJsonPath('data.resolved_at', null);

        // The exception is also visible on the timeline, flagged as an exception.
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'event_type' => 'CUSTOMS_HOLD', 'is_exception' => true]);
        $this->assertTrue(UserNotification::where('user_id', $customer->id)->where('type', 'EXCEPTION')->exists());
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.created']);
    }

    public function test_exception_input_is_validated(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'ALIENS', 'severity' => 'EXTREME'])
            ->assertUnprocessable()->assertJsonValidationErrors(['type', 'severity']);
    }

    public function test_exception_goes_through_its_workflow(): void
    {
        $admin = $this->admin();
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($admin);

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'PORT_CONGESTION', 'severity' => 'MEDIUM'])->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])->assertOk()->assertJsonPath('data.status', 'INVESTIGATING');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED', 'resolution_note' => 'Berth freed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'RESOLVED')
            ->assertJsonPath('data.resolution_note', 'Berth freed');

        $this->assertNotNull(\App\Models\ShipmentException::find($id)->resolved_at);
        $this->assertSame($admin->id, \App\Models\ShipmentException::find($id)->resolved_by);
    }

    public function test_resolving_an_exception_adds_a_timeline_entry(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'WEATHER_DELAY', 'severity' => 'LOW'])->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED', 'resolution_note' => 'Cuaca membaik'])
            ->assertOk()->assertJsonPath('data.status', 'RESOLVED');

        // Report created one timeline row; resolving creates a second one for the same type.
        $this->assertEquals(2, $shipment->fresh()->trackingEvents()->where('event_type', 'WEATHER_DELAY')->count());
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'event_type' => 'WEATHER_DELAY', 'is_exception' => true]);
    }

    public function test_resolved_exceptions_cannot_be_reopened(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'HIGH'])->json('data.id');
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])->assertOk();

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'OPEN'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_customers_cannot_report_or_update_exceptions_but_can_read_their_own(): void
    {
        $customer = $this->customer();
        $shipment = $this->makeShipment(['customer_id' => $customer->id, 'status' => 'IN_TRANSIT']);

        Sanctum::actingAs($this->admin());
        $id = $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'WEATHER_DELAY', 'severity' => 'LOW'])->json('data.id');

        Sanctum::actingAs($customer);
        $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW'])->assertForbidden();
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])->assertForbidden();
        $this->getJson("/api/shipments/{$shipment->id}/exceptions")->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_other_customers_cannot_read_exceptions(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);

        Sanctum::actingAs($this->customer());

        $this->getJson("/api/shipments/{$shipment->id}/exceptions")->assertForbidden();
    }
}
