<!DOCTYPE html>
@php
    $locale = app()->getLocale();
    $features = [
        ['📍', 'Track shipments', 'See the status, timeline and position of every shipment on a map.'],
        ['⏱️', 'Know the ETA', 'The system compares the estimated arrival with the promised time and marks late shipments as LOW, MEDIUM or HIGH.'],
        ['⚠️', 'Handle problems', 'Report customs holds, bad weather, port congestion, damage or wrong routes and follow them until they are resolved.'],
        ['🔔', 'Get notified', 'Receive a notification when a status changes, a shipment is late or an exception appears.'],
        ['📊', 'See the big picture', 'A dashboard with totals, on-time rate, charts and a world map of active shipments.'],
        ['🛡️', 'Stay in control', 'User roles, an audit log and delay rules that the administrator can configure.'],
    ];
    $roles = [
        ['admin', 'Manages the whole system: users and roles, carriers, locations, delay rules and the audit log, plus everything an operator can do.', 'Administrator accounts are created by another administrator.', 'from-[#0B3B30] to-[#2E9A68] text-white'],
        ['operator', 'Runs the daily operations: creates and updates shipments, adds tracking events, changes statuses and handles exceptions.', 'Operator accounts must be approved by an administrator.', 'from-[#7FD68F] to-[#C5EE6E] text-[#0B3B30]'],
        ['customer', 'Follows their own shipments: status, ETA, timeline, map, notifications and reported exceptions. Cannot change any data.', 'Customer accounts are active immediately after registering.', 'from-[#F6E85A] to-[#FFFBD2] text-[#0B3B30]'],
    ];
