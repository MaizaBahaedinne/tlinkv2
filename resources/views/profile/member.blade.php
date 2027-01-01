@extends('layouts.base', ['title' => $member->name.' | T.Link'])

@php
    $hasJourney = collect([$structures, $associativeExperiences, $professionalExperiences, $educations, $certifications, $academyCertificates])->contains(fn ($rows) => $rows->isNotEmpty());
    $hasAbout = $profile->bio || ($profile->headline && $profile->headline !== $role) || $highlights->isNotEmpty();
    $tabs = array_filter([
        'publications' => 'Publications',
        'parcours' => $hasJourney ? 'Parcours' : null,
        'badges' => $earnedBadges->isNotEmpty() ? 'Badges' : null,
        'apropos' => $hasAbout ? 'À propos' : null,
    ]);
@endphp

@section('content')
<div class="min-h-screen bg-tlink-sand pb-12 text-slate-800">
    @include('partials.app-header')

    <main class="app-container space-y-5 py-6">
        @include('profile.partials.hero', ['person' => $member, 'editable' => false])

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            <div class="min-w-0 space-y-5 lg:col-span-8">
                @include('profile.partials.posts')
                @includeWhen($hasJourney, 'profile.partials.details', ['editable' => false])
                @includeWhen($earnedBadges->isNotEmpty(), 'profile.partials.badges', ['editable' => false])
            </div>

            <aside class="min-w-0 space-y-5 lg:col-span-4" aria-label="Informations sur {{ $member->name }}">
                @include('profile.partials.aside', ['editable' => false])
            </aside>
        </div>
    </main>
</div>
@endsection
