@extends('layouts.app')
@section('title', __('Shipments'))

@section('content')
@php
    $f = $filters;
    $input = 'min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm';
    $sortLink = function (string $col) use ($f) {
        $dir = (($f['sort'] ?? 'created_at') === $col && ($f['direction'] ?? 'desc') === 'asc') ? 'desc' : 'asc';
        return route('shipments.index', array_merge(request()->query(), ['sort' => $col, 'direction' => $dir, 'page' => 1]));
    };
@endphp
<header class="mb-4 flex flex-wrap items-center gap-3">
    <h1 class="flex-1 font-display text-3xl font-bold">{{ __('Shipments') }}</h1>
    <a href="{{ route('shipments.export', request()->query()) }}" class="flex min-h-[44px] items-center rounded-xl border border-line bg-white px-4 text-sm font-semibold">{{ __('Export CSV') }}</a>
    @if (auth()->user()->isCustomer())
        <a href="{{ route('requests.create') }}" class="flex min-h-[44px] items-center rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Request a shipment') }}</a>
    @endif
    @can('create', App\Models\Shipment::class)
        <a href="{{ route('shipments.create') }}" class="flex min-h-[44px] items-center rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('+ New shipment') }}</a>
    @endcan
</header>
@if (auth()->user()->isAdmin())
    <p class="-mt-2 mb-4 text-sm text-muted">{{ __('Shipments are created by operators. Administrators monitor everything and can correct or delete a shipment when something goes wrong.') }}</p>
@endif

<form method="GET" action="{{ route('shipments.index') }}" class="mb-4 grid gap-3 rounded-2xl border border-line bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
    <label class="text-xs font-medium text-muted">{{ __('Search (number or customer)') }}
        <input type="search" name="q" value="{{ $f['q'] ?? '' }}" class="{{ $input }} mt-1" placeholder="{{ __('CT-2026-...') }}">
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Status') }}
        <select name="status" class="{{ $input }} mt-1">
            <option value="">{{ __('All') }}</option>
            @foreach (App\Enums\ShipmentStatus::cases() as $s)
                <option value="{{ $s->value }}" @selected(($f['status'] ?? '') === $s->value)>{{ App\Support\Label::of($s->value) }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Carrier') }}
        <select name="carrier_id" class="{{ $input }} mt-1">
            <option value="">{{ __('All') }}</option>
            @foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(($f['carrier_id'] ?? '') == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Transport mode') }}
        <select name="transport_mode" class="{{ $input }} mt-1">
            <option value="">{{ __('All') }}</option>
            @foreach (App\Enums\TransportMode::cases() as $m)<option value="{{ $m->value }}" @selected(($f['transport_mode'] ?? '') === $m->value)>{{ App\Support\Label::of($m->value) }}</option>@endforeach
        </select>
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Origin') }}
        <select name="origin_id" class="{{ $input }} mt-1">
            <option value="">{{ __('All') }}</option>
            @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($f['origin_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
        </select>
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Destination') }}
        <select name="destination_id" class="{{ $input }} mt-1">
            <option value="">{{ __('All') }}</option>
            @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(($f['destination_id'] ?? '') == $l->id)>{{ $l->name }}</option>@endforeach
        </select>
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Departure from') }}
        <input type="date" name="date_from" value="{{ $f['date_from'] ?? '' }}" class="{{ $input }} mt-1">
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Departure to') }}
        <input type="date" name="date_to" value="{{ $f['date_to'] ?? '' }}" class="{{ $input }} mt-1">
    </label>
    <label class="text-xs font-medium text-muted">{{ __('Delay') }}
        <select name="delay" class="{{ $input }} mt-1">
            <option value="">{{ __('All') }}</option>
            <option value="delayed" @selected(($f['delay'] ?? '') === 'delayed')>{{ __('Delayed only') }}</option>
            <option value="on_time" @selected(($f['delay'] ?? '') === 'on_time')>{{ __('On time only') }}</option>
        </select>
    </label>
    <div class="flex items-end gap-2 lg:col-span-3 lg:justify-end">
        <button class="min-h-[44px] rounded-xl bg-ink px-5 text-sm font-semibold text-white">{{ __('Apply filters') }}</button>
        <a href="{{ route('shipments.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-line px-4 text-sm">{{ __('Reset') }}</a>
    </div>
</form>

<div class="overflow-x-auto rounded-2xl border border-line bg-white">
    <table class="w-full min-w-[900px] text-left text-sm">
        <thead class="bg-[#FAF8F2] text-xs uppercase tracking-wider text-muted">
            <tr>
                <th class="p-3"><a href="{{ $sortLink('shipment_number') }}">{{ __('Shipment ↕') }}</a></th>
                <th>{{ __('Customer') }}</th><th>{{ __('Route') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Carrier') }}</th>
                <th><a href="{{ $sortLink('status') }}">{{ __('Status ↕') }}</a></th>
                <th><a href="{{ $sortLink('expected_arrival_at') }}">{{ __('Expected arrival ↕') }}</a></th>
                <th><a href="{{ $sortLink('delay_hours') }}">{{ __('Delay ↕') }}</a></th>
            </tr>
        </thead>
        <tbody>
        @php($shipments->load('latestEvent'))
        @forelse ($shipments as $s)
            <tr class="border-t border-[#ECE8DC] hover:bg-[#FAF8F2]">
                <td class="p-3"><a class="font-semibold underline" href="{{ route('shipments.show', $s) }}">{{ $s->shipment_number }}</a></td>
                <td>{{ $s->customer?->name }}</td>
                <td>{{ $s->origin?->name }} → {{ $s->destination?->name }}</td>
                <td><x-badge :value="$s->transport_mode->value" /></td>
                <td>{{ $s->carrier?->name }}</td>
                <td><x-badge :value="$s->status->value" />
                    @if ($s->latestEvent)<div class="mt-1 text-xs text-muted">{{ App\Support\Label::of($s->latestEvent->event_type) }}</div>@endif
                </td>
                <td>{{ ($s->estimated_arrival_at ?? $s->expected_arrival_at)->translatedFormat('d M Y H:i') }}</td>
                <td>@if ($s->is_delayed && $s->delay_severity)<x-badge :value="$s->delay_severity->value" /> {{ $s->delay_hours }} h @else <span class="text-muted">-</span> @endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="p-8 text-center text-muted">{{ __('No shipments match these filters.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $shipments->links() }}</div>
@endsection
