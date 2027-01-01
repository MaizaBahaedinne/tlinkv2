{{-- Parcours : engagements Tunivisions regroupés par structure, puis expériences, formations et certifications saisies par le membre. --}}
@php
    use App\Support\FrenchDate;

    $editButton = 'inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50';
    $blocks = collect([
        ['title' => 'Expérience associative', 'icon' => 'fa-solid fa-people-group', 'items' => $associativeExperiences, 'auto' => collect(), 'section' => 'associative_experiences', 'modal' => 'modal-associative', 'empty' => 'Aucune autre expérience associative.', 'logo' => 'fa-solid fa-people-group'],
        ['title' => 'Expérience professionnelle', 'icon' => 'fa-solid fa-briefcase', 'items' => $professionalExperiences, 'auto' => collect(), 'section' => 'professional_experiences', 'modal' => 'modal-professional', 'empty' => 'Aucune expérience professionnelle.', 'logo' => 'fa-solid fa-building'],
        ['title' => 'Formation', 'icon' => 'fa-solid fa-graduation-cap', 'items' => $educations, 'auto' => collect(), 'section' => 'educations', 'modal' => 'modal-education', 'empty' => 'Aucune formation.', 'logo' => 'fa-solid fa-graduation-cap'],
        ['title' => 'Certifications', 'icon' => 'fa-solid fa-certificate', 'items' => $certifications, 'auto' => $academyCertificates, 'section' => 'certifications', 'modal' => 'modal-certification', 'empty' => 'Aucune certification. Tes certificats Tunivisions Academy apparaîtront ici automatiquement.', 'logo' => 'fa-solid fa-certificate'],
    ])->filter(fn (array $block): bool => $editable || $block['items']->isNotEmpty() || $block['auto']->isNotEmpty());
@endphp

