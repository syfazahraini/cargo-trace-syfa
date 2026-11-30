<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_switching_language_sets_a_cookie_and_returns_to_the_previous_page(): void
    {
        $this->from('/login')->get('/locale/id')
            ->assertRedirect('/login')
            ->assertCookie('locale', 'id');
    }

    public function test_unknown_languages_are_rejected(): void
    {
        $this->get('/locale/xx')->assertNotFound();
    }

    public function test_default_language_is_english(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in')->assertSee('lang="en"', false);
    }

    public function test_login_page_is_translated_to_indonesian(): void
    {
        $this->withCookie('locale', 'id')->get('/login')
            ->assertOk()
            ->assertSee('Masuk')
            ->assertSee('Buat akun')
            ->assertSee('lang="id"', false);
    }

    public function test_dashboard_and_enum_labels_are_translated(): void
    {
        $this->makeShipment(['status' => 'IN_TRANSIT']);
        $admin = $this->admin();

        $this->withCookie('locale', 'id')->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan pengiriman global')
            ->assertSee('Total pengiriman')
            ->assertSee('Peta pengiriman langsung');

        $this->withCookie('locale', 'id')->actingAs($admin)->get('/shipments')
            ->assertOk()
            ->assertSee('Dalam perjalanan');

        $this->withCookie('locale', 'en')->actingAs($admin)->get('/shipments')->assertSee('In transit');
    }

    public function test_every_page_renders_in_indonesian(): void
    {
        $shipment = $this->makeShipment(['status' => 'IN_TRANSIT']);
        $admin = $this->admin();

        foreach (['/dashboard', '/shipments', "/shipments/{$shipment->id}", "/shipments/{$shipment->id}/edit",
            '/carriers', '/locations', '/exceptions', '/notifications', '/admin/users', '/admin/audit-logs', '/admin/settings'] as $url) {
            $this->withCookie('locale', 'id')->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_validation_messages_follow_the_language(): void
    {
        $this->withCookie('locale', 'id')->post('/login', [])
            ->assertSessionHasErrors(['email' => 'email wajib diisi.']);

        $this->withCookie('locale', 'en')->post('/login', [])
            ->assertSessionHasErrors(['email' => 'The email field is required.']);
    }

    public function test_business_rule_errors_are_translated(): void
    {
        $shipment = $this->makeShipment();

        $this->withCookie('locale', 'id')->actingAs($this->admin())
            ->post("/shipments/{$shipment->id}/status", ['status' => 'DELIVERED'])
            ->assertSessionHasErrors('status');

        $this->assertStringContainsString('tidak valid', session('errors')->first('status'));
    }

    public function test_the_api_always_answers_in_english(): void
    {
        $this->withCookie('locale', 'id')->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'nope'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_language_switcher_is_visible_when_logged_in(): void
    {
        $this->actingAs($this->customer())->get('/dashboard')
            ->assertOk()
            ->assertSee('/locale/id', false)
            ->assertSee('/locale/en', false);
    }
}
