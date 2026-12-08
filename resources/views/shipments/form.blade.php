@extends('layouts.app')
@section('title', $shipment->exists ? __('Edit shipment') : __('New shipment'))

@section('content')
@php
    $editing = $shipment->exists;
    $input = 'mt-1 min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm';
    $dt = fn ($field) => old($field, optional($shipment->$field)->format('Y-m-d\TH:i'));
    $rows = old('items', $shipment->items->map(fn ($i) => ['description' => $i->description, 'quantity' => $i->quantity, 'weight_kg' => $i->weight_kg])->all());
    while (count($rows) < 3) { $rows[] = ['description' => '', 'quantity' => 1, 'weight_kg' => '']; }
    $cargoTypes = App\Models\ShipmentRequest::CARGO_TYPES;
    $fromRequest = $fromRequest ?? null;
    $currentCargo = old('cargo_type', $shipment->cargo_type);
@endphp
<h1 class="mb-4 font-display text-3xl font-bold">{{ $editing ? __('Edit :number', ['number' => $shipment->shipment_number]) : __('New shipment') }}</h1>

@if ($fromRequest)
    <p class="mb-4 rounded-xl border border-[#7FD68F] bg-[#EAF8F0] px-4 py-3 text-sm font-medium text-[#0F5A43]">{{ __('Request from :customer: :origin → :destination. Choose the matching locations below.', ['customer' => $fromRequest->customer->name, 'origin' => $fromRequest->origin_text, 'destination' => $fromRequest->destination_text]) }}</p>
@endif
@if (! $editing && ($carriers->isEmpty() || $locations->isEmpty()))
    <p class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ __('Ask an administrator to add carriers and locations first.') }}</p>
