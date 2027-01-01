{{-- Colonne latérale : à propos, compétences, langues. --}}
@php
    $card = 'rounded-3xl border border-slate-200 bg-white p-5 shadow-soft sm:p-6';
    $editBtn = 'inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-slate-300 px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50';
    $headline = $profile->headline && $profile->headline !== $role ? $profile->headline : null;
@endphp
@if($editable || $profile->bio || $headline || $highlights->isNotEmpty())
    <section id="apropos" class="scroll-mt-20 {{ $card }}">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-lg font-semibold text-slate-900">À propos</h2>
            @if($editable)<button type="button" class="{{ $editBtn }}" aria-label="Modifier À propos" onclick="openProfileModal('modal-about')"><i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Modifier</button>@endif
        </div>
        @if($headline)<p class="mt-2 text-sm font-semibold text-slate-800">{{ $headline }}</p>@endif
        @if($profile->bio || $editable)
            <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700 [overflow-wrap:anywhere]">{{ $profile->bio ?: 'Présente en quelques mots ton engagement, tes valeurs et tes objectifs.' }}</p>
        @endif
        @include('profile.partials.highlights')
    </section>
@endif

@if($editable || $skillKeywords->isNotEmpty())
    <section class="{{ $card }}">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-lg font-semibold text-slate-900">Compétences</h2>
            @if($editable)<button type="button" class="{{ $editBtn }}" aria-label="Modifier les compétences" onclick="openProfileModal('modal-skills')"><i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Modifier</button>@endif
        </div>
        @if($skillKeywords->isEmpty())
            <p class="mt-3 text-sm text-slate-600">Ajoute tes compétences clés.</p>
        @else
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach($skillKeywords as $skill)
                    <li class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">{{ $skill }}</li>
                @endforeach
            </ul>
        @endif
    </section>
@endif

@if($editable || $languageItems->isNotEmpty())
    <section class="{{ $card }}">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-display text-lg font-semibold text-slate-900">Langues</h2>
            @if($editable)<button type="button" class="{{ $editBtn }}" aria-label="Modifier les langues" onclick="openProfileModal('modal-languages')"><i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Modifier</button>@endif
        </div>
        @if($languageItems->isEmpty())
            <p class="mt-3 text-sm text-slate-600">Ajoute tes langues.</p>
        @else
            <ul class="mt-3 space-y-2">
                @foreach($languageItems as $language)
                    <li class="flex items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-700">
                        <span class="font-medium">{{ $language['name'] ?? 'Langue' }}</span>
                        @if(filled($language['level'] ?? null))<span class="text-xs font-semibold text-slate-600">{{ $language['level'] }}</span>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
