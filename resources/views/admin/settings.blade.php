@extends('layouts.app')
@section('title', __('Delay rule'))

@section('content')
@php
    $tiles = [
        [__('LOW severity up to (hours)'), rtrim(rtrim(number_format($cfg['low_max'], 2, '.', ''), '0'), '.').' h'],
        [__('MEDIUM severity up to (hours); above this is HIGH'), rtrim(rtrim(number_format($cfg['medium_max'], 2, '.', ''), '0'), '.').' h'],
        [__('Group alert threshold (hours)'), rtrim(rtrim(number_format($cfg['threshold'], 2, '.', ''), '0'), '.').' h'],
        [__('Count shipments past their expected arrival as delayed (re-checked every hour)'), $cfg['auto_overdue'] ? __('Yes') : __('No')],
    ];
@endphp
<h1 class="mb-1 font-display text-3xl font-bold">{{ __('Delay rule') }}</h1>
<p class="mb-1 max-w-2xl text-sm text-muted">{{ __('Delayed when the ETA is later than the expected arrival.') }}</p>
<p class="mb-4 max-w-2xl rounded-xl border border-[#CFE8B9] bg-white/70 px-4 py-2 text-sm font-medium text-[#0F5A43]">{{ __('These rules are set by the system and cannot be changed here.') }}</p>

<div class="grid max-w-4xl gap-4 sm:grid-cols-2">
    @foreach ($tiles as [$label, $value])
        <div class="rounded-2xl border border-line bg-white p-5">
            <dt class="text-sm font-medium text-muted">{{ $label }}</dt>
            <dd class="mt-2 font-display text-4xl font-bold text-[#0B3B30]">{{ $value }}</dd>
        </div>
    @endforeach
</div>
@endsection
