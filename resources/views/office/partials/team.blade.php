{{-- Une équipe par poste occupé : responsable direct, collègues au même poste, postes rattachés ; l'organigramme complet est replié. --}}
@php
    $node = $office['node'];
    $superior = $office['superiors'][0] ?? null;
    $colleagues = array_values(array_filter($office['holders'], fn (array $holder): bool => ! $holder['is_me']));
    $reports = array_values(array_filter($office['team'], fn (array $row): bool => $row['depth'] === 1));
    $shownReports = array_slice($reports, 0, 6);
    $open = $openNode > 0 && collect($office['team'])->contains(fn (array $row): bool => $row['node']->id === $openNode);
@endphp
<article class="card overflow-hidden">
    <div class="p-5">
        @if(count($offices) > 1)<h3 class="mb-4 font-display text-base font-semibold text-slate-900">{{ $node->title }}</h3>@endif

        <div class="grid gap-6 md:grid-cols-3">
            <div>
                <p class="text-sm font-semibold text-slate-800">Responsable direct</p>
                @if($superior)
                    <p class="mt-1 text-xs text-slate-500">{{ $superior['node']->title }}</p>
                    @forelse($superior['holders'] as $holder)
                        <div class="mt-2 text-sm [overflow-wrap:anywhere]">@include('office.partials.holder', ['holder' => $holder, 'withMailto' => true])</div>
                    @empty
                        <p class="mt-2 text-sm text-slate-500">Poste vacant</p>
                    @endforelse
                @elseif($office['detached'])
                    <p class="mt-1 text-sm text-slate-600">@if($office['attached_to'])Ce poste est rattaché à « {{ $office['attached_to']->title }} » sans lien hiérarchique.@else Ce poste est rattaché sans lien hiérarchique.@endif</p>
                @else
                    <p class="mt-1 text-sm text-slate-600">Aucun : ce poste est au sommet de sa branche.</p>
                @endif
            </div>

            @if($colleagues !== [])
                <div>
                    <p class="text-sm font-semibold text-slate-800">Au même poste que toi</p>
                    <ul class="mt-2 space-y-2 text-sm [overflow-wrap:anywhere]">
                        @foreach($colleagues as $holder)<li>@include('office.partials.holder', ['holder' => $holder])</li>@endforeach
                    </ul>
                </div>
            @endif

            @if($reports !== [])
                <div>
                    <p class="text-sm font-semibold text-slate-800">Postes rattachés au tien</p>
                    <ul class="mt-2 space-y-2 text-sm">
                        @foreach($shownReports as $row)
                            <li>
                                <span class="block font-medium text-slate-900">{{ $row['node']->title }}</span>
                                <span class="block text-xs text-slate-500">{{ collect($row['holders'])->pluck('name')->implode(', ') ?: 'Poste vacant' }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if(count($reports) > count($shownReports))<p class="mt-2 text-xs text-slate-500">Et {{ count($reports) - count($shownReports) }} autre{{ count($reports) - count($shownReports) > 1 ? 's' : '' }} dans l’organigramme.</p>@endif
                </div>
            @endif
        </div>
    </div>

    @if($superior || $office['team'] !== [])
        <details class="border-t border-slate-100" @if($open) open @endif>
            <summary class="flex min-h-12 cursor-pointer items-center px-5 text-sm font-semibold text-tlink-blue hover:underline">Voir l’organigramme</summary>
            {{-- Supérieurs au-dessus, mon poste au centre, mon équipe en dessous --}}
            <div class="org-tree overflow-x-auto p-5" role="tree" aria-label="Organigramme de {{ $node->title }}">
                <ul>
                    @include('office.partials.tree-node', ['item' => \App\Support\MyOffice::tree($office)])
                </ul>
            </div>
            @if($office['team_truncated'])
                <p class="px-5 pb-4 text-xs text-slate-500">L’équipe est très étendue : seuls les premiers blocs sont affichés.</p>
            @endif
        </details>
    @endif
</article>
