<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\Shipment;
use App\Models\ShipmentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ShipmentRequestFlowTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    private function payload(User $operator, array $override = []): array
    {
        return array_merge([
            'operator_id' => $operator->id, 'origin_text' => 'Jakarta', 'destination_text' => 'Medan', 'transport_mode' => 'SEA',
            'cargo_type' => 'Electronics', 'weight_kg' => '120', 'volume_cbm' => '2.5',
            'preferred_departure_date' => now()->addDays(3)->toDateString(), 'notes' => 'Handle with care',
        ], $override);
    }

    private function makeRequest(User $customer, User $operator, string $origin = 'Origin-A'): ShipmentRequest
    {
        $request = new ShipmentRequest([
            'operator_id' => $operator->id, 'origin_text' => $origin, 'destination_text' => 'Dest-X', 'transport_mode' => 'SEA',
            'cargo_type' => 'Electronics', 'weight_kg' => 50,
        ]);
        $request->customer_id = $customer->id;
        $request->status = RequestStatus::PENDING;
        $request->save();

        return $request;
    }

    public function test_customer_sends_a_request_to_the_chosen_operator_who_is_notified(): void
    {
        $customer = User::factory()->customer()->create(['region' => 'Jakarta']);
        $operator = User::factory()->operator()->create(['region' => 'Jakarta']);

        $this->actingAs($customer)->post('/requests', $this->payload($operator))->assertRedirect('/notifications');

        $this->assertDatabaseHas('shipment_requests', [
            'customer_id' => $customer->id, 'operator_id' => $operator->id, 'status' => 'PENDING', 'origin_text' => 'Jakarta',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $operator->id, 'type' => 'REQUEST', 'shipment_request_id' => ShipmentRequest::firstOrFail()->id,
        ]);
    }

    public function test_the_form_lists_operators_of_the_customers_region_first_as_name_and_region(): void
    {
        $customer = User::factory()->customer()->create(['region' => 'Jakarta']);
        User::factory()->operator()->create(['name' => 'Dimas', 'region' => 'Jakarta']);
        User::factory()->operator()->create(['name' => 'Rina', 'region' => 'Medan']);

        $this->actingAs($customer)->get('/requests/create')->assertOk()
            ->assertSee('Operators in your region (Jakarta)')
            ->assertSee('Dimas — Jakarta')
            ->assertSee('Other regions')
            ->assertSee('Rina — Medan');
    }

    public function test_the_request_form_lists_every_location_in_both_selects(): void
    {
        $customer = $this->customer();
        User::factory()->operator()->create();
        \App\Models\Location::factory()->create(['name' => 'Pelabuhan Alfa']);
        \App\Models\Location::factory()->create(['name' => 'Bandara Beta']);

        $this->actingAs($customer)->get('/requests/create')->assertOk()
            ->assertSee('name="origin_text"', false)
            ->assertSee('name="destination_text"', false)
            ->assertSee('Pelabuhan Alfa')
            ->assertSee('Bandara Beta');
    }

    public function test_only_active_operators_can_be_chosen(): void
    {
        $customer = $this->customer();

        $inactive = User::factory()->operator()->create(['is_active' => false]);
        $this->actingAs($customer)->post('/requests', $this->payload($inactive))->assertSessionHasErrors('operator_id');

        $this->actingAs($customer)->post('/requests', $this->payload($this->admin()))->assertSessionHasErrors('operator_id');
        $this->assertDatabaseCount('shipment_requests', 0);
    }

    public function test_only_customers_can_send_requests(): void
    {
        $operator = $this->operator();

        $this->actingAs($operator)->get('/requests/create')->assertForbidden();
        $this->actingAs($operator)->post('/requests', $this->payload($operator))->assertForbidden();
        $this->actingAs($this->admin())->post('/requests', $this->payload($operator))->assertForbidden();
    }

    public function test_requests_appear_as_notifications_only_for_the_chosen_operator(): void
    {
        $customer = $this->customer();
        $chosen = $this->operator();
        $other = $this->operator();

        $this->actingAs($customer)->post('/requests', $this->payload($chosen, ['origin_text' => 'Origin-A']));

        $this->actingAs($chosen)->get('/notifications')->assertOk()
            ->assertSee('Origin-A')->assertSee('Reply')->assertSee('Accept and create shipment')->assertSee('Unread');
        $this->actingAs($other)->get('/notifications')->assertOk()->assertDontSee('Origin-A');
        $this->actingAs($this->admin())->get('/notifications')->assertOk()->assertDontSee('Origin-A');

        // the old requests page just leads to the notifications
        $this->actingAs($customer)->get('/requests')->assertRedirect('/notifications');
    }

    public function test_the_operator_can_mark_a_request_in_process_and_still_accept_or_reject_it_later(): void
    {
        $customer = $this->customer();
        $operator = $this->operator();
        $this->actingAs($customer)->post('/requests', $this->payload($operator));
        $request = ShipmentRequest::firstOrFail();

        $this->actingAs($this->operator())->patch("/requests/{$request->id}/process")->assertForbidden();
        $this->actingAs($customer)->patch("/requests/{$request->id}/process")->assertForbidden();

        $this->actingAs($operator)->patch("/requests/{$request->id}/process")->assertRedirect();

        $this->assertSame(RequestStatus::PROCESSING, $request->fresh()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'shipment_request_id' => $request->id, 'title' => 'Your shipment request is being processed']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $operator->id, 'shipment_request_id' => $request->id, 'read_at' => null]);

        // cannot be marked in process twice, but can still be accepted (shipment created)
        $this->actingAs($operator)->patch("/requests/{$request->id}/process")->assertSessionHasErrors('request');
        $this->actingAs($operator)->get("/shipments/create?request={$request->id}")->assertOk();
        $this->actingAs($operator)->post('/shipments', $this->shipmentPayload(['customer_id' => $customer->id, 'request_id' => $request->id, 'operator_id' => $operator->id]))->assertRedirect();
        $this->assertSame(RequestStatus::ACCEPTED, $request->fresh()->status);
    }

    public function test_the_chosen_operator_can_reject_with_a_reason_and_the_customer_is_notified(): void
    {
        $customer = $this->customer();
        $operator = $this->operator();
        $request = $this->makeRequest($customer, $operator);

        $this->actingAs($this->operator())->patch("/requests/{$request->id}/reject")->assertForbidden();
        $this->actingAs($this->admin())->patch("/requests/{$request->id}/reject")->assertForbidden();

        $this->actingAs($operator)->patch("/requests/{$request->id}/reject", ['response_note' => 'No capacity'])->assertRedirect();

        $request->refresh();
        $this->assertSame(RequestStatus::REJECTED, $request->status);
        $this->assertSame('No capacity', $request->response_note);
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'type' => 'REQUEST', 'title' => 'Your shipment request was rejected']);

        $this->actingAs($operator)->patch("/requests/{$request->id}/reject")->assertSessionHasErrors('request');
    }

    public function test_the_operator_turns_a_request_into_a_shipment(): void
    {
        $customer = $this->customer();
        $operator = $this->operator();
        $request = $this->makeRequest($customer, $operator);

        $this->actingAs($this->operator())->get("/shipments/create?request={$request->id}")->assertForbidden();

        $this->actingAs($operator)->get("/shipments/create?request={$request->id}")->assertOk()
            ->assertSee('Request from '.$customer->name)
            ->assertSee('name="request_id"', false);

        $payload = $this->shipmentPayload(['customer_id' => $customer->id, 'request_id' => $request->id, 'operator_id' => $operator->id]);
        $this->actingAs($operator)->post('/shipments', $payload)->assertRedirect();

        $shipment = Shipment::query()->latest('id')->firstOrFail();
        $request->refresh();
        $this->assertSame(RequestStatus::ACCEPTED, $request->status);
        $this->assertSame($shipment->id, $request->shipment_id);
        $this->assertDatabaseHas('notifications', ['user_id' => $customer->id, 'shipment_id' => $shipment->id, 'type' => 'REQUEST']);

        // The same request cannot be used twice
        $this->actingAs($operator)->post('/shipments', $this->shipmentPayload(['customer_id' => $customer->id, 'request_id' => $request->id]))->assertForbidden();
    }
}
