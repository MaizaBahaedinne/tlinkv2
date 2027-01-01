{{-- Page vitrine d'une application ou d'un projet : une seule page, sa couleur, son logo, et « By Tunivisions Foundation » toujours visible. --}}
@php
    $locale = app()->getLocale();
    $locales = config('site.locales');
    $urls = collect($locales)->map(fn ($meta, $code) => \App\Support\Showcases::url($key, $code));
    $foundationUrl = route('site.home', ['locale' => $locale]);
    $description = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($content['tagline'] ?: $content['action']), 160);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locales[$locale]['dir'] }}">
<head>
    @include('partials.google-tag')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicons', \App\Support\Showcases::isApp($key) ? ['defaultIconSet' => \App\Support\Showcases::APPS[$key]['icon']] : [])
    <title>{{ $name }} · {{ __('site.name') }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="{{ $urls[$locale] }}">
    @foreach($urls as $code => $url)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $urls[config('site.default_locale')] }}">
    <meta property="og:site_name" content="{{ $name }}">
    <meta property="og:title" content="{{ $name }} · {{ __('site.name') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $urls[$locale] }}">
    <meta property="og:image" content="{{ url($cover ?? asset('hero/hero-main.webp')) }}">
    <meta property="og:locale" content="{{ \App\Support\Seo::OG_LOCALES[$locale] ?? $locale }}">
    <meta name="twitter:card" content="summary_large_image">
    <script type="application/ld+json">{!! \App\Support\Seo::jsonLd($site, $schema) !!}</script>
    @vite(['resources/css/site.css', 'resources/js/site.js'])
    <style>
        /* Couleur du projet : les nuances en sont déduites. */
        :root {
            --color-brand-600: {{ $color }};
            --color-brand-800: color-mix(in srgb, {{ $color }} 78%, #000);
            --color-brand-900: color-mix(in srgb, {{ $color }} 52%, #000);
            --color-brand-400: color-mix(in srgb, {{ $color }} 45%, #fff);
            --color-brand-100: color-mix(in srgb, {{ $color }} 13%, #fff);
            --color-brand-50: color-mix(in srgb, {{ $color }} 4%, #fff);
        }
    </style>
    <script>
        document.documentElement.classList.add('js-anim');
        setTimeout(function () { if (!window.siteAnimationsReady) { document.documentElement.classList.add('no-reveal'); } }, 2500);
    </script>
</head>
<body class="min-h-screen bg-white font-sans text-slate-800 antialiased">
    @include('partials.google-tag-noscript')
    <a href="#contenu" class="sr-only focus:not-sr-only focus:absolute focus:start-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">{{ __('site.skip') }}</a>

    <header id="site-header" class="sticky top-0 z-40 border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-2">
            <div class="flex min-w-0 items-center gap-3">
                @if($logo)
                    <a href="#top" class="shrink-0" aria-label="{{ $name }}"><img src="{{ $logo }}" alt="" class="h-10 w-auto max-w-24 object-contain"></a>
                @endif
                <div class="min-w-0 leading-tight">
                    <p class="truncate font-display font-bold text-ink"><bdi>{{ $name }}</bdi></p>
                    <a href="{{ $foundationUrl }}" title="{{ __('showcase.by_link') }}" class="block truncate py-1 text-xs font-semibold text-slate-600 hover:text-brand-600"><bdi lang="en">{{ __('showcase.by') }}</bdi></a>
                </div>
            </div>

            <nav class="ms-auto hidden items-center lg:flex" aria-label="{{ __('showcase.menu') }}">
                @foreach($sections as $anchor => $label)
                    <a href="#{{ $anchor }}" class="rounded-full px-3 py-3 text-sm font-semibold text-slate-700 hover:bg-brand-50 hover:text-brand-800">{{ $label }}</a>
                @endforeach
            </nav>

            <details class="relative ms-auto lg:ms-0" data-menu>
                <summary class="flex h-11 cursor-pointer list-none items-center rounded-full px-3 text-sm font-bold text-slate-700 hover:bg-slate-100 [&::-webkit-details-marker]:hidden" aria-label="{{ __('site.language') }}">{{ strtoupper($locale) }}</summary>
                <ul class="absolute end-0 z-50 mt-2 min-w-40 overflow-hidden rounded-2xl border border-slate-200 bg-white py-1 shadow-xl">
                    @foreach($locales as $code => $meta)
                        <li><a href="{{ $urls[$code] }}" hreflang="{{ $code }}" lang="{{ $code }}" @if($code === $locale) aria-current="true" @endif class="block px-4 py-3 text-sm {{ $code === $locale ? 'bg-brand-50 font-bold text-brand-800' : 'text-slate-700 hover:bg-slate-100' }}">{{ $meta['name'] }}</a></li>
                    @endforeach
                </ul>
            </details>

            <details class="relative lg:hidden" data-menu>
                <summary class="grid h-11 w-11 cursor-pointer list-none place-items-center rounded-full text-slate-700 hover:bg-slate-100 [&::-webkit-details-marker]:hidden" aria-label="{{ __('showcase.menu') }}">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </summary>
                <nav class="absolute end-0 z-50 mt-2 grid w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl" aria-label="{{ __('showcase.menu') }}">
                    @foreach($sections as $anchor => $label)
                        <a href="#{{ $anchor }}" class="rounded-xl px-4 py-3 font-semibold text-slate-700 hover:bg-brand-50">{{ $label }}</a>
                    @endforeach
                </nav>
            </details>
        </div>
    </header>

    <main id="contenu">@yield('content')</main>

    <footer class="bg-ink text-slate-300">
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="font-display text-2xl font-bold text-white"><bdi>{{ $name }}</bdi></p>
                <a href="{{ $foundationUrl }}" class="mt-4 inline-flex items-center gap-4" aria-label="{{ __('showcase.by_link') }}">
                    <span lang="en" dir="ltr" class="text-sm font-semibold text-white">{{ __('showcase.by') }}</span>
                    <img src="{{ asset('logoFondation-white.webp') }}" alt="" class="h-10 w-auto" loading="lazy">
                </a>
            </div>
            <ul class="flex flex-wrap gap-x-5 font-semibold text-white">
                @if($loginUrl)
                    @guest<li><a href="{{ $loginUrl }}" class="inline-flex min-h-11 items-center hover:underline">{{ __('site.showcase.login') }}</a></li>@endguest
                @endif
                @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram'] as $network => $label)
                    @if($content['contact'][$network] !== '')<li><a href="{{ $content['contact'][$network] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center hover:underline">{{ $label }}</a></li>@endif
                @endforeach
                <li><a href="#contact" class="inline-flex min-h-11 items-center hover:underline">{{ __('showcase.nav.contact') }}</a></li>
            </ul>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-5 text-sm md:flex-row md:justify-between">
                <p>© {{ now()->year }} {{ __('site.name') }}. {{ __('site.footer.rights') }}</p>
                <p lang="en" dir="ltr">Made with love by <a href="https://www.persomy.com/" target="_blank" rel="noopener" class="inline-block py-2 font-bold text-white underline underline-offset-4">persomy.com</a></p>
            </div>
        </div>
    </footer>
    <script>
        // Les menus se ferment après un choix, au clic ailleurs ou avec Échap.
        (function () {
            var menus = document.querySelectorAll('[data-menu]');
            document.addEventListener('click', function (event) { menus.forEach(function (menu) { if (!menu.contains(event.target) || event.target.closest('a')) { menu.open = false; } }); });
            document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { menus.forEach(function (menu) { menu.open = false; }); } });
        })();
    </script>
    @include('partials.impersonation-banner')
    @include('partials.role-simulation-banner')
</body>
</html>
