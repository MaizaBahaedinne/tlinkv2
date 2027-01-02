@extends('site.layouts.site')

@section('title', __('site.seo.titles.events'))
@section('description', __('site.seo.events'))
@section('flush_footer', '1')

@section('content')
    @include('site.partials.page-header', [
        'title' => __('site.events.title'),
        'intro' => __('site.events.intro'),
        'kicker' => __('site.events.kicker'),
        'image' => $site->heroImage('hero_bg_main', asset('hero/hero-main.webp')),
        'compact' => true,
    ])

    <section class="bg-white pb-14 pt-6 md:pb-20 md:pt-10">
        <div class="mx-auto max-w-6xl px-4">
            @include('site.partials.scope-filter', ['routeName' => 'site.events', 'scope' => $scope])

            <h2 class="mt-6 font-display text-2xl font-extrabold text-ink md:mt-8 md:text-4xl">{{ __('site.events.upcoming') }}</h2>
            <div class="mt-4 md:mt-6">
                @if($upcoming->isNotEmpty())
                    <div class="grid gap-4 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                        @foreach($upcoming as $event)
                            @include('site.partials.event-card', ['event' => $event])
                        @endforeach
                    </div>
                @else
                    @include('site.partials.empty-state', [
                        'title' => __('site.events.empty_title'),
                        'text' => __($scope === null ? 'site.events.empty_text' : 'site.events.empty_scope'),
                        'action' => $scope === null ? [route('site.about').'#newsletter', __('site.home.notify_me')] : [route('site.events'), __('site.see_all')],
                        'secondary' => $past->isNotEmpty() ? ['#passes', __('site.events.see_past')] : null,
                    ])
                @endif
            </div>
        </div>
    </section>

    @if($past->isNotEmpty())
        <section id="passes" class="scroll-mt-16 bg-brand-50 py-14 md:py-20">
            <div class="mx-auto max-w-6xl px-4">
                <h2 class="font-display text-2xl font-extrabold text-ink md:text-4xl">{{ __('site.events.past') }}</h2>
                <div class="mt-4 grid gap-4 md:mt-6 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                    @foreach($past as $event)
                        @include('site.partials.event-card', ['event' => $event])
                    @endforeach
                </div>
                {{ $past->fragment('passes')->links('site.partials.pagination') }}
            </div>
        </section>
    @endif
@endsection
