<?php

namespace App\Http\Controllers\Admin;

use App\Models\AppModule;
use App\Models\ClubActivity;
use App\Models\Governorate;
use App\Models\Institution;
use App\Models\Mandate;
use App\Models\Membership;
use App\Models\OrgAssignment;
use App\Models\OrgNode;
use App\Models\OrgPerson;
use App\Models\User;
use App\Support\AccessLevels;
use App\Support\AdminContext;
use App\Support\AuditLogger;
use App\Support\ClubTeams;
use App\Support\ModulePermissions;
use App\Support\OrgAccess;
use App\Support\OrgChart\OrgChartInstaller;
use App\Support\OrgChart\OrgChartLinker;
use App\Support\OrgChart\OrgChartRules;
use App\Support\OrgScopes;
use App\Support\Plural;
use App\Support\PositionInvitations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Gestion de la structure par tableaux et fiches : postes (droits, périmètre, titulaires) et clubs.
 * Lecture pour qui pilote l'organisation, écriture réservée aux administrateurs globaux
 * (même règle que l'organigramme graphique, qui reste la vue d'ensemble).
 */
class StructureController extends AdminController
{
    private const CLUB_FIELDS = ['status', 'email', 'facebook_url', 'founded_on', 'charter_signed', 'institution_name', 'institution_type', 'institution_id', 'governorate_id', 'address', 'website_url', 'instagram_url', 'linkedin_url'];

    public function __construct(
        private readonly OrgChartRules $rules,
        private readonly OrgChartInstaller $installer,
        private readonly OrgChartLinker $linker,
    ) {}

