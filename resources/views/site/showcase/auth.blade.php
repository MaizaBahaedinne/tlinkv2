{{-- Connexion ou inscription ($mode) d'une application ou d'un projet, à ses couleurs. Le compte est celui de T.Link. --}}
@php
    $locale = app()->getLocale();
    $locales = config('site.locales');
    $isLogin = $mode === 'login';
    $button = 'site-btn inline-flex min-h-12 w-full items-center justify-center gap-3 rounded-full px-7 py-3 font-bold';
    $switchUrl = $isLogin ? \App\Support\ShowcaseAccount::registerUrl($key, $locale) : \App\Support\ShowcaseAccount::loginUrl($key, $locale);
    $fields = $isLogin
        ? ['email' => ['email', 'email'], 'password' => ['password', 'current-password']]
        : ['first_name' => ['text', 'given-name'], 'last_name' => ['text', 'family-name'], 'email' => ['email', 'email'], 'password' => ['password', 'new-password'], 'password_confirmation' => ['password', 'new-password']];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locales[$locale]['dir'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, follow">
    @include('partials.favicons', \App\Support\Showcases::isApp($key) ? ['defaultIconSet' => \App\Support\Showcases::APPS[$key]['icon']] : [])
    <title>{{ __('showcase.auth.'.$mode.'_title') }} · {{ $name }}</title>
    @vite(['resources/css/site.css'])
    @include('site.showcase.partials.theme')
</head>
<body class="min-h-screen bg-white font-sans text-slate-800 antialiased">
<div class="lg:grid lg:min-h-screen lg:grid-cols-2">
    <header class="showcase-hero relative isolate overflow-hidden text-white">
        @if($cover)<img src="{{ $cover }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover" decoding="async">@endif
        <div class="showcase-hero-overlay absolute inset-0 -z-10" aria-hidden="true"></div>
        <div class="mx-auto flex h-full max-w-xl flex-col gap-6 px-4 py-6 lg:px-12 lg:py-12">
            <div class="flex flex-wrap items-center justify-between gap-x-4">
                <a href="{{ \App\Support\Showcases::url($key, $locale) }}" class="inline-flex min-h-11 items-center gap-2 font-semibold hover:underline"><span aria-hidden="true" class="rtl:-scale-x-100">←</span> {{ __('showcase.auth.back', ['name' => $name]) }}</a>
                <ul class="flex gap-1 text-sm font-bold" aria-label="{{ __('site.language') }}">
                    @foreach($locales as $code => $meta)
                        <li><a href="{{ request()->fullUrlWithQuery(['langue' => $code]) }}" lang="{{ $code }}" hreflang="{{ $code }}" aria-label="{{ $meta['name'] }}" @if($code === $locale) aria-current="true" @endif class="grid h-11 w-11 place-items-center rounded-full {{ $code === $locale ? 'bg-white text-brand-900' : 'hover:bg-white/15' }}">{{ strtoupper($code) }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="flex items-center gap-4 lg:my-auto lg:block">
                @if($logo)<span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-white p-2 lg:mb-8 lg:h-32 lg:w-32 lg:rounded-[2rem] lg:p-5"><img src="{{ $logo }}" alt="" class="max-h-full max-w-full object-contain"></span>@endif
                <div class="min-w-0">
                    <p class="font-display text-2xl font-extrabold leading-tight [overflow-wrap:anywhere] lg:text-5xl"><bdi>{{ $name }}</bdi></p>
                    <p class="mt-1 font-semibold text-white/90 lg:mt-3"><bdi lang="en">{{ __('showcase.by') }}</bdi></p>
                    @if($tagline !== '')<p class="mt-5 hidden text-xl lg:block">{{ $tagline }}</p>@endif
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-md px-4 py-10 lg:self-center">
        <h1 class="font-display text-3xl font-extrabold text-ink">{{ __('showcase.auth.'.$mode.'_title') }}</h1>
        <p class="mt-2 leading-7 text-slate-700">{{ __('showcase.auth.'.$mode.'_text', ['name' => $name]) }}</p>

        @if(session('status'))<p role="status" class="mt-5 rounded-2xl bg-emerald-50 p-4 font-semibold text-emerald-800">{{ session('status') }}</p>@endif

        @foreach($providers as $provider => $label)
            <a href="{{ \App\Support\ShowcaseAccount::viaAppUrl('social.redirect', ['provider' => $provider], $key, $locale) }}" rel="nofollow" class="{{ $button }} mt-7 border border-slate-300 text-ink hover:bg-slate-50">
                <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
                {{ __('showcase.auth.with', ['provider' => $label]) }}
            </a>
            @if($loop->last)<p class="mt-6 flex items-center gap-3 text-sm text-slate-600 before:h-px before:flex-1 before:bg-slate-200 after:h-px after:flex-1 after:bg-slate-200">{{ __('showcase.auth.or') }}</p>@endif
        @endforeach

        <form method="post" action="{{ request()->url() }}" class="mt-6 grid gap-5 {{ $isLogin ? '' : 'sm:grid-cols-2' }}">
            @csrf
            <input type="hidden" name="langue" value="{{ $locale }}">
            @unless($isLogin)<div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>@endunless
            @foreach($fields as $field => [$type, $autocomplete])
                @php($describedBy = trim(($errors->has($field) ? "e-$field " : '').(! $isLogin && $field === 'password' ? 'h-password' : '')))
                <div class="{{ in_array($field, ['first_name', 'last_name'], true) ? '' : 'sm:col-span-full' }}">
                    <label for="f-{{ $field }}" class="text-sm font-bold text-ink">{{ __('showcase.auth.'.$field) }}</label>
                    <input id="f-{{ $field }}" type="{{ $type }}" name="{{ $field }}" @if($type !== 'password') value="{{ old($field) }}" @endif required maxlength="{{ $type === 'text' ? 120 : 255 }}" autocomplete="{{ $autocomplete }}" @if($type !== 'text') dir="ltr" @endif @error($field) aria-invalid="true" @enderror @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif class="site-input rtl:text-right">
                    @if(! $isLogin && $field === 'password')<p id="h-password" class="mt-1 text-sm text-slate-600">{{ __('showcase.auth.password_hint') }}</p>@endif
                    @error($field)<p id="e-{{ $field }}" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div class="flex flex-wrap items-center justify-between gap-x-4 text-sm sm:col-span-full">
                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2"><input type="checkbox" data-show-password class="h-5 w-5 accent-brand-600"> {{ __('showcase.auth.show') }}</label>
                @if($isLogin)<label class="inline-flex min-h-11 cursor-pointer items-center gap-2"><input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-5 w-5 accent-brand-600"> {{ __('showcase.auth.remember') }}</label>@endif
            </div>
            <button type="submit" class="{{ $button }} cursor-pointer bg-brand-600 text-white hover:bg-brand-800 sm:col-span-full">{{ __('showcase.auth.'.$mode) }}</button>
        </form>

        <div class="mt-5 text-center">
            @if($isLogin)<p><a href="{{ \App\Support\ShowcaseAccount::viaAppUrl('password.request', [], $key, $locale) }}" class="inline-flex min-h-11 items-center font-semibold text-brand-800 hover:underline">{{ __('showcase.auth.forgot') }}</a></p>@endif
            <p class="text-slate-700">{{ __('showcase.auth.'.($isLogin ? 'no_account' : 'has_account')) }} <a href="{{ $switchUrl }}" class="inline-flex min-h-11 items-center font-bold text-brand-800 hover:underline">{{ __('showcase.auth.'.($isLogin ? 'register' : 'login')) }}</a></p>
        </div>
    </main>
</div>
<script>
    document.querySelector('[data-show-password]').addEventListener('change', function () {
        var shown = this.checked;
        document.querySelectorAll('input[autocomplete$="password"]').forEach(function (input) { input.type = shown ? 'text' : 'password'; });
    });
</script>
</body>
</html>
