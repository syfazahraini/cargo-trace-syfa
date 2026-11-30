@extends('layouts.app')
@section('title', __('Dashboard'))

@section('content')
@php $k = $stats['kpis']; @endphp
<header class="mb-5 flex flex-wrap items-center gap-3">
    <div class="flex-1">
        <h1 class="font-display text-3xl font-bold">{{ __('Global shipment overview') }}</h1>
        <p class="text-sm text-muted">
            {{ auth()->user()->isCustomer() ? __('Your shipments') : __('All shipments') }} · {{ __('sea, air and land') }} · {{ __('live from the database') }}
        </p>
    </div>
    <form action="{{ route('shipments.index') }}" method="GET" class="flex gap-2">
        <input type="search" name="q" placeholder="{{ __('Search shipment number') }}" class="min-h-[44px] w-56 rounded-xl border border-line bg-white px-3 text-sm">
        <button class="min-h-[44px] rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Search') }}</button>
    </form>
    @can('create', App\Models\Shipment::class)
        <a href="{{ route('shipments.create') }}" class="flex min-h-[44px] items-center rounded-xl bg-citron px-4 text-sm font-semibold text-ink">{{ __('+ New shipment') }}</a>
    @endcan
</header>

<section class="grid grid-cols-2 gap-3 lg:grid-cols-5">
    @foreach ([
        [__('Total shipments'), $k['total'], 'border-ink', __('All modes')],
        [__('In transit'), $k['in_transit'], 'border-[#1F9E9A]', __('Currently moving')],
        [__('Delivered'), $k['delivered'], 'border-[#5FA84A]', __('On-time rate').' '.$k['on_time_delivery_rate'].'%'],
        [__('Delayed'), $k['delayed'], 'border-[#E09A1A]', __('Delay rate').' '.$k['delay_rate'].'% · '.__('avg').' '.$k['avg_delay_hours'].' h'],
        [__('Open exceptions'), $k['open_exceptions'], 'border-[#E4572E]', __('Exception rate').' '.$k['exception_rate'].'%'],
    ] as [$label, $value, $border, $sub])
        <div class="rounded-2xl border border-line border-t-4 bg-white p-4 {{ $border }}">
            <div class="text-xs uppercase tracking-wider text-muted">{{ $label }}</div>
            <div class="font-display text-3xl font-bold">{{ number_format($value) }}</div>
            <div class="text-xs text-muted">{{ $sub }}</div>
        </div>
    @endforeach
</section>

<section class="mt-4 grid gap-4 xl:grid-cols-3">
    <div class="relative overflow-hidden rounded-2xl border border-line bg-white xl:col-span-2">
        <div class="flex flex-wrap items-center gap-2 p-3">
            <h2 class="mr-auto font-display text-base font-bold">{{ __('Live shipment map') }}</h2>
            @foreach (['ALL' => __('All modes'), 'SEA' => __('Sea'), 'AIR' => __('Air'), 'LAND' => __('Land')] as $mode => $label)
                <button type="button" data-mode="{{ $mode }}" class="mode-btn min-h-[44px] rounded-lg border border-line px-3 text-sm font-medium {{ $mode === 'ALL' ? 'bg-ink text-white' : 'bg-[#FAF8F2]' }}">{{ $label }}</button>
            @endforeach
        </div>
        <div id="map" class="h-[460px] w-full" role="region" aria-label="{{ __('World map of active shipments') }}"></div>
        <div class="flex flex-wrap gap-4 p-3 text-xs">
            <span><span class="font-bold text-[#0B5560]">━━</span> {{ __('Sea') }}</span>
            <span><span class="font-bold text-[#6D3FC0]">╌╌</span> {{ __('Air') }}</span>
            <span><span class="font-bold text-[#9A4F12]">┄┄</span> {{ __('Land') }}</span>
            <span><span class="text-[#1F9E9A]">●</span> {{ __('Current position') }}</span>
            <span><span class="text-[#E4572E]">●</span> {{ __('Delayed') }}</span>
        </div>
    </div>

    <div class="flex flex-col gap-4">
        <div class="rounded-2xl border border-line bg-white p-4">
            <h2 class="mb-2 font-display text-base font-bold">{{ __('Needs attention') }}</h2>
            @forelse ($stats['attention'] as $a)
                <a href="{{ route('shipments.show', $a['id']) }}" class="flex items-center justify-between gap-2 border-t border-[#ECE8DC] py-2.5 first:border-0">
                    <span class="min-w-0">
                        <strong class="text-sm">{{ $a['number'] }}</strong>
                        <span class="block truncate text-xs text-muted">{{ $a['route'] }} · {{ __(':hours h late', ['hours' => $a['delay_hours']]) }} · {{ __(':count open exc.', ['count' => $a['open_exceptions']]) }}</span>
                    </span>
                    @if ($a['severity'])<x-badge :value="$a['severity']" />@endif
                </a>
            @empty
                <p class="text-sm text-muted">{{ __('Nothing needs attention right now.') }}</p>
            @endforelse
        </div>
        <div class="rounded-2xl bg-ink p-4 text-sm text-[#CFE3DF]">
            <h2 class="mb-1 font-display text-base font-bold text-citron">{{ __('Delay rule') }}</h2>
            @php $cfg = app(App\Services\DelaySettings::class)->get(); @endphp
            {{ __('Delayed when the ETA is later than the expected arrival.') }}<br>
            {{ __('LOW ≤ :low h · MEDIUM ≤ :med h · HIGH above.', ['low' => $cfg['low_max'], 'med' => $cfg['medium_max']]) }}<br>
            <strong class="text-white">{{ __('Alert threshold: :h h', ['h' => $cfg['threshold']]) }}</strong>
        </div>
    </div>
