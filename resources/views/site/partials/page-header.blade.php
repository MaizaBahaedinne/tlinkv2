@php
    $image = $image ?? asset('hero/hero-main.webp');
    $kicker = $kicker ?? __('site.name');
    $compact = $compact ?? false;
@endphp
{{-- En-tête immersif commun : photographie, voile noir et rouge, grand titre blanc. $compact : pages de liste, où le contenu doit apparaître sans défiler. --}}
<section class="page-hero relative isolate overflow-hidden text-white">
    @if($compact)
        {{-- Sur mobile, le recadrage de la photo coupait visages et logos : le fond aux couleurs de la marque la remplace, et rien n'est téléchargé. --}}
        <picture>
            <source media="(max-width: 767px)" srcset="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">
            <img src="{{ $image }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover object-[50%_28%] max-md:hidden" loading="eager" decoding="async">
        </picture>
    @else
        <img src="{{ $image }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover object-[50%_28%]" loading="eager" decoding="async">
    @endif
    <div class="page-hero-overlay absolute inset-0 -z-10" aria-hidden="true"></div>
    <div class="mx-auto max-w-6xl px-4 {{ $compact ? 'pb-6 pt-[5.5rem] md:pb-12 md:pt-32' : 'pb-14 pt-32 md:pb-20 md:pt-44' }}">
        <p class="hero-kicker inline-flex items-center gap-3 text-xs font-extrabold uppercase tracking-[0.22em] text-white">
            <span class="h-1 w-10 rounded-full bg-brand-600" aria-hidden="true"></span>{{ $kicker }}
        </p>
        <h1 class="hero-title max-w-4xl font-display text-4xl font-extrabold leading-[1.05] {{ $compact ? 'mt-2 md:mt-3 md:text-5xl' : 'mt-4 md:text-6xl' }}">{{ $title }}</h1>
        @isset($intro)
            <p class="hero-subtitle max-w-2xl text-slate-200 {{ $compact ? 'mt-2 md:mt-3 md:text-lg' : 'mt-5 text-lg md:text-xl' }}">{{ $intro }}</p>
        @endisset
    </div>
</section>
