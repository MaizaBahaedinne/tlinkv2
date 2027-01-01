<a href="{{ route($item['route']) }}" class="adm-nav-link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}" @if(request()->routeIs($item['match'])) aria-current="page" @endif>
    <x-admin.icon :name="$item['icon']" />
    <span>{{ $item['label'] }}</span>
    @if($item['badge'])
        <span class="count">{{ $item['badge'] }}</span>
    @endif
</a>
