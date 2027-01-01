@extends('layouts.base', ['title' => 'Clubs | T.Link'])

@section('content')
<div class="min-h-screen bg-tlink-sand pb-12 text-slate-800">
    @include('partials.app-header')

    <main class="app-container space-y-5 py-6">
        <div>
            <h1 class="font-display text-2xl font-semibold text-tlink-blue">Les clubs</h1>
            <p class="max-w-2xl text-sm text-slate-600">Découvrez les clubs du réseau, leur bureau, leurs activités et leurs actualités.</p>
        </div>

        <form method="get" action="{{ route('club.index') }}" class="flex flex-wrap gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-soft">
            <input type="search" name="q" value="{{ $search }}" placeholder="Rechercher un club" aria-label="Rechercher un club" class="min-w-0 flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-tlink-blue focus:outline-none">
            <select name="scope" aria-label="Périmètre" class="rounded-xl border border-slate-200 px-3 py-2 text-sm">
                <option value="">Tous les périmètres</option>
                @foreach($scopes as $slug => $label)
                    <option value="{{ $slug }}" @selected($scope === $slug)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-tlink-blue px-4 py-2 text-sm font-semibold text-white hover:opacity-90">Filtrer</button>
        </form>

        @php
            // Sans photo de couverture, chaque club garde toujours la même couleur.
            $tones = ['from-rose-600 to-orange-500', 'from-violet-700 to-fuchsia-500', 'from-sky-700 to-cyan-500', 'from-emerald-700 to-teal-500', 'from-amber-600 to-rose-500', 'from-indigo-700 to-sky-500'];
        @endphp
        @if($clubs->isEmpty())
            <x-empty-state icon="fa-solid fa-magnifying-glass" title="Aucun club ne correspond à cette recherche" text="Un mot plus court ou un autre périmètre donne souvent plus de résultats.">
                <a href="{{ route('club.index') }}" class="btn-primary">Voir tous les clubs</a>
            </x-empty-state>
        @else
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($clubs as $club)
                    @php $members = $memberCounts[$club->id] ?? 0; @endphp
                    <li>
                        <a href="{{ route('club.show', $club) }}" title="{{ $club->title }}" class="card group flex h-full flex-col overflow-hidden">
                            <div class="h-24 bg-gradient-to-br {{ $tones[$club->id % count($tones)] }}">
                                @if($club->cover_path)
                                    <img src="{{ \App\Support\Thumbnail::url($club->cover_path, 640) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <div class="flex flex-1 items-start gap-3 px-4">
                                @if($club->logoUrl())
                                    <x-org-logo :url="$club->logoUrl()" name="" size="sm" class="-mt-7 !h-14 !w-14 !border-2 !border-white shadow-card" />
                                @else
                                    <span class="-mt-7 grid h-14 w-14 shrink-0 place-items-center rounded-xl border-2 border-white bg-white font-display text-lg font-bold text-slate-700 shadow-card" aria-hidden="true">{{ $club->monogram() }}</span>
                                @endif
                                <div class="min-w-0 pt-2">
                                    <p class="line-clamp-2 font-semibold text-slate-900">{{ $club->shortTitle() }}</p>
                                    <p class="truncate text-xs text-slate-600">{{ collect([$club->governorate?->name, $club->founded_on ? 'depuis '.$club->founded_on->year : null])->filter()->implode(' · ') }}</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 px-4 pb-4 pt-3">
                                <span class="text-xs font-semibold text-slate-600">@if($members > 0)<i class="fa-solid fa-users mr-1.5" aria-hidden="true"></i>{{ $members }} membre{{ $members > 1 ? 's' : '' }}@endif</span>
                                <span class="btn-secondary group-hover:border-tlink-blue group-hover:text-tlink-blue">Découvrir</span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        {{ $clubs->links() }}
    </main>
</div>
@endsection
