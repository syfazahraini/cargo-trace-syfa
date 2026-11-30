@extends('layouts.app')
@section('title', __('Audit Log'))

@section('content')
<header class="mb-4 flex flex-wrap items-center gap-3">
    <h1 class="flex-1 font-display text-3xl font-bold">{{ __('Audit log') }}</h1>
    <form method="GET" class="flex gap-2">
        <select name="entity" class="min-h-[44px] rounded-xl border border-line bg-white px-3 text-sm" aria-label="{{ __('Filter by entity') }}">
            <option value="">{{ __('All entities') }}</option>
            @foreach ($entities as $e)<option value="{{ $e }}" @selected(request('entity') === $e)>{{ $e }}</option>@endforeach
        </select>
        <button class="min-h-[44px] rounded-xl bg-ink px-4 text-sm font-semibold text-white">{{ __('Filter') }}</button>
    </form>
</header>
<div class="overflow-x-auto rounded-2xl border border-line bg-white">
    <table class="w-full min-w-[860px] text-left text-sm">
        <thead class="bg-[#FAF8F2] text-xs uppercase tracking-wider text-muted">
            <tr><th class="p-3">{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('Action') }}</th><th>{{ __('Entity') }}</th><th>{{ __('Change') }}</th><th>IP</th></tr>
        </thead>
        <tbody>
        @forelse ($logs as $log)
            <tr class="border-t border-[#ECE8DC] align-top">
                <td class="p-3 whitespace-nowrap">{{ $log->created_at->translatedFormat('d M Y H:i') }}</td>
                <td>{{ $log->user?->name ?? 'system' }}</td>
                <td><code class="rounded bg-[#ECE8DC] px-1.5 py-0.5 text-xs">{{ $log->action }}</code></td>
                <td>{{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}</td>
                <td class="max-w-xs text-xs text-muted">
                    @if ($log->old_values)<div>{{ __('Before') }}: {{ json_encode($log->old_values) }}</div>@endif
                    @if ($log->new_values)<div>{{ __('After') }}: {{ json_encode($log->new_values) }}</div>@endif
                </td>
                <td class="text-xs">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-8 text-center text-muted">{{ __('No audit entries yet.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
