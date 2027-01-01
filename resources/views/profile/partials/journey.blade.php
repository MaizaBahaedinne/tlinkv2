{{-- Parcours Tunivisions : adhésions validées et postes, en cours ou terminés, regroupés par structure ; les mandats qui se suivent tiennent sur une ligne. --}}
<section class="profile-card profile-pad" aria-labelledby="parcours-title">
    <h2 id="parcours-title" class="profile-title">Parcours Tunivisions</h2>
    @if($structures->isEmpty())
        <p class="mt-2 text-sm text-slate-600">Tes adhésions validées apparaîtront ici automatiquement.</p>
        <a href="{{ route('memberships.index') }}" class="profile-more">Voir mes adhésions</a>
    @else
        <p class="mt-1 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-800"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Adhésions validées par Tunivisions</p>
        <ul class="profile-list">
            @foreach($structures as $structure)
                <li class="flex gap-3">
                    <x-org-logo :url="$structure['logo_url']" :name="$structure['name']" icon="fa-solid fa-people-group" size="sm" class="!h-12 !w-12 !text-base" />
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900">{{ $structure['name'] }}</p>
                        @if(filled($structure['info']))<p class="text-xs text-slate-600">{{ $structure['info'] }}</p>@endif
                        <ul class="mt-2 space-y-2">
                            @foreach($structure['entries'] as $entry)
                                @php($part = 'mandats-'.$loop->parent->index.'-'.$loop->index)
                                <li class="border-l-2 border-tlink-blue pl-3 text-sm text-slate-700">
                                    <span class="font-medium">{{ $entry['role'] }}</span>@if(filled($entry['department'])) · {{ $entry['department'] }}@endif
                                    @if($entry['period'] !== '')<span class="block text-xs text-slate-600">{{ \Illuminate\Support\Str::ucfirst($entry['period']) }}</span>@endif
                                    @if(count($entry['mandates']) > 1)
                                        <button type="button" class="profile-more" data-expand="{{ $part }}" data-more="Voir les {{ count($entry['mandates']) }} mandats" data-less="Masquer les mandats" aria-expanded="false" aria-controls="{{ $part }}">Voir les {{ count($entry['mandates']) }} mandats</button>
                                        <ul id="{{ $part }}" data-part="{{ $part }}" class="space-y-1 pb-1 text-xs text-slate-600" hidden>
                                            @foreach($entry['mandates'] as $mandate)
                                                <li>{{ \Illuminate\Support\Str::ucfirst($mandate) }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if($otherMemberships->isNotEmpty())
        <div class="profile-divider">
            <h3 class="text-sm font-semibold text-slate-900">Autres adhésions <span class="font-normal text-slate-600">(visibles uniquement par toi)</span></h3>
            <ul class="mt-2 space-y-2 text-sm text-slate-700">
                @foreach($otherMemberships as $other)
                    <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                        <span>{{ $other['name'] }}@if($other['date'])<span class="block text-xs text-slate-600">{{ \App\Support\FrenchDate::day($other['date']) }}</span>@endif</span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $other['status'] }}</span>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('memberships.index') }}" class="profile-more">Voir mes adhésions</a>
        </div>
    @endif
</section>
