@extends('layouts.base', ['title' => 'T.Link | Accueil'])

@section('content')
    @php($composer = $composerCapabilities ?? ['can_publish_public' => false, 'allowed_visibilities' => ['authenticated', 'entity', 'department', 'club']])
    @auth
        @include('partials.app-header')
    @endauth
    @if (session('error'))
        <div class="fixed inset-x-0 top-3 z-50 mx-auto w-full max-w-xl rounded-xl bg-rose-600 px-4 py-3 text-sm font-medium text-white shadow-soft" role="alert">
            {{ session('error') }}
        </div>
    @endif
    <div id="tlink-app">
        {{-- Squelette du fil, remplacé par l'application dès qu'elle démarre. --}}
        <main class="app-container mt-6 flow-root" aria-busy="true">
            <p class="sr-only" role="status">Chargement du fil</p>
            <noscript><p class="card mb-4 p-4 text-sm text-slate-700">Active JavaScript dans ton navigateur pour utiliser T.Link.</p></noscript>
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12" aria-hidden="true">
                <div class="hidden lg:col-span-3 lg:block"><div class="card space-y-4 p-4">@foreach(range(1, 5) as $line)<span class="skeleton h-5 w-3/4"></span>@endforeach</div></div>
                <div class="space-y-4 lg:col-span-6">
                    <div class="card flex items-center gap-3 p-4"><span class="skeleton h-10 w-10 shrink-0 rounded-full"></span><span class="skeleton h-12 w-full"></span></div>
                    @foreach(range(1, 3) as $post)
                        <div class="card p-4">
                            <div class="flex items-center gap-3"><span class="skeleton h-10 w-10 rounded-full"></span><span class="skeleton h-4 w-40"></span></div>
                            <span class="skeleton mt-4 h-4 w-full"></span><span class="skeleton mt-2 h-4 w-2/3"></span><span class="skeleton mt-4 h-40 w-full"></span>
                        </div>
                    @endforeach
                </div>
                <div class="hidden lg:col-span-3 lg:block"><div class="card p-4"><span class="skeleton h-32 w-full"></span></div></div>
            </div>
        </main>
    </div>
    <script>
        window.__TLINK__ = {
            auth: {
                isAuthenticated: @json((bool) $user),
                canAdmin: @json((bool) ($canAdmin ?? false)),
                hasOffice: @json((bool) ($hasOffice ?? false)),
                user: @json($authUser ?? null),
            },
            feed: @json($feedPayload),
            feedHasMore: @json((bool) ($feedHasMore ?? false)),
            composer: @json($composer),
            partners: @json($partners),
            advert: @json($advert ?? null),
            links: @json($links),
            myBadges: @json($myBadges ?? []),
            menu: @json($menu ?? []),
            welcome: @json($welcome ?? null),
            storiesEnabled: @json((bool) ($storiesEnabled ?? false)),
            stories: @json($stories ?? []),
            upcoming: @json($upcoming ?? []),
            upcomingEnabled: @json((bool) ($upcomingEnabled ?? false)),
            pendingMemberships: @json($pendingMemberships ?? null),
            governorates: @json($governorates),
            csrf: @json(csrf_token()),
        };
    </script>
@endsection
