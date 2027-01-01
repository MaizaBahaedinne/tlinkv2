@extends('admin.layouts.app')

@section('title', 'Pages vitrines')
@section('section', 'Pages vitrines')

@section('content')
    <x-admin.page-header title="Pages vitrines" subtitle="La page publique de chaque application et de chaque projet, avec la mention « By Tunivisions Foundation »." />

    <section class="card card-flush">
        <ul class="switch-list">
            @foreach($pages as $page)
                <li class="switch-row showcase-row">
                    <span class="switch-icon">@if($page['logo'])<img src="{{ $page['logo'] }}" alt="" width="40" height="40" style="object-fit:contain;max-height:40px">@else<x-admin.icon name="star" :size="20" />@endif</span>
                    <div class="switch-text">
                        <strong>{{ $page['name'] }}</strong>
                        <p>
                            @if(! $page['published'])
                                {{ $page['isApp'] ? 'Masquée' : 'Pas encore publiée : la fiche du projet reste affichée sur le site' }}
                            @else
                                En ligne{{ $page['updatedAt'] ? ', modifiée le '.$page['updatedAt']->format('d/m/Y') : ', avec ses textes de départ' }}
                            @endif
                        </p>
                        @if($page['missing'] !== [])<p>À compléter pour mieux apparaître dans Google : {{ implode(', ', $page['missing']) }}.</p>@endif
                    </div>
                    @if($page['published'])<a href="{{ $page['url'] }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Voir</a>@endif
                    <a href="{{ route('admin.showcases.edit', $page['key']) }}" class="btn btn-secondary btn-sm" aria-label="Modifier la page {{ $page['name'] }}"><x-admin.icon name="edit" :size="15" /> Modifier</a>
                </li>
            @endforeach
        </ul>
    </section>
@endsection
