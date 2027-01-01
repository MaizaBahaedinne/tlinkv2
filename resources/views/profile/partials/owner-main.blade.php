@php
    $card = 'rounded-3xl border border-slate-200 bg-white p-6 shadow-soft';
    $steps = [
        ['Photo de profil', filled($avatarUrl), 'avatar'],
        ['Photo de couverture', filled($coverUrl), 'cover'],
        ['Titre professionnel', filled($profile->headline), 'modal-about'],
        ['Bio', filled($profile->bio), 'modal-about'],
        ['Compétences', $skillKeywords->isNotEmpty(), 'modal-skills'],
        ['Langues', $languageItems->isNotEmpty(), 'modal-languages'],
        ['Expérience pro', $professionalExperiences->isNotEmpty(), 'modal-professional'],
        ['Formation', $educations->isNotEmpty(), 'modal-education'],
    ];
    $done = collect($steps)->where(1, true)->count();
    $percent = (int) round($done / count($steps) * 100);
    $tabs = array_filter(['publications' => 'Publications', 'parcours' => 'Parcours', 'badges' => $earnedBadges->isNotEmpty() ? 'Badges' : null, 'apropos' => 'À propos']);
@endphp

<main class="app-container space-y-5 py-6">
    @if($errors->any())
        <p class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</p>
    @endif

    @include('profile.partials.hero', ['person' => $user, 'editable' => true])

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        <div class="min-w-0 space-y-5 lg:col-span-8">
            @include('profile.partials.posts')
            @include('profile.partials.details', ['editable' => true])
            @includeWhen($earnedBadges->isNotEmpty(), 'profile.partials.badges', ['editable' => true])
        </div>

        <aside class="min-w-0 space-y-5 lg:col-span-4" aria-label="Mes informations">
            @if($percent < 100)
                <section class="{{ $card }}">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-display text-lg font-semibold text-slate-900">Profil complété</h2>
                        <span class="text-sm font-semibold text-tlink-blue">{{ $percent }}%</span>
                    </div>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-tlink-blue" style="width: {{ $percent }}%"></div></div>
                    <ul class="mt-3">
                        @foreach($steps as [$label, $ok, $target])
                            <li class="flex min-h-11 items-center gap-2 text-sm {{ $ok ? 'text-slate-500 line-through' : 'text-slate-700' }}">
                                <i class="{{ $ok ? 'fa-solid fa-circle-check text-emerald-600' : 'fa-regular fa-circle text-slate-300' }} text-sm" aria-hidden="true"></i>
                                @if($ok)
                                    {{ $label }}
                                @else
                                    <button type="button" class="min-h-11 text-left hover:text-tlink-blue hover:underline" onclick="{{ in_array($target, ['avatar', 'cover']) ? "openMediaModal('{$target}')" : "openProfileModal('{$target}')" }}">{{ $label }}</button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @include('profile.partials.aside', ['editable' => true])
        </aside>
    </div>
</main>
