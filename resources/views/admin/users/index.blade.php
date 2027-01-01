@extends('admin.layouts.app')

@section('title', 'Utilisateurs')
@section('section', 'Utilisateurs')

@section('content')
    <x-admin.page-header title="Utilisateurs" subtitle="Comptes de la plateforme, leurs postes dans l’organigramme et leur activité." />

    <article class="card card-flush">
        <div class="toolbar">
            <form method="get" action="{{ route('admin.users.index') }}">
                <div class="search">
                    <x-admin.icon name="search" :size="16" />
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Rechercher par nom ou e-mail…" aria-label="Rechercher par nom ou e-mail">
                </div>
                <select name="access" aria-label="Niveau d'accès">
                    <option value="">Tous les niveaux d'accès</option>
                    @foreach($levels as $id => $name)
                        <option value="{{ $id }}" @selected((string) ($filters['access'] ?? '') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
                <select name="status" aria-label="État du compte">
                    <option value="">Tous les comptes</option>
                    @foreach($statuses as $id => $name)
                        <option value="{{ $id }}" @selected(($filters['status'] ?? '') === $id)>{{ $name }}</option>
                    @endforeach
                </select>
                <details class="more-filters" @if(array_filter(array_intersect_key($filters, array_flip(['club', 'position', 'activity', 'from', 'to'])))) open @endif>
                    <summary class="btn btn-secondary btn-sm">Plus de filtres</summary>
                    <div class="more-filters-body">
                        <label>Club
                            <select name="club">
                                <option value="">Tous les clubs</option>
                                @foreach($clubs as $id => $name)
                                    <option value="{{ $id }}" @selected((string) ($filters['club'] ?? '') === (string) $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Poste <input type="text" name="position" value="{{ $filters['position'] ?? '' }}" placeholder="Président, Assistant RH…" maxlength="120"></label>
                        <label>Activité
                            <select name="activity">
                                <option value="">Toutes</option>
                                @foreach($activities as $id => $name)
                                    <option value="{{ $id }}" @selected(($filters['activity'] ?? '') === $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Inscrit du <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
                        <label>au <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
                    </div>
                </details>
                <button class="btn btn-primary btn-sm" type="submit">Filtrer</button>
                @if(array_filter($filters))
                    <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">Réinitialiser</a>
                @endif
            </form>
        </div>

        @if($users->count())
            <form method="post" action="{{ route('admin.users.bulk') }}" data-confirm="Les comptes qui ont un poste ou une adhésion sont ignorés. Une suppression est définitive et ne concerne que les comptes déjà suspendus.">
            @csrf
            @if($canEdit)
                <div class="toolbar" data-bulk-bar data-bulk-one="compte sélectionné" data-bulk-many="comptes sélectionnés">
                    <strong class="text-sm" data-bulk-count>Comptes cochés</strong>
                    <select name="action" aria-label="Action à appliquer" required>
                        <option value="">Choisir une action…</option>
                        <option value="suspend">Suspendre</option>
                        <option value="restore">Réactiver</option>
                        <option value="delete">Supprimer (comptes suspendus)</option>
                    </select>
                    <button class="btn btn-secondary btn-sm" type="submit">Appliquer</button>
                </div>
            @endif
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            @if($canEdit)
                                <th scope="col" style="width:36px"><input type="checkbox" data-check-all aria-label="Tout cocher"></th>
                            @endif
                            <x-admin.sort-th key="name" :$sort :$dir>Utilisateur</x-admin.sort-th>
                            <th scope="col">Postes</th>
                            <x-admin.sort-th key="memberships_count" :$sort :$dir class="hide-mobile">Adhésions</x-admin.sort-th>
                            <x-admin.sort-th key="posts_count" :$sort :$dir class="hide-mobile">Publications</x-admin.sort-th>
                            <x-admin.sort-th key="created_at" :$sort :$dir class="hide-mobile">Inscrit le</x-admin.sort-th>
                            <th scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr data-href="{{ route('admin.users.show', $user) }}">
                                @if($canEdit)
                                    <td><input type="checkbox" name="users[]" value="{{ $user->id }}" data-check-item aria-label="Sélectionner {{ $user->name }}"></td>
                                @endif
                                <td>
                                    <div class="cell-user">
                                        <x-admin.avatar :name="$user->name" :size="38" :src="$user->profile?->photoUrl()" />
                                        <div>
                                            <a href="{{ route('admin.users.show', $user) }}" class="cell-main">{{ $user->name }}</a>
                                            @if(! $user->is_active)
                                                <span class="badge badge-danger">Suspendu</span>
                                            @elseif(\App\Support\SuspiciousName::matches((string) $user->name))
                                                <span class="badge badge-warning">Suspect</span>
                                            @endif
                                            <div class="cell-sub">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @forelse(($user->orgPerson?->assignments ?? collect())->pluck('node.title')->filter()->unique() as $positionTitle)
                                        <span class="chip">{{ $positionTitle }}</span>
                                    @empty
                                        <span class="text-muted text-sm">Aucun</span>
                                    @endforelse
                                </td>
                                <td class="hide-mobile">{{ $user->memberships_count }}</td>
                                <td class="hide-mobile">{{ $user->posts_count }}</td>
                                <td class="hide-mobile text-sm text-muted nowrap">{{ $user->created_at?->format('d/m/Y') }}</td>
                                <td class="cell-actions">
                                    @if($canEdit)
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-secondary btn-sm">Modifier</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            </form>
            {{ $users->links('admin.partials.pagination', ['perPageOptions' => [25, 50, 100]]) }}
        @else
            <x-admin.empty icon="user" title="Aucun utilisateur" text="Aucun utilisateur ne correspond à ces critères." />
        @endif
    </article>
@endsection
