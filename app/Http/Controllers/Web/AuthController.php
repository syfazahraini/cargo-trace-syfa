<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Support\Label;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const ROLES = ['admin', 'operator', 'customer'];

    public function __construct(private readonly AuditService $audit) {}

    /** /login?role=admin|operator|customer shows the login page for that role. */
    public function showLogin(Request $request): View
    {
        $role = $request->query('role');

        return view('auth.login', ['role' => in_array($role, self::ROLES, true) ? $role : null]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'role' => ['nullable', Rule::in(self::ROLES)],
        ]);

        $role = $credentials['role'] ?? null;
        unset($credentials['role']);

        // Correct password but account not approved/active yet (e.g. a new operator)
        $existing = User::where('email', $credentials['email'])->first();
        if ($existing && ! $existing->is_active && Hash::check($credentials['password'], $existing->password)) {
            return back()->withErrors(['email' => __('Your account is not active yet. An administrator must approve it first.')])->onlyInput('email');
        }

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('These credentials do not match our records.')])->onlyInput('email');
        }

        // The person chose a login type (Admin / Operator / Customer): it must match the account's role.
        if ($role !== null && $request->user()->role->value !== $role) {
            Auth::logout();

            return back()->withErrors([
                'email' => __('This account is not registered as :role. Choose the correct login type.', ['role' => Label::of($role)]),
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $this->audit->log($request->user(), 'user.login', $request->user());

        return redirect()->intended(route('dashboard'));
    }

    /** /register?role=customer|operator */
    public function showRegister(Request $request): View
    {
        return view('auth.register', ['role' => $request->query('role') === 'operator' ? 'operator' : 'customer']);
    }

    /**
     * Public registration: a CUSTOMER is active immediately; an OPERATOR is created inactive and must be approved
     * by an administrator (Users page). Administrators can never self-register.
     */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'company' => ['nullable', 'string', 'max:255'],
            'region' => [Rule::requiredIf(fn () => $request->input('role') === 'operator'), 'nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['nullable', Rule::in(['customer', 'operator'])],
        ]);

        $role = $data['role'] ?? 'customer';
        unset($data['role']);

        $user = new User($data);
        $user->role = UserRole::from($role);
        $user->is_active = $role === 'customer';
        $user->save();

        $this->audit->log($user, 'user.registered', $user);

        if (! $user->is_active) {
            return redirect()->route('login', ['role' => 'operator'])
                ->with('status', __('Registration received. An administrator must approve your operator account before you can log in.'));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
