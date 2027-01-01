@props(['key', 'sort', 'dir'])
{{-- En-tête de colonne triable : le premier clic trie, le second inverse. --}}
@php($isSorted = $sort === $key)
<th scope="col" {{ $attributes }} @if($isSorted) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif><a href="{{ request()->fullUrlWithQuery(['sort' => $key, 'dir' => $isSorted && $dir === 'asc' ? 'desc' : 'asc', 'page' => null]) }}" class="th-sort">{{ $slot }}</a></th>
