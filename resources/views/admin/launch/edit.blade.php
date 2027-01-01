@extends('admin.layouts.app')

@section('title', 'Lancement du site')
@section('section', 'Lancement du site')

@section('content')
    <x-admin.page-header title="Lancement du site" subtitle="Compte à rebours affiché à la place du site web, de T.Link ou des deux, avec inscription à la newsletter. Les administrateurs globaux et les comptes autorisés voient toujours tout normalement.">
        <x-slot:actions>
            <a href="{{ route('site.root') }}" target="_blank" rel="noopener" class="btn btn-secondary"><x-admin.icon name="external" :size="16" /> Voir le site</a>
        </x-slot:actions>
    </x-admin.page-header>

    @if($closed)
        <div class="alert alert-error" role="status"><x-admin.icon name="flag" /> <span>{{ ['site' => 'Le site web est', 'app' => 'T.Link est', 'all' => 'Le site web et T.Link sont'][$target] }} <strong>{{ $target === 'all' ? 'fermés' : 'fermé' }} au public</strong>@if($launchAt) jusqu’au {{ $launchAt->locale('fr')->translatedFormat('l j F Y à H\hi') }}@endif. L’ouverture est automatique à cette date.</span></div>
    @elseif($settings['enabled'])
        <div class="alert alert-success" role="status"><x-admin.icon name="check" /> <span>La date d’ouverture est passée : tout est <strong>ouvert à tous</strong>. Vous pouvez désactiver le compte à rebours.</span></div>
    @else
        <div class="alert alert-success" role="status"><x-admin.icon name="check" /> <span>Le compte à rebours est désactivé : le site et T.Link sont <strong>ouverts à tous</strong>.</span></div>
    @endif

    <form method="post" action="{{ route('admin.launch.update') }}" class="card card-flush">
        @csrf
        @method('PUT')

        <div class="card-body">
            <label class="check" style="margin-bottom:16px">
                <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings['enabled']))>
                Activer le compte à rebours (fermé à tous, sauf aux administrateurs globaux et aux comptes autorisés)
            </label>
            <fieldset style="border:0;padding:0;margin:0 0 16px">
                <legend style="font-weight:700;margin-bottom:8px">Ce qui est fermé</legend>
                @foreach(\App\Support\LaunchGate::TARGETS as $value => $label)
                    <label class="check" style="margin-bottom:8px">
                        <input type="radio" name="target" value="{{ $value }}" @checked(old('target', $target) === $value)>
                        {{ $label }}
                    </label>
                @endforeach
                @error('target')<p class="error">{{ $message }}</p>@enderror
            </fieldset>

            <div class="form-grid">
                <div class="field span-2 {{ $errors->has('launch_at') ? 'has-error' : '' }}">
                    <label for="f-launch_at">Date et heure d’ouverture</label>
                    <input id="f-launch_at" type="datetime-local" name="launch_at" value="{{ old('launch_at', $settings['launch_at']) }}">
                    <p class="hint">Heure de {{ $timezone }}. L’ouverture se fait toute seule à cette date.</p>
                    @error('launch_at')<p class="error">{{ $message }}</p>@enderror
                </div>
                <x-admin.input name="title" label="Titre" :value="$settings['title']" :placeholder="$defaults['title']" :maxlength="120" :span="true" />
                <div class="field span-2 {{ $errors->has('message') ? 'has-error' : '' }}">
                    <label for="f-message">Message</label>
                    <textarea id="f-message" name="message" rows="4" maxlength="1000" placeholder="{{ $defaults['message'] }}">{{ old('message', $settings['message']) }}</textarea>
                    <p class="hint">Laissez vide pour utiliser les textes par défaut.</p>
                    @error('message')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="field span-2 {{ $errors->has('allowed_emails') ? 'has-error' : '' }}" style="margin-bottom:16px">
                <label for="f-allowed_emails">Comptes autorisés pendant la fermeture</label>
                <textarea id="f-allowed_emails" name="allowed_emails" rows="5" placeholder="prenom.nom@exemple.tn">{{ old('allowed_emails', $allowedEmails) }}</textarea>
                <p class="hint">Un e-mail par ligne. Ces membres se connectent et utilisent le site normalement malgré le compte à rebours, comme les administrateurs globaux. Les comptes doivent déjà exister.</p>
                @error('allowed_emails')<p class="error">{{ $message }}</p>@enderror
            </div>

            <p class="text-sm text-muted" style="margin-bottom:0">Les inscriptions à la newsletter faites depuis le compte à rebours sont listées dans le module Newsletter. Pendant la fermeture, les administrateurs se connectent par le lien « Accès administrateur » en bas du compte à rebours.</p>
        </div>
        <div class="card-body" style="border-top:1px solid var(--line)">
            <button type="submit" class="btn btn-primary"><x-admin.icon name="check" :size="16" /> Enregistrer</button>
        </div>
    </form>
@endsection
