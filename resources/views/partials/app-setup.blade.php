{{-- Fenêtre « Prépare ton application » du fil (voir resources/js/app-setup.js) : sur téléphone, installer T.Link est obligatoire ;
     dans l'application installée, un seul bouton demande ensuite toutes les autorisations, une seule fois. --}}
@php($setupIcon = asset('app-icons/link/icon-192.png'))
<dialog data-app-setup data-push="{{ empty($webPushKey) ? '0' : '1' }}" aria-labelledby="app-setup-title" class="m-auto w-[min(92vw,27rem)] rounded-3xl border-0 p-0 text-slate-800 shadow-soft backdrop:bg-slate-900/80">
    <div class="p-5 sm:p-6">
        <div class="flex items-center gap-3">
            <img src="{{ $setupIcon }}" alt="" width="56" height="56" class="h-14 w-14 rounded-2xl">
            <h2 id="app-setup-title" class="font-display text-xl font-semibold leading-tight text-slate-900" data-setup-title></h2>
        </div>

        <section data-setup-panel="install" hidden class="mt-4 space-y-4">
            <p class="text-sm leading-6 text-slate-600" data-setup-intro>Sur téléphone, T.Link s’utilise avec son application : plein écran, accès direct et notifications.</p>
            <button type="button" data-setup-install hidden class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-tlink-blue px-4 text-base font-semibold text-white hover:bg-tlink-blue-700"><i class="fa-solid fa-download" aria-hidden="true"></i>Installer T.Link</button>
            <ol data-setup-steps="ios" hidden class="list-decimal space-y-2 pl-5 text-sm leading-6 text-slate-700">
                <li>Appuie sur <strong>Partager</strong> <i class="fa-solid fa-arrow-up-from-bracket mx-0.5" aria-hidden="true"></i> dans ton navigateur.</li>
                <li>Choisis <strong>Sur l’écran d’accueil</strong>, puis <strong>Ajouter</strong>.</li>
                <li>Ouvre <strong>T.Link</strong> depuis ton écran d’accueil et connecte-toi.</li>
            </ol>
            <ol data-setup-steps="android" hidden class="list-decimal space-y-2 pl-5 text-sm leading-6 text-slate-700">
                <li>Ouvre le menu <strong>⋮</strong> de ton navigateur.</li>
                <li>Choisis <strong>Installer l’application</strong> ou <strong>Ajouter à l’écran d’accueil</strong>.</li>
                <li>Ouvre <strong>T.Link</strong> depuis ton écran d’accueil.</li>
            </ol>
            <p data-setup-steps="embedded" hidden class="text-sm leading-6 text-slate-700">Tu es dans le navigateur d’une autre application, qui ne permet pas l’installation. Ouvre son menu, choisis <strong>Ouvrir dans le navigateur</strong> (Chrome ou Safari), puis installe T.Link.</p>
            <p data-setup-steps="installed" hidden class="rounded-xl bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-900">T.Link est installé. Ouvre-le maintenant depuis l’icône de ton écran d’accueil.</p>
        </section>

        <section data-setup-panel="permissions" hidden class="mt-4 space-y-4">
            <p class="text-sm leading-6 text-slate-600">Un seul bouton pour tout activer. Ton téléphone te demande ensuite de confirmer chaque autorisation : appuie sur <strong>Autoriser</strong>.</p>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ([
                    'notifications' => ['fa-bell', 'Notifications', 'Nouveaux messages et alertes.'],
                    'location' => ['fa-location-dot', 'Position (GPS)', 'Clubs et événements proches de toi.'],
                    'camera' => ['fa-camera', 'Caméra', 'QR codes, photos et vérification du profil.'],
                    'files' => ['fa-folder-open', 'Photos et fichiers', 'Tu choisis toi-même ce que tu envoies : rien à autoriser.'],
                ] as $permission => [$icon, $name, $purpose])
                    <li data-setup-permission="{{ $permission }}" class="flex items-center gap-3 py-3">
                        <i class="fa-solid {{ $icon }} w-5 text-center text-tlink-blue" aria-hidden="true"></i>
                        <span class="min-w-0 flex-1"><strong class="block text-slate-900">{{ $name }}</strong><span class="text-slate-600">{{ $purpose }}</span></span>
                        <span data-setup-state class="text-xs font-semibold text-slate-500" role="status"></span>
                    </li>
                @endforeach
            </ul>
            <p data-setup-message hidden class="rounded-xl bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900" role="alert"></p>
            <button type="button" data-setup-allow class="flex min-h-12 w-full items-center justify-center rounded-xl bg-tlink-blue px-4 text-base font-semibold text-white hover:bg-tlink-blue-700 disabled:opacity-60">Tout autoriser</button>
        </section>
    </div>
</dialog>
@vite(['resources/js/app-setup.js'])
