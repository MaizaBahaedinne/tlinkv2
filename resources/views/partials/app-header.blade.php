{{-- En-tête commun des pages T.Link (hors admin) : logo, navigation par icônes, recherche, notifications, avatar. --}}
@php
    $me = auth()->user();
    $avatar = $me->profile?->photoUrl();
    $initials = mb_strtoupper(collect(preg_split('/\s+/u', trim($me->name)))->filter()->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''));
    $unread = (int) ($unreadNotifications ?? 0);
    // Applications cloisonnées : un lien vers une autre application n'existe que si elle n'a pas son propre sous-domaine.
    $section = \App\Support\Domains::sectionOf(request());
    $canMessenger = ($messengerEnabled ?? false) && \App\Support\Domains::reachableFrom($section, 'messenger');
    // Le bouton Messenger est toujours proposé quand la messagerie est ouverte : sur son propre sous-domaine, il redirige vers l'application Messenger.
    $messengerLink = (bool) ($messengerEnabled ?? false);
    $unreadMessages = (int) ($unreadMessages ?? 0);

    // Menu des applications de l'écosystème T.Link : chaque entrée s'ouvre dans une nouvelle page (autre application installée sur mobile).
    $appUrl = fn (string $key, string $routeName) => \App\Support\Domains::url($key, route($routeName, [], false));
    $appsMenu = array_values(array_filter([
        $messengerLink ? ['key' => 'messenger', 'label' => 'Messenger', 'href' => $appUrl('messenger', 'messenger.index'), 'logo' => 'messenger', 'host' => 'messenger', 'badge' => $unreadMessages] : null,
        ['key' => 'academy', 'label' => 'Academy', 'href' => $appUrl('academy', 'academy.index'), 'logo' => 'academy', 'host' => 'academy'],
        ($storeEnabled ?? false) ? ['key' => 'store', 'label' => 'Boutique', 'href' => $appUrl('store', 'store.index'), 'logo' => 'store', 'host' => 'store'] : null,
        \App\Support\Webmail\WebmailAccess::available($me) ? ['key' => 'webmail', 'label' => 'Webmail', 'href' => $appUrl('webmail', 'webmail.index'), 'logo' => 'webmail', 'host' => 'webmail', 'badge' => \App\Support\Webmail\WebmailAccess::unseen($me)] : null,
        ($hasOffice ?? false)
            ? ['key' => 'agenda', 'label' => 'Agenda', 'href' => route('office.index', [], false).'#calendrier', 'logo' => 'agenda', 'host' => 'app']
            : ['key' => 'agenda', 'label' => 'Agenda', 'href' => $appUrl('academy', 'academy.calendar'), 'logo' => 'agenda', 'host' => 'academy'],
        ($canAdmin ?? false) ? ['key' => 'admin', 'label' => 'Administration', 'href' => route('admin.dashboard'), 'icon' => 'fa-solid fa-list-check', 'tone' => 'bg-slate-100 text-slate-700', 'host' => 'app'] : null,
    ]));
    $appsBadge = (int) collect($appsMenu)->sum(fn (array $app): int => (int) ($app['badge'] ?? 0));

    $allNav = array_values(array_filter([
        ['key' => 'home', 'label' => 'Accueil', 'href' => route('home'), 'icon' => 'fa-solid fa-house', 'active' => request()->routeIs('home')],
        ($challengesEnabled ?? false) ? ['key' => 'challenges', 'label' => 'Activités', 'href' => route('challenges.index'), 'icon' => 'fa-solid fa-trophy', 'active' => request()->routeIs('challenges.*', 'activities.*')] : null,
        ($hasOffice ?? false) ? ['key' => 'office', 'label' => \App\Support\AppMenu::officeLabel($me), 'href' => route('office.index'), 'icon' => 'fa-solid fa-briefcase', 'active' => request()->routeIs('office.*')] : null,
        ['key' => 'tasks', 'label' => 'Mes tâches', 'href' => route('tasks.mine'), 'icon' => 'fa-solid fa-clipboard-check', 'active' => request()->routeIs('tasks.mine'), 'badge' => (int) ($myTasksUnseen ?? 0), 'badgeLabel' => 'tâche(s) non vue(s)', 'badgeAttr' => 'data-tasks-badge', 'badgeTone' => 'bg-amber-400 text-slate-900'],
        ($mentoringEnabled ?? false) ? ['key' => 'mentoring', 'label' => 'Mentorat', 'href' => route('mentoring.index'), 'icon' => 'fa-solid fa-life-ring', 'active' => request()->routeIs('mentoring.*')] : null,
        ['key' => 'clubs', 'label' => 'Clubs', 'href' => route('club.index'), 'icon' => 'fa-solid fa-people-roof', 'active' => request()->routeIs('club.*')],
        \App\Support\Domains::reachableFrom($section, 'academy') ? ['key' => 'academy', 'label' => 'Academy', 'href' => route('academy.index'), 'icon' => 'fa-solid fa-graduation-cap', 'active' => request()->routeIs('academy.*')] : null,
        (($storeEnabled ?? false) && \App\Support\Domains::reachableFrom($section, 'store')) ? ['key' => 'store', 'label' => 'Boutique', 'href' => route('store.index'), 'icon' => 'fa-solid fa-bag-shopping', 'active' => request()->routeIs('store.*'), 'badge' => (int) ($storeCartCount ?? 0), 'badgeLabel' => 'article(s) dans le panier', 'badgeTone' => 'bg-slate-700 text-white'] : null,
        (\App\Support\Domains::reachableFrom($section, 'webmail') && \App\Support\Webmail\WebmailAccess::available($me)) ? ['key' => 'webmail', 'label' => 'Webmail', 'href' => \App\Support\Domains::url('webmail', route('webmail.index', [], false)), 'icon' => 'fa-regular fa-envelope', 'active' => request()->routeIs('webmail.*'), 'badge' => \App\Support\Webmail\WebmailAccess::unseen($me), 'badgeLabel' => 'message(s) non lu(s)'] : null,
        ($canAdmin ?? false) ? ['key' => 'admin', 'label' => 'Administration', 'href' => route('admin.dashboard'), 'icon' => 'fa-solid fa-list-check', 'active' => false] : null,
        ($canSimulate ?? false) ? ['key' => 'simulator', 'label' => 'Simulateur de rôles', 'href' => route('admin.simulator.index'), 'icon' => 'fa-solid fa-user-secret', 'active' => false] : null,
    ]));

    // Pastilles : rouge pour les messages et notifications, ambre pour les tâches, gris pour le panier.
    // Barre principale : Accueil, Activités, Mon bureau, Mes tâches et Mentorat ; le reste (Clubs, Academy, Boutique, administration…) va dans « Plus ».
    $essentialKeys = ['home', 'challenges', 'office', 'tasks', 'mentoring'];
    $navItems = array_values(array_filter($allNav, fn (array $item): bool => in_array($item['key'], $essentialKeys, true)));
    $moreItems = array_values(array_filter($allNav, fn (array $item): bool => ! in_array($item['key'], $essentialKeys, true)));
    // Téléphone : quatre rubriques et « Plus », pas davantage ; les suivantes passent dans « Plus ».
    $overflowKeys = array_column(array_slice($navItems, 4), 'key');
    $moreItems = [...array_map(fn (array $item): array => $item + ['mobileOnly' => true], array_slice($navItems, 4)), ...$moreItems];
    $moreActive = collect($moreItems)->reject(fn (array $item): bool => $item['mobileOnly'] ?? false)->contains('active', true);
    $overflowActive = collect($navItems)->whereIn('key', $overflowKeys)->contains('active', true);
    $moreBadge = (int) collect($moreItems)->sum(fn (array $item): int => (int) ($item['badge'] ?? 0));
    $inIntegration = \App\Support\Onboarding::inProgress($me);
