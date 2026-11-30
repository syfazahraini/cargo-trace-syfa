@extends('layouts.app')
@section('title', __('Users'))

@section('content')
@php $input = 'mt-1 min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm'; @endphp
<h1 class="mb-4 font-display text-3xl font-bold">{{ __('Users') }}</h1>

<form method="POST" action="{{ route('admin.users.store') }}" class="mb-4 grid gap-3 rounded-2xl border border-line bg-white p-4 sm:grid-cols-2 lg:grid-cols-6">
    @csrf
    <label class="text-sm font-medium">{{ __('Name') }}<input name="name" required value="{{ old('name') }}" class="{{ $input }}"></label>
    <label class="text-sm font-medium">{{ __('Email') }}<input type="email" name="email" required value="{{ old('email') }}" class="{{ $input }}"></label>
    <label class="text-sm font-medium">{{ __('Company') }}<input name="company" value="{{ old('company') }}" class="{{ $input }}"></label>
    <label class="text-sm font-medium">{{ __('Region / city') }}<input name="region" value="{{ old('region') }}" class="{{ $input }}"></label>
    <label class="text-sm font-medium">{{ __('Role') }}
        <select name="role" class="{{ $input }}">@foreach (App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}">{{ App\Support\Label::of($r->value) }}</option>@endforeach</select>
    </label>
    <label class="text-sm font-medium">{{ __('Password') }}<input type="password" name="password" required minlength="8" class="{{ $input }}"></label>
    <div class="flex items-end"><button class="min-h-[44px] w-full rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Create user') }}</button></div>
</form>

<div class="overflow-x-auto rounded-2xl border border-line bg-white">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-[#FAF8F2] text-xs uppercase tracking-wider text-muted">
            <tr><th class="p-3">{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Company') }}</th><th>{{ __('Role / status') }}</th></tr>
        </thead>
        <tbody>
        @foreach ($users as $u)
            <tr class="border-t border-[#ECE8DC]">
                <td class="p-3 font-semibold">{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->company ?? '-' }}@if ($u->region)<span class="block text-xs text-muted">{{ $u->region }}</span>@endif</td>
                <td>
                    @if ($u->id === auth()->id())
                        <span class="text-muted">{{ App\Support\Label::of($u->role->value) }} ({{ __('you') }})</span>
                    @else
                        <form method="POST" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap items-center gap-2 py-2">
                            @csrf @method('PATCH')
                            <select name="role" class="min-h-[44px] rounded-lg border border-line px-2 text-sm" aria-label="{{ __('Role') }}">
                                @foreach (App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ App\Support\Label::of($r->value) }}</option>@endforeach
                            </select>
                            <label class="flex items-center gap-1 text-sm"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> {{ __('Active') }}</label>
                            <button class="min-h-[44px] rounded-lg border border-line px-3 text-xs font-medium">{{ __('Save') }}</button>
                        </form>
                    @endif
                    <details class="pb-2">
                        <summary class="flex min-h-[44px] cursor-pointer items-center text-xs font-medium underline">{{ __('Edit details / reset password') }}</summary>
                        <form method="POST" action="{{ route('admin.users.details', $u) }}" class="mt-2 grid gap-2 sm:grid-cols-3">
                            @csrf @method('PUT')
                            <input name="name" required value="{{ $u->name }}" aria-label="{{ __('Name') }}" class="min-h-[44px] rounded-lg border border-line px-2 text-sm">
                            <input type="email" name="email" required value="{{ $u->email }}" aria-label="{{ __('Email') }}" class="min-h-[44px] rounded-lg border border-line px-2 text-sm">
                            <input name="company" value="{{ $u->company }}" placeholder="{{ __('Company') }}" aria-label="{{ __('Company') }}" class="min-h-[44px] rounded-lg border border-line px-2 text-sm">
                            <input name="region" value="{{ $u->region }}" placeholder="{{ __('Region / city') }}" aria-label="{{ __('Region / city') }}" class="min-h-[44px] rounded-lg border border-line px-2 text-sm">
                            <button class="min-h-[44px] rounded-lg border border-line px-3 text-xs font-medium sm:col-span-3">{{ __('Save details') }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.users.password', $u) }}" class="mt-2 flex flex-wrap gap-2">
                            @csrf @method('PUT')
                            <input type="password" name="password" required minlength="8" placeholder="{{ __('New password') }}" aria-label="{{ __('New password') }}" class="min-h-[44px] flex-1 rounded-lg border border-line px-2 text-sm">
                            <button class="min-h-[44px] rounded-lg border border-red-300 px-3 text-xs font-medium text-red-700">{{ __('Reset password') }}</button>
                        </form>
                    </details>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
