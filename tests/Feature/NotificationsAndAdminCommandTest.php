<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class NotificationsAndAdminCommandTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_a_read_notification_can_still_be_opened_and_keeps_its_first_read_time(): void
    {
        $customer = $this->customer();
        $shipment = $this->makeShipment(['customer_id' => $customer->id]);
        $notification = UserNotification::create([
            'user_id' => $customer->id, 'shipment_id' => $shipment->id, 'type' => 'STATUS', 'title' => 'T', 'message' => 'M',
        ]);

        $this->actingAs($customer)->get('/notifications')->assertOk()->assertSee('Unread');

        $this->actingAs($customer)->patch("/notifications/{$notification->id}/read")->assertRedirect(url('/shipments/'.$shipment->id));
        $firstRead = $notification->fresh()->read_at;
        $this->assertNotNull($firstRead);

        $this->travel(2)->hours();
        $this->actingAs($customer)->get('/notifications')->assertOk()->assertSee('Read')->assertSee('Open');
        $this->actingAs($customer)->patch("/notifications/{$notification->id}/read")->assertRedirect(url('/shipments/'.$shipment->id));
        $this->assertEquals($firstRead, $notification->fresh()->read_at);
    }

    public function test_notifications_with_a_link_open_internal_pages_only(): void
    {
        $user = $this->operator();
        $internal = UserNotification::create(['user_id' => $user->id, 'link' => '/requests', 'type' => 'REQUEST', 'title' => 'T', 'message' => 'M']);
        $external = UserNotification::create(['user_id' => $user->id, 'link' => 'https://evil.example/phish', 'type' => 'REQUEST', 'title' => 'T', 'message' => 'M']);

        $this->actingAs($user)->patch("/notifications/{$internal->id}/read")->assertRedirect('/requests');

        $response = $this->actingAs($user)->patch("/notifications/{$external->id}/read");
        $response->assertRedirect();
        $this->assertStringNotContainsString('evil.example', (string) $response->headers->get('Location'));
    }

    public function test_make_admin_command_creates_an_administrator(): void
    {
        $this->artisan('cargotrace:make-admin', ['email' => 'Boss@Gmail.com', '--password' => 'secret-pass-1', '--name' => 'Boss'])->assertSuccessful();

        $admin = User::where('email', 'boss@gmail.com')->firstOrFail();
        $this->assertSame('admin', $admin->role->value);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('secret-pass-1', $admin->password));
    }

    public function test_make_admin_command_promotes_an_existing_account(): void
    {
        $user = User::factory()->customer()->create(['is_active' => false]);

        $this->artisan('cargotrace:make-admin', ['email' => $user->email])->assertSuccessful();

        $user->refresh();
        $this->assertSame('admin', $user->role->value);
        $this->assertTrue($user->is_active);
    }

    public function test_make_admin_command_rejects_bad_input(): void
    {
        $this->artisan('cargotrace:make-admin', ['email' => 'not-an-email'])->assertExitCode(1);
        $this->artisan('cargotrace:make-admin', ['email' => 'short@example.com', '--password' => '123'])->assertExitCode(1);
        $this->assertDatabaseMissing('users', ['email' => 'short@example.com']);
    }

    public function test_the_application_starts_clean(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('shipments', 0);
        $this->assertFalse(config('cargotrace.show_demo_accounts'));
    }

    public function test_notifications_can_be_filtered_by_read_and_unread(): void
    {
        $user = $this->customer();
        UserNotification::create(['user_id' => $user->id, 'type' => 'STATUS', 'title' => 'Fresh-one', 'message' => 'M']);
        UserNotification::create(['user_id' => $user->id, 'type' => 'STATUS', 'title' => 'Old-one', 'message' => 'M', 'read_at' => now()]);

        $this->actingAs($user)->get('/notifications?filter=unread')->assertOk()->assertSee('Fresh-one')->assertDontSee('Old-one');
        $this->actingAs($user)->get('/notifications?filter=read')->assertOk()->assertSee('Old-one')->assertDontSee('Fresh-one');
        $this->actingAs($user)->get('/notifications')->assertOk()->assertSee('Fresh-one')->assertSee('Old-one');
    }
}
