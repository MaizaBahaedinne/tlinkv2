@extends('layouts.base', ['title' => 'Ma carte de membre | T.Link'])

@section('content')
@php
    [$valid, $past] = $cards->partition(fn ($card) => $card->isValid());
    $label = 'text-[13px] text-white/90';
@endphp
<div class="min-h-screen bg-tlink-sand pb-12 text-slate-800">
    @include('partials.app-header')

    <main class="app-container space-y-6 py-6">
        <div>
            <h1 class="font-display text-2xl font-semibold text-tlink-blue">Ma carte de membre</h1>
            @if($valid->isNotEmpty())<p class="text-sm text-slate-600">Présente ce QR code à l’entrée. Il change toutes les 30 secondes.</p>@endif
        </div>

        @if($valid->isEmpty())
            <section class="rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-soft">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-50 text-tlink-blue"><i class="fa-regular fa-id-card text-2xl" aria-hidden="true"></i></span>
                <h2 class="mt-4 font-display text-lg font-semibold text-slate-900">Aucune carte active</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-slate-600">
                    @if($mandate)
                        Ta carte est émise dès que ton adhésion est validée pour le mandat {{ $mandate->label }}.
                    @else
                        Aucun mandat n’est en cours pour le moment : les cartes sont émises à l’ouverture du prochain mandat.
                    @endif
                </p>
                <a href="{{ route('memberships.index') }}" class="btn-primary mt-4"><i class="fa-solid fa-people-group text-xs" aria-hidden="true"></i> Mes adhésions</a>
            </section>
        @endif

        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
            @if($valid->isNotEmpty())
                <div class="space-y-6">
                    @foreach($valid as $card)
                        @php
                            $entity = $card->membership?->node?->title ?? ($scopeLabels[$card->membership?->scope] ?? 'Fondation Tunivisions');
                            $scope = $scopeLabels[$card->membership?->scope] ?? '';
                        @endphp
                        <article class="mx-auto max-w-md overflow-hidden lg:mx-0 rounded-3xl bg-gradient-to-br from-tlink-blue to-[#7a001c] text-white shadow-soft" aria-label="Carte {{ $entity }}" data-card data-code-url="{{ route('card.code', $card) }}">
                            <div class="flex items-start justify-between gap-3 px-6 pt-6">
                                <img src="{{ asset('logoFondation-white.webp') }}" alt="Fondation Tunivisions" class="h-10 w-auto max-w-[9rem] object-contain">
                                <span class="rounded-full bg-white/15 px-3 py-1 text-[13px] font-semibold">Mandat {{ $card->mandate?->label }}</span>
                            </div>

                            <div class="px-6 py-5">
                                <h2 class="font-display text-2xl font-semibold leading-tight [overflow-wrap:anywhere]">{{ $card->user->name }}</h2>
                                <p class="mt-2 inline-block rounded-full bg-white/15 px-3 py-1 text-sm font-semibold" data-card-role>{{ $roles[$card->id] ?? 'Membre' }}</p>
                                <div class="mt-3 flex items-center gap-3">
                                    @if(! empty($logos[$card->id]))
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#ffffff] p-1">
                                            <img src="{{ $logos[$card->id] }}" alt="" class="max-h-full max-w-full object-contain">
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium">{{ $entity }}</p>
                                        @if($scope !== '' && $scope !== $entity)<p class="{{ $label }}" data-card-scope>{{ $scope }}</p>@endif
                                    </div>
                                </div>
                            </div>

                            <div class="relative" aria-hidden="true">
                                <div class="absolute -left-3 top-1/2 h-6 w-6 -translate-y-1/2 rounded-full bg-tlink-sand"></div>
                                <div class="absolute -right-3 top-1/2 h-6 w-6 -translate-y-1/2 rounded-full bg-tlink-sand"></div>
                                <div class="mx-6 border-t-2 border-dashed border-white/30"></div>
                            </div>

                            <div class="px-6 pb-6 pt-5">
                                {{-- Fond toujours blanc, thème sombre compris : un lecteur a besoin du contraste et de la marge. --}}
                                <div class="mx-auto w-64 max-w-full overflow-hidden rounded-2xl bg-[#ffffff]">
                                    <div data-card-qr class="grid aspect-square w-full place-items-center p-2 text-center text-sm text-[#475569]">Chargement…</div>
                                </div>
                                <div class="mx-auto mt-3 w-64 max-w-full text-center" data-card-countdown hidden>
                                    <p class="{{ $label }}">Nouveau code dans <span data-card-seconds class="font-semibold tabular-nums"></span> s</p>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-white/25" aria-hidden="true"><span data-card-bar class="block h-full w-full origin-left rounded-full bg-[#ffffff]"></span></div>
                                </div>
                                <p data-card-status class="mt-2 text-center text-[13px] font-medium empty:hidden" role="status"></p>

                                <button type="button" data-card-open hidden class="mt-4 flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#ffffff] px-4 text-sm font-semibold text-[#a30026] [&[hidden]]:hidden hover:bg-rose-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"><i class="fa-solid fa-expand" aria-hidden="true"></i> Afficher en plein écran</button>

                                <dl class="mt-5 flex flex-wrap justify-between gap-x-6 gap-y-3">
                                    <div>
                                        <dt class="{{ $label }}">N° de carte</dt>
                                        <dd class="font-mono text-base font-semibold tracking-wider">{{ $card->number }}</dd>
                                    </div>
                                    <div>
                                        <dt class="{{ $label }}">Valable jusqu’au</dt>
                                        <dd class="font-semibold">{{ $card->expires_at?->translatedFormat('j F Y') ?? '—' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            {{-- Plein écran : grand code sur fond blanc, écran maintenu allumé (member-card.js). --}}
                            <dialog data-card-dialog aria-label="QR code en plein écran" class="m-0 h-dvh max-h-none w-screen max-w-none bg-[#ffffff] text-[#0f172a]">
                                <div class="flex h-full flex-col items-center justify-center gap-4 p-4 pt-[calc(1rem+var(--safe-top))] pb-[calc(1rem+var(--safe-bottom))] text-center">
                                    <p class="font-display text-xl font-semibold">{{ $card->user->name }}</p>
                                    <div data-card-qr-large class="aspect-square w-[min(92vw,62dvh)]"></div>
                                    <p class="text-sm">Nouveau code dans <span data-card-seconds class="font-semibold tabular-nums"></span> s</p>
                                    <p data-card-status-large class="text-sm font-semibold text-[#a30026] empty:hidden" role="status"></p>
                                    <p class="font-mono text-base font-semibold tracking-wider">{{ $card->number }}</p>
                                    <button type="button" data-card-close class="min-h-12 rounded-xl border border-[#94a3b8] px-6 text-sm font-semibold">Fermer</button>
                                </div>
                            </dialog>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="space-y-6 {{ $valid->isEmpty() ? 'lg:col-span-2' : '' }}">
                @if($valid->isNotEmpty())
                    <section class="card p-5" aria-labelledby="card-help">
                        <h2 id="card-help" class="font-display text-lg font-semibold text-slate-900">Comment l’utiliser</h2>
                        <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700">
                            <li>À l’entrée d’une activité, d’un événement ou d’un local, affiche le code en plein écran.</li>
                            <li>La personne qui t’accueille le scanne. Si le scan ne marche pas, donne-lui ton numéro de carte.</li>
                            <li>N’envoie pas de capture d’écran : le code change toutes les 30 secondes, elle serait vite refusée.</li>
                        </ol>
                        <details class="mt-4 border-t border-slate-100 pt-2">
                            <summary class="flex min-h-11 cursor-pointer items-center text-sm font-semibold text-slate-900">Quand ma carte est-elle renouvelée ?</summary>
                            <p class="pb-2 text-sm text-slate-600">Tu reçois une carte par adhésion validée. Elle est valable pour le mandat en cours, et une nouvelle est émise quand ton adhésion est validée pour le mandat suivant.</p>
                        </details>
                    </section>

                    <section class="card p-5" aria-labelledby="card-memberships">
                        <div class="flex flex-wrap items-center justify-between gap-x-4">
                            <h2 id="card-memberships" class="font-display text-lg font-semibold text-slate-900">{{ $valid->count() > 1 ? 'Mes adhésions' : 'Mon adhésion' }}</h2>
                            <a href="{{ route('memberships.index') }}" class="inline-flex min-h-11 items-center text-sm font-semibold text-tlink-blue hover:underline">Voir le détail</a>
                        </div>
                        <ul class="mt-1 divide-y divide-slate-100 text-sm">
                            @foreach($valid as $card)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                                    <span><span class="font-semibold text-slate-900">{{ $card->membership?->node?->title ?? ($scopeLabels[$card->membership?->scope] ?? 'Fondation Tunivisions') }}</span><span class="block text-slate-600">Mandat {{ $card->mandate?->label }}</span></span>
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Active</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if($past->isNotEmpty())
                    <section class="card p-5" aria-labelledby="card-past">
                        <h2 id="card-past" class="font-display text-lg font-semibold text-slate-900">Cartes précédentes</h2>
                        <ul class="mt-3 divide-y divide-slate-100">
                            @foreach($past as $card)
                                <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                    <span>
                                        <span class="font-semibold text-slate-900">{{ $card->membership?->node?->title ?? ($scopeLabels[$card->membership?->scope] ?? 'Fondation') }}</span>
                                        <span class="block text-slate-600">Mandat {{ $card->mandate?->label }} · {{ $card->number }}</span>
                                    </span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $statuses[$card->status] ?? $card->status }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </div>
    </main>
</div>
@vite(['resources/js/member-card.js'])
@endsection
