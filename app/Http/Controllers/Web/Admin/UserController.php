<?php

namespace App\Http\Controllers\Web\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        return view('admin.users', ['users' => User::orderBy('name')->paginate(15)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'company' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', Password::min(8)],
        ]);

        $user = new User(collect($data)->except('role')->all());
        $user->role = UserRole::from($data['role']);
        $user->save();

        $this->audit->log($request->user(), 'user.created', $user, null, [], ['email' => $user->email, 'role' => $user->role->value]);

        return back()->with('status', __('User created.'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => __('You cannot change your own role or deactivate yourself.')]);
        }

        $old = ['role' => $user->role->value, 'is_active' => $user->is_active];
        $user->role = UserRole::from($data['role']);
        $user->is_active = $request->boolean('is_active');
        $user->save();

        $this->audit->log($request->user(), 'user.updated', $user, null, $old, ['role' => $user->role->value, 'is_active' => $user->is_active]);

        return back()->with('status', __('User updated.'));
    }

    /** Admin edits name / e-mail / company of any user (role and active flag use update()). */
    public function details(Request $request, User $user): RedirectResponse
    {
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

        $this->audit->log($request->user(), 'user.updated', $user, null, $old, [
            'name' => $user->name, 'email' => $user->email, 'company' => $user->company,
        ]);

        return back()->with('status', __('User updated.'));
    }

    /** Admin sets a new password for a user (e.g. forgotten password). Their API tokens are revoked. */
    public function password(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', Password::min(8)]]);

        $user->password = $data['password']; // hashed by the model cast
        $user->save();
        $user->tokens()->delete();

        $this->audit->log($request->user(), 'user.password_reset', $user);

        return back()->with('status', __('Password reset.'));
    }
}
