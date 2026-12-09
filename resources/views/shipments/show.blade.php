@extends('layouts.app')
@section('title', $shipment->shipment_number)

@section('content')
@php
    $input = 'mt-1 min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm';
    $card = 'rounded-2xl border border-line bg-white p-5';
    $next = $shipment->status->allowedTransitions();
@endphp

<header class="mb-4 flex flex-wrap items-center gap-3">
    <div class="flex-1">
        <a href="{{ route('shipments.index') }}" class="text-sm text-muted underline">{{ __('← All shipments') }}</a>
        <h1 class="font-display text-3xl font-bold">{{ $shipment->shipment_number }}</h1>
        <div class="mt-1 flex flex-wrap items-center gap-2">
            <x-badge :value="$shipment->status->value" />
            <x-badge :value="$shipment->transport_mode->value" />
            @if ($shipment->is_delayed)<x-badge :value="$shipment->delay_severity->value" /> <span class="text-sm text-red-700">{{ __(':hours h late', ['hours' => $shipment->delay_hours]) }}</span>@else <x-badge value="ON_TIME" />@endif
        </div>
    </div>
    @can('update', $shipment)
        <a href="{{ route('shipments.edit', $shipment) }}" class="flex min-h-[44px] items-center rounded-xl border border-line bg-white px-4 text-sm font-semibold">{{ __('Edit') }}</a>
    @endcan
    @can('delete', $shipment)
        <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this shipment and its history?')) }})">
            @csrf @method('DELETE')
            <button class="min-h-[44px] rounded-xl bg-[#E4572E] px-4 text-sm font-semibold text-white">{{ __('Delete') }}</button>
        </form>
    @endcan
</header>

