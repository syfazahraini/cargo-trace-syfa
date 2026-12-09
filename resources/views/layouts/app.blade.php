<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), config('cargotrace.rtl_locales'), true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: {
                colors: { ink: '#0F3D3E', ink2: '#17504F', citron: '#D9F24A', paper: '#F3F0E8', line: '#E2DDCF', muted: '#5B6E6B' },
                fontFamily: { display: ['"Bricolage Grotesque"', 'sans-serif'], sans: ['Inter', 'sans-serif'] },
            } },
        };
    </script>
    @include('partials.theme')
    @stack('head')
</head>
<body class="bg-paper font-sans text-[#12302F] antialiased">
@php
    $user = auth()->user();
    $unread = $user->userNotifications()->whereNull('read_at')->count();
    $navItems = [
        ['dashboard', __('Dashboard'), 'dashboard', true],
        ['shipments.index', __('Shipments'), 'shipments*', true],
        ['exceptions.index', __('Exceptions'), 'exceptions*', true],
        ['carriers.index', __('Carriers'), 'carriers*', $user->isStaff()],
        ['locations.index', __('Locations'), 'locations*', $user->isStaff()],
        ['notifications.index', __('Notifications'), 'notifications*', true],
        ['admin.audit', __('Audit Log'), 'admin/audit-logs*', $user->isAdmin()],
        ['admin.users', __('Users'), 'admin/users*', $user->isAdmin()],
        ['admin.settings', __('Delay rule'), 'admin/settings*', $user->isAdmin()],
        ['profile.edit', __('Profile'), 'profile*', true],
    ];
@endphp
<div class="flex min-h-screen flex-col lg:flex-row">
    <aside class="bg-ink lg:w-60 lg:shrink-0 lg:min-h-screen px-3 py-4 lg:py-6">
        <div class="flex items-center gap-3 px-2 pb-4 lg:pb-6">
            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-citron">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0F3D3E" stroke-width="2.2" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4zM3 7v10l9 4 9-4V7"/></svg>
            </div>
            <span class="font-display text-xl font-bold text-white">{{ __('CargoTrace') }}</span>
        </div>
        <nav class="flex gap-1 overflow-x-auto lg:flex-col" aria-label="{{ __('Main') }}">
            @foreach ($navItems as [$route, $label, $pattern, $show])
                @if ($show)
                    @php $active = request()->is(...explode(',', $pattern)); @endphp
                    <a href="{{ route($route) }}"
                       class="flex min-h-[44px] items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm font-medium {{ $active ? 'bg-citron text-ink' : 'text-[#A9C7C2] hover:bg-ink2 hover:text-white' }}">
                        {{ $label }}
                        @if ($route === 'notifications.index' && $unread > 0)
                            <span class="ml-auto rounded-full bg-[#E4572E] px-2 py-0.5 text-xs text-white">{{ $unread }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="mt-6 hidden rounded-xl bg-ink2 p-3 text-xs text-[#A9C7C2] lg:block">
            {{ __('Signed in as') }}<br><strong class="text-sm text-white">{{ $user->name }}</strong><br>
            <span class="uppercase tracking-wide">{{ App\Support\Label::of($user->role) }}</span>
            <div class="mt-3">@include('partials.lang-switch', ['tone' => 'dark'])</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="min-h-[44px] w-full rounded-lg border border-[#2F6B69] text-sm font-medium text-white hover:bg-ink">{{ __('Log out') }}</button>
            </form>
        </div>
        <div class="mt-3 lg:hidden">@include('partials.lang-switch', ['tone' => 'dark'])</div>
        <form method="POST" action="{{ route('logout') }}" class="mt-3 lg:hidden">
            @csrf
            <button class="min-h-[44px] w-full rounded-lg border border-[#2F6B69] text-sm font-medium text-white">{{ __('Log out') }} ({{ $user->name }})</button>
        </form>
    </aside>

    <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
        @if (! request()->routeIs('dashboard'))
            <a href="{{ route('dashboard') }}" class="mb-4 inline-flex min-h-[44px] items-center rounded-xl border border-line bg-white px-4 text-sm font-semibold">← {{ __('Dashboard') }}</a>
        @endif
        @if (session('status'))
            <div class="mb-4 rounded-xl border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                <strong>{{ __('Please fix the following:') }}</strong>
                <ul class="ml-5 mt-1 list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@php
    $jsKeys = [
        'Colorful street map', 'Emerald theme map', 'Light map', 'Dark map', 'Standard map (OpenStreetMap)', 'Terrain', 'Satellite',
        'Two fingers: move the map · Pinch or Ctrl + scroll: zoom',
        'Last known position', 'Updated', 'Delay', 'Origin', 'Destination', 'Current position', 'Tracking point',
        'Could not load dashboard data (:error). Reload the page to try again.', 'Could not load map data (:error).',
        'Loading...', 'Weather unavailable.', 'No weather data.', 'Could not reach the server.', 'Near', 'Rain', 'Wind',
        'Enter a name (and country) first.', 'Searching...', 'Geocoding failed.', 'No results found.', 'Pick a result:',
        'Coordinates filled in. Check them, then press "Add location".',
    ];
    $i18n = [
        'locale' => app()->getLocale(),
        'status' => collect(App\Enums\ShipmentStatus::cases())->mapWithKeys(fn ($c) => [$c->value => App\Support\Label::of($c)])->all(),
        'mode' => collect(App\Enums\TransportMode::cases())->mapWithKeys(fn ($c) => [$c->value => App\Support\Label::of($c)])->all(),
        'severity' => collect(App\Enums\Severity::cases())->mapWithKeys(fn ($c) => [$c->value => App\Support\Label::of($c)])->all(),
        't' => collect($jsKeys)->mapWithKeys(fn ($k) => [$k => __($k)])->all(),
    ];
@endphp
<script>
    window.I18N = @json($i18n);
    window.t = function (key, replace) {
        let s = window.I18N.t[key] !== undefined ? window.I18N.t[key] : key;
        Object.keys(replace || {}).forEach(function (k) { s = s.split(':' + k).join(replace[k]); });
        return s;
    };
</script>
@include('partials.map-scripts')
@stack('scripts')
</body>
</html>
