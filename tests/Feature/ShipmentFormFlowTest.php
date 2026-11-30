<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ShipmentFormFlowTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_the_form_has_a_cargo_type_dropdown_and_labelled_item_columns(): void
    {
        $this->actingAs($this->operator())->get('/shipments/create')
            ->assertOk()
            ->assertSee('Select cargo type')
            ->assertSee('Frozen food')
            ->assertSee('Weight per item (kg)')
            ->assertSee('Quantity');
    }

    public function test_a_shipment_filled_in_like_the_browser_form_can_be_created_and_opened(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();
        $payload = $this->shipmentPayload([
            'shipment_number' => '',                       // left blank in the form
            'carrier_id' => Carrier::factory()->create(['mode' => 'AIR'])->id,
            'origin_id' => Location::factory()->create()->id,
            'destination_id' => Location::factory()->create()->id,
            'transport_mode' => 'AIR',
            'cargo_type' => 'Electronics',
            'weight_kg' => '100',
            'volume_cbm' => '50',
            'operator_id' => $operator->id,
            'expected_departure_at' => '2026-12-04T15:29',   // datetime-local format
            'expected_arrival_at' => '2027-01-20T15:29',
            'notes' => 'aaaaa',
            'items' => [
                ['description' => 'gelas premium', 'quantity' => '110', 'weight_kg' => '100'],
                ['description' => '', 'quantity' => '1', 'weight_kg' => ''],
                ['description' => '', 'quantity' => '1', 'weight_kg' => ''],
            ],
        ]);

        $response = $this->actingAs($operator)->post('/shipments', $payload);
        $shipment = Shipment::query()->latest('id')->firstOrFail();

        $response->assertRedirect(url('/shipments/'.$shipment->id));
        $this->assertSame(1, $shipment->items()->count());

        $this->actingAs($admin)->get('/shipments/'.$shipment->id)->assertOk()->assertSee('gelas premium'); // the admin monitors it
        $this->actingAs($admin)->get('/shipments')->assertOk()->assertSee($shipment->shipment_number);
    }

    public function test_web_route_names_point_to_web_pages_and_not_to_the_api(): void
    {
        $this->assertSame(url('/shipments'), route('shipments.index'));
        $this->assertSame(url('/shipments/5'), route('shipments.show', 5));
        $this->assertSame(url('/shipments'), route('shipments.store'));
        $this->assertSame(url('/api/shipments'), route('api.shipments.index'));
    }

    public function test_opening_a_notification_goes_to_the_web_shipment_page(): void
    {
        $customer = $this->customer();
        $shipment = $this->makeShipment(['customer_id' => $customer->id]);
        $notification = \App\Models\UserNotification::create([
            'user_id' => $customer->id, 'shipment_id' => $shipment->id, 'type' => 'STATUS', 'title' => 'T', 'message' => 'M',
        ]);

        $this->actingAs($customer)->patch("/notifications/{$notification->id}/read")
            ->assertRedirect(url('/shipments/'.$shipment->id));
    }

    public function test_admin_monitors_but_does_not_create_shipments(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/shipments')->assertOk()->assertDontSee('/shipments/create', false);
        $this->actingAs($admin)->get('/shipments/create')->assertForbidden();
        $this->actingAs($admin)->post('/shipments', $this->shipmentPayload())->assertForbidden();
        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_admin_can_still_correct_and_delete_an_existing_shipment(): void
    {
        $admin = $this->admin();
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);

        $this->actingAs($admin)->get("/shipments/{$shipment->id}/edit")->assertOk();
        $this->actingAs($admin)->delete("/shipments/{$shipment->id}")->assertRedirect();
        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }
}
