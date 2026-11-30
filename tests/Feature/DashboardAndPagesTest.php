<?php

namespace Tests\Feature;

use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class DashboardAndPagesTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_dashboard_numbers_come_from_the_database(): void
    {
        $this->makeShipment(['status' => 'IN_TRANSIT']);
        $this->makeShipment(['status' => 'IN_TRANSIT', 'is_delayed' => true, 'delay_hours' => 7, 'delay_severity' => 'MEDIUM']);
        $this->makeShipment(['status' => 'DELIVERED']);
        $this->makeShipment(['status' => 'CREATED']);
        Sanctum::actingAs($this->admin());

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.kpis.total', 4)
            ->assertJsonPath('data.kpis.in_transit', 2)
            ->assertJsonPath('data.kpis.delivered', 1)
            ->assertJsonPath('data.kpis.delayed', 1)
            ->assertJsonPath('data.kpis.delay_rate', fn ($value) => (float) $value === 25.0)
            ->assertJsonPath('data.kpis.on_time_delivery_rate', fn ($value) => (float) $value === 100.0)
            ->assertJsonPath('data.by_status.IN_TRANSIT', 2)
            ->assertJsonStructure(['data' => ['kpis', 'by_status', 'by_mode', 'by_carrier', 'map_points', 'attention', 'recent']]);
    }

    public function test_dashboard_counts_open_exceptions_and_ignores_resolved_ones(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $open = $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW'])->json('data.id');
        $done = $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'MISROUTED', 'severity' => 'LOW'])->json('data.id');
        $this->patchJson("/api/exceptions/{$done}", ['status' => 'RESOLVED'])->assertOk();

        $this->getJson('/api/dashboard')->assertJsonPath('data.kpis.open_exceptions', 1);
        $this->assertNotNull($open);
    }

    public function test_dashboard_is_scoped_to_the_customer(): void
    {
        $alice = $this->customer();
        $this->makeShipment(['customer_id' => $alice->id, 'status' => 'IN_TRANSIT']);
        $this->makeShipment(['status' => 'IN_TRANSIT']);
        $this->makeShipment(['status' => 'DELIVERED']);

        Sanctum::actingAs($alice);

        $this->getJson('/api/dashboard')
            ->assertJsonPath('data.kpis.total', 1)
            ->assertJsonPath('data.kpis.in_transit', 1)
            ->assertJsonCount(1, 'data.map_points');
    }

    public function test_every_main_page_renders_for_an_admin(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        $shipment->items()->create(['description' => 'Boxes', 'quantity' => 3]);
        $admin = $this->admin();

        foreach (['/dashboard', '/shipments', "/shipments/{$shipment->id}", "/shipments/{$shipment->id}/edit",
            '/carriers', '/locations', '/exceptions', '/notifications', '/admin/users', '/admin/audit-logs', '/admin/settings'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_customer_pages_render_and_are_scoped(): void
    {
        $customer = $this->customer();
        $mine = $this->makeShipment(['customer_id' => $customer->id]);
        $other = $this->makeShipment();

        $this->actingAs($customer)->get('/dashboard')->assertOk();
        $this->actingAs($customer)->get('/shipments')->assertOk()->assertSee($mine->shipment_number)->assertDontSee($other->shipment_number);
        $this->actingAs($customer)->get("/shipments/{$mine->id}")->assertOk()->assertSee($mine->shipment_number);
        $this->actingAs($customer)->get("/shipments/{$other->id}")->assertForbidden();
        $this->actingAs($customer)->get('/notifications')->assertOk();
    }

    public function test_web_shipment_creation_flow(): void
    {
        $operator = $this->operator();
        $payload = $this->shipmentPayload();

        $this->actingAs($operator)->get('/shipments/create')->assertOk();
        $this->actingAs($operator)->post('/shipments', $payload)->assertRedirect();

        $shipment = Shipment::firstOrFail();
        $this->actingAs($operator)->get("/shipments/{$shipment->id}")->assertOk()->assertSee($shipment->shipment_number)->assertSee('Timeline');
    }

    public function test_web_status_transition_enforces_the_lifecycle(): void
    {
        $admin = $this->admin();
        $shipment = $this->makeShipment();

        $this->actingAs($admin)->post("/shipments/{$shipment->id}/status", ['status' => 'DELIVERED'])->assertSessionHasErrors('status');
        $this->actingAs($admin)->post("/shipments/{$shipment->id}/status", ['status' => 'BOOKED'])->assertSessionHasNoErrors();

        $this->assertSame('BOOKED', $shipment->fresh()->status->value);
    }

    public function test_web_tracking_event_form_works(): void
    {
        $admin = $this->admin();
        $shipment = $this->makeShipment();

        $this->actingAs($admin)->post("/shipments/{$shipment->id}/tracking", [
            'event_type' => 'BOOKED', 'occurred_at' => now()->subHour()->format('Y-m-d\TH:i'),
        ])->assertRedirect("/shipments/{$shipment->id}");

        $this->assertSame('BOOKED', $shipment->fresh()->status->value);
    }

    public function test_ajax_endpoints_return_json_for_web_sessions(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        $admin = $this->admin();

        $this->actingAs($admin)->getJson('/ajax/dashboard')->assertOk()->assertJsonStructure(['data' => ['kpis']]);
        $this->actingAs($admin)->getJson("/ajax/shipments/{$shipment->id}/map")
            ->assertOk()->assertJsonStructure(['origin' => ['lat', 'lng'], 'destination', 'events', 'current']);
    }

    public function test_ajax_map_respects_authorization(): void
    {
        $shipment = $this->makeShipment();

        $this->actingAs($this->customer())->getJson("/ajax/shipments/{$shipment->id}/map")->assertForbidden();
    }
}
