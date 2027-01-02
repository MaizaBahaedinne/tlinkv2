{{-- Toute la carte est cliquable : le lien du titre la recouvre. $large : dernière actualité, en grand. --}}
@php($large = $large ?? false)
<article data-reveal class="site-card group relative flex overflow-hidden transition hover:-translate-y-1 hover:shadow-xl {{ $large ? 'flex-col md:flex-row' : 'md:flex-col' }}">
    @include('site.partials.card-image', ['path' => $item->cover_path] + ($large
        ? ['class' => 'aspect-video max-md:w-full md:aspect-auto md:min-h-72 md:w-[55%]', 'width' => 1280, 'loading' => 'eager']
        : []))
    <div class="flex min-w-0 flex-1 flex-col p-4 md:p-5 {{ $large ? 'lg:justify-center lg:p-8' : '' }}">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <time datetime="{{ $item->published_at->toDateString() }}" class="text-[13px] font-semibold text-brand-600">{{ $item->published_at->translatedFormat('d F Y') }}</time>
            @if(\App\Support\OrgScopes::valid($item->scope))
                <span class="rounded bg-brand-100 px-2 py-0.5 text-xs font-bold text-brand-800">{{ $item->categoryLabel() }}</span>
            @endif
        </div>
        <h3 class="mt-1 line-clamp-3 font-display font-bold text-brand-900 {{ $large ? 'text-2xl leading-tight md:text-[1.75rem] lg:text-[2rem]' : 'text-lg leading-snug' }}">
            <a href="{{ route('site.news.show', ['news' => $item->id]) }}" class="outline-none after:absolute after:inset-0 after:z-10 group-hover:text-brand-600">{{ $item->text('title') }}</a>
        </h3>
        <p class="mt-2 text-[15px] leading-6 text-slate-600 {{ $large ? 'line-clamp-3' : 'hidden md:line-clamp-3' }}">{{ $item->summary() }}</p>
        <span class="site-link mt-auto pt-3 text-sm font-bold text-brand-600 {{ $large ? 'lg:mt-2' : 'hidden md:block' }}" aria-hidden="true">{{ __('site.read_more') }} <span class="site-arrow">→</span></span>
    </div>
</article>
