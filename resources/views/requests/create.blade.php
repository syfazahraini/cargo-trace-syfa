@extends('layouts.app')
@section('title', __('Request a shipment'))

@section('content')
@php
    $input = 'mt-1 min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm';
    $label = fn ($o) => $o->name.($o->region ? ' — '.$o->region : '');
@endphp
<h1 class="mb-4 font-display text-3xl font-bold">{{ __('Request a shipment') }}</h1>

@if ($sameRegion->isEmpty() && $otherRegions->isEmpty())
    <p class="rounded-2xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-900" role="alert">{{ __('No operators are available yet. Ask an administrator to approve an operator account.') }}</p>
@else
<form method="POST" action="{{ route('requests.store') }}" class="space-y-4">
    @csrf
    <div class="grid gap-4 rounded-2xl border border-line bg-white p-5 sm:grid-cols-2 lg:grid-cols-3">
        <label class="text-sm font-medium sm:col-span-2 lg:col-span-3">{{ __('Choose the operator who will handle your request') }}
            <select name="operator_id" required class="{{ $input }}">
                <option value="">{{ __('Select operator') }}</option>
                @if ($sameRegion->isNotEmpty())
                    <optgroup label="{{ __('Operators in your region (:region)', ['region' => $region]) }}">
                        @foreach ($sameRegion as $o)<option value="{{ $o->id }}" @selected(old('operator_id') == $o->id)>{{ $label($o) }}</option>@endforeach
                    </optgroup>
                @endif
                @if ($otherRegions->isNotEmpty())
                    <optgroup label="{{ __('Other regions') }}">
                        @foreach ($otherRegions as $o)<option value="{{ $o->id }}" @selected(old('operator_id') == $o->id)>{{ $label($o) }}</option>@endforeach
                    </optgroup>
                @endif
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Origin (city or place)') }}
            <select name="origin_text" required class="{{ $input }}">
                <option value="">{{ __('Select origin') }}</option>
                @foreach ($locations as $l)<option value="{{ $l->name }}" data-mode="{{ $l->impliedMode() }}" @selected(old('origin_text') === $l->name)>{{ $l->name }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Destination (city or place)') }}
            <select name="destination_text" required class="{{ $input }}">
                <option value="">{{ __('Select destination') }}</option>
                @foreach ($locations as $l)<option value="{{ $l->name }}" data-mode="{{ $l->impliedMode() }}" @selected(old('destination_text') === $l->name)>{{ $l->name }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Transport mode') }}
            <select name="transport_mode" required class="{{ $input }}">
                @foreach (App\Enums\TransportMode::cases() as $m)<option value="{{ $m->value }}" @selected(old('transport_mode') === $m->value)>{{ App\Support\Label::of($m->value) }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Cargo type') }}
            <select name="cargo_type" required class="{{ $input }}">
                <option value="">{{ __('Select cargo type') }}</option>
                @foreach (App\Models\ShipmentRequest::CARGO_TYPES as $t)<option value="{{ $t }}" @selected(old('cargo_type') === $t)>{{ __($t) }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-medium">{{ __('Total weight (kg)') }}<input type="number" step="0.01" min="0.01" name="weight_kg" required value="{{ old('weight_kg') }}" class="{{ $input }}"></label>
        <label class="text-sm font-medium">{{ __('Volume (m³)') }}<input type="number" step="0.01" min="0.01" name="volume_cbm" value="{{ old('volume_cbm') }}" class="{{ $input }}"></label>
        <label class="text-sm font-medium">{{ __('Preferred departure date') }}<input type="date" name="preferred_departure_date" min="{{ now()->toDateString() }}" value="{{ old('preferred_departure_date') }}" class="{{ $input }}"></label>
        <label class="text-sm font-medium sm:col-span-2 lg:col-span-3">{{ __('Notes') }}<textarea name="notes" rows="3" maxlength="1000" class="{{ $input }}">{{ old('notes') }}</textarea></label>
    </div>
    <script>
        document.querySelector('[name="origin_text"]').addEventListener('change', (e) => {
            const match = e.target.selectedOptions[0];
            if (match && match.dataset.mode) document.querySelector('[name="transport_mode"]').value = match.dataset.mode;
        });
    </script>
    <div class="flex gap-2">
        <button class="min-h-[44px] rounded-xl bg-ink px-6 text-sm font-semibold text-white">{{ __('Send request') }}</button>
        <a href="{{ route('requests.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-line bg-white px-6 text-sm">{{ __('Cancel') }}</a>
    </div>
</form>
@endif
@endsection