@endif
<form method="POST" action="{{ $editing ? route('shipments.update', $shipment) : route('shipments.store') }}" class="space-y-4">
    @csrf
    @if ($fromRequest) <input type="hidden" name="request_id" value="{{ $fromRequest->id }}"> @endif
    @if ($editing) @method('PUT') @endif

    <div class="grid gap-4 rounded-2xl border border-line bg-white p-5 sm:grid-cols-2 lg:grid-cols-3">
        <label class="text-sm font-medium">{{ __('Shipment number') }} {{ $editing ? '' : __('(optional, auto-generated)') }}
            <input name="shipment_number" value="{{ old('shipment_number', $shipment->shipment_number) }}" class="{{ $input }}" @if ($editing) readonly @endif>
        </label>
        <label class="text-sm font-medium">{{ __('Customer') }}
            <select name="customer_id" required class="{{ $input }}">
                <option value="">{{ __('Select customer') }}</option>
                @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $shipment->customer_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Carrier') }}
            <select name="carrier_id" required class="{{ $input }}">
                <option value="">{{ __('Select carrier') }}</option>
                @foreach ($carriers as $c)<option value="{{ $c->id }}" @selected(old('carrier_id', $shipment->carrier_id) == $c->id)>{{ $c->name }} ({{ $c->mode->value }})</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Origin') }}
            <select name="origin_id" required class="{{ $input }}">
                <option value="">{{ __('Select origin') }}</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" data-mode="{{ $l->impliedMode() }}" @selected(old('origin_id', $shipment->origin_id) == $l->id)>{{ $l->name }} ({{ $l->country }})</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Destination') }}
            <select name="destination_id" required class="{{ $input }}">
                <option value="">{{ __('Select destination') }}</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(old('destination_id', $shipment->destination_id) == $l->id)>{{ $l->name }} ({{ $l->country }})</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Transport mode') }}
            <select name="transport_mode" required class="{{ $input }}">
                @foreach (App\Enums\TransportMode::cases() as $m)<option value="{{ $m->value }}" @selected(old('transport_mode', $shipment->transport_mode?->value) === $m->value)>{{ App\Support\Label::of($m->value) }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Cargo type') }}
            <select name="cargo_type" required class="{{ $input }}">
                <option value="">{{ __('Select cargo type') }}</option>
                @if ($currentCargo && ! in_array($currentCargo, $cargoTypes, true))
                    <option value="{{ $currentCargo }}" selected>{{ $currentCargo }}</option>
                @endif
                @foreach ($cargoTypes as $type)
                    <option value="{{ $type }}" @selected($currentCargo === $type)>{{ __($type) }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Total weight (kg)') }}
            <input type="number" step="0.01" min="0.01" name="weight_kg" required value="{{ old('weight_kg', $shipment->weight_kg) }}" class="{{ $input }}">
        </label>
        <label class="text-sm font-medium">{{ __('Volume (m³)') }}
            <input type="number" step="0.01" min="0.01" name="volume_cbm" value="{{ old('volume_cbm', $shipment->volume_cbm) }}" class="{{ $input }}">
        </label>
        <label class="text-sm font-medium">{{ __('Expected departure') }}
            <input type="datetime-local" name="expected_departure_at" required value="{{ $dt('expected_departure_at') }}" class="{{ $input }}">
        </label>
        <label class="text-sm font-medium">{{ __('Expected arrival') }}
            <input type="datetime-local" name="expected_arrival_at" required value="{{ $dt('expected_arrival_at') }}" class="{{ $input }}">
        </label>
        @if (auth()->user()->isAdmin())
            <label class="text-sm font-medium">{{ __('Assigned operator') }}
                <select name="operator_id" class="{{ $input }}">
                    <option value="">{{ __('Unassigned') }}</option>
                    @foreach ($operators as $o)<option value="{{ $o->id }}" @selected(old('operator_id', $shipment->operator_id) == $o->id)>{{ $o->name }}</option>@endforeach
                </select>
            </label>
        @endif
        <label class="text-sm font-medium sm:col-span-2 lg:col-span-3">{{ __('Notes') }}
            <textarea name="notes" rows="2" class="{{ $input }}">{{ old('notes', $shipment->notes) }}</textarea>
        </label>
    </div>

    <div class="rounded-2xl border border-line bg-white p-5">
        <h2 class="mb-3 font-display text-lg font-bold">{{ __('Cargo items') }}</h2>
        <p class="mb-2 text-xs text-muted">{{ __('Optional. List what is inside this shipment: the quantity of each item and the weight of one item. The total weight above is for the whole shipment.') }}</p>
        <div class="mb-1 hidden gap-2 text-xs font-semibold text-muted sm:grid sm:grid-cols-[1fr_120px_140px]" aria-hidden="true">
            <span>{{ __('Description') }}</span><span>{{ __('Quantity') }}</span><span>{{ __('Weight per item (kg)') }}</span>
        </div>
        <div id="items" class="space-y-2">
            @foreach ($rows as $i => $row)
                <div class="grid gap-2 sm:grid-cols-[1fr_120px_140px]">
                    <input name="items[{{ $i }}][description]" value="{{ $row['description'] ?? '' }}" placeholder="{{ __('Description') }}" class="min-h-[44px] rounded-xl border border-line px-3 text-sm" aria-label="{{ __('Item description') }}">
                    <input type="number" min="1" name="items[{{ $i }}][quantity]" value="{{ $row['quantity'] ?? 1 }}" placeholder="{{ __('Qty') }}" class="min-h-[44px] rounded-xl border border-line px-3 text-sm" aria-label="{{ __('Quantity') }}">
                    <input type="number" step="0.01" name="items[{{ $i }}][weight_kg]" value="{{ $row['weight_kg'] ?? '' }}" placeholder="{{ __('Weight per item (kg)') }}" class="min-h-[44px] rounded-xl border border-line px-3 text-sm" aria-label="{{ __('Item weight') }}">
                </div>
            @endforeach
        </div>
        <button type="button" id="addItem" class="mt-3 min-h-[44px] rounded-xl border border-line px-4 text-sm font-medium">{{ __('+ Add row') }}</button>
        <p class="mt-2 text-xs text-muted">{{ __('Blank rows are ignored.') }}</p>
    </div>

    <div class="flex gap-3">
        <button class="min-h-[44px] rounded-xl bg-ink px-6 text-sm font-semibold text-white">{{ $editing ? __('Save changes') : __('Create shipment') }}</button>
        <a href="{{ $editing ? route('shipments.show', $shipment) : route('shipments.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-line px-5 text-sm">{{ __('Cancel') }}</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelector('[name="origin_id"]').addEventListener('change', (e) => {
    const mode = e.target.selectedOptions[0].dataset.mode;
    if (mode) document.querySelector('[name="transport_mode"]').value = mode;
});
document.getElementById('addItem').addEventListener('click', () => {
    const box = document.getElementById('items');
    const i = box.children.length;
    const row = box.children[0].cloneNode(true);
    row.querySelectorAll('input').forEach(inp => {
        inp.name = inp.name.replace(/items\[\d+\]/, 'items[' + i + ']');
        inp.value = inp.type === 'number' && inp.name.endsWith('[quantity]') ? 1 : '';
    });
    box.appendChild(row);
});
</script>
@endpush
