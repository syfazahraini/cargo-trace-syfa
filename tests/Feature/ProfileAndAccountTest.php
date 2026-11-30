<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MakesShipments;
use Tests\TestCase;

class ProfileAndAccountTest extends TestCase
{
    use MakesShipments, RefreshDatabase;

    public function test_every_role_can_open_the_profile_page(): void
    {
        foreach ([$this->admin(), $this->operator(), $this->customer()] as $user) {
            $this->actingAs($user)->get('/profile')->assertOk()->assertSee('API tokens');
        }

        auth()->logout();
        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_user_can_update_own_profile_but_not_role(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put('/profile', [
            'name' => 'New Name', 'email' => 'new@example.com', 'company' => 'ACME', 'role' => 'admin',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'New Name', 'email' => 'new@example.com', 'company' => 'ACME', 'role' => 'customer']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.profile_updated']);
    }

    public function test_profile_email_must_be_unique(): void
    {
        $other = $this->customer();

        $this->actingAs($this->customer())
            ->put('/profile', ['name' => 'X', 'email' => $other->email])
            ->assertSessionHasErrors('email');
    }

    public function test_password_change_needs_the_current_password_and_revokes_tokens(): void
    {
        $user = $this->customer();
        $user->createToken('old');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newpassword1', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_can_create_and_revoke_own_api_token_only(): void
    {
        $user = $this->customer();
        $other = $this->customer();
        $foreign = $other->createToken('foreign')->accessToken;

        $this->actingAs($user)->post('/profile/tokens', ['name' => 'Postman'])
            ->assertSessionHas('new_token');
        $mine = $user->tokens()->firstOrFail();

        // Cannot revoke someone else's token
        $this->actingAs($user)->delete('/profile/tokens/'.$foreign->id);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $foreign->id]);

        $this->actingAs($user)->delete('/profile/tokens/'.$mine->id);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $mine->id]);
    }

    public function test_admin_can_edit_details_and_reset_password_of_a_user(): void
    {
        $target = $this->customer();
        $target->createToken('t');

        $this->actingAs($this->admin())->put("/admin/users/{$target->id}/details", [
            'name' => 'Renamed', 'email' => 'renamed@example.com', 'company' => 'PT Baru',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Renamed', 'email' => 'renamed@example.com', 'company' => 'PT Baru']);

        $this->actingAs($this->admin())->put("/admin/users/{$target->id}/password", ['password' => 'resetpass123'])->assertRedirect();
        $this->assertTrue(Hash::check('resetpass123', User::find($target->id)->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password_reset']);
    }

    public function test_non_admins_cannot_edit_other_users(): void
    {
        $target = $this->customer();

        $this->actingAs($this->operator())->put("/admin/users/{$target->id}/details", ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
        $this->actingAs($this->customer())->put("/admin/users/{$target->id}/password", ['password' => 'resetpass123'])->assertForbidden();
    }
}
