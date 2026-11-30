@extends('layouts.app')
@section('title', __('Locations'))

@section('content')
@php
    $input = 'mt-1 min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm';
    $l10n = [
        'selected' => __('Selected point:'),
        'choose' => __('Choose a point first: search for a place or click on the map.'),
        'looking' => __('Looking up this place...'),
        'lookupFailed' => __('Could not look up the place name. Fill in the name and country yourself.'),
        'searching' => __('Searching...'),
        'pick' => __('Pick a result:'),
        'noResults' => __('No results found.'),
        'failed' => __('Geocoding failed.'),
        'unreachable' => __('Could not reach the server.'),
        'enterName' => __('Enter a name (and country) first.'),
    ];
    $oldPoint = (old('latitude') !== null && old('longitude') !== null)
        ? ['lat' => (float) old('latitude'), 'lng' => (float) old('longitude')]
        : null;
@endphp
<h1 class="mb-4 font-display text-3xl font-bold">{{ __('Locations') }}</h1>

<section class="mb-4 rounded-2xl border border-line bg-white p-4">
    <h2 class="font-display text-lg font-bold">{{ auth()->user()->isAdmin() ? __('Add a new location') : __('Map of all locations') }}</h2>

    @if (auth()->user()->isAdmin())
        <div class="mt-3 flex flex-wrap gap-2">
            <input id="locSearch" type="search" autocomplete="off" placeholder="{{ __('Search a place (e.g. Belawan port, Soekarno-Hatta airport)') }}" aria-label="{{ __('Search a place (e.g. Belawan port, Soekarno-Hatta airport)') }}" class="min-h-[44px] min-w-[220px] flex-1 rounded-xl border border-line bg-white px-3 text-sm">
            <button type="button" id="locSearchBtn" class="min-h-[44px] rounded-xl bg-ink px-5 text-sm font-semibold text-white">{{ __('Search') }}</button>
        </div>
        <div id="geoOut" class="mt-2 text-sm" aria-live="polite"></div>
        <p class="mt-2 text-xs text-muted">{{ __('Click on the map to place the pin, or drag the pin to adjust it.') }}</p>
    @endif

    <div id="locMap" class="mt-2 h-[340px] w-full overflow-hidden rounded-xl border border-line sm:h-[400px]" role="img" aria-label="{{ __('Map of all locations') }}"></div>

    @if (auth()->user()->isAdmin())
    <form id="locForm" method="POST" action="{{ route('locations.store') }}" class="mt-4">
        @csrf
        <p class="mb-2 text-xs text-muted">{{ __('The details below are filled in automatically. You can edit them.') }}</p>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <label class="text-sm font-medium lg:col-span-2">{{ __('Name') }}<input id="locName" name="name" required value="{{ old('name') }}" class="{{ $input }}"></label>
            <label class="text-sm font-medium">{{ __('Type') }}
                <select id="locType" name="type" class="{{ $input }}">@foreach (App\Models\Location::TYPES as $t)<option value="{{ $t }}" @selected(old('type') === $t)>{{ App\Support\Label::of($t) }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-medium">{{ __('City') }}<input id="locCity" name="city" value="{{ old('city') }}" class="{{ $input }}"></label>
            <label class="text-sm font-medium">{{ __('Country') }}<input id="locCountry" name="country" required value="{{ old('country') }}" class="{{ $input }}"></label>
            <div class="flex items-end"><button class="min-h-[44px] w-full rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Add location') }}</button></div>
        </div>
        <input id="lat" type="hidden" name="latitude" value="{{ old('latitude') }}">
        <input id="lng" type="hidden" name="longitude" value="{{ old('longitude') }}">
        <p id="pointInfo" class="mt-2 text-sm font-medium text-[#0F5A43]">{{ __('No point chosen yet') }}</p>
        <div id="lookupOut" class="mt-1 text-sm" aria-live="polite"></div>
    </form>
    @endif
</section>

<div class="overflow-x-auto rounded-2xl border border-line bg-white">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-[#FAF8F2] text-xs uppercase tracking-wider text-muted">
            <tr><th class="p-3">{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('City') }}</th><th>{{ __('Country') }}</th><th>{{ __('Latitude') }}</th><th>{{ __('Longitude') }}</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr>
        </thead>
        <tbody>
        @foreach ($locations as $l)
            <tr class="border-t border-[#ECE8DC]">
                <td class="p-3 font-semibold">{{ $l->name }}</td><td>{{ App\Support\Label::of($l->type) }}</td><td>{{ $l->city }}</td><td>{{ $l->country }}</td>
                <td>{{ number_format($l->latitude, 4) }}</td><td>{{ number_format($l->longitude, 4) }}</td>
                @if (auth()->user()->isAdmin())
                <td>
                    <form method="POST" action="{{ route('locations.destroy', $l) }}" class="py-2" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this location?')) }})">
                        @csrf @method('DELETE')
                        <button class="min-h-[44px] rounded-lg border border-red-300 px-3 text-xs font-medium text-red-700">{{ __('Delete') }}</button>
                    </form>
                </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $locations->links() }}</div>
