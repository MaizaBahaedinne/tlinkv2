{{--
    Page de profil en trois colonnes : identité | publications et parcours | compétences et formation.
    $person = membre affiché, $editable = propriétaire du profil. Grille et couleurs : resources/css/profile.css.
--}}
@php
    $hasAssociative = $editable || $associativeExperiences->isNotEmpty();
    $hasProfessional = $editable || $professionalExperiences->isNotEmpty();
    $hasJourney = $editable || $structures->isNotEmpty();
    $tabs = array_filter([
        'publications' => 'Publications',
        'parcours' => $hasJourney ? 'Parcours' : null,
        'experience' => $hasAssociative || $hasProfessional ? 'Expérience' : null,
        'badges' => $earnedBadges->isNotEmpty() ? 'Badges' : null,
    ]);
@endphp
<main class="app-container profile-page">
    @if($errors->any())
        <p class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</p>
    @endif

    <div class="profile-grid">
        <div class="profile-identity" data-profile-identity>
            @include('profile.partials.identity')
        </div>

        <div class="profile-main">
            <nav class="profile-card profile-tabs" aria-label="Sections du profil">
                @foreach($tabs as $anchor => $text)
                    <a href="#{{ $anchor }}">{{ $text }}</a>
                @endforeach
            </nav>

            @include('profile.partials.posts')
            @includeWhen($hasJourney, 'profile.partials.journey')

            @if($hasAssociative || $hasProfessional)
                <div id="experience" class="profile-stack scroll-mt-24">
                    @includeWhen($hasAssociative, 'profile.partials.entries', ['title' => 'Expérience associative', 'items' => $associativeExperiences, 'section' => 'associative_experiences', 'modal' => 'modal-associative', 'empty' => 'Ajoute tes engagements hors Tunivisions.', 'icon' => 'fa-solid fa-people-group'])
                    @includeWhen($hasProfessional, 'profile.partials.entries', ['title' => 'Expérience professionnelle', 'items' => $professionalExperiences, 'section' => 'professional_experiences', 'modal' => 'modal-professional', 'empty' => 'Ajoute tes stages et tes emplois.', 'icon' => 'fa-solid fa-building'])
                </div>
            @endif
        </div>

        <aside class="profile-side" aria-label="{{ $editable ? 'Mes compétences et formations' : 'Compétences et formations de '.$person->name }}">
            @includeWhen($editable, 'profile.partials.completion')
            @includeWhen($editable || $skillKeywords->isNotEmpty(), 'profile.partials.skills')
            @includeWhen($editable || $educations->isNotEmpty(), 'profile.partials.entries', ['title' => 'Formation', 'items' => $educations, 'section' => 'educations', 'modal' => 'modal-education', 'empty' => 'Ajoute tes études et tes diplômes.', 'icon' => 'fa-solid fa-graduation-cap'])
            @includeWhen($earnedBadges->isNotEmpty(), 'profile.partials.badges')
            @includeWhen($editable || $certifications->isNotEmpty() || $academyCertificates->isNotEmpty(), 'profile.partials.entries', ['title' => 'Certifications', 'items' => $certifications, 'certificates' => $academyCertificates, 'section' => 'certifications', 'modal' => 'modal-certification', 'empty' => 'Tes certificats Tunivisions Academy apparaîtront ici automatiquement.', 'icon' => 'fa-solid fa-certificate'])
        </aside>
    </div>
</main>

<script>
    (function () {
        // Éléments à déplier : le bouton (aria-controls) montre ou cache les éléments [data-part] du même nom.
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-expand]');
            if (!button) { return; }
            var open = button.getAttribute('aria-expanded') !== 'true', name = button.dataset.expand;
            button.setAttribute('aria-expanded', open);
            button.textContent = open ? button.dataset.less : button.dataset.more;
            document.querySelectorAll('[data-part="' + name + '"]').forEach(function (part) { part.hidden = !open; });
            if (name === 'bio') { document.getElementById('profile-bio').classList.toggle('line-clamp-5', !open); }
        });

        // « Voir plus » de la bio : seulement si le texte dépasse cinq lignes.
        var bio = document.getElementById('profile-bio'), more = document.querySelector('[data-expand="bio"]');
        function measureBio() {
            if (bio && more && more.getAttribute('aria-expanded') !== 'true') { more.hidden = bio.scrollHeight <= bio.clientHeight + 1; }
        }

        // Colonne gauche plus haute que l'écran : elle défile avec la page jusqu'à son dernier bloc, puis reste en place.
        var identity = document.querySelector('[data-profile-identity]');
        function measureIdentity() { identity.style.setProperty('--identity-height', identity.offsetHeight + 'px'); measureBio(); }
        new ResizeObserver(measureIdentity).observe(identity);
        document.fonts?.ready.then(measureIdentity);

        // Partage : menu de partage du téléphone, sinon copie du lien.
        document.querySelector('[data-share-profile]').addEventListener('click', async function () {
            var button = this, status = document.querySelector('[data-share-status]');
            if (navigator.share) {
                try { await navigator.share({ title: button.dataset.title, url: button.dataset.url }); return; }
                catch (error) { if (error.name === 'AbortError') { return; } }
            }
            try { await navigator.clipboard.writeText(button.dataset.url); status.textContent = 'Lien copié.'; }
            catch (error) { status.textContent = button.dataset.url; }
        });
    })();
</script>
