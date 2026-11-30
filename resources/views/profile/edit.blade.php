@extends('layouts.app')
@section('title', __('Profile'))

@section('content')
@php
    $input = 'mt-1 min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm';
    $card = 'rounded-2xl border border-line bg-white p-5';
@endphp
<h1 class="mb-4 font-display text-3xl font-bold">{{ __('My profile') }}</h1>

<div class="grid gap-4 lg:grid-cols-2">
    <form method="POST" action="{{ route('profile.update') }}" class="{{ $card }} space-y-3">
        @csrf @method('PUT')
        <h2 class="font-display text-lg font-bold">{{ __('Account details') }}</h2>
        <p class="text-xs text-muted">{{ __('Role') }}: <strong>{{ App\Support\Label::of($user->role) }}</strong> ({{ __('only an administrator can change it') }})</p>
        <label class="block text-sm font-medium">{{ __('Name') }}<input name="name" required value="{{ old('name', $user->name) }}" class="{{ $input }}"></label>
        <label class="block text-sm font-medium">{{ __('Email') }}<input type="email" name="email" required value="{{ old('email', $user->email) }}" class="{{ $input }}"></label>
        <label class="block text-sm font-medium">{{ __('Company') }}<input name="company" value="{{ old('company', $user->company) }}" class="{{ $input }}"></label>
        <label class="block text-sm font-medium">{{ __('Region / city') }}<input name="region" value="{{ old('region', $user->region) }}" class="{{ $input }}"></label>
        <button class="min-h-[44px] rounded-xl bg-ink px-6 text-sm font-semibold text-white">{{ __('Save profile') }}</button>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="{{ $card }} space-y-3">
        @csrf @method('PUT')
        <h2 class="font-display text-lg font-bold">{{ __('Change password') }}</h2>
        <label class="block text-sm font-medium">{{ __('Current password') }}<input type="password" name="current_password" required autocomplete="current-password" class="{{ $input }}"></label>
        <label class="block text-sm font-medium">{{ __('New password') }}<input type="password" name="password" required minlength="8" autocomplete="new-password" class="{{ $input }}"></label>
        <label class="block text-sm font-medium">{{ __('Confirm new password') }}<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $input }}"></label>
        <p class="text-xs text-muted">{{ __('Changing the password also revokes your API tokens.') }}</p>
        <button class="min-h-[44px] rounded-xl bg-ink px-6 text-sm font-semibold text-white">{{ __('Change password') }}</button>
    </form>
</div>

<section class="{{ $card }} mt-4">
    <h2 class="font-display text-lg font-bold">{{ __('API tokens') }}</h2>
    <p class="mb-3 text-sm text-muted">{{ __('Use a token as "Authorization: Bearer <token>" to try the REST API (Postman, curl).') }}</p>

    @if (session('new_token'))
        <div class="mb-3 rounded-xl border border-green-300 bg-green-50 p-3 text-sm" role="status">
            <strong>{{ __('Your new token (shown only once):') }}</strong>
            <code class="mt-1 block break-all rounded bg-white p-2 text-xs">{{ session('new_token') }}</code>
        </div>
    @endif

    <form method="POST" action="{{ route('profile.tokens.store') }}" class="mb-4 flex flex-wrap gap-2">
        @csrf
        <input name="name" required maxlength="60" placeholder="{{ __('Token name (e.g. Postman)') }}" aria-label="{{ __('Token name') }}" class="min-h-[44px] flex-1 rounded-xl border border-line bg-white px-3 text-sm">
        <button class="min-h-[44px] rounded-xl bg-ink px-5 text-sm font-semibold text-white">{{ __('Create token') }}</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[520px] text-left text-sm">
            <thead class="text-xs uppercase tracking-wider text-muted">
                <tr><th class="py-2">{{ __('Name') }}</th><th>{{ __('Created') }}</th><th>{{ __('Last used') }}</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($tokens as $t)
                <tr class="border-t border-[#ECE8DC]">
                    <td class="py-2 font-medium">{{ $t->name }}</td>
                    <td>{{ $t->created_at->translatedFormat('d M Y H:i') }}</td>
                    <td>{{ $t->last_used_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
                    <td class="text-right">
                        <form method="POST" action="{{ route('profile.tokens.destroy', $t->id) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Revoke this token?')) }})">
                            @csrf @method('DELETE')
                            <button class="min-h-[44px] rounded-lg border border-red-300 px-3 text-xs font-medium text-red-700">{{ __('Revoke') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-4 text-center text-muted">{{ __('No API tokens yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
