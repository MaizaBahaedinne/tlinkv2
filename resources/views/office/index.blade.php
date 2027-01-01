@extends('layouts.base', ['title' => 'Mon bureau | T.Link'])

@section('content')
@php
    $words = preg_split('/\s+/u', trim((string) $user->name)) ?: [];
    $initials = mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
@endphp
<div class="min-h-screen bg-tlink-sand pb-12 text-slate-800">
    @include('partials.app-header')

    <main class="app-container space-y-6 py-6">
        {{-- En-tête : qui je suis, à quel poste et avec qui --}}
        <section class="card p-5" aria-labelledby="office-title">
            <div class="flex items-center gap-4">
                <span class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-full bg-tlink-blue text-lg font-semibold text-white" aria-hidden="true">@if($photo = $user->profile?->photoUrl())<img src="{{ $photo }}" alt="" class="h-full w-full object-cover">@else{{ $initials }}@endif</span>
                <div class="min-w-0">
                    <h1 id="office-title" class="font-display text-2xl font-semibold text-tlink-blue">Mon bureau</h1>
                    <p class="text-sm text-slate-600 [overflow-wrap:anywhere]">{{ $user->name }}@if($mandate) · {{ \App\Support\FrenchDate::mandate($mandate->label) }}@endif</p>
                </div>
            </div>

            @if($offices === [])
                <p class="mt-4 border-t border-slate-100 pt-4 text-sm text-slate-600">Tu n’occupes aucun poste pour le moment. <a href="{{ route('memberships.index') }}" class="inline-flex min-h-11 items-center font-semibold text-tlink-blue hover:underline">Candidater à un poste</a></p>
            @else
                <ul class="mt-4 divide-y divide-slate-100 border-t border-slate-100">
                    @foreach($offices as $office)
                        @php($superior = $office['superiors'][0] ?? null)
                        <li class="grid gap-3 py-4 last:pb-0 sm:grid-cols-3">
                            <div>
                                <p class="text-xs text-slate-500">Poste</p>
                                <p class="text-sm font-semibold text-slate-900">{{ $office['node']->title }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Pôle</p>
                                <p class="text-sm font-semibold text-slate-900">{{ $office['pole'] ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Responsable direct</p>
                                <p class="text-sm font-semibold text-slate-900">{{ $superior === null ? 'Aucun' : (collect($superior['holders'])->pluck('name')->implode(', ') ?: $superior['node']->title.' (poste vacant)') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                @foreach($errors->all() as $message){{ $message }} @endforeach
            </div>
        @endif

        @include('office.partials.todo')

        @if($offices !== [])
            <section id="postes" class="scroll-mt-24 space-y-4" aria-labelledby="team-title">
                <h2 id="team-title" class="font-display text-lg font-semibold text-slate-900"><i class="fa-solid fa-sitemap mr-2 text-slate-400" aria-hidden="true"></i>Mon équipe</h2>
                @foreach($offices as $office)
                    @include('office.partials.team', ['office' => $office])
                @endforeach
            </section>
        @endif

        @include('office.partials.clubs')
    </main>
</div>
<script>
    // Anciens liens vers le calendrier de cette page : il est maintenant dans l'agenda.
    if (location.hash === '#calendrier') { location.replace(@json(route('agenda.index', [], false))); }
</script>
@endsection
