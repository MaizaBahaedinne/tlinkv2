@extends('layouts.base', ['title' => $name.' | T.Link'])

@section('content')
<div class="min-h-screen bg-tlink-sand pb-12 text-slate-800">
    @include('partials.app-header')

    <main class="app-container py-10">
        <section class="card mx-auto max-w-lg p-8 text-center">
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-rose-50 text-2xl text-tlink-blue" aria-hidden="true"><i class="fa-solid fa-hourglass-half"></i></span>
            <h1 class="mt-4 font-display text-2xl font-semibold text-slate-900">{{ $name }}</h1>
            <p class="mt-2 text-sm text-slate-600">Ce module n’est pas ouvert pour le moment. Il apparaîtra dans le menu dès son ouverture.</p>
            <a href="{{ $homeUrl }}" class="btn-primary mt-5">Retour à l’accueil</a>
        </section>
    </main>
</div>
@endsection
