<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_operator_can_create_a_shipment_and_everything_is_recorded(): void
    {
        Sanctum::actingAs($this->operator());

        $this->postJson('/api/shipments', $this->shipmentPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonPath('data.delay.is_delayed', false)
            ->assertJsonCount(1, 'data.items');

        $shipment = Shipment::first();
        $this->assertMatchesRegularExpression('/^CT-\d{4}-\d{5}$/', $shipment->shipment_number);
        $this->assertDatabaseCount('tracking_events', 1);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'event_type' => 'CREATED']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created', 'entity_id' => $shipment->id]);
    }

    public function test_status_cannot_be_forced_on_creation_mass_assignment(): void
    {
        Sanctum::actingAs($this->operator());

        $this->postJson('/api/shipments', $this->shipmentPayload(['status' => 'DELIVERED', 'is_delayed' => true]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')
            ->assertJsonPath('data.delay.is_delayed', false);
    }

    public function test_operator_can_create_and_is_assigned_to_the_shipment(): void
    {
        $operator = $this->operator();
        Sanctum::actingAs($operator);

        $this->postJson('/api/shipments', $this->shipmentPayload())->assertCreated();

        $this->assertSame($operator->id, Shipment::first()->operator_id);
    }

    public function test_admin_monitors_and_cannot_create_a_shipment(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/shipments', $this->shipmentPayload())->assertForbidden();
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_customer_cannot_create_a_shipment(): void
    {
        Sanctum::actingAs($this->customer());

        $this->postJson('/api/shipments', $this->shipmentPayload())->assertForbidden();
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_creation_is_validated(): void
    {
        Sanctum::actingAs($this->operator());

        $this->postJson('/api/shipments', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_id', 'carrier_id', 'origin_id', 'destination_id', 'transport_mode', 'cargo_type', 'weight_kg', 'expected_departure_at', 'expected_arrival_at']);
    }

    public function test_arrival_must_be_after_departure(): void
    {
        Sanctum::actingAs($this->operator());

        $this->postJson('/api/shipments', $this->shipmentPayload([
            'expected_departure_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'expected_arrival_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]))->assertUnprocessable()->assertJsonValidationErrors('expected_arrival_at');
    }

    public function test_origin_and_destination_must_differ(): void
    {
        Sanctum::actingAs($this->operator());
        $payload = $this->shipmentPayload();
        $payload['destination_id'] = $payload['origin_id'];

        $this->postJson('/api/shipments', $payload)->assertUnprocessable()->assertJsonValidationErrors('origin_id');
    }

    public function test_weight_must_be_positive_and_mode_valid(): void
    {
        Sanctum::actingAs($this->operator());

        $this->postJson('/api/shipments', $this->shipmentPayload(['weight_kg' => -5, 'transport_mode' => 'TELEPORT']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['weight_kg', 'transport_mode']);
    }

    public function test_customer_only_sees_their_own_shipments(): void
    {
        $alice = $this->customer();
        $bob = $this->customer();
        $this->makeShipment(['customer_id' => $alice->id]);
        $this->makeShipment(['customer_id' => $alice->id]);
        $this->makeShipment(['customer_id' => $bob->id]);

        Sanctum::actingAs($alice);

        $this->getJson('/api/shipments')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_customer_cannot_open_someone_elses_shipment(): void
    {
        $alice = $this->customer();
        $others = $this->makeShipment(['customer_id' => $this->customer()->id]);
        $mine = $this->makeShipment(['customer_id' => $alice->id]);

        Sanctum::actingAs($alice);

        $this->getJson("/api/shipments/{$others->id}")->assertForbidden();
        $this->getJson("/api/shipments/{$mine->id}")->assertOk()->assertJsonPath('data.id', $mine->id);
    }

    public function test_show_includes_the_delay_evaluation_and_current_location(): void
    {
        Sanctum::actingAs($this->admin());
        $shipment = $this->makeShipment();

        $this->getJson("/api/shipments/{$shipment->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => ['id', 'status', 'delay', 'current_location'], 'delay_evaluation' => ['is_delayed', 'reason']])
            ->assertJsonPath('data.current_location.source', 'origin');
    }

    public function test_operator_can_update_only_their_own_shipments(): void
    {
        $operator = $this->operator();
        $mine = $this->makeShipment(['operator_id' => $operator->id]);
        $notMine = $this->makeShipment(['operator_id' => $this->operator()->id]);

        Sanctum::actingAs($operator);

        $this->patchJson("/api/shipments/{$mine->id}", ['cargo_type' => 'Textiles'])
            ->assertOk()->assertJsonPath('data.cargo_type', 'Textiles');
        $this->patchJson("/api/shipments/{$notMine->id}", ['cargo_type' => 'Textiles'])->assertForbidden();
    }

    public function test_customer_cannot_update(): void
    {
        $customer = $this->customer();
        $shipment = $this->makeShipment(['customer_id' => $customer->id]);

        Sanctum::actingAs($customer);

        $this->patchJson("/api/shipments/{$shipment->id}", ['cargo_type' => 'Hacked'])->assertForbidden();
    }

    public function test_update_can_move_the_status_forward_but_not_skip_steps(): void
    {
        Sanctum::actingAs($this->admin());
        $shipment = $this->makeShipment();

        $this->patchJson("/api/shipments/{$shipment->id}", ['status' => 'BOOKED'])
            ->assertOk()->assertJsonPath('data.status', 'BOOKED');

        $this->patchJson("/api/shipments/{$shipment->id}", ['status' => 'DELIVERED'])
            ->assertUnprocessable()->assertJsonValidationErrors('status');

        $this->assertSame('BOOKED', $shipment->fresh()->status->value);
    }

    public function test_changing_the_expected_arrival_must_stay_after_departure(): void
    {
        Sanctum::actingAs($this->admin());
        $shipment = $this->makeShipment();

        $this->patchJson("/api/shipments/{$shipment->id}", [
            'expected_arrival_at' => $shipment->expected_departure_at->copy()->subDay()->format('Y-m-d H:i:s'),
        ])->assertUnprocessable()->assertJsonValidationErrors('expected_arrival_at');
    }

    public function test_only_admin_can_delete(): void
    {
        $shipment = $this->makeShipment();

        Sanctum::actingAs($this->operator());
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertForbidden();

        Sanctum::actingAs($this->customer());
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertForbidden();

        Sanctum::actingAs($this->admin());
        $this->deleteJson("/api/shipments/{$shipment->id}")->assertNoContent();
        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.deleted', 'entity_id' => $shipment->id]);
    }

    public function test_filtering_by_status_delay_and_search(): void
    {
        Sanctum::actingAs($this->admin());
        $this->makeShipment(['shipment_number' => 'CT-2026-11111', 'status' => 'IN_TRANSIT', 'is_delayed' => true, 'delay_hours' => 8]);
        $this->makeShipment(['shipment_number' => 'CT-2026-22222', 'status' => 'DELIVERED']);
        $this->makeShipment(['shipment_number' => 'CT-2026-33333', 'status' => 'CREATED']);

        $this->getJson('/api/shipments?status=DELIVERED')->assertJsonCount(1, 'data')->assertJsonPath('data.0.shipment_number', 'CT-2026-22222');
        $this->getJson('/api/shipments?delay=delayed')->assertJsonCount(1, 'data')->assertJsonPath('data.0.shipment_number', 'CT-2026-11111');
        $this->getJson('/api/shipments?delay=on_time')->assertJsonCount(2, 'data');
        $this->getJson('/api/shipments?q=33333')->assertJsonCount(1, 'data')->assertJsonPath('data.0.shipment_number', 'CT-2026-33333');
    }

    public function test_filtering_by_carrier_and_date_range(): void
    {
        Sanctum::actingAs($this->admin());
        $a = $this->makeShipment(['expected_departure_at' => '2026-03-10 08:00:00', 'expected_arrival_at' => '2026-03-30 08:00:00']);
        $this->makeShipment(['expected_departure_at' => '2026-08-10 08:00:00', 'expected_arrival_at' => '2026-08-30 08:00:00']);

        $this->getJson("/api/shipments?carrier_id={$a->carrier_id}")->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?date_from=2026-03-01&date_to=2026-03-31')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $a->id);
    }

    public function test_sorting_and_pagination(): void
    {
        Sanctum::actingAs($this->admin());
        foreach (['CT-2026-00003', 'CT-2026-00001', 'CT-2026-00002', 'CT-2026-00005', 'CT-2026-00004'] as $n) {
            $this->makeShipment(['shipment_number' => $n]);
        }

        $this->getJson('/api/shipments?sort=shipment_number&direction=asc&per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.shipment_number', 'CT-2026-00001')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_sort_column_is_whitelisted(): void
    {
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/shipments?sort=password;drop_table')
            ->assertUnprocessable()->assertJsonValidationErrors('sort');
    }

    public function test_unknown_shipment_returns_a_json_404_without_internal_details(): void
    {
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/shipments/999999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found.']);
    }
}
