{{-- Ce qu'il reste à remplir : visible par le propriétaire seulement, jusqu'à ce que tout soit fait. --}}
@php
    $steps = collect([
        ['Photo de profil', filled($avatarUrl), 'avatar'],
        ['Photo de couverture', filled($coverUrl), 'cover'],
        ['Titre professionnel', filled($profile->headline), 'modal-about'],
        ['Bio', filled($profile->bio), 'modal-about'],
        ['Compétences', $skillKeywords->isNotEmpty(), 'modal-skills'],
        ['Langues', $languageItems->isNotEmpty(), 'modal-languages'],
        ['Expérience pro', $professionalExperiences->isNotEmpty(), 'modal-professional'],
        ['Formation', $educations->isNotEmpty(), 'modal-education'],
    ]);
    $missing = $steps->where(1, false);
    $percent = (int) round(($steps->count() - $missing->count()) / $steps->count() * 100);
@endphp
@if($missing->isNotEmpty())
    <section class="profile-card profile-pad">
        <div class="flex items-center justify-between gap-3">
            <h2 class="profile-title">Profil complété</h2>
            <span class="text-sm font-semibold text-slate-900">{{ $percent }} %</span>
        </div>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100" aria-hidden="true"><div class="h-full rounded-full bg-tlink-blue" style="width: {{ $percent }}%"></div></div>
        <p class="mt-3 text-xs text-slate-600">Il te reste à ajouter :</p>
        <ul>
            @foreach($missing as [$label, $ok, $target])
                <li><button type="button" class="flex min-h-11 w-full items-center gap-2 text-left text-sm text-slate-700 hover:text-tlink-blue hover:underline" onclick="{{ in_array($target, ['avatar', 'cover'], true) ? "openMediaModal('{$target}')" : "openProfileModal('{$target}')" }}"><i class="fa-solid fa-plus text-xs text-slate-500" aria-hidden="true"></i>{{ $label }}</button></li>
            @endforeach
        </ul>
    </section>
@endif
