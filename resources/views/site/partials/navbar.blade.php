{{--
    Barre du haut du site de la Fondation et des vitrines : transparente sur la photo, blanche dès qu'on descend dans la page.
    $links : [adresse, libellé, page courante] ; $languages : langue => adresse ; $loginUrl ; $member (membre connecté ou null) ;
    $joinUrl (inscription, menu mobile) ; $project : ['key', 'name', 'logo', 'hasPhoto', 'foundationUrl'] pour une vitrine, null pour la Fondation ; $homeUrl.
--}}
<header id="site-header" class="site-nav {{ $project && ! $project['hasPhoto'] ? 'is-plain' : '' }}">
    <div class="mx-auto flex h-full max-w-6xl items-center gap-2 px-4">
        @if($project)
            <div class="flex min-w-0 items-center gap-3 lg:shrink-0">
                @if($project['logo'])<a href="#top" class="shrink-0" aria-label="{{ $project['name'] }}"><img src="{{ $project['logo'] }}" alt="" class="h-11 w-auto max-w-24 rounded-xl object-contain {{ \App\Support\Showcases::isApp($project['key']) ? '' : 'bg-white p-1' }}"></a>@endif
                <div class="min-w-0 leading-tight">
                    <p class="truncate font-display text-lg font-bold"><bdi>{{ $project['name'] }}</bdi></p>
                    <a href="{{ $project['foundationUrl'] }}" title="{{ __('showcase.by_link') }}" class="block truncate py-1 text-xs font-semibold hover:underline"><bdi lang="en">{{ __('showcase.by') }}</bdi></a>
                </div>
            </div>
        @else
            <a href="{{ $homeUrl }}" class="flex min-h-11 shrink-0 items-center" aria-label="{{ __('site.name') }}">
                <img src="{{ asset('logoFondation-white.webp') }}" alt="" class="site-nav-logo-light h-10 w-auto md:h-12" decoding="async">
                <img src="{{ asset('logoFondation.webp') }}" alt="" class="site-nav-logo-dark h-10 w-auto md:h-12" decoding="async">
            </a>
        @endif

        <nav class="ms-auto hidden items-center lg:flex" aria-label="{{ __('site.footer.navigation') }}">
            @foreach($links as [$url, $label, $isCurrent])
                <a href="{{ $url }}" class="site-nav-link" @if($isCurrent) aria-current="page" @endif><span>{{ $label }}</span></a>
            @endforeach
        </nav>

        <details class="relative ms-auto shrink-0 lg:ms-0" id="lang-switcher" data-menu>
            <summary class="site-nav-button px-3 text-sm font-bold" aria-label="{{ __('site.language') }}">{{ strtoupper(app()->getLocale()) }}</summary>
            <ul class="site-nav-panel absolute end-0 top-full mt-2 min-w-40">
                @foreach($languages as $code => $url)
                    <li><a href="{{ $url }}" hreflang="{{ $code }}" lang="{{ $code }}" @if($code === app()->getLocale()) aria-current="true" @endif>{{ config("site.locales.$code.name") }}</a></li>
                @endforeach
            </ul>
        </details>

        @if($member)
            @include('site.partials.member-menu', ['key' => $project['key'] ?? null])
        @else
            <a href="{{ $loginUrl }}" class="site-nav-cta site-btn hidden sm:inline-flex">{{ __('showcase.auth.login') }}</a>
        @endif

        <details class="shrink-0 lg:hidden" data-menu>
            <summary class="site-nav-button w-11" aria-label="{{ __('showcase.menu') }}">
                <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 8h18M3 16h18"/></svg>
            </summary>
            <nav class="site-nav-panel absolute inset-x-3 top-full" aria-label="{{ __('showcase.menu') }}">
                @foreach($links as [$url, $label, $isCurrent])
                    <a href="{{ $url }}" @if($isCurrent) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                @unless($member)
                    <div class="mt-2 grid gap-2 border-t border-slate-200 pt-3 sm:grid-cols-2">
                        <a href="{{ $loginUrl }}" class="site-nav-panel-cta">{{ __('showcase.auth.login') }}</a>
                        <a href="{{ $joinUrl }}" class="text-center">{{ __('showcase.auth.register') }}</a>
                    </div>
                @endunless
            </nav>
        </details>
    </div>
</header>
<script>
    (function () {
        var header = document.getElementById('site-header');
        var menus = header.querySelectorAll('[data-menu]');
        function onScroll() { header.classList.toggle('is-scrolled', window.scrollY > 24); }
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
        // Les menus se ferment après un choix, au clic ailleurs ou avec Échap.
        document.addEventListener('click', function (event) { menus.forEach(function (menu) { if (!menu.contains(event.target) || event.target.closest('a')) { menu.open = false; } }); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { menus.forEach(function (menu) { if (menu.open) { menu.open = false; menu.querySelector('summary').focus(); } }); } });
    })();
</script>