</section>

<section class="mt-4 grid gap-4 lg:grid-cols-3">
    <div class="rounded-2xl border border-line bg-white p-4">
        <h2 class="mb-2 font-display text-base font-bold">{{ __('Shipments by status') }}</h2>
        <div class="h-56"><canvas id="statusChart" aria-label="{{ __('Shipments by status') }}" role="img"></canvas></div>
    </div>
    <div class="rounded-2xl border border-line bg-white p-4">
        <h2 class="mb-2 font-display text-base font-bold">{{ __('Shipments by carrier') }}</h2>
        <div class="h-56"><canvas id="carrierChart" aria-label="{{ __('Shipments by carrier') }}" role="img"></canvas></div>
    </div>
    <div class="rounded-2xl border border-line bg-white p-4">
        <h2 class="mb-2 font-display text-base font-bold">{{ __('Service quality') }}</h2>
        <dl class="space-y-3 text-sm">
            <div class="flex justify-between"><dt class="text-muted">{{ __('On-time delivery rate') }}</dt><dd class="font-bold">{{ $k['on_time_delivery_rate'] }}%</dd></div>
            <div class="flex justify-between"><dt class="text-muted">{{ __('Delay rate') }}</dt><dd class="font-bold">{{ $k['delay_rate'] }}%</dd></div>
            <div class="flex justify-between"><dt class="text-muted">{{ __('Exception rate') }}</dt><dd class="font-bold">{{ $k['exception_rate'] }}%</dd></div>
            <div class="flex justify-between"><dt class="text-muted">{{ __('Avg delay (delayed shipments)') }}</dt><dd class="font-bold">{{ $k['avg_delay_hours'] }} h</dd></div>
            <div class="flex justify-between"><dt class="text-muted">{{ __('Avg exception resolution') }}</dt><dd class="font-bold">{{ $k['avg_exception_resolution_hours'] }} h</dd></div>
        </dl>
        <h3 class="mb-1 mt-4 text-xs uppercase tracking-wider text-muted">{{ __('By transport mode') }}</h3>
        <div class="flex gap-2">
            @foreach (['SEA', 'AIR', 'LAND'] as $m)
                <span class="flex items-center gap-1 text-sm"><x-badge :value="$m" /> {{ $stats['by_mode'][$m] ?? 0 }}</span>
            @endforeach
        </div>
    </div>
</section>

