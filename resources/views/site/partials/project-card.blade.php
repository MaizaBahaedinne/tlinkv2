@php
    $figures = array_slice($project->figures(), 0, 3);
    $picture = $project->coverUrl() ?? $project->logoUrl();
    $summary = $project->text('summary') ?: __('site.projects.card');
    $summaryLang = \App\Models\SiteProject::languageOf($summary);
    $heading = $heading ?? 'h2';
@endphp
<a data-reveal href="{{ \App\Support\Showcases::projectUrl($project->scope) }}" class="site-card group flex h-full flex-col overflow-hidden transition hover:-translate-y-1 hover:shadow-xl">
    {{-- Les visuels des projets sont des logos : toujours montrés en entier, sur fond blanc. --}}
    <div class="flex h-52 items-center justify-center border-b border-slate-100 bg-white p-6">
        @if($picture)
            <img src="{{ $picture }}" alt="" loading="lazy" decoding="async" class="max-h-full max-w-full object-contain">
        @else
            <span class="font-display text-6xl font-extrabold text-brand-600" aria-hidden="true">{{ mb_strtoupper(mb_substr($project->text('name'), 0, 1)) }}</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-6">
        <p class="text-xs font-bold text-brand-800">{{ __('site.projects.status_'.$project->status) }}</p>
        <{{ $heading }} class="mt-1 font-display text-2xl font-extrabold text-ink group-hover:text-brand-600">{{ $project->text('name') }}</{{ $heading }}>
        <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600" @if($summaryLang !== app()->getLocale()) lang="{{ $summaryLang }}" dir="auto" @endif>{{ $summary }}</p>

        @if($figures !== [])
            <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4">
                @foreach($figures as $figure)
                    <div class="flex flex-col">
                        <dt class="order-2 text-xs text-slate-500">{{ $figure['label'] }}</dt>
                        <dd class="order-1 font-display text-xl font-extrabold text-brand-600"><bdi>{{ $figure['value'] }}</bdi></dd>
                    </div>
                @endforeach
            </dl>
        @endif

        <span class="mt-auto pt-4 text-sm font-bold text-brand-600">{{ __('site.read_more') }} <span class="inline-block rtl:-scale-x-100" aria-hidden="true">→</span></span>
    </div>
</a>
