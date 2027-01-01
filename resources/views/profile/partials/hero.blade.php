{{-- En-tête du profil : bannière, photo, identité, actions et onglets. $person = membre affiché, $editable = propriétaire du profil. --}}
@php
    $isVerified = $profile?->identity_verified_at !== null;
    $verification = $editable && ! $isVerified ? \App\Support\IdentityVerifications::latestFor($person) : null;
    $line = collect([$club?->title, $school['name'] ?? null])->filter()->unique();
    $canMessage = ! $editable && \App\Support\Messenger\Messenger::enabled() && \App\Support\Domains::reachableFrom(\App\Support\Domains::sectionOf(request()), 'messenger');
@endphp
<section class="rounded-3xl border border-slate-200 bg-white shadow-soft" aria-label="Identité">
    <div class="relative h-[92px] overflow-hidden rounded-t-3xl bg-gradient-to-br from-tlink-blue via-tlink-blue to-slate-900 sm:h-32">
        @if($coverUrl)
            <img src="{{ $coverUrl }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        @endif
        @if($editable)
            <button type="button" class="absolute right-3 top-3 inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-3 text-xs font-semibold text-slate-800 shadow-soft hover:bg-slate-50" onclick="openMediaModal('cover')">
                <i class="fa-solid fa-camera" aria-hidden="true"></i> <span class="sr-only sm:not-sr-only">Modifier la couverture</span>
            </button>
        @endif
    </div>

    <div class="px-4 pb-4 sm:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:gap-5">
            <div class="relative z-10 -mt-12 w-fit shrink-0 sm:-mt-14">
                <div class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-3xl border-4 border-white bg-tlink-blue text-3xl font-semibold text-white shadow-soft sm:h-32 sm:w-32 sm:text-4xl">
                    @if($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Photo de {{ $person->name }}" class="h-full w-full object-cover">
                    @else
                        <span aria-hidden="true">{{ $avatarInitials ?: 'TL' }}</span>
                    @endif
                </div>
                @if($editable)
                    <button type="button" class="absolute -bottom-2 -right-3 flex h-11 w-11 items-center justify-center rounded-full border-2 border-white bg-slate-900 text-sm text-white shadow-soft hover:bg-slate-700" onclick="openMediaModal('avatar')" aria-label="Modifier la photo de profil">
                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                    </button>
                @endif
            </div>

            <div class="min-w-0 flex-1 sm:pt-4">
                <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                    <h1 class="min-w-0 font-display text-2xl font-semibold text-slate-900 [overflow-wrap:anywhere] sm:text-3xl">{{ $person->name }}</h1>
                    @if($isVerified)
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-sky-100 px-2.5 py-1 text-xs font-bold text-sky-800" title="Identité vérifiée par la Fondation Tunivisions"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Profil vérifié</span>
                    @elseif($editable && $verification?->isPending())
                        <a href="{{ route('profile.verification') }}" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full bg-amber-100 px-3 text-xs font-bold text-amber-800 hover:bg-amber-200 sm:min-h-8"><i class="fa-regular fa-clock" aria-hidden="true"></i> Vérification en cours</a>
                    @elseif($editable)
                        <a href="{{ route('profile.verification') }}" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full border border-slate-300 bg-white px-3 text-xs font-bold text-slate-700 hover:bg-slate-50 sm:min-h-8"><i class="fa-regular fa-circle-check" aria-hidden="true"></i> Faire vérifier mon profil</a>
                    @endif
                </div>
                <p class="mt-1 text-base font-medium text-slate-700">{{ $role ?? ($editable ? 'Ajoute un titre à ton profil.' : 'Membre Tunivisions') }}</p>
                @if($line->isNotEmpty())
                    <p class="mt-0.5 text-sm text-slate-600">{{ $line->implode(' · ') }}</p>
                @endif
            </div>

            <div class="flex flex-wrap gap-2 sm:pt-4">
                @if($editable)
                    <button type="button" class="btn-primary flex-1 sm:flex-none" onclick="openProfileModal('modal-about')"><i class="fa-solid fa-pen text-xs" aria-hidden="true"></i> Modifier</button>
                @elseif($canMessage)
                    <form method="post" action="{{ route('messenger.direct', $person) }}" class="flex flex-1 sm:flex-none">
                        @csrf
                        <button type="submit" class="btn-primary w-full" aria-label="Envoyer un message à {{ $person->name }}"><i class="fa-regular fa-comment-dots" aria-hidden="true"></i> Message</button>
                    </form>
                @endif
                <button type="button" class="btn-secondary flex-1 sm:flex-none" data-share-profile data-url="{{ route('member.show', $person) }}" data-title="{{ $person->name }} sur T.Link"><i class="fa-solid fa-share-nodes" aria-hidden="true"></i> Partager</button>
                <p class="w-full text-xs text-slate-600 empty:hidden sm:text-right" role="status" data-share-status></p>
            </div>
        </div>
    </div>

    {{-- Onglets dans la carte : ils défilent avec elle et ne passent jamais sur le menu principal. --}}
    <nav class="flex gap-1 overflow-x-auto border-t border-slate-200 [scrollbar-width:none] px-2 sm:px-6" aria-label="Sections du profil">
        @foreach($tabs as $anchor => $text)
            <a href="#{{ $anchor }}" class="inline-flex min-h-12 shrink-0 items-center rounded-lg px-3 text-sm font-semibold text-slate-600 hover:text-tlink-blue focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-tlink-blue">{{ $text }}</a>
        @endforeach
    </nav>
</section>

@once
<script>
    // Partage du profil : menu de partage du téléphone, sinon copie du lien.
    document.querySelector('[data-share-profile]')?.addEventListener('click', async function () {
        var button = this, status = document.querySelector('[data-share-status]');
        if (navigator.share) {
            try { await navigator.share({ title: button.dataset.title, url: button.dataset.url }); return; }
            catch (error) { if (error.name === 'AbortError') { return; } }
        }
        try { await navigator.clipboard.writeText(button.dataset.url); status.textContent = 'Lien copié.'; }
        catch (error) { status.textContent = button.dataset.url; }
    });
</script>
@endonce
