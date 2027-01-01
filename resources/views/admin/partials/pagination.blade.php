@if($paginator->hasPages() || $paginator->total() > 0)
    <div class="pager">
        <span>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} sur {{ $paginator->total() }} résultat{{ $paginator->total() > 1 ? 's' : '' }}</span>
        @isset($perPageOptions)
            <span class="per-page">Lignes par page :
                @foreach($perPageOptions as $option)
                    @if($paginator->perPage() === $option)
                        <strong aria-current="true">{{ $option }}</strong>
                    @else
                        <a href="{{ request()->fullUrlWithQuery(['per_page' => $option, 'page' => null]) }}">{{ $option }}</a>
                    @endif
                @endforeach
            </span>
        @endisset
        @if($paginator->hasPages())
            <nav class="pager-links" aria-label="Pagination">
                @if($paginator->onFirstPage())
                    <span class="is-disabled">‹</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹</a>
                @endif

                @foreach($elements as $element)
                    @if(is_string($element))
                        <span class="is-disabled">{{ $element }}</span>
                    @endif
                    @if(is_array($element))
                        @foreach($element as $page => $url)
                            @if($page == $paginator->currentPage())
                                <span class="is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next">›</a>
                @else
                    <span class="is-disabled">›</span>
                @endif
            </nav>
        @endif
    </div>
@endif
