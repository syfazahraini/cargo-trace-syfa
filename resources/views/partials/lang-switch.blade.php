{{-- Language switcher (10 languages). $tone = 'dark' (sidebar) or 'light' (login/register pages) --}}
@php $tone = $tone ?? 'dark'; @endphp
<label class="flex items-center gap-2 text-xs {{ $tone === 'dark' ? 'text-[#DDF3E6]' : 'text-[#5B6E6B]' }}">
    <span>{{ __('Language') }}:</span>
    <select aria-label="{{ __('Language') }}" onchange="if (this.value) { window.location.href = this.value; }"
            class="min-h-[44px] flex-1 rounded-lg border px-2 text-sm font-semibold {{ $tone === 'dark' ? 'border-[#2F6B69] bg-[#0B3B30] text-white' : 'border-[#CFE8B9] bg-white text-[#0B3B30]' }}">
        @foreach (config('cargotrace.locale_names') as $code => $name)
            <option value="{{ route('locale', $code) }}" @selected(app()->getLocale() === $code)>{{ $name }}</option>
        @endforeach
    </select>
</label>
