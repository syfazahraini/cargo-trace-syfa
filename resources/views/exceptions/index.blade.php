@extends('layouts.app')
@section('title', __('Exceptions'))

@section('content')
@php $input = 'min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm'; @endphp
<header class="mb-4">
    <h1 class="font-display text-3xl font-bold">{{ __('Exceptions') }}</h1>
    @if (auth()->user()->isCustomer())
        <p class="text-sm text-muted">{{ __('Exceptions reported on your shipments.') }}</p>
    @endif
</header>

<form method="GET" action="{{ route('exceptions.index') }}" class="mb-4 grid gap-3 rounded-2xl border border-line bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Shipment number') }}" class="{{ $input }}" aria-label="{{ __('Shipment number') }}">
    <select name="status" class="{{ $input }}" aria-label="{{ __('Filter by status') }}">
        <option value="">{{ __('All statuses') }}</option>
        @foreach (App\Enums\ExceptionStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ App\Support\Label::of($s->value) }}</option>@endforeach
    </select>
    <select name="severity" class="{{ $input }}" aria-label="{{ __('Severity') }}">
        <option value="">{{ __('All severities') }}</option>
        @foreach (App\Enums\Severity::cases() as $s)<option value="{{ $s->value }}" @selected(request('severity') === $s->value)>{{ App\Support\Label::of($s->value) }}</option>@endforeach
    </select>
    <select name="type" class="{{ $input }}" aria-label="{{ __('Type') }}">
        <option value="">{{ __('All types') }}</option>
        @foreach (App\Enums\ExceptionType::cases() as $t)<option value="{{ $t->value }}" @selected(request('type') === $t->value)>{{ App\Support\Label::of($t->value) }}</option>@endforeach
    </select>
    <div class="flex gap-2">
        <button class="min-h-[44px] flex-1 rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Filter') }}</button>
        <a href="{{ route('exceptions.index') }}" class="flex min-h-[44px] items-center rounded-xl border border-line px-4 text-sm">{{ __('Reset') }}</a>
    </div>
</form>

<div class="overflow-x-auto rounded-2xl border border-line bg-white">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-[#FAF8F2] text-xs uppercase tracking-wider text-muted">
            <tr><th class="p-3">{{ __('Shipment') }}</th><th>{{ __('Type') }}</th><th>{{ __('Severity') }}</th><th>{{ __('Status') }}</th><th>{{ __('Detected') }}</th><th>{{ __('Resolved') }}</th></tr>
        </thead>
        <tbody>
        @forelse ($exceptions as $x)
            <tr class="border-t border-[#ECE8DC]">
                <td class="p-3"><a class="font-semibold underline" href="{{ route('shipments.show', $x->shipment_id) }}">{{ $x->shipment->shipment_number }}</a></td>
                <td>{{ App\Support\Label::of($x->type->value) }}</td>
                <td><x-badge :value="$x->severity->value" /></td>
                <td><x-badge :value="$x->status->value" /></td>
                <td>{{ $x->detected_at->translatedFormat('d M Y H:i') }}</td>
                <td>{{ $x->resolved_at?->translatedFormat('d M Y H:i') ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-8 text-center text-muted">{{ __('No exceptions found.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $exceptions->links() }}</div>
@endsection
