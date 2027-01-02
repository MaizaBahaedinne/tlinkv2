{{-- Liste vide : une explication et une suite à donner. $action et $secondary : [adresse, libellé]. --}}
<div class="flex min-h-50 flex-col items-center justify-center rounded-3xl bg-brand-50 px-4 py-3 text-center">
    <svg viewBox="0 0 24 24" class="h-8 w-8 text-brand-600" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        @if(($icon ?? 'calendar') === 'calendar')
            <rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>
        @else
            <path d="M4 5h13v14H6a2 2 0 0 1-2-2V5ZM17 9h3v8a2 2 0 0 1-2 2M8 9h5M8 13h5"/>
        @endif
    </svg>
    <p class="mt-2 font-display text-xl font-extrabold text-ink">{{ $title }}</p>
    @isset($text)<p class="mt-1 max-w-md text-slate-600">{{ $text }}</p>@endisset
    <div class="mt-3 flex flex-wrap items-center justify-center gap-x-4 text-sm md:text-base">
        <a href="{{ $action[0] }}" class="inline-flex min-h-11 items-center rounded-full bg-brand-600 px-5 font-bold text-white transition hover:bg-ink">{{ $action[1] }}</a>
        @if($secondary ?? null)
            <a href="{{ $secondary[0] }}" class="inline-flex min-h-11 items-center font-bold text-brand-800 underline underline-offset-4 hover:no-underline">{{ $secondary[1] }}</a>
        @endif
    </div>
</div>
