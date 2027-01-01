@extends('admin.layouts.app')

@section('title', 'Ouverture des modules')
@section('section', 'Ouverture des modules')

@section('content')
    <x-admin.page-header title="Ouverture des modules" subtitle="Choisissez ce que les membres voient dans T.Link. Un module fermé disparaît des menus et ses pages ne répondent plus. Rien n’est supprimé." />

    <section class="card card-flush" aria-labelledby="openings-title">
        <div class="card-body">
            <h2 id="openings-title">{{ $openCount }} {{ $openCount > 1 ? 'modules ouverts' : 'module ouvert' }} sur {{ $modules->count() }}</h2>
            <p class="text-sm text-muted">Le changement est immédiat et vaut aussi pour les administrateurs dans l’espace membre. Les pages d’administration restent accessibles pour préparer un module fermé.</p>
        </div>
        <ul class="switch-list">
            @foreach($modules as $key => $module)
                <li id="module-{{ $key }}" class="switch-row">
                    <span class="switch-icon" aria-hidden="true"><x-admin.icon :name="$module['icon']" :size="20" /></span>
                    <div class="switch-text">
                        <strong id="module-{{ $key }}-name">{{ $module['name'] }}</strong>
                        <p id="module-{{ $key }}-text">{{ $module['description'] }}</p>
                    </div>
                    <form method="post" action="{{ route('admin.openings.update', $key) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="open" value="{{ $module['open'] ? 0 : 1 }}">
                        <button type="submit" role="switch" aria-checked="{{ $module['open'] ? 'true' : 'false' }}" aria-labelledby="module-{{ $key }}-name" aria-describedby="module-{{ $key }}-text" class="switch">
                            <span class="switch-state">{{ $module['open'] ? 'Ouvert' : 'Fermé' }}</span>
                            <span class="switch-track" aria-hidden="true"></span>
                        </button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