@endphp
@if(in_array($section, ['store', 'academy', 'messenger', 'webmail'], true))
    @include('partials.section-header')
@elseif($inIntegration)
    @include('partials.integration-header')
@else
<header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 lg:backdrop-blur">
    <div class="app-container flex flex-wrap items-center gap-x-3 gap-y-2 py-2.5">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center lg:flex-1 lg:basis-0" aria-label="T.Link, accueil">
            <img src="{{ asset('tlink-logo.webp') }}" alt="T.Link" width="447" height="169" class="h-9 w-auto">
        </a>

        {{-- Mobile et tablette : barre d'onglets fixée en pied de page ; ordinateur : icônes centrées dans l'en-tête. --}}
        <nav class="app-bottom-nav fixed inset-x-0 bottom-0 z-30 flex border-t border-slate-200 bg-white pb-[var(--safe-bottom)] shadow-[0_-4px_12px_rgba(15,23,42,0.06)] lg:static lg:z-auto lg:w-auto lg:gap-0 xl:gap-1 lg:border-0 lg:bg-transparent lg:pb-0 lg:shadow-none" aria-label="Navigation de l'application">
            @foreach($navItems as $item)
                <a href="{{ $item['href'] }}" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" @if($item['active']) aria-current="page" @endif
                   class="relative {{ in_array($item['key'], $overflowKeys, true) ? 'hidden lg:flex' : 'flex' }} h-16 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 text-base transition lg:h-11 lg:min-w-16 lg:flex-none lg:rounded-xl lg:px-1.5 {{ $item['active'] ? 'text-tlink-blue lg:bg-rose-50' : 'text-slate-500 hover:text-slate-900 lg:hover:bg-slate-100' }}">
                    <span class="grid h-7 w-14 place-items-center rounded-full text-lg lg:h-auto lg:w-auto lg:bg-transparent lg:text-base {{ $item['active'] ? 'bg-rose-50' : '' }}"><i class="{{ $item['icon'] }}" aria-hidden="true"></i></span>
                    @if(($item['badge'] ?? 0) > 0)
                        <span @if(isset($item['badgeAttr'])) {{ $item['badgeAttr'] }} @endif class="absolute right-1/4 top-1.5 inline-flex min-w-[1.05rem] items-center justify-center rounded-full px-1 text-[10px] font-bold leading-[1.05rem] lg:right-2 lg:top-0.5 {{ $item['badgeTone'] ?? 'bg-tlink-blue text-white' }}" aria-label="{{ $item['badge'] }} {{ $item['badgeLabel'] ?? '' }}">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                    @endif
                    <span class="max-w-full truncate px-1 text-[11px] font-medium leading-none">{{ $item['label'] }}</span>
                </a>
            @endforeach

            @if($moreItems)
                <details id="nav-more" class="relative flex min-w-0 flex-1 lg:flex-none">
                    <summary title="Plus" aria-label="Plus de rubriques" @if($moreActive) aria-current="page" @endif
                             class="relative flex h-16 w-full cursor-pointer list-none flex-col items-center justify-center gap-0.5 text-base transition lg:h-11 lg:min-w-16 lg:rounded-xl lg:px-1.5 [&::-webkit-details-marker]:hidden {{ $moreActive ? 'text-tlink-blue lg:bg-rose-50' : 'text-slate-500 hover:text-slate-900 lg:hover:bg-slate-100' }}">
                        <span class="grid h-7 w-14 place-items-center rounded-full text-lg lg:h-auto lg:w-auto lg:bg-transparent lg:text-base {{ $moreActive ? 'bg-rose-50' : ($overflowActive ? 'bg-rose-50 text-tlink-blue lg:text-slate-500' : '') }}"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></span>
                        @if($moreBadge > 0)
                            <span class="absolute right-1/4 top-1.5 h-2.5 w-2.5 rounded-full bg-tlink-blue ring-2 ring-white lg:right-3 lg:top-1" aria-hidden="true"></span>
                        @endif
                        <span class="max-w-full truncate px-1 text-[11px] font-medium leading-none">Plus</span>
                    </summary>
                    <div class="absolute bottom-full right-2 z-40 mb-2 w-60 rounded-2xl border border-slate-200 bg-white p-2 shadow-soft lg:bottom-auto lg:right-1/2 lg:mb-0 lg:mt-2 lg:translate-x-1/2">
                        @foreach($moreItems as $item)
                            <a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif
                               class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ ($item['mobileOnly'] ?? false) ? 'lg:hidden' : '' }} {{ $item['active'] ? 'bg-rose-50 text-tlink-blue' : 'text-slate-700 hover:bg-slate-50' }}">
                                <i class="{{ $item['icon'] }} w-5 text-center text-slate-500" aria-hidden="true"></i>
                                <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                @if(($item['badge'] ?? 0) > 0)
                                    <span class="inline-flex min-w-[1.15rem] items-center justify-center rounded-full px-1 text-[10px] font-bold leading-[1.15rem] {{ $item['badgeTone'] ?? 'bg-tlink-blue text-white' }}" aria-label="{{ $item['badge'] }} {{ $item['badgeLabel'] ?? '' }}">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </details>
            @endif
        </nav>

        <div class="ml-auto flex min-w-0 flex-1 items-center justify-end gap-1.5 lg:basis-0">
            <form id="nav-search" action="{{ route('search.index') }}" method="get" role="search" data-suggest-url="{{ route('search.suggest') }}"
                  class="relative min-w-0 max-w-40 flex-1 transition-[max-width] duration-200 focus-within:max-w-60">
                <label for="nav-search-input" class="sr-only">Rechercher sur T.Link</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-sm text-slate-400" aria-hidden="true"></i>
                <input id="nav-search-input" type="search" name="q" value="{{ request()->routeIs('search.index') ? request('q') : '' }}" maxlength="80" autocomplete="off"
                       placeholder="Rechercher…"
                       role="combobox" aria-expanded="false" aria-controls="nav-search-results" aria-autocomplete="list"
                       class="w-full rounded-xl border border-transparent bg-slate-100 py-1.5 pl-8 pr-2 text-sm outline-none transition focus:border-tlink-blue focus:bg-white">
                <div id="nav-search-results" role="listbox" hidden class="absolute right-0 top-full z-40 mt-2 max-h-[70vh] w-80 max-w-[90vw] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-soft"></div>
            </form>

            @include('partials.install-app')

            <details class="relative" id="nav-apps">
                <summary title="Applications" aria-label="Applications T.Link" class="relative grid h-10 w-10 cursor-pointer list-none place-items-center rounded-xl text-base text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 [&::-webkit-details-marker]:hidden">
                    <i class="fa-solid fa-grip" aria-hidden="true"></i>
                    <span id="nav-apps-dot" @if($appsBadge < 1) hidden @endif class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-tlink-blue ring-2 ring-white" aria-hidden="true"></span>
                </summary>
                <div class="absolute right-0 z-30 mt-2 w-72 max-w-[92vw] rounded-2xl border border-slate-200 bg-white p-3 shadow-soft">
                    <p class="px-1 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Applications T.Link</p>
                    <div class="grid grid-cols-3 gap-1">
                        @foreach($appsMenu as $app)
                            @php
                                $sameHost = \App\Support\Domains::host($app['host']) === null || $app['host'] === 'app';
                                $badge = (int) ($app['badge'] ?? 0);
                            @endphp
                            <a href="{{ $app['href'] }}" target="_blank" rel="noopener" data-app-link @if($sameHost) data-app-same @endif title="{{ $app['label'] }}"
                               @if($app['key'] === 'messenger') id="nav-messages" @if($canMessenger) data-unread-url="{{ route('messenger.unread') }}" @endif @endif
                               class="relative flex flex-col items-center gap-1.5 rounded-xl px-1 py-2.5 text-center transition hover:bg-slate-50">
                                <span class="relative grid h-12 w-12 place-items-center rounded-xl text-lg {{ $app['tone'] ?? '' }}">
                                    @if(isset($app['logo']))<img src="{{ asset('app-icons/'.$app['logo'].'/icon.svg') }}?v={{ config('mobile.icons_version') }}" alt="" width="48" height="48" class="h-12 w-12">@else<i class="{{ $app['icon'] }}" aria-hidden="true"></i>@endif
                                    @if($app['key'] === 'messenger')
                                        <span id="nav-messages-badge" data-count="{{ $unreadMessages }}" @if($unreadMessages < 1) hidden @endif class="absolute -right-1.5 -top-1.5 inline-flex min-w-[1.15rem] items-center justify-center rounded-full bg-tlink-blue px-1 text-[10px] font-bold leading-[1.15rem] text-white ring-2 ring-white">{{ $unreadMessages > 99 ? '99+' : $unreadMessages }}</span>
                                    @elseif($badge > 0)
                                        <span data-app-badge class="absolute -right-1.5 -top-1.5 inline-flex min-w-[1.15rem] items-center justify-center rounded-full bg-tlink-blue px-1 text-[10px] font-bold leading-[1.15rem] text-white ring-2 ring-white" aria-label="{{ $badge }} non lu(s)">{{ $badge > 99 ? '99+' : $badge }}</span>
                                    @endif
                                </span>
                                <span class="w-full truncate text-xs font-medium text-slate-700">{{ $app['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </details>

            <a href="{{ route('notifications.index') }}" title="Notifications" id="nav-notifications" data-unread="{{ $unread }}" data-unread-url="{{ route('notifications.unread') }}" aria-label="Notifications{{ $unread > 0 ? ' ('.$unread.' non lues)' : '' }}" @if(request()->routeIs('notifications.*')) aria-current="page" @endif
               class="relative grid h-10 w-10 place-items-center rounded-xl text-base transition {{ request()->routeIs('notifications.*') ? 'bg-rose-50 text-tlink-blue' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900' }}">
                <i class="fa-regular fa-bell" aria-hidden="true"></i>
                @if($unread > 0)
                    <span data-notif-badge class="absolute -right-0.5 -top-0.5 inline-flex min-w-[1.15rem] items-center justify-center rounded-full bg-tlink-blue px-1 text-[10px] font-bold leading-[1.15rem] text-white ring-2 ring-white" aria-label="{{ $unread }} non lues">{{ $unread > 99 ? '99+' : $unread }}</span>
                @endif
            </a>

            <details class="relative" id="nav-user">
                <summary class="grid h-10 w-10 cursor-pointer list-none place-items-center overflow-hidden rounded-full bg-tlink-blue text-sm font-semibold text-white ring-2 ring-white transition hover:ring-rose-100 [&::-webkit-details-marker]:hidden" title="{{ $me->name }}" aria-label="Menu de {{ $me->name }}">
                    @if($avatar)
                        <img src="{{ $avatar }}" alt="" class="h-full w-full object-cover">
                    @else
                        {{ $initials }}
                    @endif
                </summary>
                <div class="absolute right-0 z-30 mt-2 w-60 rounded-2xl border border-slate-200 bg-white p-2 shadow-soft">
                    <div class="border-b border-slate-100 px-3 pb-2.5 pt-1.5">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $me->name }} <x-verified-badge :user="$me" /></p>
                        @unless(str_ends_with((string) $me->email, '@legacy.invalid'))
                            <p class="truncate text-xs text-slate-500">{{ $me->email }}</p>
                        @endunless
                    </div>
                    <a href="{{ route('profile.show') }}" class="mt-1 block rounded-lg px-3 py-2 text-sm hover:bg-slate-50"><i class="fa-regular fa-id-card mr-2 w-4 text-center text-slate-500"></i>Mon profil</a>
                    <a href="{{ route('memberships.index') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50"><i class="fa-solid fa-people-group mr-2 w-4 text-center text-slate-500"></i>Mes adhésions</a>
                    <a href="{{ route('card.show') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50"><i class="fa-solid fa-qrcode mr-2 w-4 text-center text-slate-500"></i>Ma carte de membre</a>
                    @if($canSponsor ?? false)
                        <a href="{{ route('sponsorship.index') }}" @if(request()->routeIs('sponsorship.*')) aria-current="page" @endif class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50"><i class="fa-solid fa-user-plus mr-2 w-4 text-center text-slate-500"></i>Parrainage</a>
                    @endif
                    @if($challengesEnabled ?? false)
                        <a href="{{ route('activities.scan') }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50"><i class="fa-solid fa-qrcode mr-2 w-4 text-center text-slate-500"></i>Scanner un QR code</a>
                    @endif
                    <a href="{{ route('guides.index') }}" @if(request()->routeIs('guides.*')) aria-current="page" @endif class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50"><i class="fa-solid fa-book-open mr-2 w-4 text-center text-slate-500"></i>Guides d’utilisation</a>
                    @include('partials.theme-toggle')
                    <form action="{{ route('logout') }}" method="post">
                        @csrf
                        <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-rose-700 hover:bg-rose-50">
                            <i class="fa-solid fa-right-from-bracket mr-2 w-4 text-center"></i>Déconnexion
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
@endif

@if(! $inIntegration && $canMessenger && ! request()->routeIs('messenger.*'))
    @include('messenger.dock')
@endif

<script>
    // Sons : un son pour les nouveaux messages (Messenger) et un autre pour les notifications T.Link. Fichiers dans public/sounds,
    // remplacables par vos propres sons. Le navigateur n'autorise la lecture qu'après un premier geste de l'utilisateur.
    (function () {
        var base = @json(asset('sounds'));
        var files = { message: 'message.wav', notification: 'notification.wav' };
        var players = {};
        var lastPlayed = 0;

        window.tlinkSound = function (name) {
            var now = Date.now();
            if (!files[name] || now - lastPlayed < 1200) { return; }
            lastPlayed = now;
            try {
                var audio = players[name] || (players[name] = new Audio(base + '/' + files[name]));
                audio.currentTime = 0;
                var played = audio.play();
                if (played && played.catch) { played.catch(function () { /* lecture bloquée : pas encore de geste de l'utilisateur */ }); }
            } catch (e) { /* audio indisponible */ }
        };
    })();
</script>

<script>
    // Pastille des notifications : contrôlée toutes les 30 s, avec le son des notifications lorsqu'une nouvelle arrive.
    (function () {
        var link = document.getElementById('nav-notifications');
        if (!link) { return; }
        var known = parseInt(link.getAttribute('data-unread'), 10) || 0;

        function show(count) {
            var badge = link.querySelector('[data-notif-badge]');
            if (count < 1) { if (badge) { badge.remove(); } return; }
            if (!badge) {
                badge = document.createElement('span');
                badge.setAttribute('data-notif-badge', '');
                badge.className = 'absolute -right-0.5 -top-0.5 inline-flex min-w-[1.15rem] items-center justify-center rounded-full bg-tlink-blue px-1 text-[10px] font-bold leading-[1.15rem] text-white ring-2 ring-white';
                link.appendChild(badge);
            }
            badge.textContent = count > 99 ? '99+' : String(count);
        }

        function refresh() {
            if (document.hidden) { return; }
            fetch(link.getAttribute('data-unread-url'), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) {
                    if (!data) { return; }
                    var count = data.unread || 0;
                    if (count > known && window.tlinkSound) { window.tlinkSound('notification'); }
                    known = count;
                    show(count);
                })
                .catch(function () { /* pastille conservée */ });
        }

        setInterval(refresh, 30000);
        document.addEventListener('visibilitychange', refresh);
    })();
