@extends('site.layouts.site')

@php
    $locale = app()->getLocale();
    $inLocale = fn (string $text): bool => $text !== '' && \App\Models\SiteProject::languageOf($text) === $locale;
    $name = $project->text('name');

    // Le texte de la fiche d'abord ; s'il n'est pas dans la langue du visiteur, celui de l'application, traduit.
    $summary = $project->text('summary');
    $summary = $content !== null && ! $inLocale($summary) ? $content['tagline'] : $summary;
    $sections = (array) __('site.projects.sections');
    $sections = $app ? ($sections[$app] ?? $content['services']) : [];
    $paragraphs = $sections !== [] && ! $inLocale($project->text('body')) ? [] : $project->paragraphs();
    $steps = $content['steps'] ?? [];
    $figures = $project->figures() ?: ($content['figures'] ?? []);

    $picture = $project->coverUrl() ?? ($app ? \App\Support\Showcases::logoUrl($app) : $project->logoUrl());
    $primary = match (true) {
        $app !== null => [\App\Support\Showcases::url($app, $locale), __('site.projects.cta_'.$app)],
        $project->safeUrl() !== null => [$project->safeUrl(), __('site.projects.visit')],
        default => null,
    };
    $pageLinks = \App\Support\EntityPages::links(null, $project->scope);
    $lang = fn (string $text): string => $inLocale($text) ? '' : 'lang="'.\App\Models\SiteProject::languageOf($text).'" dir="auto"';
    $heading = 'font-display text-3xl font-extrabold text-ink md:text-4xl';
    $button = 'inline-flex min-h-12 items-center justify-center rounded-full px-7 py-3 text-center font-bold transition';
@endphp

@section('title', $name)
@section('description', $summary !== '' ? $summary : (\Illuminate\Support\Str::limit(strip_tags($project->text('body')), 160) ?: __('site.seo.project', ['name' => $name])))
@if($app)
    @section('og_image', \App\Support\ShowcaseImage::url($app, \App\Support\Showcases::record($app)))
@endif

