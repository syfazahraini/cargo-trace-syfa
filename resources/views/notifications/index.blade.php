@extends('layouts.app')
@section('title', __('Notifications'))

@section('content')
@php
    $user = auth()->user();
    $tabs = ['all' => __('All'), 'unread' => __('Unread'), 'read' => __('Read')];
@endphp
<header class="mb-4 flex flex-wrap items-center gap-3">
    <h1 class="flex-1 font-display text-3xl font-bold">{{ __('Notifications') }}</h1>
    @if ($user->isCustomer())
        <a href="{{ route('requests.create') }}" class="flex min-h-[44px] items-center rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Request a shipment') }}</a>
    @endif
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
            <button class="min-h-[44px] rounded-xl border border-line bg-white px-4 text-sm font-medium">{{ __('Mark all as read') }}</button>
        </form>
    @endif
</header>

<nav class="mb-4 flex flex-wrap gap-2" aria-label="{{ __('Notifications') }}">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('notifications.index', $key === 'all' ? [] : ['filter' => $key]) }}" @if ($filter === $key) aria-current="page" @endif
           class="flex min-h-[44px] items-center gap-2 rounded-xl px-4 text-sm font-semibold {{ $filter === $key ? 'bg-ink text-white' : 'border border-[#CFE8B9] bg-white text-[#0B3B30] hover:bg-[#F2FBE2]' }}">
            {{ $key === 'unread' ? '● ' : ($key === 'read' ? '✓ ' : '') }}{{ $label }}@if ($key === 'unread' && $unreadCount > 0)<span class="rounded-full bg-[#F6E85A] px-2 text-xs text-[#0B3B30]">{{ $unreadCount }}</span>@endif
        </a>
    @endforeach
</nav>

@if ($errors->has('request'))
    <p class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $errors->first('request') }}</p>
@endif

<div class="space-y-3">
    @forelse ($notifications as $n)
        @php
            $hasTarget = $n->shipment_id || $n->link;
            $req = $n->shipmentRequest;
            $canReply = $req && $user->isOperator() && $req->operator_id === $user->id
                && in_array($req->status, [App\Enums\RequestStatus::PENDING, App\Enums\RequestStatus::PROCESSING], true);
        @endphp
        <div class="flex items-start gap-3 rounded-2xl border p-4 {{ $n->read_at ? 'border-line bg-white/80' : 'border-[#7FD68F] bg-[#EAF8F0] shadow-sm' }}">
            @if ($n->read_at)
                <span class="mt-1 flex h-6 w-6 flex-none items-center justify-center rounded-full bg-[#E3F2CF] text-xs font-bold text-[#0F5A43]" title="{{ __('Read') }}"><span aria-hidden="true">✓</span><span class="sr-only">{{ __('Read') }}</span></span>
            @else
                <span class="mt-1 flex h-6 w-6 flex-none items-center justify-center rounded-full bg-[#2E9A68] text-xs text-white" title="{{ __('Unread') }}"><span aria-hidden="true">●</span><span class="sr-only">{{ __('Unread') }}</span></span>
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <strong class="text-sm {{ $n->read_at ? 'font-medium text-[#3C5552]' : '' }}">{{ $n->title }}</strong>
                    <span class="rounded-full bg-[#ECE8DC] px-2 py-0.5 text-xs">{{ App\Support\Label::of($n->type) }}</span>
                    <span class="text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                <p class="text-sm text-muted">{{ $n->message }}</p>
                @if ($req)
                    <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted">{{ __('Request status') }}: <x-badge :value="$req->status->value" />
                        @if ($req->response_note)<span>{{ $req->response_note }}</span>@endif
                        @if ($req->shipment_id)<a class="font-semibold underline" href="{{ route('shipments.show', $req->shipment_id) }}">{{ $req->shipment?->shipment_number }}</a>@endif
                    </p>
                @endif

                @if ($canReply)
                    <details class="mt-2">
                        <summary class="inline-flex min-h-[44px] cursor-pointer items-center rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Reply') }}</summary>
                        <div class="mt-2 flex flex-wrap items-start gap-2 rounded-xl border border-line bg-white p-3">
                            @if ($req->status === App\Enums\RequestStatus::PENDING)
                                <form method="POST" action="{{ route('requests.process', $req) }}">@csrf @method('PATCH')
                                    <button class="min-h-[44px] rounded-lg border border-[#2E9A68] bg-[#EAF8F0] px-4 text-sm font-semibold text-[#0F5A43]">{{ __('In process') }}</button>
                                </form>
                            @endif
                            <a href="{{ route('shipments.create', ['request' => $req->id]) }}" class="flex min-h-[44px] items-center rounded-lg bg-[#2E9A68] px-4 text-sm font-semibold text-white">{{ __('Accept and create shipment') }}</a>
                            <form method="POST" action="{{ route('requests.reject', $req) }}" class="flex min-w-[240px] flex-1 gap-1">@csrf @method('PATCH')
                                <input name="response_note" maxlength="500" placeholder="{{ __('Reason (optional)') }}" aria-label="{{ __('Reason (optional)') }}" class="min-h-[44px] min-w-0 flex-1 rounded-lg border border-line px-2 text-sm">
                                <button class="min-h-[44px] rounded-lg border border-red-300 px-4 text-sm font-semibold text-red-700">{{ __('Reject') }}</button>
                            </form>
                        </div>
                    </details>
                @endif
            </div>
            @if ($hasTarget || ! $n->read_at)
                <form method="POST" action="{{ route('notifications.read', $n) }}">
                    @csrf @method('PATCH')
                    <button class="min-h-[44px] rounded-lg border border-line bg-white px-3 text-xs font-medium">{{ $hasTarget ? __('Open') : __('Mark read') }}</button>
                </form>
            @endif
        </div>
    @empty
        <p class="rounded-2xl border border-line bg-white p-8 text-center text-muted">{{ __('You have no notifications.') }}</p>
    @endforelse
</div>
<div class="mt-4">{{ $notifications->links() }}</div>
@endsection
