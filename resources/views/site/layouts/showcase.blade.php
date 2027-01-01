{{-- Page vitrine d'une application ou d'un projet : une seule page, sa couleur, son logo, et « By Tunivisions Foundation » toujours visible. --}}
@php
    $locale = app()->getLocale();
    $locales = config('site.locales');
    $urls = collect($locales)->map(fn ($meta, $code) => \App\Support\Showcases::url($key, $code));
    $foundationUrl = route('site.home', ['locale' => $locale]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locales[$locale]['dir'] }}">
<head>
    @include('partials.google-tag')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.favicons', \App\Support\Showcases::isApp($key) ? ['defaultIconSet' => \App\Support\Showcases::APPS[$key]['icon']] : [])
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="{{ $urls[$locale] }}">
    @foreach($urls as $code => $url)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ $urls[config('site.default_locale')] }}">
    <meta property="og:site_name" content="{{ $name }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $urls[$locale] }}">
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="{{ \App\Support\ShowcaseImage::WIDTH }}">
    <meta property="og:image:height" content="{{ \App\Support\ShowcaseImage::HEIGHT }}">
    <meta property="og:image:alt" content="{{ $name }}, {{ __('showcase.by') }}">
    <meta property="og:locale" content="{{ \App\Support\Seo::OG_LOCALES[$locale] ?? $locale }}">
    @foreach(array_diff_key(\App\Support\Seo::OG_LOCALES, [$locale => '']) as $alternate)
        <meta property="og:locale:alternate" content="{{ $alternate }}">
    @endforeach
    @foreach($content['social'] as $profileUrl)
        <meta property="og:see_also" content="{{ $profileUrl }}">
    @endforeach
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $image }}">
    <meta name="twitter:image:alt" content="{{ $name }}, {{ __('showcase.by') }}">
    <script type="application/ld+json">{!! \App\Support\Seo::jsonLd($site, $schema) !!}</script>
    @vite(['resources/css/site.css', 'resources/js/site.js'])
    @include('site.showcase.partials.theme')
    <script>
        document.documentElement.classList.add('js-anim');
        setTimeout(function () { if (!window.siteAnimationsReady) { document.documentElement.classList.add('no-reveal'); } }, 2500);
    </script>
</head>
<body id="top" class="min-h-screen bg-white font-sans text-slate-800 antialiased">
    @include('partials.google-tag-noscript')
    <a href="#contenu" class="sr-only focus:not-sr-only focus:absolute focus:start-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">{{ __('site.skip') }}</a>

    @include('site.partials.navbar', [
        'links' => collect($sections)->map(fn (string $label, string $anchor): array => ['#'.$anchor, $label, false])->values()->all(),
        'languages' => $urls,
        'joinUrl' => $registerUrl,
        'project' => ['key' => $key, 'name' => $name, 'logo' => $logo, 'hasPhoto' => $cover !== null, 'foundationUrl' => $foundationUrl],
    ])

    <main id="contenu">@yield('content')</main>

    @include('site.showcase.partials.footer')
    @include('partials.impersonation-banner')
    @include('partials.role-simulation-banner')
</body>
</html>