<section id="parcours" class="scroll-mt-20 rounded-3xl border border-slate-200 bg-white p-5 shadow-soft sm:p-6" aria-labelledby="parcours-title">
    <h2 id="parcours-title" class="font-display text-xl font-semibold text-slate-900">Parcours</h2>

    <div class="mt-5 space-y-8">
        @if($editable || $structures->isNotEmpty())
            <div>
                <h3 class="flex items-center gap-3 text-base font-semibold text-slate-900">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-tlink-blue" aria-hidden="true"><i class="fa-solid fa-route"></i></span>
                    Tunivisions
                </h3>
                @if($structures->isEmpty())
                    <p class="mt-3 text-sm text-slate-600">Tes adhésions validées apparaîtront ici automatiquement : <a href="{{ route('memberships.index') }}" class="font-semibold text-tlink-blue underline">mes adhésions</a>.</p>
                @else
                    <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Adhésions validées par Tunivisions</p>
                    <ul class="mt-3 space-y-3">
                        @foreach($structures as $structure)
                            <li class="flex gap-3 rounded-2xl bg-slate-50 p-3 sm:p-4">
                                <x-org-logo :url="$structure['logo_url']" :name="$structure['name']" icon="fa-solid fa-people-group" size="sm" class="!h-12 !w-12 !text-base" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-900">{{ $structure['name'] }}</p>
                                    @if(filled($structure['info']))<p class="text-xs text-slate-600">{{ $structure['info'] }}</p>@endif
                                    <ul class="mt-2 space-y-2">
                                        @foreach($structure['entries'] as $entry)
                                            <li class="border-l-2 border-tlink-blue pl-3 text-sm text-slate-700">
                                                <span class="font-medium">{{ $entry['role'] }}</span>@if(filled($entry['department'])) · {{ $entry['department'] }}@endif
                                                @if($entry['period'] !== '')<span class="block text-xs text-slate-600">{{ \Illuminate\Support\Str::ucfirst($entry['period']) }}</span>@endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @foreach($blocks as $block)
            <div>
                <div class="flex items-center justify-between gap-3">
                    <h3 class="flex items-center gap-3 text-base font-semibold text-slate-900">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-tlink-blue" aria-hidden="true"><i class="{{ $block['icon'] }}"></i></span>
                        {{ $block['title'] }}
                    </h3>
                    @if($editable)<button type="button" class="{{ $editButton }}" aria-label="Modifier : {{ $block['title'] }}" onclick="openProfileModal('{{ $block['modal'] }}')"><i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Modifier</button>@endif
                </div>

                @if($block['items']->isEmpty() && $block['auto']->isEmpty())
                    <p class="mt-3 text-sm text-slate-600">{{ $block['empty'] }}</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @foreach($block['auto'] as $certificate)
                            <li class="flex gap-3 rounded-2xl bg-slate-50 p-3 sm:p-4">
                                <x-org-logo :url="$certificate['logo_url'] ?? null" :name="$certificate['issuer']" icon="fa-solid fa-graduation-cap" size="sm" class="!h-12 !w-12 !text-base" />
                                <div class="min-w-0 flex-1 text-sm">
                                    <p class="font-semibold text-slate-900">{{ $certificate['name'] }}</p>
                                    <p class="text-xs text-slate-600">{{ $certificate['issuer'] }} · {{ FrenchDate::month($certificate['date_obtained']) }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-3 text-xs">
                                        <span class="font-semibold text-emerald-800"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Obtenu via Tunivisions Academy</span>
                                        <a href="{{ $certificate['url'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center font-semibold text-tlink-blue underline">Voir le certificat ({{ $certificate['code'] }})</a>
                                    </p>
                                </div>
                            </li>
                        @endforeach
                        @foreach($block['items'] as $item)
                            @php
                                [$title, $place] = match ($block['section']) {
                                    'educations' => [trim(implode(' · ', array_filter([$item['degree_type'] ?? null, $item['diploma_name'] ?? null]))) ?: 'Formation', $item['school'] ?? null],
                                    'professional_experiences' => [$item['role'] ?? 'Poste', $item['company'] ?? null],
                                    'certifications' => [$item['name'] ?? 'Certification', $item['issuer'] ?? null],
                                    default => [$item['role'] ?? 'Membre', $item['club_name'] ?? null],
                                };
                                $when = $block['section'] === 'certifications' ? FrenchDate::month($item['date_obtained'] ?? null) : FrenchDate::period($item['start_date'] ?? null, $item['end_date'] ?? null);
                                $link = preg_match('#^https?://#i', (string) ($item['url'] ?? '')) === 1 ? $item['url'] : null;
                            @endphp
                            <li class="relative flex gap-3 rounded-2xl bg-slate-50 p-3 sm:p-4 {{ $editable ? 'pr-14 sm:pr-16' : '' }}">
                                @include('profile.partials.journey-delete', ['section' => $block['section']])
                                <x-org-logo :url="$item['logo_url'] ?? null" :name="$place ?? ''" :icon="$block['logo']" size="sm" class="!h-12 !w-12 !text-base" />
                                <div class="min-w-0 flex-1 text-sm [overflow-wrap:anywhere]">
                                    <p class="font-semibold text-slate-900">{{ $title }}</p>
                                    @if(filled($place))<p class="text-slate-700">{{ $place }}@if(filled($item['department'] ?? null)) · {{ $item['department'] }}@endif</p>@endif
                                    @if(filled($item['info'] ?? null))<p class="text-xs text-slate-600">{{ $item['info'] }}</p>@endif
                                    @if($when !== '')<p class="text-xs text-slate-600">{{ \Illuminate\Support\Str::ucfirst($when) }}</p>@endif
                                    @if(filled($item['description'] ?? null))<p class="mt-2 whitespace-pre-line text-slate-700">{{ $item['description'] }}</p>@endif
                                    @if($link)<a href="{{ $link }}" target="_blank" rel="noopener noreferrer nofollow" class="inline-flex min-h-11 items-center text-xs font-semibold text-tlink-blue underline">{{ $block['section'] === 'certifications' ? 'Voir la certification' : 'Voir le site' }}</a>@endif
                                    @if(in_array($block['section'], ['associative_experiences', 'certifications'], true))<p class="mt-1 text-xs font-medium text-slate-600">Externe</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
</section>
