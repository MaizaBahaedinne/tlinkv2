@extends('auth.layout', [
    'title' => 'Mot de passe oublié | T.Link',
    'heroTitle' => 'On te remet sur les rails.',
    'heroText' => 'Un code envoyé par e-mail suffit pour choisir un nouveau mot de passe.',
])

@section('form')
<div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-soft sm:p-10">
    <h1 class="font-display text-2xl font-semibold text-slate-900 sm:text-3xl">Mot de passe oublié</h1>
    <p class="mt-2 mb-6 text-sm text-slate-500">Écris l’adresse e-mail de ton compte : on t’envoie un code à 6 chiffres.</p>

    <form class="space-y-5" method="post" action="{{ route('password.email') }}">
        @csrf
        <div>
            <label class="mb-1.5 block text-sm font-semibold text-slate-700" for="email">Email</label>
            <div class="relative">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="toi@exemple.com"
                       class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-11 pr-3 text-base outline-none transition sm:text-sm focus:border-tlink-blue focus:ring-4 focus:ring-tlink-blue/10">
            </div>
            @error('email') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="w-full rounded-xl bg-tlink-blue px-4 py-3.5 text-base font-semibold text-white shadow-lg shadow-tlink-blue/25 transition hover:bg-tlink-blue-700 sm:py-3 sm:text-sm">Recevoir le code</button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-600">
        <a class="font-semibold text-tlink-blue hover:underline" href="{{ \App\Support\ShowcaseAccount::returnUrl() }}">Retour à la connexion</a>
    </p>
</div>
@endsection
