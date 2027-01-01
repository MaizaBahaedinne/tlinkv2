@extends('auth.layout', [
    'title' => 'Mot de passe oublié | T.Link',
    'heroTitle' => 'On te remet sur les rails.',
    'heroText' => 'Un code envoyé par e-mail suffit pour choisir un nouveau mot de passe.',
])

@section('form')
<div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-soft sm:p-10">
    <h1 class="font-display text-2xl font-semibold text-slate-900 sm:text-3xl">Nouveau mot de passe</h1>
    <p class="mt-2 mb-6 text-sm text-slate-500">Si un compte existe pour <strong class="break-all text-slate-700">{{ $email }}</strong>, un code vient d’y être envoyé. Il est valable {{ $minutes }} minutes. Pense à regarder dans les indésirables.</p>

    <form class="space-y-5" method="post" action="{{ route('password.update') }}">
        @csrf
        <div>
            <label class="mb-1.5 block text-sm font-semibold text-slate-700" for="code">Code reçu par e-mail</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" required maxlength="7" placeholder="000000"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-center font-display text-2xl tracking-[0.4em] outline-none transition focus:border-tlink-blue focus:ring-4 focus:ring-tlink-blue/10">
            @error('code') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        @include('auth.partials.password-field', ['label' => 'Nouveau mot de passe', 'autocomplete' => 'new-password'])
        @include('auth.partials.password-field', ['id' => 'password_confirmation', 'label' => 'Confirmation', 'autocomplete' => 'new-password', 'toggle' => false])

        <button type="submit" class="w-full rounded-xl bg-tlink-blue px-4 py-3.5 text-base font-semibold text-white shadow-lg shadow-tlink-blue/25 transition hover:bg-tlink-blue-700 sm:py-3 sm:text-sm">Changer mon mot de passe</button>
    </form>

    <form class="mt-5 text-center" method="post" action="{{ route('password.email') }}">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <button type="submit" class="py-1 text-sm font-semibold text-tlink-blue hover:underline">Renvoyer un code</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        <a class="font-semibold text-tlink-blue hover:underline" href="{{ \App\Support\ShowcaseAccount::returnUrl() }}">Retour à la connexion</a>
    </p>
</div>
@endsection
