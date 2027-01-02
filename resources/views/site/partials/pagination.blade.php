{{-- Pagination du site, traduite : Précédent et Suivant sur mobile, toutes les pages ensuite. --}}
@if($paginator->hasPages())
    @php
        $item = 'inline-flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-full border px-4 text-sm font-bold transition';
        $link = $item.' border-slate-300 bg-white text-slate-700 hover:border-ink hover:text-ink';
    @endphp
    <nav class="mt-10 flex flex-wrap items-center justify-between gap-2 md:justify-center" aria-label="{{ __('site.pagination.label') }}">
        @if($paginator->previousPageUrl())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('site.pagination.previous') }}</a>
        @else
            <span class="md:hidden"></span>
        @endif
        <p class="text-sm font-semibold text-slate-600 md:hidden">{{ __('site.pagination.position', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</p>
        <ul class="hidden flex-wrap items-center gap-2 md:flex">
            @foreach($elements as $element)
                @if(is_string($element))
                    <li class="px-1 text-slate-600" aria-hidden="true">…</li>
                @else
                    @foreach($element as $page => $url)
                        <li>
                            @if($page === $paginator->currentPage())
                                <span class="{{ $item }} border-brand-600 bg-brand-600 text-white" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $link }}" aria-label="{{ __('site.pagination.page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        @if($paginator->nextPageUrl())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">{{ __('site.pagination.next') }} <span class="inline-block rtl:-scale-x-100" aria-hidden="true">→</span></a>
        @else
            <span class="md:hidden"></span>
        @endif
    </nav>
@endif