</script>

<script>
    // Pastille des messages non lus : mise à jour par T.Link Messenger, ou toutes les 30 s ailleurs dans l'application.
    (function () {
        var link = document.getElementById('nav-messages');
        if (!link) { return; }
        var badge = document.getElementById('nav-messages-badge');
        var known = parseInt(badge.getAttribute('data-count'), 10) || 0;

        window.tlinkMessengerBadge = function (count) {
            if (count > known && window.tlinkSound) { window.tlinkSound('message'); }
            known = count;
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count < 1;
            var dot = document.getElementById('nav-apps-dot');
            if (dot) { dot.hidden = count < 1 && !document.querySelector('#nav-apps [data-app-badge]'); }
        };

        if (document.getElementById('messenger') || !link.getAttribute('data-unread-url')) { return; }

        function refresh() {
            if (document.hidden || document.getElementById('mg-dock')) { return; }
            fetch(link.getAttribute('data-unread-url'), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (data) { if (data) { window.tlinkMessengerBadge(data.unread || 0); } })
                .catch(function () { /* badge conservé */ });
        }

        setInterval(refresh, 30000);
        document.addEventListener('visibilitychange', refresh);
    })();
</script>

<script>
    // Le menu de l'avatar et le menu « Plus » se referment au clic ailleurs ou sur Échap.
    (function () {
        // Dans l'application installée (Capacitor ou PWA), un lien vers cette même application reste dans la fenêtre : une nouvelle page la quitterait.
        var cap = window.Capacitor;
        var installed = (!!cap && typeof cap.isNativePlatform === 'function' && cap.isNativePlatform())
            || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
        if (installed) {
            document.querySelectorAll('#nav-apps [data-app-same]').forEach(function (link) { link.removeAttribute('target'); });
        }

        var menus = [document.getElementById('nav-user'), document.getElementById('nav-more'), document.getElementById('nav-apps')].filter(Boolean);
        if (!menus.length) { return; }
        document.addEventListener('click', function (event) { menus.forEach(function (menu) { if (!menu.contains(event.target)) { menu.open = false; } }); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { menus.forEach(function (menu) { menu.open = false; }); } });
    })();
