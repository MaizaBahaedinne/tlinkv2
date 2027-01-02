{{-- Filtres par espace : seuls ceux qui mènent à un contenu, avec leur nombre, sur une seule ligne défilante. --}}
@php
    $current = $scope ?? null;
    $filters = collect(['' => ['label' => __('site.all_scopes'), 'count' => $total]])
        ->union(collect($counts)->map(fn (int $count, string $slug): array => ['label' => \App\Support\OrgScopes::publicName($slug), 'count' => $count]));
@endphp
@if(count($counts) > 1 || $current !== null)
    <nav class="scope-filter" data-scroll-row aria-label="{{ __('site.home.scopes_title') }}">
        @foreach($filters as $slug => $filter)
            @php($active = (string) $current === (string) $slug)
            <a href="{{ route($routeName, $slug === '' ? [] : ['scope' => $slug]) }}"
               class="inline-flex min-h-11 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border px-5 text-sm font-bold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-300 bg-white text-slate-700 hover:border-ink hover:text-ink' }}"
               @if($active) aria-current="true" @endif><span>{{ $filter['label'] }}</span><span aria-hidden="true">·</span><bdi>{{ $filter['count'] }}</bdi></a>
        @endforeach
    </nav>
@endif