<section class="mt-4 rounded-2xl border border-line bg-white p-4">
    <div class="mb-2 flex items-center justify-between">
        <h2 class="font-display text-base font-bold">{{ __('Recent shipments') }}</h2>
        <a href="{{ route('shipments.index') }}" class="text-sm font-semibold text-ink underline">{{ __('View all') }}</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="text-xs uppercase tracking-wider text-muted">
                <tr><th class="py-2">{{ __('Shipment') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Route') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Status') }}</th><th>{{ __('ETA') }}</th><th>{{ __('Delay') }}</th></tr>
            </thead>
            <tbody>
            @foreach ($stats['recent'] as $r)
                <tr class="border-t border-[#ECE8DC]">
                    <td class="py-2.5"><a class="font-semibold underline" href="{{ route('shipments.show', $r['id']) }}">{{ $r['number'] }}</a></td>
                    <td>{{ $r['customer'] }}</td><td>{{ $r['route'] }}</td>
                    <td><x-badge :value="$r['mode']" /></td><td><x-badge :value="$r['status']" /></td>
                    <td>{{ $r['eta'] ?? '-' }}</td>
                    <td>@if ($r['severity'])<x-badge :value="$r['severity']" /> {{ $r['delay_hours'] }} h @else - @endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    const MODE_STYLE = {
        SEA:  { color: '#0B5560', dash: null },
        AIR:  { color: '#6D3FC0', dash: '8 6' },
        LAND: { color: '#9A4F12', dash: '2 6' },
    };
    const STATUS_COLORS = { CREATED: '#F6E85A', BOOKED: '#C5EE6E', PICKED_UP: '#7FD68F', IN_TRANSIT: '#2E9A68', DELIVERED: '#0F5A43', CANCELLED: '#B8B2A2' };

    const map = createMap('map');
    const layer = L.layerGroup().addTo(map);
    let points = [];
    let mode = 'ALL';

    function esc(s) { const d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

    function draw() {
        layer.clearLayers();
        const bounds = [];
        points.filter(function (p) { return mode === 'ALL' || p.mode === mode; }).forEach(function (p) {
            const style = MODE_STYLE[p.mode];
            L.polyline(arcPoints([p.origin.lat, p.origin.lng], [p.destination.lat, p.destination.lng]),
                { color: style.color, weight: 3, opacity: 0.85, dashArray: style.dash }).addTo(layer);
            [p.origin, p.destination].forEach(function (pt) {
                L.circleMarker([pt.lat, pt.lng], { radius: 5, color: '#12302F', weight: 2, fillColor: '#fff', fillOpacity: 1 })
                    .bindTooltip(esc(pt.name)).addTo(layer);
            });
            if (p.current.lat !== null) {
                const delayed = !!p.severity;
                let html = '<strong><a href="/shipments/' + p.id + '">' + esc(p.number) + '</a></strong><br>'
                    + esc(I18N.status[p.status] || p.status) + ' · ' + esc(I18N.mode[p.mode] || p.mode) + '<br>'
                    + esc(p.origin.name) + ' → ' + esc(p.destination.name) + '<br>'
                    + esc(p.current.name || t('Last known position'));
                if (p.current.at) { html += '<br><small>' + esc(t('Updated')) + ' ' + esc(new Date(p.current.at).toLocaleString(I18N.locale)) + '</small>'; }
                if (delayed) { html += '<br><strong>' + esc(t('Delay')) + ': ' + esc(I18N.severity[p.severity] || p.severity) + '</strong>'; }
                L.circleMarker([p.current.lat, p.current.lng], { radius: 8, color: '#fff', weight: 2, fillColor: delayed ? '#E4572E' : '#1F9E9A', fillOpacity: 1 })
                    .bindPopup(html).addTo(layer);
                bounds.push([p.current.lat, p.current.lng]);
            }
        });
        if (bounds.length) { map.fitBounds(bounds, { padding: [30, 30], maxZoom: 4 }); }
    }

    document.querySelectorAll('.mode-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            mode = btn.dataset.mode;
            document.querySelectorAll('.mode-btn').forEach(function (b) {
                b.classList.toggle('bg-ink', b === btn);
                b.classList.toggle('text-white', b === btn);
                b.classList.toggle('bg-[#FAF8F2]', b !== btn);
            });
            draw();
        });
    });

    fetch('{{ route('ajax.dashboard') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
        .then(function (res) {
            const data = res.data;
            points = data.map_points;
            draw();

            const statusKeys = Object.keys(data.by_status);
            new Chart(document.getElementById('statusChart'), {
                type: 'doughnut',
                data: {
                    labels: statusKeys.map(function (s) { return I18N.status[s] || s; }),
                    datasets: [{ data: statusKeys.map(function (s) { return data.by_status[s]; }), backgroundColor: statusKeys.map(function (s) { return STATUS_COLORS[s]; }) }],
                },
                options: { maintainAspectRatio: false, plugins: { legend: { position: 'right' } } },
            });
            new Chart(document.getElementById('carrierChart'), {
                type: 'bar',
                data: { labels: data.by_carrier.map(function (c) { return c.carrier; }), datasets: [{ data: data.by_carrier.map(function (c) { return c.total; }), backgroundColor: function (ctx) { const c = ctx.chart; const g = c.ctx.createLinearGradient(0, 0, c.width, 0); g.addColorStop(0, '#F2D93B'); g.addColorStop(0.5, '#7FD68F'); g.addColorStop(1, '#0F5A43'); return g; }, borderRadius: 6 }] },
                options: { maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } },
            });
        })
        .catch(function (err) {
            document.getElementById('map').insertAdjacentHTML('afterend',
                '<p class="p-3 text-sm text-red-700" role="alert">' + esc(t('Could not load dashboard data (:error). Reload the page to try again.', { error: err.message })) + '</p>');
        });
})();
</script>
@endpush
