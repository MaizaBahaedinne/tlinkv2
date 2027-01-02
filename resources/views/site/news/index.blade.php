@extends('site.layouts.site')

@section('title', __('site.seo.titles.news'))
@section('description', __('site.seo.news'))
@section('flush_footer', '1')

@section('content')
    @include('site.partials.page-header', [
        'title' => __('site.news.title'),
        'intro' => __('site.news.intro'),
        'image' => $site->heroImage('hero_bg_mark_a', asset('hero/hero-mark-a.webp')),
        'compact' => true,
    ])

    <section class="bg-white pb-14 pt-6 md:pb-20 md:pt-10">
        <div class="mx-auto max-w-6xl px-4">
            @include('site.partials.scope-filter', ['routeName' => 'site.news', 'scope' => $scope])
            <h2 class="sr-only">{{ __('site.news.list') }}</h2>

            @if($latest === null)
                <div class="mt-6">
                    @include('site.partials.empty-state', [
                        'icon' => 'news',
                        'title' => __('site.home.no_news'),
                        'action' => $scope === null ? [route('site.events'), __('site.events.title')] : [route('site.news'), __('site.see_all')],
                    ])
                </div>
            @else
                <div class="mt-5 grid gap-4 md:mt-8 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                    @if($news->onFirstPage())
                        <div class="grid md:col-span-2 lg:col-span-3">@include('site.partials.news-card', ['item' => $latest, 'large' => true])</div>
                    @endif
                    @foreach($news as $item)
                        @include('site.partials.news-card', ['item' => $item, 'large' => false])
                    @endforeach
                </div>
                {{ $news->links('site.partials.pagination') }}
            @endif
        </div>
    </section>
@endsection