@endphp
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ in_array($locale, config('cargotrace.rtl_locales'), true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CargoTrace · {{ __('See every shipment,') }} {{ __('sea, air and land.') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: {
            colors: { ink: '#0F3D3E', ink2: '#17504F', citron: '#D9F24A', paper: '#F3F0E8', line: '#E2DDCF', muted: '#5B6E6B' },
            fontFamily: { display: ['"Bricolage Grotesque"', 'sans-serif'], sans: ['Inter', 'sans-serif'] },
        } } };
    </script>
    @include('partials.theme')
    <style>
        summary::-webkit-details-marker { display: none; }
        .leaflet-container { background: #CFE9F2; font-family: inherit; z-index: 0; }
        .leaflet-container img.leaflet-tile { max-width: none !important; max-height: none !important; }
        .tiles-emerald { filter: sepia(.8) hue-rotate(52deg) saturate(2.4) brightness(1.02); }
    </style>
</head>
<body class="bg-paper font-sans text-[#12302F] antialiased">

<header class="sticky top-0 z-40 border-b border-[#CFE8B9] bg-[#FFFBD2]/80 backdrop-blur">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-citron">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0F3D3E" stroke-width="2.2" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4zM3 7v10l9 4 9-4V7"/></svg>
            </span>
            <span class="font-display text-2xl font-bold text-[#0B3B30]">CargoTrace</span>
        </a>

        <nav class="ms-auto flex flex-wrap items-center gap-2" aria-label="{{ __('Main') }}">
            <label class="flex items-center gap-2 text-sm font-medium text-[#0B3B30]">
                <span class="hidden sm:inline">{{ __('Choose language') }}:</span>
                <select aria-label="{{ __('Choose language') }}" onchange="if (this.value) { window.location.href = this.value; }"
                        class="min-h-[44px] rounded-xl border border-[#CFE8B9] bg-white px-3 text-sm font-semibold text-[#0B3B30]">
                    @foreach (config('cargotrace.locale_names') as $code => $name)
                        <option value="{{ route('locale', $code) }}" @selected($locale === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>

            <details class="relative" data-menu>
                <summary class="flex min-h-[44px] cursor-pointer list-none items-center gap-1 rounded-xl bg-ink px-5 text-sm font-semibold text-white">{{ __('Log in') }} <span aria-hidden="true">▾</span></summary>
                <div class="absolute end-0 z-50 mt-2 w-64 rounded-2xl border border-[#CFE8B9] bg-white p-2 shadow-xl">
                    @foreach (['admin', 'operator', 'customer'] as $r)
                        <a href="{{ route('login', ['role' => $r]) }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm font-medium hover:bg-[#F2FBE2]">{{ __('Log in as :role', ['role' => \App\Support\Label::of($r)]) }}</a>
                    @endforeach
                </div>
            </details>

            <details class="relative" data-menu>
                <summary class="flex min-h-[44px] cursor-pointer list-none items-center gap-1 rounded-xl bg-citron px-5 text-sm font-semibold text-ink">{{ __('Register') }} <span aria-hidden="true">▾</span></summary>
                <div class="absolute end-0 z-50 mt-2 w-72 rounded-2xl border border-[#CFE8B9] bg-white p-2 shadow-xl">
                    @foreach (['customer', 'operator'] as $r)
                        <a href="{{ route('register', ['role' => $r]) }}" class="flex min-h-[44px] items-center rounded-xl px-3 text-sm font-medium hover:bg-[#F2FBE2]">{{ __('Register as :role', ['role' => \App\Support\Label::of($r)]) }}</a>
                    @endforeach
                    <p class="px-3 py-2 text-xs text-muted">{{ __('Administrator accounts are created by another administrator.') }}</p>
                </div>
            </details>
        </nav>
    </div>
</header>

<main>
    {{-- Hero: promise + live demo map --}}
    <section class="mx-auto grid max-w-7xl items-center gap-8 px-4 py-10 sm:px-6 lg:grid-cols-2 lg:py-16">
        <div>
            <h1 class="font-display text-4xl font-bold leading-tight sm:text-5xl">{{ __('See every shipment,') }}<br>{{ __('sea, air and land.') }}</h1>
            <p class="mt-4 max-w-xl text-lg text-[#2C4B47]">{{ __('Global shipment visibility, ETA tracking and exception management in one dashboard.') }}</p>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="flex min-h-[48px] items-center rounded-xl bg-ink px-6 font-semibold text-white">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" class="flex min-h-[48px] items-center rounded-xl bg-citron px-6 font-semibold text-ink">{{ __('Register') }}</a>
            </div>
        </div>

        <div class="overflow-hidden rounded-3xl border border-[#CFE8B9] bg-white shadow-2xl">
            <div id="hero-map" class="h-[380px] w-full sm:h-[440px]" role="img" aria-label="{{ __('Sample shipment routes (demo)') }}"></div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 bg-white px-4 py-3 text-xs text-[#2C4B47]">
                <strong>{{ __('Sample shipment routes (demo)') }}</strong>
                <span><span class="font-bold text-[#0B5560]">━━</span> {{ __('Sea') }}</span>
                <span><span class="font-bold text-[#6D3FC0]">╌╌</span> {{ __('Air') }}</span>
                <span><span class="font-bold text-[#9A4F12]">┄┄</span> {{ __('Land') }}</span>
            </div>
        </div>
    </section>

    {{-- What is it for --}}
    <section class="mx-auto max-w-7xl px-4 pb-6 sm:px-6">
        <div class="rounded-3xl bg-gradient-to-r from-[#0B3B30] via-[#0F5A43] to-[#2E9A68] p-8 text-white shadow-xl sm:p-10">
            <h2 class="font-display text-3xl font-bold text-[#F6E85A]">{{ __('What is CargoTrace?') }}</h2>
            <p class="mt-3 max-w-4xl text-lg leading-relaxed text-[#E6F7EC]">{{ __('CargoTrace is a web application for tracking cargo shipments by sea, air and land. It shows where every shipment is, when it will arrive (ETA), whether it is late, and which problems (exceptions) happened on the way.') }}</p>
        </div>
    </section>

    {{-- Functions --}}
    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
        <h2 class="mb-6 font-display text-3xl font-bold text-[#0B3B30]">{{ __('What can you do with it?') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($features as [$icon, $title, $text])
                <article class="rounded-2xl border border-[#CFE8B9] bg-white p-5">
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-gradient-to-br from-[#F6E85A] via-[#C5EE6E] to-[#7FD68F] text-2xl" aria-hidden="true">{{ $icon }}</div>
                    <h3 class="font-display text-lg font-bold text-[#0B3B30]">{{ __($title) }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-[#2C4B47]">{{ __($text) }}</p>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Roles --}}
    <section class="mx-auto max-w-7xl px-4 pb-14 sm:px-6">
        <h2 class="mb-6 font-display text-3xl font-bold text-[#0B3B30]">{{ __('Who uses it, and what can each role do?') }}</h2>
        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($roles as [$role, $description, $note, $palette])
                <article class="flex flex-col rounded-3xl bg-gradient-to-br {{ $palette }} p-6 shadow-lg">
                    <h3 class="font-display text-2xl font-bold">{{ \App\Support\Label::of($role) }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-relaxed opacity-95">{{ __($description) }}</p>
                    <p class="mt-3 text-xs opacity-80">{{ __($note) }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('login', ['role' => $role]) }}" class="flex min-h-[44px] items-center rounded-xl bg-white px-4 text-sm font-semibold text-[#0B3B30] shadow">{{ __('Log in as :role', ['role' => \App\Support\Label::of($role)]) }}</a>
                        @if ($role !== 'admin')
                            <a href="{{ route('register', ['role' => $role]) }}" class="flex min-h-[44px] items-center rounded-xl border border-current px-4 text-sm font-semibold">{{ __('Register as :role', ['role' => \App\Support\Label::of($role)]) }}</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</main>

<footer class="border-t border-[#CFE8B9] py-6 text-center text-sm text-[#2C4B47]">© CargoTrace</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    // Close the Log in / Register menus when clicking elsewhere
    document.addEventListener('click', function (e) {
        document.querySelectorAll('details[data-menu]').forEach(function (d) { if (!d.contains(e.target)) { d.removeAttribute('open'); } });
    });

    if (typeof L === 'undefined') { return; }

    function arc(a, b, steps) {
        const dLat = b[0] - a[0], dLng = b[1] - a[1], len = Math.sqrt(dLat * dLat + dLng * dLng);
        let pLat = -dLng / len, pLng = dLat / len;
        if (pLat < 0) { pLat = -pLat; pLng = -pLng; }
        const c = [(a[0] + b[0]) / 2 + pLat * len * 0.18, (a[1] + b[1]) / 2 + pLng * len * 0.18], pts = [];
        for (let i = 0; i <= steps; i++) { const t = i / steps, u = 1 - t; pts.push([u * u * a[0] + 2 * u * t * c[0] + t * t * b[0], u * u * a[1] + 2 * u * t * c[1] + t * t * b[1]]); }
        return pts;
    }

    const map = L.map('hero-map', { center: [20, 40], zoom: 2, minZoom: 2, zoomControl: false, scrollWheelZoom: false, worldCopyJump: true });
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}', {
        maxNativeZoom: 16, maxZoom: 18, className: 'tiles-emerald',
        attribution: 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ, TomTom, Intermap, USGS, NPS and the GIS User Community',
    }).addTo(map);

    const routes = [
        { from: [51.95, 4.14],   to: [-6.10, 106.88], color: '#0B5560', dash: null },   // Rotterdam - Jakarta (sea)
        { from: [31.23, 121.47], to: [51.95, 4.14],   color: '#0B5560', dash: null },   // Shanghai - Rotterdam (sea)
        { from: [1.36, 103.99],  to: [40.64, -73.78], color: '#6D3FC0', dash: '8 6' },  // Singapore - New York (air)
        { from: [-33.94, 151.18], to: [25.25, 55.36], color: '#6D3FC0', dash: '8 6' },  // Sydney - Dubai (air)
        { from: [34.05, -118.24], to: [32.78, -96.80], color: '#9A4F12', dash: '2 6' }, // Los Angeles - Dallas (land)
    ];
    routes.forEach(function (r) {
        r.pts = arc(r.from, r.to, 60);
        r.i = Math.floor(Math.random() * r.pts.length);
        L.polyline(r.pts, { color: r.color, weight: 3, opacity: 0.9, dashArray: r.dash }).addTo(map);
        [r.from, r.to].forEach(function (p) { L.circleMarker(p, { radius: 5, color: '#0B3B30', weight: 2, fillColor: '#fff', fillOpacity: 1 }).addTo(map); });
        r.dot = L.circleMarker(r.pts[r.i], { radius: 7, color: '#fff', weight: 2, fillColor: '#F2A93B', fillOpacity: 1 }).addTo(map);
    });
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        setInterval(function () { routes.forEach(function (r) { r.i = (r.i + 1) % r.pts.length; r.dot.setLatLng(r.pts[r.i]); }); }, 110);
    }
})();
</script>
</body>
</html>
