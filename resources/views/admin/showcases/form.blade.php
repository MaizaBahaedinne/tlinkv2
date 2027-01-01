@extends('admin.layouts.app')

@section('title', 'Page vitrine : '.$name)
@section('section', 'Pages vitrines')

@php
    $value = fn (string $path) => old($path, data_get($content, $path));
    $input = fn (string $path): string => preg_replace('/\.([^.]+)/', '[$1]', $path);
@endphp

@section('content')
    <x-admin.page-header :title="'Page vitrine : '.$name" subtitle="Une section laissée vide ne s’affiche pas. Un texte non traduit s’affiche en français.">
        <x-slot:actions>
            <a href="{{ route('admin.showcases.index') }}" class="btn btn-secondary"><x-admin.icon name="arrow-left" :size="16" /> Toutes les pages</a>
            @if($published)<a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-secondary"><x-admin.icon name="external" :size="16" /> Voir la page</a>@endif
        </x-slot:actions>
    </x-admin.page-header>

    @if($errors->any())
        <div class="alert alert-error" role="alert"><x-admin.icon name="flag" /> <span>La page n’est pas enregistrée : {{ $errors->count() > 1 ? $errors->count().' champs sont à corriger' : 'un champ est à corriger' }}. {{ $errors->first() }}</span></div>
    @endif

    <form method="post" action="{{ route('admin.showcases.update', $key) }}" enctype="multipart/form-data" class="showcase-form">
        @csrf
        @method('PUT')

        <details class="card card-flush" open>
            <summary class="card-head"><h2>Présentation</h2></summary>
            <div class="card-body">
                @foreach(\App\Support\Showcases::TEXTS as $field => [$label, $max, $rows])
                    <fieldset class="showcase-row-fields">
                        <legend>{{ $label }}</legend>
                        <div class="showcase-langs">
                            @foreach($locales as $code => $meta)
                                @include('admin.showcases.field', ['path' => "$field.$code", 'label' => $meta['name'], 'max' => $max, 'rows' => $rows, 'dir' => $meta['dir'], 'aria' => $label.', '.$meta['name']])
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </details>

        @foreach(\App\Support\Showcases::LISTS as $list => $definition)
            <details class="card card-flush" @if($errors->has($list.'.*')) open @endif>
                <summary class="card-head"><h2>{{ $definition['label'] }}</h2><span class="text-sm text-muted">{{ count($content[$list]) }} sur {{ $definition['max'] }}</span></summary>
                <div class="card-body">
                    <p class="text-sm text-muted">{{ $definition['hint'] }} Une ligne sans {{ mb_strtolower($definition['texts'][$definition['required']][0]) }} en français n’est pas enregistrée.@if($list === 'figures' && in_array($key, ['tlink', 'store', 'academy'], true)) Sans chiffre saisi, la page affiche des chiffres calculés automatiquement.@endif</p>
                    @for($i = 0; $i < $definition['max']; $i++)
                        <fieldset class="showcase-row-fields">
                            <legend>{{ $definition['label'] }} : ligne {{ $i + 1 }}</legend>
                            @foreach($definition['plain'] as $field => [$label, $max])
                                @include('admin.showcases.field', ['path' => "$list.$i.$field", 'label' => $label, 'max' => $max, 'rows' => 1, 'dir' => 'ltr', 'aria' => null])
                            @endforeach
                            @foreach($definition['texts'] as $field => [$label, $max, $rows])
                                <div class="showcase-langs">
                                    @foreach($locales as $code => $meta)
                                        @include('admin.showcases.field', ['path' => "$list.$i.$field.$code", 'label' => $label.' ('.$meta['name'].')', 'max' => $max, 'rows' => $rows, 'dir' => $meta['dir'], 'aria' => null])
                                    @endforeach
                                </div>
                            @endforeach
                        </fieldset>
                    @endfor
                </div>
            </details>
        @endforeach

        <details class="card card-flush" @if($errors->hasAny(['color', 'cover', 'photos', 'photos.*'])) open @endif>
            <summary class="card-head"><h2>Couleur et images</h2></summary>
            <div class="card-body form-grid">
                <div class="field span-2 {{ $errors->has('color') ? 'has-error' : '' }}">
                    <label for="f-color">Couleur principale</label>
                    <input id="f-color" type="color" name="color" value="{{ old('color', $color) }}" style="width:80px;height:44px;padding:4px">
                    @error('color')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field span-2 {{ $errors->has('cover') ? 'has-error' : '' }}">
                    <label for="f-cover">Grande photo d’accueil (jpg, png ou webp, 4 Mo maximum)</label>
                    <input id="f-cover" type="file" name="cover" accept="image/png,image/jpeg,image/webp">
                    @if($cover)
                        <img src="{{ $cover }}" alt="Photo d’accueil actuelle" style="display:block;margin-top:8px;height:120px;max-width:100%;object-fit:cover;border-radius:10px">
                        <label class="check" style="margin-top:8px"><input type="checkbox" name="cover_remove" value="1"> Supprimer cette photo</label>
                    @endif
                    @error('cover')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field span-2 {{ $errors->hasAny(['photos', 'photos.*']) ? 'has-error' : '' }}">
                    <label for="f-photos">Galerie « En images » : ajouter des photos ({{ \App\Models\ShowcasePage::MAX_PHOTOS }} au maximum)</label>
                    <input id="f-photos" type="file" name="photos[]" multiple accept="image/png,image/jpeg,image/webp">
                    @foreach(['photos', 'photos.*'] as $field)@error($field)<p class="error">{{ $message }}</p>@enderror @endforeach
                    @if($record?->gallery)
                        <ul class="showcase-gallery">
                            @foreach($record->gallery as $path)
                                <li><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($path) }}" alt="Photo {{ $loop->iteration }}"><label class="check"><input type="checkbox" name="gallery_remove[]" value="{{ $path }}"> Supprimer</label></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </details>

        <details class="card card-flush">
            <summary class="card-head"><h2>Événements, actualités et partenaires</h2></summary>
            <div class="card-body">
                <p class="text-sm text-muted">
                    @if(\App\Support\Showcases::isApp($key))
                        Cochez ce qui doit apparaître sur la page.
                    @else
                        Les événements et actualités classés dans le projet « {{ $name }} » apparaissent tout seuls. Cochez ici ceux à ajouter en plus.
                    @endif
                </p>
                @foreach(['event_ids' => ['Événements', $events], 'news_ids' => ['Actualités', $news], 'partner_ids' => ['Partenaires', $partners]] as $field => [$label, $options])
                    <fieldset class="showcase-row-fields">
                        <legend>{{ $label }}</legend>
                        <div class="showcase-choices">
                            @forelse($options as $id => $option)
                                <label class="check"><input type="checkbox" name="{{ $field }}[]" value="{{ $id }}" @checked(in_array($id, array_map('intval', old($field, $record?->{$field} ?? [])), true))> {{ $option }}</label>
                            @empty
                                <p class="text-sm text-muted">Rien à proposer pour le moment.</p>
                            @endforelse
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </details>

        @php($networks = array_map(fn (array $network): string => $network[0], \App\Support\Showcases::NETWORKS))
        <details class="card card-flush" @if($errors->hasAny(array_map(fn (string $name): string => 'contact.'.$name, array_keys($networks)))) open @endif>
            <summary class="card-head"><h2>Réseaux sociaux du projet</h2><span class="text-sm text-muted">{{ count(array_filter(array_intersect_key($content['contact'], $networks))) }} sur {{ count($networks) }}</span></summary>
            <div class="card-body form-grid">
                @foreach($networks as $field => $label)
                    @include('admin.showcases.field', ['path' => 'contact.'.$field, 'label' => $label.' (https://…)', 'max' => 255, 'rows' => 1, 'dir' => 'ltr', 'aria' => null])
                @endforeach
                <p class="hint span-2">Seuls les réseaux remplis apparaissent sur la page.@unless(\App\Support\Showcases::isApp($key)) Sans lien Facebook ou Instagram ici, la page reprend ceux du projet dans les comptes marketing.@endunless</p>
            </div>
        </details>

        <details class="card card-flush" @if($errors->hasAny(['seo_title.*', 'seo_description.*'])) open @endif>
            <summary class="card-head"><h2>Référencement et partage</h2></summary>
            <div class="card-body">
                <p class="text-sm text-muted">Laissés vides, ces textes sont déduits du nom et de l’accroche.</p>
                @foreach(\App\Support\Showcases::SEO as $field => [$label, $max, $rows])
                    <fieldset class="showcase-row-fields">
                        <legend>{{ $label }}</legend>
                        <div class="showcase-langs">
                            @foreach($locales as $code => $meta)
                                @include('admin.showcases.field', ['path' => "$field.$code", 'label' => $meta['name'], 'max' => $max, 'rows' => $rows, 'dir' => $meta['dir'], 'aria' => $label.', '.$meta['name']])
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                @if($published)
                    <p class="text-sm text-muted">Image affichée quand la page est partagée. Elle suit la couleur, la photo d’accueil et le logo.</p>
                    <img src="{{ $shareImage }}" alt="Image de partage de {{ $name }}" width="1200" height="630" loading="lazy" class="showcase-share">
                @endif
            </div>
        </details>

        <details class="card card-flush" @if($errors->hasAny(['contact.email', 'contact.phone'])) open @endif>
            <summary class="card-head"><h2>Contact</h2></summary>
            <div class="card-body form-grid">
                @foreach(['email' => ['E-mail du projet', 190], 'phone' => ['Téléphone', 40]] as $field => [$label, $max])
                    @include('admin.showcases.field', ['path' => 'contact.'.$field, 'label' => $label, 'max' => $max, 'rows' => 1, 'dir' => 'ltr', 'aria' => null])
                @endforeach
                <p class="hint span-2">Les messages arrivent dans « Messages du site », classés par page. Une copie part à l’e-mail du projet s’il est rempli. Sans e-mail ni téléphone, la page affiche ceux de la Fondation.</p>
            </div>
        </details>

        <div class="card card-flush">
            <div class="card-body">
                <label class="check"><input type="checkbox" name="is_published" value="1" @checked($errors->any() ? old('is_published') : ($record->is_published ?? true))> Page en ligne</label>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary"><x-admin.icon name="check" :size="16" /> Enregistrer</button></div>
        </div>
    </form>

    @if($record)
        <x-admin.delete-button :action="route('admin.showcases.destroy', $key)" message="Les textes et les photos saisis seront effacés. La page reprendra ses textes de départ." title="Remettre la page à zéro ?" />
    @endif
@endsection
