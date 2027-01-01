{{-- Carte d'identité du profil : couverture, photo, nom, poste, clubs, école, actions, à propos, langues. --}}
@php
    $isVerified = $profile?->identity_verified_at !== null;
    $verification = $editable && ! $isVerified ? \App\Support\IdentityVerifications::latestFor($person) : null;
    $canMessage = ! $editable && \App\Support\Messenger\Messenger::enabled() && \App\Support\Domains::reachableFrom(\App\Support\Domains::sectionOf(request()), 'messenger');
    $headline = $profile->headline && $profile->headline !== $role ? $profile->headline : null;
    $schoolLink = preg_match('#^https?://#i', (string) ($school['url'] ?? '')) === 1 ? $school['url'] : null;
@endphp
<section class="profile-card overflow-hidden" aria-label="Identité">
    <div class="relative h-24 overflow-hidden bg-gradient-to-br from-tlink-blue via-tlink-blue to-slate-900">
        @if($coverUrl)
            <img src="{{ $coverUrl }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        @endif
        @if($editable)
            <button type="button" class="absolute right-3 top-3 grid h-11 w-11 place-items-center rounded-full bg-white text-sm text-slate-800 shadow-soft hover:bg-slate-50" onclick="openMediaModal('cover')" aria-label="Modifier la couverture" title="Modifier la couverture">
                <i class="fa-solid fa-camera" aria-hidden="true"></i>
            </button>
        @endif
    </div>

    <div class="px-5 pb-5">
        <div class="relative z-10 -mt-12 w-fit">
            <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-3xl border-4 border-white bg-tlink-blue text-3xl font-semibold text-white">
                @if($avatarUrl)
                    <img src="{{ $avatarUrl }}" alt="Photo de {{ $person->name }}" class="h-full w-full object-cover">
                @else
                    <span aria-hidden="true">{{ $avatarInitials ?: 'TL' }}</span>
                @endif
            </div>
            @if($editable)
                <button type="button" class="absolute -bottom-2 -right-4 grid h-11 w-11 place-items-center rounded-full border-2 border-white bg-slate-900 text-sm text-white hover:bg-slate-700" onclick="openMediaModal('avatar')" aria-label="Modifier la photo de profil" title="Modifier la photo de profil">
                    <i class="fa-solid fa-camera" aria-hidden="true"></i>
                </button>
            @endif
        </div>

        <h1 class="mt-4 font-display text-2xl font-semibold leading-tight text-slate-900 [overflow-wrap:anywhere]">{{ $person->name }}</h1>
        @if($isVerified)
            <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold text-sky-800" title="Identité vérifiée par la Fondation Tunivisions"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Profil vérifié</p>
        @elseif($editable && $verification?->isPending())
            <a href="{{ route('profile.verification') }}" class="mt-2 inline-flex min-h-11 items-center gap-1.5 rounded-full bg-amber-100 px-3 text-xs font-bold text-amber-800 hover:bg-amber-200"><i class="fa-regular fa-clock" aria-hidden="true"></i> Vérification en cours</a>
        @elseif($editable)
            <a href="{{ route('profile.verification') }}" class="mt-2 inline-flex min-h-11 items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3 text-xs font-bold text-slate-700 hover:bg-slate-50"><i class="fa-regular fa-circle-check" aria-hidden="true"></i> Faire vérifier mon profil</a>
        @endif

        <p class="mt-2 text-sm font-semibold leading-6 text-slate-800">{{ $role ?? ($editable ? 'Ajoute un titre à ton profil.' : 'Membre Tunivisions') }}</p>
        @if($clubs->isNotEmpty())
            <ul class="mt-1 text-sm text-slate-600" aria-label="Clubs">
                @foreach($clubs as $club)
                    <li><a href="{{ route('club.show', $club) }}" class="inline-flex min-h-11 items-center gap-2 underline-offset-2 hover:underline"><i class="fa-solid fa-people-group text-xs" aria-hidden="true"></i>{{ $club->title }}</a></li>
                @endforeach
            </ul>
        @endif
        @if($school)
            <div class="mt-2 flex items-center gap-2.5 text-sm text-slate-600" data-highlight="school">
                <x-org-logo :url="$school['logo_url']" :name="$school['name']" icon="fa-solid fa-graduation-cap" size="sm" class="!h-9 !w-9 !text-sm" />
                @if($schoolLink)
                    <a href="{{ $schoolLink }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 min-w-0 items-center underline-offset-2 hover:underline">{{ $school['name'] }}</a>
                @else
                    <span class="min-w-0">{{ $school['name'] }}</span>
                @endif
            </div>
        @endif

        <div class="mt-4 flex gap-2">
            @if($editable)
                <button type="button" class="btn-primary min-w-0 flex-1 !px-3" onclick="openProfileModal('modal-about')"><i class="fa-solid fa-pen text-xs" aria-hidden="true"></i> Modifier</button>
            @elseif($canMessage)
                <form method="post" action="{{ route('messenger.direct', $person) }}" class="flex min-w-0 flex-1">
                    @csrf
                    <button type="submit" class="btn-primary w-full !px-3" aria-label="Envoyer un message à {{ $person->name }}"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i> Message</button>
                </form>
            @endif
            <button type="button" class="btn-secondary min-w-0 flex-1 !px-3" data-share-profile data-url="{{ route('member.show', $person) }}" data-title="{{ $person->name }} sur T.Link"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> Partager</button>
        </div>
        <p class="mt-2 text-xs text-slate-600 [overflow-wrap:anywhere] empty:hidden" role="status" data-share-status></p>

        @if($editable || $profile->bio || $headline)
            <div class="profile-divider">
                <h2 class="profile-title">À propos</h2>
                @if($headline)<p class="mt-2 text-sm font-semibold text-slate-800">{{ $headline }}</p>@endif
                @if($profile->bio)
                    <p id="profile-bio" class="mt-2 line-clamp-5 whitespace-pre-line text-sm leading-6 text-slate-700 [overflow-wrap:anywhere]">{{ $profile->bio }}</p>
                    <button type="button" class="profile-more" data-expand="bio" data-more="Voir plus" data-less="Voir moins" aria-expanded="false" aria-controls="profile-bio" hidden>Voir plus</button>
                @elseif($editable)
                    <p class="mt-2 text-sm leading-6 text-slate-600">Présente en quelques mots ton engagement, tes valeurs et tes objectifs.</p>
                @endif
            </div>
        @endif

        @if($editable || $languageItems->isNotEmpty())
            <div class="profile-divider">
                <div class="profile-heading">
                    <h2 class="profile-title">Langues</h2>
                    @if($editable)<button type="button" class="profile-edit" aria-label="Modifier les langues" title="Modifier les langues" onclick="openProfileModal('modal-languages')"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>@endif
                </div>
                @if($languageItems->isEmpty())
                    <p class="mt-1 text-sm text-slate-600">Ajoute les langues que tu parles.</p>
                @else
                    <ul class="mt-2 space-y-2 text-sm text-slate-700">
                        @foreach($languageItems as $language)
                            <li class="flex items-center justify-between gap-3">
                                <span class="min-w-0 font-medium">{{ $language['name'] ?? 'Langue' }}</span>
                                @if(filled($language['level'] ?? null))<span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $language['level'] }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>
</section>