<div class="grid gap-4 xl:grid-cols-3">
    {{-- LEFT: map, timeline, exceptions --}}
    <div class="space-y-4 xl:col-span-2">
        <div class="overflow-hidden rounded-2xl border border-line bg-white">
            <div class="flex items-center justify-between p-3">
                <h2 class="font-display text-base font-bold">{{ __('Route & tracking map') }}</h2>
                <span class="text-xs text-muted">{{ __('Origin → tracking points → destination') }}</span>
            </div>
            <div id="map" class="h-[380px] w-full" role="region" aria-label="{{ __('Shipment route map') }}"></div>
        </div>

        <div class="{{ $card }}">
            <h2 class="mb-4 font-display text-lg font-bold">{{ __('Timeline') }}</h2>
            <ol class="relative space-y-5 border-l-2 border-line pl-6">
                @forelse ($shipment->trackingEvents as $e)
                    <li class="relative">
                        <span class="absolute -left-[33px] top-1 h-4 w-4 rounded-full border-2 border-white {{ $e->is_exception ? 'bg-[#E4572E]' : 'bg-[#1F9E9A]' }}"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <strong class="text-sm {{ $e->is_exception ? 'text-red-700' : '' }}">{{ App\Support\Label::of($e->event_type) }}</strong>
                            @if ($e->is_exception)<span class="rounded-full bg-red-100 px-2 text-xs font-semibold text-red-800">{{ __('EXCEPTION') }}</span>@endif
                            <span class="text-xs text-muted">{{ $e->occurred_at->translatedFormat('d M Y H:i') }}</span>
                        </div>
                        <p class="text-sm text-muted">
                            {{ $e->location_name ?? __('Location not specified') }}
                            @if ($e->latitude !== null) <span class="text-xs">({{ number_format($e->latitude, 3) }}, {{ number_format($e->longitude, 3) }})</span>@endif
                        </p>
                        @if ($e->description)<p class="text-sm">{{ $e->description }}</p>@endif
                    </li>
                @empty
                    <li class="text-sm text-muted">{{ __('No tracking events yet.') }}</li>
                @endforelse
            </ol>
        </div>

        <div class="{{ $card }}">
            <h2 class="mb-3 font-display text-lg font-bold">{{ __('Exceptions') }}</h2>
            @forelse ($shipment->exceptions as $x)
                <div class="mb-3 rounded-xl border border-line p-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <strong class="text-sm">{{ App\Support\Label::of($x->type->value) }}</strong>
                        <x-badge :value="$x->severity->value" /> <x-badge :value="$x->status->value" />
                        <span class="text-xs text-muted">{{ __('Detected') }} {{ $x->detected_at->translatedFormat('d M Y H:i') }}@if ($x->resolved_at) · {{ __('Resolved') }} {{ $x->resolved_at->translatedFormat('d M Y H:i') }}@endif</span>
                    </div>
                    @if ($x->description)<p class="mt-1 text-sm">{{ $x->description }}</p>@endif
                    @if ($x->resolution_note)<p class="mt-1 text-sm text-muted">{{ __('Resolution') }}: {{ $x->resolution_note }}</p>@endif
                    @can('manageExceptions', $shipment)
                        @if ($x->status->allowedTransitions())
                            <form method="POST" action="{{ route('exceptions.update', $x) }}" class="mt-2 flex flex-wrap gap-2">
                                @csrf @method('PATCH')
                                <select name="status" class="min-h-[44px] rounded-xl border border-line px-3 text-sm" aria-label="{{ __('New exception status') }}">
                                    @foreach ($x->status->allowedTransitions() as $t)<option value="{{ $t->value }}">{{ App\Support\Label::of($t->value) }}</option>@endforeach
                                </select>
                                <input name="resolution_note" placeholder="{{ __('Resolution note (optional)') }}" class="min-h-[44px] flex-1 rounded-xl border border-line px-3 text-sm">
                                <button class="min-h-[44px] rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Update') }}</button>
                            </form>
                        @endif
                    @endcan
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('No exceptions reported.') }}</p>
            @endforelse

            @can('manageExceptions', $shipment)
                <form method="POST" action="{{ route('exceptions.store', $shipment) }}" class="mt-4 grid gap-3 border-t border-line pt-4 sm:grid-cols-3">
                    @csrf
                    <h3 class="font-semibold sm:col-span-3">{{ __('Report an exception') }}</h3>
                    <label class="text-sm font-medium">{{ __('Type') }}
                        <select name="type" required class="{{ $input }}">
                            @foreach (App\Enums\ExceptionType::cases() as $t)<option value="{{ $t->value }}">{{ App\Support\Label::of($t->value) }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-sm font-medium">{{ __('Severity') }}
                        <select name="severity" required class="{{ $input }}">
                            @foreach (App\Enums\Severity::cases() as $sv)<option value="{{ $sv->value }}">{{ App\Support\Label::of($sv->value) }}</option>@endforeach
                        </select>
                    </label>
                    <label class="text-sm font-medium">{{ __('Description') }}
                        <input name="description" class="{{ $input }}">
                    </label>
                    <label class="text-sm font-medium sm:col-span-3">{{ __('New estimated arrival (optional)') }}
                        <input type="datetime-local" name="estimated_arrival_at" class="{{ $input }}">
                    </label>
                    <div class="sm:col-span-3"><button class="min-h-[44px] rounded-xl bg-[#E4572E] px-5 text-sm font-semibold text-white">{{ __('Report exception') }}</button></div>
                </form>
            @endcan
        </div>
    </div>

    {{-- RIGHT: details, ETA, weather, actions --}}
    <div class="space-y-4">
        <div class="{{ $card }}">
            <h2 class="mb-3 font-display text-lg font-bold">{{ __('Details') }}</h2>
            <dl class="grid grid-cols-[120px_1fr] gap-y-2 text-sm">
                <dt class="text-muted">{{ __('Customer') }}</dt><dd>{{ $shipment->customer->name }}</dd>
                <dt class="text-muted">{{ __('Carrier') }}</dt><dd>{{ $shipment->carrier->name }}</dd>
                <dt class="text-muted">{{ __('Route') }}</dt><dd>{{ $shipment->origin->name }} → {{ $shipment->destination->name }}</dd>
                <dt class="text-muted">{{ __('Cargo') }}</dt><dd>{{ __($shipment->cargo_type) }}</dd>
                <dt class="text-muted">{{ __('Weight / volume') }}</dt><dd>{{ number_format($shipment->weight_kg, 1) }} kg @if ($shipment->volume_cbm) · {{ $shipment->volume_cbm }} m³ @endif</dd>
                <dt class="text-muted">{{ __('Operator') }}</dt><dd>{{ $shipment->operator?->name ?? __('Unassigned') }}</dd>
                <dt class="text-muted">{{ __('Exp. departure') }}</dt><dd>{{ $shipment->expected_departure_at->translatedFormat('d M Y H:i') }}</dd>
                <dt class="text-muted">{{ __('Exp. arrival') }}</dt><dd>{{ $shipment->expected_arrival_at->translatedFormat('d M Y H:i') }}</dd>
                <dt class="text-muted">{{ __('Estimated ETA') }}</dt><dd>{{ $shipment->estimated_arrival_at?->translatedFormat('d M Y H:i') ?? '-' }}</dd>
                @if ($shipment->delivered_at)<dt class="text-muted">{{ __('Delivered at') }}</dt><dd>{{ $shipment->delivered_at->translatedFormat('d M Y H:i') }}</dd>@endif
            </dl>
            @if ($shipment->items->isNotEmpty())
                <h3 class="mb-1 mt-4 text-xs uppercase tracking-wider text-muted">{{ __('Items') }}</h3>
                <ul class="space-y-1 text-sm">
                    @foreach ($shipment->items as $item)<li>{{ $item->quantity }} × {{ $item->description }}</li>@endforeach
                </ul>
            @endif
            @if ($shipment->notes)<p class="mt-3 text-sm text-muted">{{ $shipment->notes }}</p>@endif
        </div>

        <div class="rounded-2xl p-5 {{ $delay['is_delayed'] ? 'bg-[#FBE9E4]' : 'bg-[#E8F3E4]' }}">
            <h2 class="mb-1 font-display text-lg font-bold">{{ __('ETA & delay') }}</h2>
            <p class="text-sm">{{ $delay['reason'] }}</p>
            @if (! $shipment->status->isTerminal() && $shipment->trackingEvents()->where('occurred_at', '>=', now()->subDay())->doesntExist())
                <p class="mt-2 text-sm font-semibold text-amber-800">{{ __('No progress update in the last 24 hours.') }}</p>
            @endif
            @if (! $shipment->status->isTerminal() && ($shipment->estimated_arrival_at ?? $shipment->expected_arrival_at)->isPast())
                <p class="mt-2 text-sm font-semibold text-red-800">{{ __('Past the estimated arrival and not delivered yet. Waiting for an operator update.') }}</p>
            @endif
            @if ($delay['threshold_breached'])<p class="mt-2 text-sm font-semibold text-red-800">{{ __('Group alert threshold reached.') }}</p>@endif
        </div>

        <div class="{{ $card }}">
            <h2 class="mb-1 font-display text-lg font-bold">{{ __('Weather at last known position') }}</h2>
            <p class="mb-2 text-xs text-muted">{{ __('External API (Open-Meteo). Informational only.') }}</p>
            <button type="button" id="weatherBtn" class="min-h-[44px] rounded-xl border border-line px-4 text-sm font-medium">{{ __('Check weather') }}</button>
            <div id="weatherOut" class="mt-2 text-sm" aria-live="polite"></div>
        </div>

        @can('update', $shipment)
            @if ($next)
                <form method="POST" action="{{ route('shipments.transition', $shipment) }}" class="{{ $card }}">
                    @csrf
                    <h2 class="mb-2 font-display text-lg font-bold">{{ __('Update status') }}</h2>
                    <p class="mb-2 text-xs text-muted">{{ __('Current:') }} {{ App\Support\Label::of($shipment->status) }}. {{ __('The lifecycle is enforced by the server.') }}</p>
                    <div class="flex gap-2">
                        <select name="status" class="min-h-[44px] flex-1 rounded-xl border border-line px-3 text-sm" aria-label="{{ __('Next status') }}">
                            @foreach ($next as $n)<option value="{{ $n->value }}">{{ App\Support\Label::of($n->value) }}</option>@endforeach
                        </select>
                        <button class="min-h-[44px] rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Apply') }}</button>
                    </div>
                </form>
            @endif
        @endcan

        @can('addTracking', $shipment)
            @unless ($shipment->status->isTerminal())
                <form method="POST" action="{{ route('tracking.store', $shipment) }}" class="{{ $card }} space-y-3">
                    @csrf
                    <h2 class="font-display text-lg font-bold">{{ __('Add tracking event') }}</h2>
                    <label class="block text-sm font-medium">{{ __('Event type') }}
                        <select name="event_type" required class="{{ $input }}">
                            @foreach (array_diff(App\Models\TrackingEvent::types(), array_merge($shipment->transport_mode->value === 'SEA' ? [] : ['DEPARTED_PORT', 'ARRIVED_PORT'], $shipment->transport_mode->value === 'AIR' ? [] : ['AT_AIRPORT'])) as $t)<option value="{{ $t }}" @selected(old('event_type') === $t)>{{ App\Support\Label::of($t) }}</option>@endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium">{{ __('Occurred at') }}
                        <input type="datetime-local" name="occurred_at" required value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" class="{{ $input }}">
                    </label>
                    <label class="block text-sm font-medium">{{ __('Known location (optional)') }}
                        <select name="location_id" class="{{ $input }}">
                            <option value="">{{ __('None') }}</option>
                            @foreach ($locations as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach
                        </select>
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="block text-sm font-medium">{{ __('Latitude') }}<input type="number" step="any" name="latitude" value="{{ old('latitude') }}" class="{{ $input }}"></label>
                        <label class="block text-sm font-medium">{{ __('Longitude') }}<input type="number" step="any" name="longitude" value="{{ old('longitude') }}" class="{{ $input }}"></label>
                    </div>
                    <label class="block text-sm font-medium">{{ __('Place name') }}<input name="location_name" value="{{ old('location_name') }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-medium">{{ __('Description') }}<input name="description" value="{{ old('description') }}" class="{{ $input }}"></label>
                    <label class="block text-sm font-medium">{{ __('New estimated arrival (optional)') }}
                        <input type="datetime-local" name="estimated_arrival_at" class="{{ $input }}">
                    </label>
                    <p class="text-xs text-muted">{{ __('Choosing a status event (e.g. BOOKED) also moves the shipment status, if the transition is allowed.') }} {{ __('Milestone events (e.g. Departed, Out for delivery, Held) always appear in the timeline, but only status events move the status badge.') }}</p>
                    <button class="min-h-[44px] w-full rounded-xl bg-ink text-sm font-semibold text-white">{{ __('Add event') }}</button>
                </form>
            @endunless
        @endcan
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const esc = function (s) { const d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };
    const COLORS = { SEA: '#0B5560', AIR: '#6D3FC0', LAND: '#9A4F12' };

    const map = createMap('map');

    fetch('{{ route('ajax.map', $shipment) }}', { headers: headers })
        .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
        .then(function (d) {
            const color = COLORS[d.shipment.mode] || '#0B5560';
            const pts = [];
            const o = [d.origin.lat, d.origin.lng];
            const dest = [d.destination.lat, d.destination.lng];

            L.circleMarker(o, { radius: 8, color: '#12302F', weight: 2, fillColor: '#fff', fillOpacity: 1 })
                .bindPopup('<strong>' + esc(t('Origin')) + '</strong><br>' + esc(d.origin.name)).addTo(map);
            L.circleMarker(dest, { radius: 8, color: '#12302F', weight: 2, fillColor: '#D9F24A', fillOpacity: 1 })
                .bindPopup('<strong>' + esc(t('Destination')) + '</strong><br>' + esc(d.destination.name)).addTo(map);
            pts.push(o);

            d.events.forEach(function (e) {
                const p = [e.lat, e.lng];
                pts.push(p);
                L.circleMarker(p, { radius: 6, color: '#fff', weight: 2, fillColor: e.is_exception ? '#E4572E' : '#1F9E9A', fillOpacity: 1 })
                    .bindPopup('<strong>' + esc(e.label || e.type) + '</strong><br>' + esc(e.at) + '<br>' + esc(e.location || '')).addTo(map);
            });

            L.polyline(pts, { color: color, weight: 4 }).addTo(map);
            L.polyline([pts[pts.length - 1], dest], { color: '#8FA39F', weight: 3, dashArray: '6 6' }).addTo(map);

            if (d.current.latitude !== null) {
                L.circleMarker([d.current.latitude, d.current.longitude], { radius: 10, color: '#fff', weight: 3, fillColor: '#0F3D3E', fillOpacity: 1 })
                    .bindPopup('<strong>' + esc(t('Current position')) + '</strong><br>' + esc(d.current.location_name || '')).addTo(map);
            }
            map.fitBounds(pts.concat([dest]), { padding: [30, 30], maxZoom: 6 });
        })
        .catch(function (err) {
            document.getElementById('map').insertAdjacentHTML('afterend',
                '<p class="p-3 text-sm text-red-700" role="alert">' + esc(t('Could not load map data (:error).', { error: err.message })) + '</p>');
        });

    document.getElementById('weatherBtn').addEventListener('click', function () {
        const out = document.getElementById('weatherOut');
        out.textContent = t('Loading...');
        fetch('{{ route('ajax.weather', $shipment) }}', { headers: headers })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                const j = res.j;
                if (!res.ok) { out.innerHTML = '<span class="text-red-700">' + esc(j.message || t('Weather unavailable.')) + '</span>'; return; }
                if (!j.data) { out.textContent = j.message || t('No weather data.'); return; }
                out.innerHTML = '<strong>' + esc(j.data.description) + '</strong>, ' + esc(j.data.temperature_c) + ' °C, '
                    + esc(t('Wind')) + ' ' + esc(j.data.wind_kmh) + ' km/h, ' + esc(t('Rain')) + ' ' + esc(j.data.precipitation_mm) + ' mm<br>'
                    + '<span class="text-xs text-muted">' + esc(t('Near')) + ' ' + esc(j.position.name || t('Last known position')) + '. ' + esc(j.data.disclaimer) + '</span>';
            })
            .catch(function () { out.innerHTML = '<span class="text-red-700">' + esc(t('Could not reach the server.')) + '</span>'; });
    });
})();
</script>
@endpush
