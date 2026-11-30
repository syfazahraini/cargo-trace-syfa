<!DOCTYPE html>
@php
    $locale = app()->getLocale();
    $roleNames = ['admin', 'operator', 'customer'];
    $demo = config('cargotrace.demo_accounts');
@endphp
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ in_array($locale, config('cargotrace.rtl_locales'), true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Log in · CargoTrace') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.theme')
</head>
<body class="min-h-screen bg-[#F3F0E8] text-[#12302F]" style="font-family: Inter, sans-serif">
<div class="fixed end-4 top-4 z-10">@include('partials.lang-switch', ['tone' => 'light'])</div>
<div class="grid min-h-screen lg:grid-cols-2">
    <section class="hidden flex-col justify-between bg-[#0F3D3E] p-12 text-white lg:flex">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#D9F24A]">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0F3D3E" stroke-width="2.2" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4zM3 7v10l9 4 9-4V7"/></svg>
            </div>
            <span class="text-2xl font-bold" style="font-family: 'Bricolage Grotesque', sans-serif">{{ __('CargoTrace') }}</span>
        </a>
        <div>
            <h1 class="text-5xl font-bold leading-tight" style="font-family: 'Bricolage Grotesque', sans-serif">{{ __('See every shipment,') }}<br>{{ __('sea, air and land.') }}</h1>
            <p class="mt-4 max-w-md text-[#DDF3E6]">{{ __('Global shipment visibility, ETA tracking and exception management in one dashboard.') }}</p>
            @if ($role)
                <p class="mt-6 max-w-md rounded-2xl bg-white/10 p-4 text-sm leading-relaxed text-[#EAF8F0]">
                    <strong class="block text-base text-[#F6E85A]">{{ App\Support\Label::of($role) }}</strong>
                    {{ __([
                        'admin' => 'Manages the whole system: users and roles, carriers, locations, delay rules and the audit log, plus everything an operator can do.',
                        'operator' => 'Runs the daily operations: creates and updates shipments, adds tracking events, changes statuses and handles exceptions.',
                        'customer' => 'Follows their own shipments: status, ETA, timeline, map, notifications and reported exceptions. Cannot change any data.',
                    ][$role]) }}
                </p>
            @endif
        </div>
        <div></div>
    </section>
    <section class="flex items-center justify-center p-6">
        <form method="POST" action="{{ url('/login') }}" class="w-full max-w-sm space-y-4">
            @csrf
            <input type="hidden" name="role" value="{{ $role }}">
            <a href="{{ route('home') }}" class="text-sm font-medium text-[#0F5A43] underline">← {{ __('Back to home') }}</a>

            <div>
                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-[#5B6E6B]">{{ __('Log in as:') }}</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($roleNames as $r)
                        <a href="{{ route('login', ['role' => $r]) }}" @if ($role === $r) aria-current="true" @endif
                           class="flex min-h-[44px] items-center justify-center rounded-xl px-2 text-center text-sm font-semibold {{ $role === $r ? 'bg-[#0F3D3E] text-white' : 'border border-[#CFE8B9] bg-white text-[#0B3B30] hover:bg-[#F2FBE2]' }}">{{ App\Support\Label::of($r) }}</a>
                    @endforeach
                </div>
            </div>

            <h2 class="text-3xl font-bold" style="font-family: 'Bricolage Grotesque', sans-serif">{{ $role ? __('Log in as :role', ['role' => App\Support\Label::of($role)]) : __('Log in') }}</h2>

            @if (session('status'))
                <div class="rounded-xl border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $errors->first() }}</div>
            @endif

            <label class="block text-sm font-medium">{{ __('Email') }}
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 min-h-[44px] w-full rounded-xl border border-[#E2DDCF] bg-white px-3">
            </label>
            <label class="block text-sm font-medium">{{ __('Password') }}
                <input id="password" type="password" name="password" required class="mt-1 min-h-[44px] w-full rounded-xl border border-[#E2DDCF] bg-white px-3">
            </label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> {{ __('Remember me') }}</label>
            <button class="min-h-[44px] w-full rounded-xl bg-[#0F3D3E] font-semibold text-white">{{ __('Log in') }}</button>

            @if (config('cargotrace.show_demo_accounts') && $role && isset($demo[$role]))
                <div class="rounded-2xl border border-[#CFE8B9] bg-white/70 p-3 text-xs text-[#2C4B47]">
                    <strong class="block text-sm text-[#0B3B30]">{{ __('Demo account') }}</strong>
                    {{ __('Email') }}: <code>{{ $demo[$role]['email'] }}</code><br>
                    {{ __('Password') }}: <code>{{ $demo[$role]['password'] }}</code>
                    <button type="button" class="mt-2 flex min-h-[44px] w-full items-center justify-center rounded-xl border border-[#2E9A68] font-semibold text-[#0F5A43]"
                            onclick="document.getElementById('email').value = {{ \Illuminate\Support\Js::from($demo[$role]['email']) }}; document.getElementById('password').value = {{ \Illuminate\Support\Js::from($demo[$role]['password']) }};">{{ __('Use this account') }}</button>
                </div>
            @endif

            <p class="text-sm text-[#5B6E6B]">{{ __('New customer?') }} <a class="font-semibold text-[#0F3D3E] underline" href="{{ route('register', ['role' => $role === 'operator' ? 'operator' : 'customer']) }}">{{ __('Create an account') }}</a></p>
        </form>
    </section>
</div>
</body>
</html>
