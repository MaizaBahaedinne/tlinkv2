@php
    $isOver = $event->isOver();
    $date = $event->dateBadge();
    $place = collect([$event->location, $event->governorate?->name])->filter()->implode(' · ');
@endphp
<a data-reveal href="{{ route('site.events.show', ['event' => $event->id]) }}" class="site-card group flex overflow-hidden transition hover:-translate-y-1 hover:shadow-xl md:flex-col">
    @include('site.partials.card-image', ['path' => $event->cover_image_path])
    <div class="flex min-w-0 flex-1 gap-4 p-4 md:p-5">
        <div class="hidden min-h-18 min-w-18 shrink-0 flex-col items-center justify-center self-start rounded-2xl px-2 py-2 text-center text-white md:flex {{ $isOver ? 'bg-ink' : 'bg-brand-600' }}">
            <span class="whitespace-nowrap font-display text-2xl font-extrabold leading-none"><bdi dir="ltr">{{ $date['days'] }}</bdi></span>
            <span class="mt-1 whitespace-nowrap text-xs font-bold leading-tight">{{ $date['month'] }}</span>
            <span class="text-xs font-semibold leading-tight">{{ $date['year'] }}</span>
        </div>
        <div class="min-w-0">
            <p class="text-[13px] font-semibold text-brand-600 md:hidden"><bdi dir="ltr">{{ $date['days'] }}</bdi> {{ $date['month'] }} {{ $date['year'] }}</p>
            @if(\App\Support\OrgScopes::valid($event->scope))
                <p class="text-xs font-bold text-brand-800">{{ \App\Support\OrgScopes::publicName($event->scope) }}</p>
            @endif
            <h3 class="mt-1 line-clamp-3 font-display text-lg font-extrabold leading-snug text-ink group-hover:text-brand-600">{{ $event->title }}</h3>
            @if($place !== '')
                <p class="mt-1 text-sm text-slate-600">{{ $place }}</p>
            @endif
            @if(! $isOver)
                <p class="mt-2 flex flex-wrap gap-2 text-xs font-bold empty:hidden">@if($event->isFull())<span class="rounded bg-ink px-2 py-1 text-white">{{ __('site.events.full') }}</span>@elseif($event->isSoon())<span class="rounded bg-brand-100 px-2 py-1 text-brand-800">{{ __('site.events.soon') }}</span>@endif @if($priceLabel = $event->priceLabel())<span class="rounded bg-emerald-50 px-2 py-1 text-emerald-700">{{ $priceLabel }}</span>@endif</p>
            @endif
        </div>
    </div>
</a>
