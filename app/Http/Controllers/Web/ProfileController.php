<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Own account page: profile data, password and personal API tokens (Laravel Sanctum). */
class ProfileController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'tokens' => $request->user()->tokens()->latest('id')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'company' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:100'],
        ]);

        $old = ['name' => $user->name, 'email' => $user->email, 'company' => $user->company];

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->company = $data['company'] ?? null;
        $user->region = $data['region'] ?? null;
        $user->save();

        $this->audit->log($user, 'user.profile_updated', $user, null, $old, [
            'name' => $user->name, 'email' => $user->email, 'company' => $user->company,
        ]);

        return back()->with('status', __('Profile updated.'));
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->password = $data['password']; // hashed by the model cast
        $user->save();
        $user->tokens()->delete(); // old API tokens stop working after a password change

        $this->audit->log($user, 'user.password_changed', $user);

        return back()->with('status', __('Password changed.'));
    }

    public function createToken(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);

        $token = $request->user()->createToken($data['name']);
        $this->audit->log($request->user(), 'user.token_created', $request->user(), null, [], ['name' => $data['name']]);

        // The plain-text token is shown once, right after creation.
        return back()->with('new_token', $token->plainTextToken)->with('status', __('API token created. Copy it now; it is shown only once.'));
    }

    public function revokeToken(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->delete();
        $this->audit->log($request->user(), 'user.token_revoked', $request->user(), null, [], ['token_id' => $token]);

        return back()->with('status', __('API token revoked.'));
    }
}
