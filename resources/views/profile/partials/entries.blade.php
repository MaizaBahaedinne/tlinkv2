{{-- Une carte du parcours saisi par le membre : $title, $items, $section, $modal, $empty, $icon ; $certificates = certificats Academy ajoutés automatiquement. --}}
@php
    use App\Support\FrenchDate;

    $certificates ??= collect();
    $degrees = ['bac' => 'Bac', 'licence' => 'Licence', 'bts' => 'BTS', 'master' => 'Master', 'ingenieur' => 'Ingénieur', 'doctorat' => 'Doctorat', 'autre' => null];
@endphp
<section class="profile-card profile-pad">
    <div class="profile-heading">
        <h2 class="profile-title">{{ $title }}</h2>
        @if($editable)<button type="button" class="profile-edit" aria-label="Modifier : {{ $title }}" title="Modifier" onclick="openProfileModal('{{ $modal }}')"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>@endif
    </div>

    @if($items->isEmpty() && $certificates->isEmpty())
        <p class="mt-1 text-sm text-slate-600">{{ $empty }}</p>
    @else
        <ul class="profile-list">
            @foreach($certificates as $certificate)
                <li class="flex gap-3">
                    <x-org-logo :url="$certificate['logo_url'] ?? null" :name="$certificate['issuer']" icon="fa-solid fa-graduation-cap" size="sm" class="!h-11 !w-11 !text-base" />
                    <div class="min-w-0 flex-1 text-sm [overflow-wrap:anywhere]">
                        <p class="font-semibold text-slate-900">{{ $certificate['name'] }}</p>
                        <p class="text-xs text-slate-600">{{ $certificate['issuer'] }} · {{ FrenchDate::month($certificate['date_obtained']) }}</p>
                        <p class="mt-1 text-xs font-semibold text-emerald-800"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Obtenu via Tunivisions Academy</p>
                        <a href="{{ $certificate['url'] }}" target="_blank" rel="noopener noreferrer" class="profile-more" title="Certificat {{ $certificate['code'] }}">Voir le certificat</a>
                    </div>
                </li>
            @endforeach
            @foreach($items as $item)
                @php
                    [$name, $place] = match ($section) {
                        'educations' => [trim(implode(' · ', array_filter([array_key_exists($type = (string) ($item['degree_type'] ?? ''), $degrees) ? $degrees[$type] : $type, $item['diploma_name'] ?? null]))) ?: 'Formation', $item['school'] ?? null],
                        'professional_experiences' => [$item['role'] ?? 'Poste', $item['company'] ?? null],
                        'certifications' => [$item['name'] ?? 'Certification', $item['issuer'] ?? null],
                        default => [$item['role'] ?? 'Membre', $item['club_name'] ?? null],
                    };
                    $when = $section === 'certifications' ? FrenchDate::month($item['date_obtained'] ?? null) : FrenchDate::period($item['start_date'] ?? null, $item['end_date'] ?? null);
                    $link = preg_match('#^https?://#i', (string) ($item['url'] ?? '')) === 1 ? $item['url'] : null;
                @endphp
                <li class="relative flex gap-3 {{ $editable ? 'pr-10' : '' }}">
                    @include('profile.partials.journey-delete')
                    <x-org-logo :url="$item['logo_url'] ?? null" :name="$place ?? ''" :icon="$icon" size="sm" class="!h-11 !w-11 !text-base" />
                    <div class="min-w-0 flex-1 text-sm [overflow-wrap:anywhere]">
                        <p class="font-semibold text-slate-900">{{ $name }}</p>
                        @if(filled($place))<p class="text-slate-700">{{ $place }}@if(filled($item['department'] ?? null)) · {{ $item['department'] }}@endif</p>@endif
                        @if(filled($item['info'] ?? null))<p class="text-xs text-slate-600">{{ $item['info'] }}</p>@endif
                        @if($when !== '')<p class="text-xs text-slate-600">{{ \Illuminate\Support\Str::ucfirst($when) }}</p>@endif
                        @if(filled($item['description'] ?? null))<p class="mt-2 whitespace-pre-line text-slate-700">{{ $item['description'] }}</p>@endif
                        @if(in_array($section, ['associative_experiences', 'certifications'], true))<p class="mt-1 text-xs font-medium text-slate-600">Externe</p>@endif
                        @if($link)<a href="{{ $link }}" target="_blank" rel="noopener noreferrer nofollow" class="profile-more">{{ $section === 'certifications' ? 'Voir le certificat' : 'Voir le site' }}</a>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
