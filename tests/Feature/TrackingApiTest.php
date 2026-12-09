<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class TrackingApiTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    private function event(string $type, $at, array $extra = []): array
    {
        return array_merge(['event_type' => $type, 'occurred_at' => $at->format('Y-m-d H:i:s')], $extra);
    }

    public function test_operator_adds_a_tracking_event_and_the_status_follows(): void
    {
        $operator = $this->operator();
        $shipment = $this->makeShipment(['operator_id' => $operator->id]);
        Sanctum::actingAs($operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('BOOKED', now()->subHour(), ['description' => 'Booking confirmed']))
            ->assertCreated()
            ->assertJsonPath('data.event_type', 'BOOKED')
            ->assertJsonPath('data.is_exception', false);

        $this->assertSame('BOOKED', $shipment->fresh()->status->value);
    }

    public function test_milestone_event_appears_in_timeline_and_moves_status_when_allowed(): void
    {
        $operator = $this->operator();
        $shipment = $this->makeShipment(['operator_id' => $operator->id, 'status' => 'PICKED_UP']);
        Sanctum::actingAs($operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('OUT_FOR_DELIVERY', now()->subHour(), ['description' => 'Kurir berangkat']))
            ->assertCreated()
            ->assertJsonPath('data.event_type', 'OUT_FOR_DELIVERY');

        $this->assertSame('IN_TRANSIT', $shipment->fresh()->status->value);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'event_type' => 'OUT_FOR_DELIVERY']);
    }

    public function test_held_milestone_appears_in_timeline_without_moving_status(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('HELD', now()->subHour(), ['description' => 'Berhenti karena cuaca']))
            ->assertCreated()
            ->assertJsonPath('data.event_type', 'HELD');

        $this->assertSame('IN_TRANSIT', $shipment->fresh()->status->value);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $shipment->id, 'event_type' => 'HELD']);
    }

    public function test_the_full_lifecycle_can_be_walked_in_order(): void
    {
        $admin = $this->admin();
        $shipment = $this->makeShipment();
        Sanctum::actingAs($admin);

        foreach (['BOOKED' => 5, 'PICKED_UP' => 4, 'IN_TRANSIT' => 3, 'DELIVERED' => 1] as $type => $hoursAgo) {
            $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event($type, now()->subHours($hoursAgo)))->assertCreated();
        }

        $shipment->refresh();
        $this->assertSame('DELIVERED', $shipment->status->value);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertCount(4, $shipment->trackingEvents);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('DELIVERED', now()->subHour()))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->assertSame('CREATED', $shipment->fresh()->status->value);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_delivered_shipments_cannot_go_back(): void
    {
        $shipment = $this->makeShipment(['status' => 'DELIVERED', 'delivered_at' => now()->subDay()]);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('CREATED', now()->subHour()))
            ->assertUnprocessable()->assertJsonValidationErrors('event_type');
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHour()))
            ->assertUnprocessable();
    }

    public function test_status_can_not_be_reverted_with_an_explicit_status_field(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHour(), ['status' => 'BOOKED']))
            ->assertUnprocessable()->assertJsonValidationErrors('status');
    }

    public function test_events_must_be_in_chronological_order(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHours(2)))->assertCreated();
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHours(5)))
            ->assertUnprocessable()->assertJsonValidationErrors('occurred_at');

        $this->assertDatabaseCount('tracking_events', 1);
    }

    public function test_events_cannot_be_in_the_future(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->addDays(2)))
            ->assertUnprocessable()->assertJsonValidationErrors('occurred_at');
    }

    public function test_history_is_append_only(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHours(5), ['description' => 'first']))->assertCreated();
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHours(1), ['description' => 'second']))->assertCreated();

        $this->assertDatabaseHas('tracking_events', ['description' => 'first']);
        $this->assertDatabaseHas('tracking_events', ['description' => 'second']);
        $this->getJson("/api/shipments/{$shipment->id}/tracking")
            ->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.description', 'first');
    }

    public function test_coordinates_are_validated_and_pair_up(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHour(), ['latitude' => 120, 'longitude' => 10]))
            ->assertUnprocessable()->assertJsonValidationErrors('latitude');
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHour(), ['latitude' => 10]))
            ->assertUnprocessable()->assertJsonValidationErrors('longitude');
    }

    public function test_current_location_follows_the_latest_event_with_coordinates(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        $port = Location::factory()->create(['latitude' => 1.5, 'longitude' => 103.5]);
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHours(3), ['latitude' => 5.5, 'longitude' => 95.5, 'location_name' => 'Andaman Sea']))->assertCreated();
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('ARRIVED_PORT', now()->subHour(), ['location_id' => $port->id]))->assertCreated();

        $this->getJson("/api/shipments/{$shipment->id}")
            ->assertJsonPath('data.current_location.latitude', 1.5)
            ->assertJsonPath('data.current_location.location_name', $port->name)
            ->assertJsonPath('data.current_location.source', 'tracking');
    }

    public function test_a_late_eta_marks_the_shipment_delayed_and_notifies_people(): void
    {
        $customer = $this->customer();
        $operator = $this->operator();
        $admin = $this->admin();
        $shipment = $this->makeShipment(['customer_id' => $customer->id, 'operator_id' => $operator->id, 'status' => 'IN_TRANSIT']);
        Sanctum::actingAs($operator);

        $late = $shipment->expected_arrival_at->copy()->addHours(30)->format('Y-m-d H:i:s');
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('LOCATION_UPDATE', now()->subHour(), ['estimated_arrival_at' => $late]))->assertCreated();

        $shipment->refresh();
        $this->assertTrue($shipment->is_delayed);
        $this->assertSame('HIGH', $shipment->delay_severity->value);
        $this->assertEquals(30.0, $shipment->delay_hours);

        $this->assertTrue(UserNotification::where('user_id', $customer->id)->where('type', 'DELAY_ALERT')->exists());
        $this->assertTrue(UserNotification::where('user_id', $admin->id)->where('type', 'DELAY_ALERT')->exists());
    }

    public function test_customers_and_unassigned_operators_cannot_add_events(): void
    {
        $customer = $this->customer();
        $shipment = $this->makeShipment(['customer_id' => $customer->id, 'operator_id' => $this->operator()->id]);
        $payload = $this->event('BOOKED', now()->subHour());

        Sanctum::actingAs($customer);
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $payload)->assertForbidden();

        Sanctum::actingAs($this->operator());
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $payload)->assertForbidden();

        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_customers_can_read_the_timeline_of_their_own_shipment_only(): void
    {
        $customer = $this->customer();
        $mine = $this->makeShipment(['customer_id' => $customer->id]);
        $other = $this->makeShipment();

        Sanctum::actingAs($customer);

        $this->getJson("/api/shipments/{$mine->id}/tracking")->assertOk();
        $this->getJson("/api/shipments/{$other->id}/tracking")->assertForbidden();
    }

    public function test_unknown_event_type_is_rejected(): void
    {
        $shipment = $this->makeShipment();
        Sanctum::actingAs($this->admin());

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->event('TELEPORTED', now()->subHour()))
            ->assertUnprocessable()->assertJsonValidationErrors('event_type');
    }
}
