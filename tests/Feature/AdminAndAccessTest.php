<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class AdminAndAccessTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_only_admin_can_create_carriers_via_api(): void
    {
        $payload = ['name' => 'Blue Sea Lines', 'code' => 'BSL', 'mode' => 'SEA'];

        Sanctum::actingAs($this->customer());
        $this->postJson('/api/carriers', $payload)->assertForbidden();

        Sanctum::actingAs($this->operator());
        $this->postJson('/api/carriers', $payload)->assertForbidden();

        Sanctum::actingAs($this->admin());
        $this->postJson('/api/carriers', $payload)->assertCreated()->assertJsonPath('data.code', 'BSL');
        $this->postJson('/api/carriers', $payload)->assertUnprocessable()->assertJsonValidationErrors(['name', 'code']);
    }

    public function test_staff_can_list_carriers_and_locations_but_customers_cannot(): void
    {
        Carrier::factory()->count(2)->create();
        Location::factory()->count(3)->create();

        Sanctum::actingAs($this->operator());
        $this->getJson('/api/carriers')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/locations')->assertOk()->assertJsonCount(3, 'data');

        Sanctum::actingAs($this->customer());
        $this->getJson('/api/carriers')->assertForbidden();
        $this->getJson('/api/locations')->assertForbidden();
    }

    public function test_location_creation_is_validated(): void
    {
        Sanctum::actingAs($this->admin());

        $this->postJson('/api/locations', ['name' => 'X', 'type' => 'PORT', 'country' => 'Y', 'latitude' => 99, 'longitude' => 200])
            ->assertUnprocessable()->assertJsonValidationErrors(['latitude', 'longitude']);

        $this->postJson('/api/locations', ['name' => 'Port of Test', 'type' => 'PORT', 'country' => 'Testland', 'latitude' => 10.5, 'longitude' => 20.5])
            ->assertCreated()->assertJsonPath('data.latitude', 10.5);
    }

    public function test_admin_pages_are_forbidden_for_other_roles(): void
    {
        foreach (['/admin/users', '/admin/audit-logs', '/admin/settings'] as $url) {
            $this->actingAs($this->operator())->get($url)->assertForbidden();
            $this->actingAs($this->customer())->get($url)->assertForbidden();
            $this->actingAs($this->admin())->get($url)->assertOk();
        }
    }

    public function test_customers_cannot_open_staff_pages(): void
    {
        $customer = $this->customer();

        foreach (['/carriers', '/locations'] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
        $this->actingAs($customer)->get('/shipments/create')->assertForbidden();
    }

    public function test_only_operators_can_open_the_create_shipment_page(): void
    {
        $this->actingAs($this->admin())->get('/shipments/create')->assertForbidden();
        $this->actingAs($this->customer())->get('/shipments/create')->assertForbidden();
        $this->actingAs($this->operator())->get('/shipments/create')->assertOk();
    }

    public function test_operator_cannot_change_carriers_or_users_through_web_routes(): void
    {
        $operator = $this->operator();

        $this->actingAs($operator)->post('/carriers', ['name' => 'N', 'code' => 'N1', 'mode' => 'SEA'])->assertForbidden();
        $this->actingAs($operator)->post('/admin/users', ['name' => 'N', 'email' => 'n@x.com', 'role' => 'admin', 'password' => 'password123'])->assertForbidden();
    }

    public function test_admin_can_create_a_staff_user_and_it_is_audited(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Ops', 'email' => 'ops@example.com', 'role' => 'operator', 'password' => 'password123',
        ])->assertRedirect();

        $this->assertSame('operator', User::where('email', 'ops@example.com')->first()->role->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'user_id' => $admin->id]);
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}", ['role' => 'customer', 'is_active' => 1])->assertSessionHasErrors('user');
        $this->assertSame('admin', $admin->fresh()->role->value);
    }

    public function test_delay_rules_are_read_only_and_follow_the_system(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/settings')->assertOk()
            ->assertSee('cannot be changed here')
            ->assertDontSee('name="delay_low_max_hours"', false);

        $this->actingAs($admin)->put('/admin/settings', ['delay_low_max_hours' => 1])->assertStatus(405);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'settings.updated']);
    }

    public function test_carrier_with_shipments_cannot_be_deleted(): void
    {
        $shipment = $this->makeShipment();

        $this->actingAs($this->admin())->delete("/carriers/{$shipment->carrier_id}")->assertSessionHasErrors('carrier');
        $this->assertDatabaseHas('carriers', ['id' => $shipment->carrier_id]);
    }

    public function test_notifications_belong_to_their_owner(): void
    {
        $owner = $this->customer();
        $shipment = $this->makeShipment(['customer_id' => $owner->id]);

        Sanctum::actingAs($this->admin());
        $this->postJson("/api/shipments/{$shipment->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW'])->assertCreated();

        $notification = $owner->userNotifications()->first();
        $this->assertNotNull($notification);

        Sanctum::actingAs($this->customer());
        $this->patchJson("/api/notifications/{$notification->id}/read")->assertForbidden();

        Sanctum::actingAs($owner);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread', 1);
        $this->patchJson("/api/notifications/{$notification->id}/read")->assertOk();
        $this->assertNotNull($notification->fresh()->read_at);
    }
}