</script>

<script>
    (function () {
        var form = document.getElementById('nav-search');
        if (!form) { return; }

        var input = document.getElementById('nav-search-input');
        var box = document.getElementById('nav-search-results');
        var endpoint = form.getAttribute('data-suggest-url');
        var timer = null;
        var pending = null;
        var links = [];
        var active = -1;

        function el(tag, className, text) {
            var node = document.createElement(tag);
            if (className) { node.className = className; }
            if (text) { node.textContent = text; }
            return node;
        }

        function open() { box.hidden = false; input.setAttribute('aria-expanded', 'true'); }
        function close() { box.hidden = true; input.setAttribute('aria-expanded', 'false'); setActive(-1); }

        function setActive(index) {
            links.forEach(function (link, i) {
                link.classList.toggle('bg-slate-100', i === index);
                link.setAttribute('aria-selected', i === index ? 'true' : 'false');
            });
            active = index;
            if (links[index]) { links[index].scrollIntoView({ block: 'nearest' }); }
        }

        function render(data) {
            box.textContent = '';
            links = [];
            active = -1;

            if (!data.groups.length) {
                box.appendChild(el('p', 'px-3 py-4 text-sm text-slate-500', 'Aucun résultat pour « ' + data.term + ' ».'));
                open();
                return;
            }

            data.groups.forEach(function (group) {
                box.appendChild(el('p', 'px-3 pb-1 pt-2 text-[11px] font-bold uppercase tracking-wide text-slate-400', group.label));

                group.items.forEach(function (item) {
                    var link = el('a', 'flex items-center gap-3 rounded-xl px-3 py-2 text-sm hover:bg-slate-50');
                    link.href = item.url;
                    link.setAttribute('role', 'option');

                    if (item.image) {
                        var img = el('img', 'h-9 w-9 shrink-0 rounded-full object-cover');
                        img.src = item.image;
                        img.alt = '';
                        link.appendChild(img);
                    } else {
                        link.appendChild(el('span', 'grid h-9 w-9 shrink-0 place-items-center rounded-full bg-rose-50 text-xs font-bold text-tlink-blue', (item.title || '?').charAt(0).toUpperCase()));
                    }

                    var text = el('span', 'min-w-0');
                    var nameLine = el('span', 'block truncate font-semibold text-slate-800', item.title);
                    if (item.verified) {
                        var badge = el('i', 'fa-solid fa-circle-check ml-1 text-sky-500');
                        badge.title = 'Profil vérifié';
                        badge.setAttribute('role', 'img');
                        badge.setAttribute('aria-label', 'Profil vérifié');
                        nameLine.appendChild(badge);
                    }
                    text.appendChild(nameLine);
                    if (item.subtitle) { text.appendChild(el('span', 'block truncate text-xs text-slate-500', item.subtitle)); }
                    link.appendChild(text);

                    box.appendChild(link);
                    links.push(link);
                });
            });

            var all = el('a', 'mt-1 block rounded-xl border-t border-slate-100 px-3 py-2.5 text-center text-sm font-semibold text-tlink-blue hover:bg-slate-50', 'Voir tous les résultats');
            all.href = data.all_url;
            box.appendChild(all);
            links.push(all);
            open();
        }

        function fetchSuggestions() {
            var term = input.value.trim();
            if (term.length < 2) { close(); return; }

            if (pending) { pending.abort(); }
            pending = new AbortController();

            fetch(endpoint + '?q=' + encodeURIComponent(term), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: pending.signal
            }).then(function (response) {
                return response.ok ? response.json() : null;
            }).then(function (data) {
                if (data && input.value.trim() === data.term) { render(data); }
            }).catch(function () { /* requête annulée ou réseau indisponible : la recherche complète reste possible */ });
        }

        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(fetchSuggestions, 220);
        });

        input.addEventListener('focus', function () {
            if (links.length) { open(); }
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { close(); return; }
            if (box.hidden || !links.length) { return; }

            if (event.key === 'ArrowDown') { event.preventDefault(); setActive((active + 1) % links.length); }
            else if (event.key === 'ArrowUp') { event.preventDefault(); setActive(active <= 0 ? links.length - 1 : active - 1); }
            else if (event.key === 'Enter' && active >= 0) { event.preventDefault(); window.location.href = links[active].href; }
        });

        document.addEventListener('click', function (event) {
            if (!form.contains(event.target)) { close(); }
        });
    })();
</script>
