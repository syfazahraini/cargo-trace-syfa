<!DOCTYPE html>
@php $locale = app()->getLocale(); @endphp
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ in_array($locale, config('cargotrace.rtl_locales'), true) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Register · CargoTrace') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.theme')
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F3F0E8] p-6 text-[#12302F]" style="font-family: Inter, sans-serif">
<div class="fixed end-4 top-4 z-10">@include('partials.lang-switch', ['tone' => 'light'])</div>
<form method="POST" action="{{ url('/register') }}" class="w-full max-w-sm space-y-4">
    @csrf
    <input type="hidden" name="role" value="{{ $role }}">
    <a href="{{ route('home') }}" class="text-sm font-medium text-[#0F5A43] underline">← {{ __('Back to home') }}</a>

    <div>
        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-[#5B6E6B]">{{ __('Register as:') }}</p>
        <div class="grid grid-cols-2 gap-2">
            @foreach (['customer', 'operator'] as $r)
                <a href="{{ route('register', ['role' => $r]) }}" @if ($role === $r) aria-current="true" @endif
                   class="flex min-h-[44px] items-center justify-center rounded-xl px-2 text-center text-sm font-semibold {{ $role === $r ? 'bg-[#0F3D3E] text-white' : 'border border-[#CFE8B9] bg-white text-[#0B3B30] hover:bg-[#F2FBE2]' }}">{{ App\Support\Label::of($r) }}</a>
            @endforeach
        </div>
        <p class="mt-2 text-xs text-[#5B6E6B]">{{ $role === 'operator' ? __('Operator accounts must be approved by an administrator.') : __('Customer accounts are active immediately after registering.') }}</p>
    </div>

    <h1 class="text-3xl font-bold" style="font-family: 'Bricolage Grotesque', sans-serif">{{ $role === 'operator' ? __('Create operator account') : __('Create customer account') }}</h1>
    @if ($errors->any())
        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
            <ul class="list-disc ps-4">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @foreach ([['name', 'Full name', 'text'], ['company', 'Company (optional)', 'text'], ['region', 'Region / city', 'text'], ['email', 'Email', 'email'], ['password', 'Password (min. 8 characters)', 'password'], ['password_confirmation', 'Confirm password', 'password']] as [$field, $label, $type])
        <label class="block text-sm font-medium">{{ __($label) }}
            <input type="{{ $type }}" name="{{ $field }}" @if (in_array($type, ['text', 'email'])) value="{{ old($field) }}" @endif @if (! in_array($field, ['company', 'region'], true) || ($field === 'region' && $role === 'operator')) required @endif class="mt-1 min-h-[44px] w-full rounded-xl border border-[#E2DDCF] bg-white px-3">
        </label>
    @endforeach
    <button class="min-h-[44px] w-full rounded-xl bg-[#0F3D3E] font-semibold text-white">{{ __('Register') }}</button>
    <p class="text-sm text-[#5B6E6B]">{{ __('Already registered?') }} <a class="font-semibold text-[#0F3D3E] underline" href="{{ route('login', ['role' => $role]) }}">{{ __('Log in') }}</a></p>
</form>
</body>
</html>
