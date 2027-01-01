@extends('layouts.base', ['title' => 'Mes badges | T.Link'])

@section('content')
<div class="min-h-screen bg-tlink-sand pb-12 text-slate-800">
    @include('partials.app-header')

    <main class="app-container space-y-5 py-6" @if($celebrate) data-celebrate="{{ $celebrate }}" @endif>
        <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-soft">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="font-display text-2xl font-semibold text-slate-900">Mes badges</h1>
                    <p class="mt-1 text-sm text-slate-600">Relève les missions pour obtenir des badges : plus la mission est complexe, plus la catégorie est élevée.</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-center">
                    <p class="text-2xl font-semibold text-slate-900">{{ $earnedCount }} / {{ $badges->count() }}</p>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Badges obtenus</p>
                </div>
            </div>
        </section>

        @if($next)
            @php $badge = $next['badge']; @endphp
            <section class="card flex flex-wrap items-center gap-5 p-6" aria-label="Prochain badge">
                <x-badge-medal :badge="$badge" size="lg" />
                <div class="min-w-0 flex-1 basis-60">
                    <p class="text-sm font-semibold text-slate-500">Prochain badge</p>
                    <h2 class="font-display text-xl font-semibold text-slate-900">{{ $badge->name }}</h2>
                    <div class="mt-3 flex items-center gap-3">
                        <div class="h-3 flex-1 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div class="h-full rounded-full bg-gradient-to-r {{ $badge->gradient() }}" style="width: {{ $next['percent'] }}%"></div>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">{{ $next['percent'] }}%</span>
                    </div>
                </div>
                <a href="#badge-{{ $badge->slug }}" class="btn-primary">Voir ce qu’il reste à faire</a>
            </section>
        @endif

        @foreach($tiers as $tierKey => $tier)
            @php
                $tierBadges = $badges->filter(fn (array $row): bool => $row['badge']->tier === $tierKey);
                $tierTodo = $tierBadges->where('earned', false);
            @endphp
            @continue($tierTodo->isEmpty())

            <section class="space-y-3">
                <h2 class="flex items-center gap-2 font-display text-lg font-semibold text-slate-900">
                    <span class="rounded-full border px-3 py-0.5 text-xs font-bold uppercase tracking-wide {{ $tier['chip'] }}">{{ $tier['label'] }}</span>
                    <span class="text-sm font-normal text-slate-500">{{ $tierBadges->count() - $tierTodo->count() }} / {{ $tierBadges->count() }}</span>
                </h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach($tierTodo as $row)
                        @include('badges.card', ['row' => $row])
                    @endforeach
                </div>
            </section>
        @endforeach

        @if($earnedCount > 0)
            <details class="card p-5" @if($next === null) open @endif>
                <summary class="flex min-h-11 cursor-pointer flex-wrap items-center gap-3 font-display text-lg font-semibold text-slate-900">
                    Badges obtenus ({{ $earnedCount }})
                    <span class="flex flex-wrap gap-1.5" aria-hidden="true">
                        @foreach($badges->where('earned', true)->take(8) as $row)<x-badge-medal :badge="$row['badge']" size="sm" />@endforeach
                    </span>
                </summary>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach($badges->where('earned', true) as $row)
                        @include('badges.card', ['row' => $row])
                    @endforeach
                </div>
            </details>
        @endif

        @if($badges->isEmpty())
            <section class="rounded-3xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600 shadow-soft">
                <i class="fa-solid fa-award text-3xl text-slate-300"></i>
                <p class="mt-3">Les premières missions arrivent bientôt. Reviens vite !</p>
            </section>
        @endif
    </main>
</div>
@endsection
