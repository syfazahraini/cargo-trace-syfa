@props(['value'])
@php
    $map = [
        'CREATED' => 'bg-slate-100 text-slate-700', 'BOOKED' => 'bg-sky-100 text-sky-800',
        'PICKED_UP' => 'bg-teal-100 text-teal-800', 'IN_TRANSIT' => 'bg-cyan-100 text-cyan-900',
        'DELIVERED' => 'bg-green-100 text-green-800', 'CANCELLED' => 'bg-stone-200 text-stone-700',
        'LOW' => 'bg-lime-100 text-lime-800', 'MEDIUM' => 'bg-amber-100 text-amber-800', 'HIGH' => 'bg-red-100 text-red-800',
        'OPEN' => 'bg-red-100 text-red-800', 'INVESTIGATING' => 'bg-amber-100 text-amber-800', 'RESOLVED' => 'bg-green-100 text-green-800',
        'SEA' => 'bg-cyan-100 text-cyan-900', 'AIR' => 'bg-violet-100 text-violet-800', 'LAND' => 'bg-orange-100 text-orange-800',
        'DELAYED' => 'bg-red-100 text-red-800', 'ON_TIME' => 'bg-green-100 text-green-800',
        'PENDING' => 'bg-amber-100 text-amber-800', 'PROCESSING' => 'bg-sky-100 text-sky-800', 'ACCEPTED' => 'bg-green-100 text-green-800', 'REJECTED' => 'bg-red-100 text-red-800',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold '.($map[$value] ?? 'bg-slate-100 text-slate-700')]) }}>{{ App\Support\Label::of($value) }}</span>
