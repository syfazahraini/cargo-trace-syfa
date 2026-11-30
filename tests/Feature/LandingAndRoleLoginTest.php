<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class LandingAndRoleLoginTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_guests_see_the_landing_page_with_login_and_register_choices(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Choose language')
            ->assertSee('Log in as Administrator')
            ->assertSee('Log in as Operator')
            ->assertSee('Log in as Customer')
            ->assertSee('Register as Customer')
            ->assertSee('What is CargoTrace?');
    }

    public function test_logged_in_users_are_sent_to_the_dashboard_from_the_home_page(): void
    {
        $this->actingAs($this->admin())->get('/')->assertRedirect('/dashboard');
    }

    public function test_the_landing_page_renders_in_every_language(): void
    {
        foreach (config('cargotrace.locales') as $code) {
            $this->withCookie('locale', $code)->get('/')->assertOk()->assertSee('lang="'.$code.'"', false);
        }
    }

    public function test_login_page_shows_the_chosen_role(): void
    {
        config(['cargotrace.show_demo_accounts' => true]);
        $this->get('/login?role=operator')->assertOk()->assertSee('Log in as Operator')->assertSee('operator1@cargotrace.test');

        config(['cargotrace.show_demo_accounts' => false]);
        $this->get('/login?role=operator')->assertOk()->assertDontSee('operator1@cargotrace.test');
        $this->get('/login?role=nonsense')->assertOk();
    }

    public function test_login_with_the_matching_role_works(): void
    {
        $admin = $this->admin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password', 'role' => 'admin'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_with_the_wrong_role_is_rejected(): void
    {
        $customer = $this->customer();

        $this->post('/login', ['email' => $customer->email, 'password' => 'password', 'role' => 'admin'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_without_a_role_still_works(): void
    {
        $customer = $this->customer();

        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])->assertRedirect('/dashboard');
    }

    public function test_customer_registration_is_active_immediately(): void
    {
        $this->post('/register', [
            'name' => 'Cust', 'email' => 'cust@example.com', 'role' => 'customer',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', ['email' => 'cust@example.com', 'role' => 'customer', 'is_active' => true]);
    }

    public function test_operator_registration_waits_for_admin_approval(): void
    {
        $this->post('/register', [
            'name' => 'Op', 'email' => 'op@example.com', 'role' => 'operator', 'region' => 'Jakarta',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/login?role=operator');

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'op@example.com', 'role' => 'operator', 'is_active' => false]);

        $this->post('/login', ['email' => 'op@example.com', 'password' => 'secret-pass-1', 'role' => 'operator'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Admin approves the account
        User::where('email', 'op@example.com')->update(['is_active' => true]);
        $this->post('/login', ['email' => 'op@example.com', 'password' => 'secret-pass-1', 'role' => 'operator'])->assertRedirect('/dashboard');
    }

    public function test_administrators_cannot_self_register(): void
    {
        $this->post('/register', [
            'name' => 'Evil', 'email' => 'evil@example.com', 'role' => 'admin',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'evil@example.com']);
    }

    public function test_register_page_renders_for_both_roles(): void
    {
        $this->get('/register?role=customer')->assertOk()->assertSee('Create customer account');
        $this->get('/register?role=operator')->assertOk()->assertSee('Create operator account');
    }

    public function test_operators_must_give_their_region_when_registering(): void
    {
        $this->post('/register', [
            'name' => 'Op', 'email' => 'op2@example.com', 'role' => 'operator',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertSessionHasErrors('region');

        $this->post('/register', [
            'name' => 'Cust', 'email' => 'c2@example.com', 'role' => 'customer', 'region' => 'Medan',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', ['email' => 'c2@example.com', 'region' => 'Medan']);
    }
}