@endsection

@push('scripts')
<script>
(function () {
    const isAdmin = @json(auth()->user()->isAdmin());
    const existing = @json($mapLocations);
    const L10N = @json($l10n);
    const oldPoint = @json($oldPoint);

    const map = createMap('locMap');
    const esc = function (s) { const d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };

    // Every saved location as a small green dot
    const dots = existing.map(function (l) {
        return L.circleMarker([l.latitude, l.longitude], { radius: 6, color: '#0B3B30', weight: 2, fillColor: '#7FD68F', fillOpacity: 0.95 })
            .bindTooltip(l.name + (l.city ? ' · ' + l.city : '')).addTo(map);
    });
    if (dots.length > 1) { map.fitBounds(L.featureGroup(dots).getBounds(), { padding: [30, 30], maxZoom: 5 }); }

    if (!isAdmin) { return; }

    const $ = function (id) { return document.getElementById(id); };
    const searchOut = $('geoOut'), lookupOut = $('lookupOut');
    let marker = null, nameAuto = true, seq = 0;
    const wrapLng = function (lng) { return ((lng + 180) % 360 + 360) % 360 - 180; };
    const fail = function (el, text) { el.innerHTML = '<span class="text-red-700">' + esc(text) + '</span>'; };

    $('locName').addEventListener('input', function () { nameAuto = $('locName').value === ''; });

    function fill(info) {
        if (!info) { return; }
        if (info.short_name && (nameAuto || $('locName').value === '')) { $('locName').value = info.short_name; nameAuto = true; }
        if (info.city) { $('locCity').value = info.city; }
        if (info.country) { $('locCountry').value = info.country; }
        if (info.type) { $('locType').value = info.type; }
    }

    function setPoint(lat, lng, opts) {
        opts = opts || {};
        lat = Math.round(lat * 1e6) / 1e6; lng = Math.round(wrapLng(lng) * 1e6) / 1e6;
        if (!marker) {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function () { const p = marker.getLatLng(); setPoint(p.lat, p.lng); });
        } else { marker.setLatLng([lat, lng]); }
        $('lat').value = lat; $('lng').value = lng;
        $('pointInfo').textContent = L10N.selected + ' ' + lat.toFixed(4) + ', ' + lng.toFixed(4);
        if (opts.fly) { map.setView([lat, lng], Math.max(map.getZoom(), 8)); }
        if (opts.lookup !== false) { reverse(lat, lng); }
    }

    // Click on the map -> pin + automatic name / city / country / type
    function reverse(lat, lng) {
        const mine = ++seq;
        lookupOut.textContent = L10N.looking;
        fetch('{{ route('ajax.reverse') }}?lat=' + lat + '&lng=' + lng, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                if (mine !== seq) { return; }
                if (!res.ok || !res.j.data) { fail(lookupOut, res.ok ? L10N.lookupFailed : (res.j.message || L10N.lookupFailed)); return; }
                lookupOut.textContent = res.j.data.name || '';
                fill(res.j.data);
            })
            .catch(function () { if (mine === seq) { fail(lookupOut, L10N.lookupFailed); } });
    }

    map.on('click', function (e) { setPoint(e.latlng.lat, e.latlng.lng); });

    // Search a place by name -> pick a result -> pin + everything filled in
    function search() {
        const q = $('locSearch').value.trim();
        if (q.length < 2) { fail(searchOut, L10N.enterName); return; }
        searchOut.textContent = L10N.searching;
        fetch('{{ route('ajax.geocode') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (res) {
                const j = res.j;
                if (!res.ok) { fail(searchOut, j.message || L10N.failed); return; }
                if (!j.data.length) { searchOut.textContent = j.message || L10N.noResults; return; }
                searchOut.innerHTML = esc(L10N.pick) + ' ' + j.data.map(function (r, i) {
                    return '<button type="button" data-i="' + i + '" class="m-1 min-h-[44px] rounded-lg border border-line bg-white px-3 text-xs hover:bg-[#F2FBE2]">' + esc(r.name.slice(0, 80)) + '</button>';
                }).join('');
                searchOut.querySelectorAll('button').forEach(function (b) {
                    b.addEventListener('click', function () {
                        const r = j.data[b.dataset.i];
                        nameAuto = true; $('locName').value = '';
                        setPoint(r.latitude, r.longitude, { fly: true, lookup: false });
                        fill(r);
                        lookupOut.textContent = r.name;
                        searchOut.textContent = '';
                    });
                });
            })
            .catch(function () { fail(searchOut, L10N.unreachable); });
    }
    $('locSearchBtn').addEventListener('click', search);
    $('locSearch').addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); search(); } });

    // Do not submit without a point on the map
    $('locForm').addEventListener('submit', function (e) {
        if (!$('lat').value || !$('lng').value) { e.preventDefault(); fail(searchOut, L10N.choose); $('locSearch').focus(); }
    });

    if (oldPoint) { setPoint(oldPoint.lat, oldPoint.lng, { lookup: false, fly: true }); nameAuto = false; }
})();
</script>
@endpush