@section('content')
    <section class="page-hero relative isolate overflow-hidden text-white">
        <div class="page-hero-overlay absolute inset-0 -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-6xl px-4 pb-14 pt-24 md:pb-20 md:pt-32">
            <a href="{{ route('site.projects') }}" class="inline-flex min-h-11 items-center gap-2 text-sm font-bold text-white/85 hover:text-white"><span class="rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('site.projects.title') }}</a>

            <div class="mt-4 grid items-center gap-10 lg:grid-cols-[1.35fr_1fr] lg:gap-14">
                <div class="min-w-0">
                    <p class="flex flex-wrap items-center gap-2 text-xs font-bold">
                        <span class="rounded-full bg-brand-600 px-3 py-1">{{ __('site.projects.status_'.$project->status) }}</span>
                        @if($project->started_year)
                            <span class="rounded-full bg-white/15 px-3 py-1">{{ __('site.projects.since', ['year' => $project->started_year]) }}</span>
                        @endif
                    </p>
                    <h1 class="mt-4 font-display text-4xl font-extrabold leading-[1.05] [overflow-wrap:anywhere] md:text-6xl"><bdi>{{ $name }}</bdi></h1>
                    @if($summary !== '')
                        <p class="mt-5 max-w-xl text-lg leading-8 text-slate-200" {!! $lang($summary) !!}>{{ $summary }}</p>
                    @endif
                    <div class="mt-8 flex flex-wrap gap-3">
                        @if($primary)
                            <a href="{{ $primary[0] }}" class="{{ $button }} bg-brand-600 text-white hover:bg-white hover:text-brand-800">{{ $primary[1] }}</a>
                        @endif
                        <a href="{{ route('site.contact') }}" class="{{ $button }} {{ $primary ? 'border border-white/70 text-white hover:bg-white/10' : 'bg-brand-600 text-white hover:bg-white hover:text-brand-800' }}">{{ __('site.projects.contact') }}</a>
                    </div>
                    @if($pageLinks !== [])
                        <div class="mt-5 flex flex-wrap gap-x-5 text-sm font-bold">
                            @foreach($pageLinks as [$linkLabel, $linkIcon, $linkUrl])
                                <a href="{{ $linkUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center underline underline-offset-4 hover:no-underline">{{ $linkLabel }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if($picture)
                    {{-- Le visuel d'un projet est son logo : montré en entier sur une carte blanche, jamais derrière le texte. --}}
                    <div class="order-first flex aspect-[16/9] w-full max-w-64 items-center justify-center rounded-3xl bg-white p-5 shadow-2xl sm:max-w-sm lg:order-none lg:max-w-none lg:p-8">
                        <img src="{{ $picture }}" alt="" class="max-h-full max-w-full object-contain" loading="eager" decoding="async">
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if($figures !== [])
        <section class="bg-brand-50 py-12" aria-labelledby="project-figures">
            <h2 id="project-figures" class="sr-only">{{ __('site.projects.figures') }}</h2>
            <dl class="mx-auto grid max-w-6xl grid-cols-2 gap-x-6 gap-y-8 px-4 md:grid-cols-4">
                @foreach($figures as $figure)
                    <div class="flex flex-col">
                        <dt class="order-2 mt-1 font-semibold text-slate-800">{{ $figure['label'] }}</dt>
                        <dd class="order-1 font-display text-4xl font-extrabold text-brand-800 md:text-5xl"><bdi>{{ $figure['value'] }}</bdi></dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if($paragraphs !== [])
        <section class="mx-auto max-w-6xl px-4 pt-16 md:pt-20" aria-labelledby="project-about">
            <h2 id="project-about" class="{{ $heading }}">{{ __('site.projects.about') }}</h2>
            <div class="mt-5 max-w-3xl space-y-5 text-lg leading-8 text-slate-700" {!! $lang($project->text('body')) !!}>
                @foreach($paragraphs as $paragraph)
                    <p>{!! nl2br(e($paragraph)) !!}</p>
                @endforeach
            </div>
        </section>
    @elseif($sections !== [])
        <section class="mx-auto max-w-6xl px-4 pt-16 md:pt-20" aria-labelledby="project-about">
            <h2 id="project-about" class="{{ $heading }}">{{ __('site.projects.'.($app === 'academy' ? 'about' : 'offer')) }}</h2>
            <div class="mt-8 grid gap-x-12 gap-y-9 md:grid-cols-2">
                @foreach($sections as $section)
                    <div class="border-t-4 border-brand-600 pt-5">
                        <h3 class="font-display text-xl font-bold text-ink">{{ $section['title'] }}</h3>
                        <p class="mt-2 leading-7 text-slate-700">{{ $section['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if($steps !== [])
        <section class="mx-auto max-w-6xl px-4 pt-16 md:pt-20" aria-labelledby="project-steps">
            <h2 id="project-steps" class="{{ $heading }}">{{ __('site.projects.how') }}</h2>
            <ol class="mt-8 grid gap-8 sm:grid-cols-2 {{ count($steps) === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }}">
                @foreach($steps as $step)
                    <li>
                        <span class="grid h-11 w-11 place-items-center rounded-full bg-brand-600 font-display text-lg font-bold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">{{ $step['title'] }}</h3>
                        <p class="mt-1 leading-7 text-slate-700">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if($team->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4 md:mt-20" aria-labelledby="project-team">
            <h2 id="project-team" class="{{ $heading }}">{{ __('site.projects.team') }}</h2>
            {{-- Le poste seul : le sous-titre de l'organigramme répète le pôle ou nomme le responsable, et se lit comme un second poste. --}}
            <ul class="mt-8 grid grid-cols-2 gap-x-5 gap-y-8 md:grid-cols-3 lg:grid-cols-5">
                @foreach($team as $node)
                    @foreach($node->assignments as $assignment)
                        @php($person = $assignment->person)
                        @continue(! $person)
                        @php($photo = $person->photoUrl())
                        <li class="min-w-0">
                            @if($photo)
                                <img src="{{ $photo }}" alt="" loading="lazy" decoding="async" class="aspect-square w-full rounded-2xl bg-slate-100 object-cover object-top">
                            @else
                                <span class="flex aspect-square w-full items-center justify-center rounded-2xl bg-brand-100 font-display text-5xl font-bold text-brand-800" aria-hidden="true">{{ mb_strtoupper(mb_substr($person->displayName(), 0, 1)) }}</span>
                            @endif
                            <p class="mt-3 font-display font-bold leading-snug text-ink">{{ $person->displayName() }}</p>
                            <p class="text-sm text-slate-600">{{ $node->title }}</p>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </section>
    @endif

    @if($upcomingEvents->isNotEmpty() || $pastEvents->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4" aria-labelledby="project-events">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="project-events" class="{{ $heading }}">{{ __('site.projects.events') }}</h2>
                <a href="{{ route('site.events', ['scope' => $project->scope]) }}" class="inline-flex min-h-11 items-center text-sm font-bold text-brand-600 hover:text-brand-800">{{ __('site.projects.all_events') }} →</a>
            </div>
            @if($upcomingEvents->isNotEmpty())
                <h3 class="mt-5 text-sm font-bold uppercase tracking-wide text-slate-500">{{ __('site.events.upcoming') }}</h3>
                <div class="mt-3 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($upcomingEvents as $event)
                        @include('site.partials.event-card', ['event' => $event])
                    @endforeach
                </div>
            @endif
            @if($pastEvents->isNotEmpty())
                <h3 class="mt-6 text-sm font-bold uppercase tracking-wide text-slate-500">{{ __('site.events.past') }}</h3>
                <div class="mt-3 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($pastEvents as $event)
                        @include('site.partials.event-card', ['event' => $event])
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if($news->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4" aria-labelledby="project-news">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <h2 id="project-news" class="{{ $heading }}">{{ __('site.projects.news') }}</h2>
                <a href="{{ route('site.news', ['scope' => $project->scope]) }}" class="inline-flex min-h-11 items-center text-sm font-bold text-brand-600 hover:text-brand-800">{{ __('site.projects.all_news') }} →</a>
            </div>
            <div class="mt-5 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($news as $item)
                    @include('site.partials.news-card', ['item' => $item])
                @endforeach
            </div>
        </section>
    @endif

    @if($others->isNotEmpty())
        <section class="mx-auto mt-16 max-w-6xl px-4 md:mt-20" aria-labelledby="project-others">
            <h2 id="project-others" class="{{ $heading }}">{{ __('site.projects.others') }}</h2>
            <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($others as $other)
                    @include('site.partials.project-card', ['project' => $other, 'heading' => 'h3'])
                @endforeach
            </div>
        </section>
    @endif
@endsection
