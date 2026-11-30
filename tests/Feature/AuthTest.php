<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_api_register_creates_a_customer_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Budi', 'email' => 'budi@example.com',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ]);

        $response->assertCreated()->assertJsonPath('user.role', 'customer')->assertJsonStructure(['token']);
        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'role' => 'customer']);
    }

    public function test_api_register_cannot_choose_a_privileged_role(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Evil', 'email' => 'evil@example.com', 'role' => 'admin',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertCreated();

        $this->assertSame('customer', User::where('email', 'evil@example.com')->first()->role->value);
    }

    public function test_api_register_validates_input(): void
    {
        $this->postJson('/api/register', ['email' => 'not-an-email', 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_api_login_with_valid_credentials_returns_a_token(): void
    {
        $user = User::factory()->create(['email' => 'ok@example.com']);

        $this->postJson('/api/login', ['email' => 'ok@example.com', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token']);
    }

    public function test_api_login_with_invalid_credentials_is_rejected(): void
    {
        User::factory()->create(['email' => 'ok@example.com']);

        $this->postJson('/api/login', ['email' => 'ok@example.com', 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        User::factory()->create(['email' => 'off@example.com', 'is_active' => false]);

        $this->postJson('/api/login', ['email' => 'off@example.com', 'password' => 'password'])->assertUnauthorized();
    }

    public function test_protected_api_routes_require_a_token(): void
    {
        $this->getJson('/api/shipments')->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');
        $this->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/shipments', [])->assertUnauthorized();
    }

    public function test_a_real_bearer_token_grants_access_and_logout_revokes_it(): void
    {
        $user = User::factory()->create(['email' => 'tok@example.com']);
        $token = $this->postJson('/api/login', ['email' => 'tok@example.com', 'password' => 'password'])->json('token');

        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.email', 'tok@example.com');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
    }

    public function test_web_login_succeeds_and_fails_correctly(): void
    {
        User::factory()->create(['email' => 'web@example.com']);

        $this->post('/login', ['email' => 'web@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'web@example.com', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_web_register_creates_a_customer(): void
    {
        $this->post('/register', [
            'name' => 'Sari', 'email' => 'sari@example.com',
            'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/dashboard');

        $this->assertSame('customer', User::where('email', 'sari@example.com')->first()->role->value);
    }

    public function test_login_and_register_pages_render(): void
    {
        $this->get('/login')->assertOk()->assertSee('Log in');
        $this->get('/register')->assertOk();
    }
}
