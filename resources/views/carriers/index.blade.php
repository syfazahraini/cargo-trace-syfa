@extends('layouts.app')
@section('title', __('Carriers'))

@section('content')
@php $input = 'mt-1 min-h-[44px] w-full rounded-xl border border-line bg-white px-3 text-sm'; @endphp
<h1 class="mb-4 font-display text-3xl font-bold">{{ __('Carriers') }}</h1>

@if (auth()->user()->isAdmin())
<form method="POST" action="{{ route('carriers.store') }}" class="mb-4 grid gap-3 rounded-2xl border border-line bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
    @csrf
    <label class="text-sm font-medium">{{ __('Name') }}<input name="name" required value="{{ old('name') }}" class="{{ $input }}"></label>
    <label class="text-sm font-medium">{{ __('Code') }}<input name="code" required maxlength="12" value="{{ old('code') }}" class="{{ $input }}"></label>
    <label class="text-sm font-medium">{{ __('Mode') }}
        <select name="mode" class="{{ $input }}">@foreach (App\Enums\TransportMode::cases() as $m)<option value="{{ $m->value }}">{{ App\Support\Label::of($m->value) }}</option>@endforeach</select>
    </label>
    <label class="text-sm font-medium">{{ __('Contact email') }}<input type="email" name="contact_email" value="{{ old('contact_email') }}" class="{{ $input }}"></label>
    <div class="flex items-end"><button class="min-h-[44px] w-full rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Add carrier') }}</button></div>
</form>
@endif

<div class="overflow-x-auto rounded-2xl border border-line bg-white">
    <table class="w-full min-w-[760px] text-left text-sm">
        <thead class="bg-[#FAF8F2] text-xs uppercase tracking-wider text-muted">
            <tr><th class="p-3">{{ __('Name') }}</th><th>{{ __('Code') }}</th><th>{{ __('Mode') }}</th><th>{{ __('Contact') }}</th><th>{{ __('Shipments') }}</th><th>{{ __('Active') }}</th>@if (auth()->user()->isAdmin())<th></th>@endif</tr>
        </thead>
        <tbody>
        @foreach ($carriers as $c)
            <tr class="border-t border-[#ECE8DC]">
                <td class="p-3 font-semibold">{{ $c->name }}</td><td>{{ $c->code }}</td><td><x-badge :value="$c->mode->value" /></td>
                <td>{{ $c->contact_email ?? '-' }}</td><td>{{ $c->shipments_count }}</td><td>{{ $c->is_active ? __('Yes') : __('No') }}</td>
                @if (auth()->user()->isAdmin())
                <td>
                    <div class="flex gap-2 py-2">
                        <form method="POST" action="{{ route('carriers.update', $c) }}">
                            @csrf @method('PUT')
                            <input type="hidden" name="name" value="{{ $c->name }}"><input type="hidden" name="code" value="{{ $c->code }}">
                            <input type="hidden" name="mode" value="{{ $c->mode->value }}"><input type="hidden" name="contact_email" value="{{ $c->contact_email }}">
                            <input type="hidden" name="is_active" value="{{ $c->is_active ? 0 : 1 }}">
                            <button class="min-h-[44px] rounded-lg border border-line px-3 text-xs font-medium">{{ $c->is_active ? __('Deactivate') : __('Activate') }}</button>
                        </form>
                        <form method="POST" action="{{ route('carriers.destroy', $c) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this carrier?')) }})">
                            @csrf @method('DELETE')
                            <button class="min-h-[44px] rounded-lg border border-red-300 px-3 text-xs font-medium text-red-700">{{ __('Delete') }}</button>
                        </form>
                    </div>
                </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $carriers->links() }}</div>
@endsection