    /* ------------------------------------------------------------------ Tableau des postes */

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::in(array_keys(OrgNode::KINDS))],
            'scope' => ['nullable', Rule::in(OrgScopes::slugs())],
            'permission' => ['nullable', Rule::in(array_keys(AccessLevels::PERMISSIONS))],
            'category' => ['nullable', Rule::in(array_keys(OrgNode::CATEGORIES))],
            'holder' => ['nullable', Rule::in(['vacant', 'filled'])],
        ]);

        // Premiere visite : on montre les postes (seuls blocs qui portent des droits et des titulaires).
        if (! $request->has('kind')) {
            $filters['kind'] = 'position';
        }

        $scopeMap = OrgAccess::scopeMap();
        $current = $this->currentAssignments();

        $nodes = OrgNode::query()
            ->with(['assignments' => fn ($query) => $query->where($current)->with('person.user:id,name')])
            ->when($filters['kind'] ?? null, fn ($query, $kind) => $query->where('kind', $kind))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['permission'] ?? null, function ($query, $permission): void {
                $query->where('kind', 'position')->where(fn ($inner) => $inner
                    ->whereIn('access_level', AccessLevels::levelsGranting($permission))
                    ->orWhere(fn ($custom) => $custom->where('access_level', AccessLevels::CUSTOM)->whereJsonContains('permissions', $permission)));
            })
            ->when($filters['scope'] ?? null, function ($query, $scope) use ($scopeMap): void {
                $query->whereIn('id', array_keys(array_filter($scopeMap, fn (?string $effective): bool => $effective === $scope)));
            })
            ->when($filters['holder'] ?? null, function ($query, $holder) use ($current): void {
                $query->where('kind', 'position');
                $holder === 'vacant' ? $query->whereDoesntHave('assignments', $current) : $query->whereHas('assignments', $current);
            })
            ->when($filters['q'] ?? null, function ($query, $needle) use ($current): void {
                $like = '%'.addcslashes($needle, '\\%_').'%';
                $query->where(fn ($inner) => $inner->where('title', 'like', $like)->orWhere('subtitle', 'like', $like)
                    ->orWhereHas('assignments', fn ($assignments) => $assignments->where($current)->whereHas('person', fn ($person) => $person
                        ->where('full_name', 'like', $like)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like)))));
            })
            ->orderBy('category')
            ->orderBy('subtitle')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        $meta = $this->meta();

        return view('admin.structure.index', [
            'nodes' => $nodes,
            'filters' => $filters,
            'canEdit' => $this->canEdit($request),
            'permissions' => AccessLevels::PERMISSIONS,
            'scopes' => OrgScopes::all(),
            'kinds' => OrgNode::KINDS,
            'categories' => OrgNode::CATEGORIES,
            'scopeMap' => $scopeMap,
            'crumbs' => $nodes->getCollection()->mapWithKeys(fn (OrgNode $node): array => [$node->id => [
                'club' => $this->clubOf($node->id, $meta)?->title,
                'parent' => $node->parent_id ? ($meta[$node->parent_id]->title ?? null) : null,
            ]])->all(),
        ]);
    }

    public function savePermissions(Request $request): RedirectResponse
    {
        $this->requireEditor($request);

        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.permissions' => ['nullable', 'array'],
            'rows.*.permissions.*' => ['nullable', Rule::in(array_keys(AccessLevels::PERMISSIONS))],
            'rows.*.scope_all' => ['nullable', 'boolean'],
            'rows.*.scope' => ['nullable', Rule::in(OrgScopes::slugs())],
        ]);

        // Les postes d'une equipe type de club prennent leurs droits de leur role (ecran « Droits des clubs »).
        $nodes = OrgNode::query()->whereIn('id', array_keys($data['rows']))->where('kind', 'position')->whereNull('role_key')->get();

        $changed = $this->keepingAdminAccess($request, function () use ($nodes, $data): int {
            $count = 0;

            foreach ($nodes as $node) {
                $row = $data['rows'][$node->id];
                $scope = ($row['scope'] ?? '') !== '' ? $row['scope'] : null;

                $currentLevel = (string) $node->access_level;
                $currentRights = AccessLevels::forPosition($currentLevel, $node->permissions);
                $currentEverywhere = AccessLevels::reachesEverywhere($currentLevel, $node->permissions);

                // Le tableau règle le périmètre ; les droits viennent de la matrice. Des droits envoyés ici
                // (préréglage) sont convertis en matrice, jamais enregistrés à part.
                $sentRights = array_key_exists('permissions', $row);
                $everywhere = array_key_exists('scope_all', $row) ? (bool) $row['scope_all'] : $currentEverywhere;
                $rights = $sentRights ? array_values(array_intersect(array_keys(AccessLevels::PERMISSIONS), array_filter((array) $row['permissions']))) : $currentRights;

                $sortedCurrent = $currentRights;
                $sortedNew = $rights;
                sort($sortedCurrent);
                sort($sortedNew);

                // Droits inchanges : on ne touche pas a la matrice du poste (ni a son niveau predefini).
                $sameRights = $sortedCurrent === $sortedNew && ($sortedNew === [] || $currentEverywhere === $everywhere);

                if ($sameRights && $node->scope === $scope) {
                    continue;
                }

                $node->update(['scope' => $scope]);

                if (! $sameRights) {
                    $matrix = $sentRights || $node->module_permissions === null
                        ? ModulePermissions::fromPermissions($rights)
                        : (array) $node->module_permissions;

                    ModulePermissions::apply($node, $matrix, $everywhere);
                }

                $count++;
            }

            return $count;
        });

        AuditLogger::record($request->user()->id, 'orgchart.access.bulk_updated', null, null, ['positions' => $changed], $request->ip());

        return back()->with('status', $changed === 0 ? 'Aucun changement.' : Plural::fr($changed, 'poste(s)').' mis à jour.');
    }

    /* ------------------------------------------------------------------ Tableau des clubs */

    /** Filtres de la liste : les statuts enregistrés, et deux états calculés depuis l'équipe du club. */
    private const CLUB_FILTERS = OrgNode::CLUB_STATUSES + ['to_build' => 'À constituer', 'no_president' => 'Sans président'];

    public function clubs(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(['university_club', 'highschool_club', 'regional_club'])],
            'status' => ['nullable', Rule::in(array_keys(self::CLUB_FILTERS))],
            'governorate_id' => ['nullable', 'integer'],
        ]);

        $reach = $this->clubReach($request);

        $stats = ClubTeams::stats($reach);
        $toBuild = array_flip(ClubTeams::toBuild($stats));
        [$sort, $dir, $perPage] = $this->listing($request, ['title', 'governorate']);

        $clubs = $this->clubQuery($filters, $reach)
            ->with('governorate:id,name')
            ->when($sort === 'governorate', fn ($query) => $query->orderBy(Governorate::query()->select('name')->whereColumn('governorates.id', 'org_nodes.governorate_id'), $dir))
            ->orderBy('title', $sort === 'title' ? $dir : 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $rows = [];
        $presidentIds = [];

        foreach ($clubs as $club) {
            $rows[$club->id] = ['club' => $club, 'to_build' => isset($toBuild[$club->id])] + $stats[$club->id];
            $stats[$club->id]['president_id'] && $presidentIds[] = $stats[$club->id]['president_id'];
        }

        $presidents = OrgAssignment::query()->whereIn('node_id', $presidentIds)->where($this->currentAssignments())
            ->with('person.user:id,name')->get()->groupBy('node_id');

        return view('admin.structure.clubs', [
            'rows' => $rows,
            'clubs' => $clubs,
            'presidents' => $presidents,
            'filters' => $filters,
            'canEdit' => $this->canEdit($request),
            'canCreate' => $this->canCreateClub($request),
            'governorates' => Governorate::query()->orderBy('name')->pluck('name', 'id')->all(),
            'statuses' => OrgNode::CLUB_STATUSES,
            'statusFilters' => self::CLUB_FILTERS,
            'toBuildCount' => count($toBuild),
            'sort' => $sort,
            'dir' => $dir,
            'statusCounts' => OrgNode::query()->where('kind', 'club')->when($reach !== null, fn ($query) => $query->whereIn('id', $reach))->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
            'total' => $clubs->total(),
        ]);
    }

    /**
     * Change le statut de clubs cochés, ou de tous les clubs du filtre en cours.
     * Un club inactif n'apparaît ni sur le site, ni dans l'API, ni dans les statistiques.
     */
    public function setClubStatus(Request $request, OrgNode $node): RedirectResponse
    {
        abort_unless($node->kind === 'club', 404);
        abort_unless($this->canEdit($request) || $this->canEditClubInfo($request, $node), 403, 'Vous ne pouvez pas modifier le statut de ce club.');

        $data = $request->validate(['status' => ['required', Rule::in(array_keys(OrgNode::CLUB_STATUSES))]]);

        if ($node->status !== $data['status']) {
            $node->update(['status' => $data['status']]);
            AuditLogger::record($request->user()->id, 'orgchart.club.status', 'org_node', $node->id, ['status' => $data['status']], $request->ip());
        }

        return back()->with('status', '« '.$node->title.' » est passé en « '.OrgNode::CLUB_STATUSES[$data['status']].' ».');
    }

    public function bulkClubStatus(Request $request): RedirectResponse
    {
        $this->requireEditor($request);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(OrgNode::CLUB_STATUSES))],
            'nodes' => ['nullable', 'array', 'max:500'],
            'nodes.*' => ['integer', 'exists:org_nodes,id'],
            'all_filtered' => ['nullable', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(['university_club', 'highschool_club', 'regional_club'])],
            'filter_status' => ['nullable', Rule::in(array_keys(self::CLUB_FILTERS))],
            'governorate_id' => ['nullable', 'integer'],
        ]);

        if ($request->boolean('all_filtered')) {
            $query = $this->clubQuery(['q' => $data['q'] ?? null, 'category' => $data['category'] ?? null, 'status' => $data['filter_status'] ?? null, 'governorate_id' => $data['governorate_id'] ?? null]);
        } elseif (! empty($data['nodes'])) {
            $query = OrgNode::query()->where('kind', 'club')->whereIn('id', $data['nodes']);
        } else {
            throw ValidationException::withMessages(['nodes' => 'Cochez au moins un club, ou appliquez à tous les clubs du filtre.']);
        }

        $count = $query->where('status', '!=', $data['status'])->update(['status' => $data['status']]);
        AuditLogger::record($request->user()->id, 'orgchart.club.status_bulk', null, null, ['status' => $data['status'], 'clubs' => $count], $request->ip());

        return back()->with('status', Plural::fr($count, 'club(s) passé(s)').' en « '.OrgNode::CLUB_STATUSES[$data['status']].' ».');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<OrgNode>
     */
    private function clubQuery(array $filters, ?array $reach = null): Builder
    {
        return OrgNode::query()
            ->where('kind', 'club')
            ->when($reach !== null, fn ($query) => $query->whereIn('id', $reach))
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when($filters['status'] ?? null, fn ($query, $status) => match ($status) {
                'to_build' => $query->whereIn('id', ClubTeams::toBuild(ClubTeams::stats($reach))),
                'no_president' => $query->whereIn('id', ClubTeams::withoutPresident(ClubTeams::stats($reach))),
                default => $query->where('status', $status),
            })
            ->when($filters['governorate_id'] ?? null, fn ($query, $id) => $query->where('governorate_id', $id))
            ->when($filters['q'] ?? null, function ($query, $needle): void {
                $like = '%'.addcslashes($needle, '\\%_').'%';
                $query->where(fn ($inner) => $inner->where('title', 'like', $like)->orWhere('institution_name', 'like', $like));
            });
    }

    public function storeClub(Request $request): RedirectResponse
    {
        abort_unless($this->canCreateClub($request), 403, 'Les habilitations de votre poste ne permettent pas de créer un club.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(['regional', 'university', 'highschool'])],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'apply_template' => ['nullable', 'boolean'],
        ]);

        [$branchKey, $category] = match ($data['type']) {
            'regional' => ['regional-clubs', 'regional_club'],
            'university' => ['university-clubs', 'university_club'],
            'highschool' => ['highschool-clubs', 'highschool_club'],
        };

        $branch = OrgNode::query()->where('system_key', $branchKey)->first();

        if (! $branch) {
            throw ValidationException::withMessages(['type' => 'La branche de destination est introuvable : ouvrez d’abord l’organigramme.']);
        }

        if ($data['type'] === 'regional' && empty($data['governorate_id'])) {
            throw ValidationException::withMessages(['governorate_id' => 'Choisissez le gouvernorat du club régional.']);
        }

        $node = $this->installer->createClub(
            $branch,
            $data['name'],
            $category,
            ! empty($data['governorate_id']) ? Governorate::query()->find($data['governorate_id']) : null,
            $request->boolean('apply_template', true),
        );

        $this->audit($request, 'orgchart.club.created', $node, ['name' => $node->title, 'category' => $category]);

        if ($this->canEdit($request)) {
            return redirect()->route('admin.postes.edit', $node)->with('status', 'Club créé.');
        }

        $reach = $this->clubReach($request);

        return $reach === null || in_array($node->id, $reach, true)
            ? redirect()->route('admin.clubs.show', $node)->with('status', 'Club créé.')
            : redirect()->route('admin.clubs.index')->with('status', 'Club « '.$node->title.' » créé.');
    }

    public function alignClubs(Request $request): RedirectResponse
    {
        $this->requireEditor($request);

        $changes = $this->installer->alignClubTeams();
        AuditLogger::record($request->user()->id, 'orgchart.club.aligned', null, null, ['changes' => $changes], $request->ip());

        return back()->with('status', $changes === 0
            ? 'Tous les clubs suivent déjà leur modèle.'
            : Plural::fr($changes, 'bloc(s) créé(s), déplacé(s) ou retiré(s)').' pour suivre le modèle.');
    }

    /* ------------------------------------------------------------------ Page d'un club */

    public function showClub(Request $request, OrgNode $node): View
    {
        abort_unless($node->kind === 'club', 404);

        $reach = $this->clubReach($request);
        abort_if($reach !== null && ! in_array($node->id, $reach, true), 403, 'Ce club est hors de votre périmètre.');

        $node->load('governorate:id,name');
        $current = $this->currentAssignments();

        $team = collect();
        $queue = [$node->id];

        while ($queue !== []) {
            $children = OrgNode::query()->where('parent_id', array_shift($queue))->orderBy('sort_order')->orderBy('id')->get();

            foreach ($children as $child) {
                $team->push($child);
                $queue[] = $child->id;
            }
        }

        $assignments = OrgAssignment::query()->whereIn('node_id', $team->pluck('id'))->where($current)
            ->with('person.user:id,name')->get()->groupBy('node_id');
        $positions = $team->where('kind', 'position');
        $filled = $positions->filter(fn (OrgNode $position): bool => isset($assignments[$position->id]))->count();
        $mandate = Mandate::query()->where('status', Mandate::STATUS_CURRENT)->orderByDesc('start_year')->first();

        $activities = ClubActivity::query()->with('challenge:id,title')
            ->where(fn ($query) => $query->where('club_id', $node->id)
                ->orWhereHas('organizers', fn ($organizer) => $organizer->where('club_id', $node->id)->where('status', 'accepted')));

        $mandateActivities = $mandate
            ? (clone $activities)->whereBetween('starts_at', [$mandate->windowStart(), $mandate->windowEnd()])->count()
            : null;

        [$mandates, $departments, $matrix, $currentMembers] = $this->clubMembershipMatrix($node, $team, $assignments, $mandate);

        return view('admin.structure.club', [
            'club' => $node,
            'canEdit' => $this->canEdit($request),
            'canInvite' => $this->canEdit($request) || $this->canEditClubInfo($request, $node),
            'canStatus' => $this->canEdit($request) || $this->canEditClubInfo($request, $node),
            'tree' => $team->groupBy('parent_id'),
            'assignments' => $assignments,
            'positions' => $positions,
            'filled' => $filled,
            'mandate' => $mandate,
            'currentMembers' => $currentMembers,
            'mandateActivities' => $mandateActivities,
            'mandates' => $mandates,
            'departments' => $departments,
            'matrix' => $matrix,
            'upcomingActivities' => (clone $activities)->where('starts_at', '>=', now())->orderBy('starts_at')->limit(10)->get(),
            'pastActivities' => (clone $activities)->where('starts_at', '<', now())->orderByDesc('starts_at')->limit(10)->get(),
            'activityStatuses' => ClubActivity::STATUSES,
        ]);
    }

    /**
     * Invite par e-mail une personne à candidater à un poste vacant d'un club (lien personnel, candidature examinée ensuite).
     * Le lien direct et le QR code du poste sont affichés sur la fiche du club ; ici, seule l'invitation personnelle.
     */
    public function invitePosition(Request $request, OrgNode $node, OrgNode $position): RedirectResponse
    {
        abort_unless($node->kind === 'club' && $position->kind === 'position', 404);
        abort_unless($this->isInside($position, $node), 404);
        abort_unless($this->canEdit($request) || $this->canEditClubInfo($request, $node), 403, 'Vous ne pouvez pas inviter de candidat pour ce club.');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
        ], [
            'first_name.required' => 'Indiquez le prénom de la personne.',
            'last_name.required' => 'Indiquez le nom de la personne.',
            'email.required' => 'Indiquez son adresse e-mail.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
        ]);

        if ($position->capacity !== 'multiple' && $this->rules->currentPeopleCount($position) >= 1) {
            throw ValidationException::withMessages(['email' => 'Ce poste est déjà pourvu : il n’est plus possible d’inviter un candidat.']);
        }

        $result = PositionInvitations::send($position, [$data], $request->user());

        if ($result['sent'] === []) {
            $reason = $result['skipped'][0]['reason'] ?? null;

            throw ValidationException::withMessages(['email' => $reason !== null
                ? 'Cette personne '.$reason.'.'
                : 'L’e-mail n’a pas pu être envoyé. Partagez plutôt le lien ou le QR code, ou réessayez plus tard.']);
        }

        $this->audit($request, 'orgchart.invitation.sent', $position, ['title' => $position->title, 'email' => $result['sent'][0]['email']]);

        return redirect()->route('admin.clubs.show', $node)->with('status', 'Invitation envoyée à '.$result['sent'][0]['email'].' pour le poste « '.$position->title.' ».');
    }

    /** Le bloc est sous le club (à n'importe quelle profondeur). */
    private function isInside(OrgNode $block, OrgNode $club): bool
    {
        for ($id = $block->parent_id, $guard = 0; $id !== null && $guard < 80; $guard++) {
            if ((int) $id === (int) $club->id) {
                return true;
            }

            $id = OrgNode::query()->whereKey($id)->value('parent_id');
        }

        return false;
    }

    /**
     * Adhésions approuvées du club par mandat et par département (poste visé, sinon poste occupé dans le club).
     *
     * @param  Collection<int, OrgNode>  $team
     * @param  Collection<int|string, Collection<int, OrgAssignment>>  $assignments
     * @return array{0: Collection<int, Mandate>, 1: array<string, string>, 2: array<string, array<int, int>>, 3: int|null}
     */
    private function clubMembershipMatrix(OrgNode $club, Collection $team, Collection $assignments, ?Mandate $current): array
    {
        $parents = $team->pluck('parent_id', 'id')->all();
        $kinds = $team->pluck('kind', 'id')->all();

        $departmentOf = function (?int $nodeId) use ($parents, $kinds): ?int {
            for ($guard = 0; $nodeId !== null && $guard < 40; $guard++) {
                if (($kinds[$nodeId] ?? null) === 'club_department') {
                    return $nodeId;
                }

                $nodeId = $parents[$nodeId] ?? null;
            }

            return null;
        };

        $held = [];

        foreach ($assignments as $nodeId => $list) {
            foreach ($list as $assignment) {
                $userId = $assignment->person?->user_id;

                if ($userId !== null) {
                    $held[$userId] ??= $departmentOf((int) $nodeId);
                }
            }
        }

        $departments = $team->where('kind', 'club_department')
            ->mapWithKeys(fn (OrgNode $department): array => [(string) $department->id => $department->title])->all();
        $mandates = Mandate::query()->orderByDesc('start_year')->limit(6)->get();
        $matrix = [];
        $currentCount = null;

        foreach ($mandates as $mandate) {
            $members = Membership::query()->where('node_id', $club->id)->where('status', 'approved')
                ->duringMandate($mandate)->get(['id', 'user_id', 'position_id']);

            if ($current && $mandate->id === $current->id) {
                $currentCount = $members->count();
            }

            foreach ($members as $member) {
                $department = ($member->position_id ? $departmentOf((int) $member->position_id) : null) ?? ($held[$member->user_id] ?? null);
                $key = $department !== null ? (string) $department : 'none';
                $matrix[$key][$mandate->id] = ($matrix[$key][$mandate->id] ?? 0) + 1;
            }
        }

        if (isset($matrix['none'])) {
            $departments['none'] = 'Sans département';
        }

        return [$mandates, $departments, $matrix, $currentCount];
    }

    /* ------------------------------------------------------------------ Fiche d'un bloc */

    public function edit(Request $request, OrgNode $node): View
    {
        $canEdit = $this->canEdit($request);
        $canEditInfo = $canEdit || $this->canEditClubInfo($request, $node);

        if (! $canEdit && $node->kind === 'club') {
            $this->requireClubInReach($request, $node);
        }

        $meta = $this->meta();
        $current = $this->currentAssignments();

        $node->load(['assignments' => fn ($query) => $query->where($current)->with('person.user.profile:id,user_id,phone')]);

        $term = $canEdit ? trim((string) $request->query('u', '')) : '';
        $found = collect();

        if (mb_strlen($term) >= 2 && $node->kind === 'position') {
            $query = User::query()->where('is_active', true);

            foreach (array_slice(preg_split('/\s+/u', mb_substr($term, 0, 80)), 0, 4) as $word) {
                $like = '%'.addcslashes($word, '\\%_').'%';
                $query->where(fn ($inner) => $inner->where('name', 'like', $like)->orWhere('email', 'like', $like));
            }

            $found = $query->orderBy('name')->limit(10)->get(['id', 'name', 'email']);
        }

        $ancestors = [];

        for ($id = $node->parent_id, $guard = 0; $id && $guard < 80; $guard++) {
            $parent = $meta[$id] ?? null;

            if (! $parent) {
                break;
            }

            array_unshift($ancestors, $parent);
            $id = $parent->parent_id;
        }

        $effectiveScope = OrgAccess::scopeOf($node);
        $rights = AccessLevels::forPosition((string) $node->access_level, $node->permissions);

        return view('admin.structure.edit', [
            'node' => $node,
            'canEdit' => $canEdit,
            'canEditInfo' => $canEditInfo,
            'ancestors' => $ancestors,
            'parentOptions' => $canEdit && $node->parent_id !== null ? $this->parentOptions($node, $meta) : [],
            'children' => $node->children()->with(['assignments' => fn ($query) => $query->where($current)->with('person.user:id,name')])->get(),
            'holders' => $node->assignments,
            'found' => $found,
            'term' => $term,
            'effectiveScope' => $effectiveScope,
            'scopeInherited' => $node->scope === null && $effectiveScope !== null,
            'levels' => AccessLevels::LEVELS,
            'permissions' => AccessLevels::PERMISSIONS,
            'moduleTree' => AppModule::query()->whereNull('parent_id')->where('is_active', true)
                ->with(['children' => fn ($query) => $query->where('is_active', true)])->orderBy('sort_order')->orderBy('id')->get(),
            'moduleActions' => AppModule::ACTIONS,
            'modulePermissions' => $node->module_permissions !== null ? (array) $node->module_permissions : ModulePermissions::fromPermissions($rights),
            'matrixDerived' => $node->module_permissions === null && $rights !== [],
            'nodePermissions' => $rights,
            'nodeEverywhere' => AccessLevels::reachesEverywhere((string) $node->access_level, $node->permissions),
            'scopes' => OrgScopes::all(),
            'kinds' => array_intersect_key(OrgNode::KINDS, array_flip(OrgNode::MANUAL_KINDS)),
            'capacities' => OrgNode::CAPACITIES,
            'governorates' => Governorate::query()->orderBy('name')->pluck('name', 'id')->all(),
            'clubStatuses' => OrgNode::CLUB_STATUSES,
            'institutionOptions' => Institution::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $node->institution_id))
                ->orderBy('name')->pluck('name', 'id')->all(),
            'hasChildren' => $node->children()->exists(),
        ]);
    }

    public function update(Request $request, OrgNode $node): RedirectResponse
    {
        // Un responsable de club (module « Clubs ») ne modifie que les informations de son club : jamais l'organigramme ni les droits.
        $full = $this->canEdit($request);

        if (! $full) {
            abort_unless($this->canEditClubInfo($request, $node), 403, 'Seuls les administrateurs globaux peuvent modifier la structure.');
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'kind' => ['nullable', Rule::in(OrgNode::MANUAL_KINDS)],
            'parent_id' => ['nullable', 'integer', 'exists:org_nodes,id'],
            'capacity' => ['nullable', Rule::in(array_keys(OrgNode::CAPACITIES))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['nullable', Rule::in(array_keys(AccessLevels::PERMISSIONS))],
            'scope_all' => ['nullable', 'boolean'],
            'scope' => ['nullable', Rule::in(OrgScopes::slugs())],
            'extra_scopes' => ['nullable', 'array', 'max:50'],
            'extra_scopes.*' => ['string', Rule::in(OrgScopes::slugs())],
            'status' => ['nullable', Rule::in(array_keys(OrgNode::CLUB_STATUSES))],
            'email' => ['nullable', 'email', 'max:255'],
            'facebook_url' => ['nullable', 'url', 'max:500'],
            'founded_on' => ['nullable', 'date'],
            'charter_signed' => ['nullable', 'boolean'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'institution_type' => ['nullable', Rule::in(array_keys(OrgNode::INSTITUTION_TYPES))],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_logo' => ['nullable', 'boolean'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_cover' => ['nullable', 'boolean'],
            'address' => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'url:http,https', 'max:500'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:500'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        if (! $full) {
            $data = Arr::except($data, ['kind', 'parent_id', 'scope', 'extra_scopes', 'permissions', 'scope_all', 'charter_signed']);
        }

        $kind = $node->kind === 'club' ? 'club' : ($data['kind'] ?? $node->kind);
        $parentId = $node->parent_id === null ? null : (int) ($data['parent_id'] ?? $node->parent_id);

        $this->rules->assertValidPlacement($node, $parentId, $node->relation_type);
        $this->rules->assertValidKind($kind, $parentId);

        $attributes = Arr::only($data, ['title', 'subtitle', 'description', 'scope']) + ['kind' => $kind, 'parent_id' => $parentId];
        $legacyRights = null;
        $oldLogo = null;
        $oldCover = null;

        if ($kind === 'position') {
            $attributes['capacity'] = $data['capacity'] ?? $node->capacity ?? 'single';

            // Périmètres supplémentaires (hors poste d'équipe type de club) ; le principal n'est pas répété.
            if ($node->role_key === null && $request->has('extra_scopes_present')) {
                $primary = $data['scope'] ?? $node->scope;
                $extra = array_values(array_unique(array_diff((array) ($data['extra_scopes'] ?? []), [$primary])));
                $attributes['extra_scopes'] = $extra === [] ? null : $extra;
            }

            // Les droits se règlent dans la matrice (une seule source) ; des droits cochés envoyés ici sont convertis en matrice.
            // Poste d'une équipe type de club : les droits viennent du rôle, pas de la fiche.
            if ($node->role_key === null && $request->has('permissions')) {
                $legacyRights = array_values(array_filter((array) ($data['permissions'] ?? [])));
            }
        } else {
            $attributes['capacity'] = 'single';
            $attributes['access_level'] = 'none';
            $attributes['permissions'] = null;
            $attributes['module_permissions'] = null;
            $attributes['extra_scopes'] = null;
        }

        if ($kind === 'club') {
            $attributes += Arr::only($data, self::CLUB_FIELDS);
            $attributes['charter_signed'] = $full ? $request->boolean('charter_signed') : $node->charter_signed;
            $attributes['status'] = $data['status'] ?? $node->status;

            // Logo de l'établissement : affiché sur les profils des membres (formation et expérience associative).
            if ($request->hasFile('logo')) {
                $oldLogo = $node->logo_path;
                $attributes['logo_path'] = $request->file('logo')->store('clubs/logos', 'public');
            } elseif ($request->boolean('remove_logo')) {
                $oldLogo = $node->logo_path;
                $attributes['logo_path'] = null;
            }

            if ($request->hasFile('cover')) {
                $oldCover = $node->cover_path;
                $attributes['cover_path'] = $request->file('cover')->store('clubs/covers', 'public');
            } elseif ($request->boolean('remove_cover')) {
                $oldCover = $node->cover_path;
                $attributes['cover_path'] = null;
            }
        }

        if ($parentId !== $node->parent_id) {
            $attributes['sort_order'] = $this->nextSort($parentId);
        }

        $before = $node->only(array_keys($attributes));

        $mutation = function () use ($node, $attributes, $legacyRights, $request): void {
            $node->update($attributes);

            if ($legacyRights !== null) {
                ModulePermissions::apply($node, ModulePermissions::fromPermissions($legacyRights), $request->boolean('scope_all'));
            }

            if ($node->kind === 'club') {
                $this->linker->placeClub($node);
            }

            $this->rules->assertCanHold($node, $this->rules->currentPeopleCount($node));
        };

        // Les droits d'administration ne changent pas pour un responsable de club : pas de garde-fou « administrateur global ».
        $full ? $this->keepingAdminAccess($request, $mutation) : DB::transaction($mutation);

        if ($oldLogo !== null && str_starts_with($oldLogo, 'clubs/logos/')) {
            Storage::disk('public')->delete($oldLogo);
        }

        if ($oldCover !== null && str_starts_with($oldCover, 'clubs/covers/')) {
            Storage::disk('public')->delete($oldCover);
        }

        $changes = [];

        foreach ($before as $field => $old) {
            if ($node->wasChanged($field)) {
                $changes[$field] = ['from' => $old, 'to' => $node->{$field}];
            }
        }

        $this->audit($request, 'orgchart.node.updated', $node, ['title' => $node->title, 'changes' => $changes]);

        return redirect()->route('admin.postes.edit', $node)->with('status', 'Fiche enregistrée.');
    }

    /**
     * Matrice d'habilitations CRUD d'un poste, module par module.
     */
    public function saveModulePermissions(Request $request, OrgNode $node): RedirectResponse
    {
        $this->requireEditor($request);

        abort_unless($node->kind === 'position', 404);

        if ($node->role_key !== null) {
            throw ValidationException::withMessages(['modules' => 'Poste de l’équipe standard des clubs : ses droits se règlent dans « Droits des clubs ».']);
        }

        // Les clés de modules contiennent des points : pas de règle imbriquée, normalize() filtre tout.
        $data = $request->validate(['modules' => ['nullable', 'array'], 'scope_all' => ['nullable', 'boolean']]);

        $matrix = ModulePermissions::normalize((array) ($data['modules'] ?? []));
        $before = (array) $node->module_permissions;
        $everywhere = $request->has('scope_all')
            ? $request->boolean('scope_all')
            : AccessLevels::reachesEverywhere((string) $node->access_level, $node->permissions);

        // Une seule source de droits : la matrice. Les permissions du poste en sont déduites.
        $this->keepingAdminAccess($request, function () use ($request, $node, $matrix, $everywhere): void {
            ModulePermissions::apply($node, $matrix, $everywhere);

            // Garde-fou : la matrice ne doit pas retirer à son auteur l'accès à cet écran.
            if (! (new AdminContext($request->user()))->allowsModule(['entity.manage'], 'organization.positions', ['update'])) {
                throw ValidationException::withMessages(['modules' => 'Cette matrice vous retirerait l’accès à la gestion des postes : cochez « Postes et droits » (consulter et modifier) ou choisissez un autre poste.']);
            }
        });

        $this->audit($request, 'orgchart.module_permissions.updated', $node, [
            'title' => $node->title,
            'modules' => count($matrix),
            'permissions' => $node->fresh()->permissions,
            'added' => array_keys(array_diff_key($matrix, $before)),
            'removed' => array_keys(array_diff_key($before, $matrix)),
        ]);

        return redirect()->route('admin.postes.edit', $node)->with('status', 'Habilitations du poste enregistrées.');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireEditor($request);

        $data = $request->validate([
            'parent_id' => ['required', 'integer', 'exists:org_nodes,id'],
            'title' => ['required', 'string', 'max:255'],
            'kind' => ['required', Rule::in(OrgNode::MANUAL_KINDS)],
            'capacity' => ['nullable', Rule::in(array_keys(OrgNode::CAPACITIES))],
            'access_level' => ['nullable', Rule::in(array_keys(AccessLevels::LEVELS))],
        ]);

        $parent = OrgNode::query()->findOrFail($data['parent_id']);

        $this->rules->assertValidPlacement(null, $parent->id, 'hierarchy');
        $this->rules->assertValidKind($data['kind'], $parent->id);

        $isPosition = $data['kind'] === 'position';

        $node = OrgNode::query()->create([
            'parent_id' => $parent->id,
            'relation_type' => 'hierarchy',
            'kind' => $data['kind'],
            'capacity' => $isPosition ? ($data['capacity'] ?? 'single') : 'single',
            'access_level' => $isPosition ? ($data['access_level'] ?? 'none') : 'none',
            'category' => $parent->category,
            'title' => $data['title'],
            'subtitle' => $parent->kind === 'club' ? $parent->title : $parent->subtitle,
            'sort_order' => $this->nextSort($parent->id),
        ]);

        // Un niveau d'accès donné à la création est converti en matrice : une seule source de droits.
        $rights = AccessLevels::forPosition((string) $node->access_level, null);

        if ($isPosition && $rights !== []) {
            $node->update(['module_permissions' => ModulePermissions::fromPermissions($rights) ?: null]);
        }

        $this->audit($request, 'orgchart.node.created', $node, ['title' => $node->title, 'parent_id' => $node->parent_id]);

        return redirect()->route('admin.postes.edit', $node)->with('status', 'Bloc créé.');
    }

    public function destroy(Request $request, OrgNode $node): RedirectResponse
    {
        $this->requireEditor($request);

        $plan = $this->rules->deletionPlan($node, $request->boolean('cascade'));
        $this->audit($request, 'orgchart.node.deleted', $node, ['title' => $node->title, 'deleted_blocks' => count($plan)]);

        $this->keepingAdminAccess($request, function () use ($plan): void {
            foreach ($plan as $id) {
                OrgNode::query()->whereKey($id)->delete();
            }
        });

        return redirect()->route($node->parent_id ? 'admin.postes.edit' : 'admin.postes.index', $node->parent_id)
            ->with('status', 'Bloc supprimé.');
    }

    public function applyTemplate(Request $request, OrgNode $node): RedirectResponse
    {
        $this->requireEditor($request);

        if ($node->kind !== 'club') {
            throw ValidationException::withMessages(['node' => 'L’équipe type ne s’applique qu’à un club.']);
        }

        if (OrgNode::query()->where('parent_id', $node->id)->exists()) {
            throw ValidationException::withMessages(['node' => 'Ce club a déjà des postes : l’équipe type ne s’applique qu’à un club vide.']);
        }

        $count = $this->installer->applyTemplate($node);
        $this->audit($request, 'orgchart.club.template_applied', $node, ['title' => $node->title, 'positions' => $count]);

        return back()->with('status', 'Équipe type appliquée : '.Plural::fr($count, 'bloc(s) créé(s)').'.');
    }

    /* ------------------------------------------------------------------ Titulaires */

    public function assign(Request $request, OrgNode $node): RedirectResponse
    {
        $this->requireEditor($request);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'job_title' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::query()->findOrFail($data['user_id']);

        if (! $user->is_active) {
            throw ValidationException::withMessages(['user_id' => 'Ce compte est désactivé.']);
        }

        $already = OrgAssignment::query()->where('node_id', $node->id)
            ->whereHas('person', fn ($query) => $query->where('user_id', $user->id))->exists();

        if (! $already) {
            $this->rules->assertCanHold($node, $this->rules->currentPeopleCount($node) + 1);
        }

        $person = OrgPerson::query()->firstOrCreate(['user_id' => $user->id], [
            'full_name' => $user->name,
            'job_title' => $data['job_title'] ?? null,
            'contact_visible' => true,
        ]);

        OrgAssignment::query()->firstOrCreate(['node_id' => $node->id, 'person_id' => $person->id]);
        $this->audit($request, 'orgchart.assignments.updated', $node, ['title' => $node->title, 'user_id' => $user->id]);

        return redirect()->route('admin.postes.edit', $node)->with('status', $user->name.' est affecté(e) à « '.$node->title.' ».');
    }

    public function unassign(Request $request, OrgNode $node, OrgPerson $person): RedirectResponse
    {
        $this->requireEditor($request);

        $this->keepingAdminAccess($request, fn () => OrgAssignment::query()->where('node_id', $node->id)->where('person_id', $person->id)->delete());
        $this->audit($request, 'orgchart.assignments.updated', $node, ['title' => $node->title, 'removed_person_id' => $person->id]);

        return redirect()->route('admin.postes.edit', $node)->with('status', 'Titulaire retiré.');
    }

    /* ------------------------------------------------------------------ Internes */

    /**
     * Clubs visibles par l'utilisateur : son club et ceux des périmètres qu'il pilote (null = tous).
     *
     * @return array<int, int>|null
     */
    private function clubReach(Request $request): ?array
    {
        return OrgAccess::manageableClubIds($request->user(), 'entity.manage');
    }

    private function canEdit(Request $request): bool
    {
        return AdminContext::of($request)->isGlobal('entity.manage');
    }

    /** Création d'un club : administrateur global, ou poste dont le module « Clubs » coche l'action « créer ». */
    private function canCreateClub(Request $request): bool
    {
        return $this->canEdit($request)
            || AdminContext::of($request)->allowsModule(['entity.manage'], 'organization.clubs', ['create']);
    }

    /** Un responsable de club peut modifier les informations de son club (module « Clubs », action « modifier »). */
    private function canEditClubInfo(Request $request, OrgNode $node): bool
    {
        if ($node->kind !== 'club') {
            return false;
        }

        $reach = $this->clubReach($request);

        return ($reach === null || in_array($node->id, $reach, true))
            && AdminContext::of($request)->allowsModule(['entity.manage'], 'organization.clubs', ['update']);
    }

    private function requireClubInReach(Request $request, OrgNode $node): void
    {
        $reach = $this->clubReach($request);

        abort_if($reach !== null && ! in_array($node->id, $reach, true), 403, 'Ce club est hors de votre périmètre.');
    }

    private function requireEditor(Request $request): void
    {
        abort_unless($this->canEdit($request), 403, 'Seuls les administrateurs globaux peuvent modifier la structure.');
    }

    /**
     * Affectations en cours (sans date de fin, ou dont la fin n'est pas passee).
     */
    private function currentAssignments(): \Closure
    {
        $today = now()->toDateString();

        return fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $today);
    }

    /**
     * @return Collection<int, OrgNode>
     */
    private function meta(): Collection
    {
        return OrgNode::query()->get(['id', 'parent_id', 'kind', 'title', 'relation_type'])->keyBy('id');
    }

    private function clubOf(int $id, Collection $meta): ?OrgNode
    {
        for ($guard = 0; $id && $guard < 80; $guard++) {
            $node = $meta[$id] ?? null;

            if (! $node) {
                return null;
            }

            if ($node->kind === 'club') {
                return $node;
            }

            $id = (int) $node->parent_id;
        }

        return null;
    }

    /**
     * Rattachements proposes : dans un club, l'interieur du club ; ailleurs, la structure hors clubs.
     * Jamais le bloc lui-meme, ses descendants, ni un simple rattachement.
     *
     * @param  Collection<int, OrgNode>  $meta
     * @return array<int, string> id => chemin
     */
    private function parentOptions(OrgNode $node, Collection $meta): array
    {
        $excluded = array_flip(array_merge([$node->id], $this->rules->descendantIds($node->id)));
        $club = $node->kind === 'club' ? null : $this->clubOf((int) $node->parent_id, $meta);
        $inside = $club ? array_flip(array_merge([$club->id], $this->rules->descendantIds($club->id))) : null;

        $options = [];

        foreach ($meta as $candidate) {
            if (isset($excluded[$candidate->id]) || $candidate->relation_type === 'attachment') {
                continue;
            }

            if ($inside !== null ? ! isset($inside[$candidate->id]) : ($candidate->kind === 'club' || $this->clubOf((int) $candidate->parent_id, $meta) !== null)) {
                continue;
            }

            $path = [];

            for ($id = $candidate->id, $guard = 0; $id && $guard < 3; $guard++) {
                $step = $meta[$id] ?? null;
                $step && array_unshift($path, $step->title);
                $id = (int) ($step->parent_id ?? 0);
            }

            $options[$candidate->id] = implode(' › ', $path);
        }

        asort($options);

        return $options;
    }

    private function nextSort(?int $parentId): int
    {
        $max = OrgNode::query()->where('parent_id', $parentId)->max('sort_order');

        return $max === null ? 0 : ((int) $max) + 1;
    }

    /**
     * Les droits viennent des postes : une modification qui retirerait ses droits d'administrateur global
     * à celui qui la fait est annulée.
     *
     * @template T
     *
     * @param  \Closure(): T  $mutation
     * @return T
     */
    private function keepingAdminAccess(Request $request, \Closure $mutation): mixed
    {
        return DB::transaction(function () use ($request, $mutation) {
            $result = $mutation();

            if (! (new AdminContext($request->user()))->isGlobal('entity.manage')) {
                throw ValidationException::withMessages(['access_level' => 'Cette modification vous retirerait vos droits d’administrateur global : elle est annulée.']);
            }

            return $result;
        });
    }
}
