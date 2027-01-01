<?php

namespace App\Support;

use App\Models\ActivityRegistration;
use App\Models\ActivityTask;
use App\Models\EventRegistration;
use App\Models\Meeting;
use App\Models\Membership;
use App\Models\OrgAssignment;
use App\Models\OrgNode;
use App\Models\User;
use App\Support\Challenges\MyTasks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Volets « À traiter » et « Mes clubs » de la page « Mon bureau ».
 * Ce qui a une date est dans l'agenda (MyCalendar), ce que le membre a fait est sur son profil (MemberProfile).
 */
final class MyOfficeSpace
{
    private const MAX_BUREAU_ROWS = 200;

    private const TASKS_SHOWN = 5;

    private const MEMBERSHIP_LABELS = [
        'approved' => 'Adhérent(e)',
        'pending' => 'En attente de validation',
        'rejected' => 'Refusée',
        'suspended' => 'Suspendue',
        'archived' => 'Archivée',
    ];

    private const REGISTRATION_LABELS = [
        'pending' => 'Inscription en attente',
        'confirmed' => 'Inscrit(e)',
        'waitlisted' => 'Liste d\'attente',
        'attended' => 'Présent(e)',
        'absent' => 'Absent(e)',
        'rejected' => 'Refusée',
        'cancelled' => 'Annulée',
    ];

    /** Le membre a-t-il une adhésion ou une inscription à un événement (en dehors des postes) ? */
    public static function hasActivity(User $user): bool
    {
        return Membership::query()->where('user_id', $user->id)->exists()
            || EventRegistration::query()->where('user_id', $user->id)->exists()
            || ActivityRegistration::query()->where('user_id', $user->id)->exists();
    }

    /**
     * Ce que le membre doit faire maintenant : ses tâches non terminées (les retards d'abord) et sa prochaine réunion.
     *
     * @return array{tasks: Collection<int, ActivityTask>, task_count: int, meeting: Meeting|null, awaiting_reply: bool}
     */
    public static function todo(User $user): array
    {
        $tasks = MyTasks::for($user)->reject(fn (ActivityTask $task): bool => $task->isDone())
            ->sortBy(fn (ActivityTask $task): string => $task->due_at?->toDateString() ?? '9999-12-31')->values();

        $invited = fn ($query) => $query->where('user_id', $user->id)->whereNotNull('invited_at')->where('response', '!=', 'declined');
        $meeting = Meeting::query()
            ->where('status', 'planned')
            ->where('starts_at', '>=', now()->subDay())
            ->whereHas('attendees', $invited)
            ->with(['club:id,title', 'attendees' => $invited])
            ->orderBy('starts_at')->orderBy('id')->get()
            ->first(fn (Meeting $meeting): bool => $meeting->endsAt()->isFuture());

        return [
            'tasks' => $tasks->take(self::TASKS_SHOWN),
            'task_count' => $tasks->count(),
            'meeting' => $meeting,
            'awaiting_reply' => $meeting?->attendees->first()?->response === 'pending',
        ];
    }

    /**
     * Clubs du membre : ceux de ses adhésions en cours et ceux où il occupe un poste en cours.
     *
     * @return array<int, int>
     */
    public static function clubIds(User $user): array
    {
        $all = OrgNode::query()->get(['id', 'parent_id', 'kind'])->keyBy('id');

        return array_keys(self::links($user, $all));
    }

    /**
     * Les mêmes clubs, avec leur hiérarchie, l'adhésion et les postes du membre.
     *
     * @return array<int, array{node: OrgNode, governorate: string|null, membership: string|null, my_roles: list<string>, bureau: array<int, array<string, mixed>>}>
     */
    public static function clubs(User $user): array
    {
        $all = OrgNode::query()->orderBy('sort_order')->orderBy('id')->get()->keyBy('id');
        $links = self::links($user, $all);

        if ($links === []) {
            return [];
        }

        $children = [];

        foreach ($all as $node) {
            if ($node->parent_id !== null) {
                $children[$node->parent_id][] = $node->id;
            }
        }

        $plans = [];
        $needed = [];

        foreach (array_keys($links) as $clubId) {
            $rows = [];
            self::walkClub($clubId, 0, $children, $all, $rows);

            foreach ($rows as $row) {
                if ($row['node']->kind === 'position') {
                    $needed[$row['node']->id] = true;
                }
            }

            $plans[$clubId] = $rows;
        }

        $holders = MyOffice::holders(array_keys($needed), $user);
        $result = [];

        foreach ($plans as $clubId => $rows) {
            $result[] = [
                'node' => $all[$clubId],
                'governorate' => $all[$clubId]->governorate?->name,
                'membership' => $links[$clubId]['membership'],
                'my_roles' => $links[$clubId]['roles'],
                'bureau' => array_map(fn (array $row): array => [
                    'node' => $row['node'],
                    'depth' => $row['depth'],
                    'holders' => $row['node']->kind === 'position' ? ($holders[$row['node']->id] ?? []) : [],
                ], $rows),
            ];
        }

        return $result;
    }

    /** Libellé d'une inscription à un événement. */
    public static function registrationLabel(?string $status): ?string
    {
        return $status === null ? null : (self::REGISTRATION_LABELS[$status] ?? $status);
    }

    /** Libellé du statut d'une adhésion. */
    public static function membershipLabel(string $status): string
    {
        return self::MEMBERSHIP_LABELS[$status] ?? $status;
    }

    /**
     * @param  Collection<int, OrgNode>  $all
     * @return array<int, array{membership: string|null, roles: list<string>}> par identifiant de club
     */
    private static function links(User $user, Collection $all): array
    {
        $current = fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()->toDateString());
        $links = [];

        $memberships = Membership::query()
            ->where('user_id', $user->id)->whereIn('status', ['approved', 'pending'])->whereNotNull('node_id')
            ->where($current)->orderByDesc('starts_at')->orderByDesc('id')->get(['id', 'node_id', 'status']);

        foreach ($memberships as $membership) {
            if (($clubId = self::clubOf((int) $membership->node_id, $all)) !== null) {
                $links[$clubId] ??= ['membership' => self::membershipLabel($membership->status), 'roles' => []];
            }
        }

        $assignments = OrgAssignment::query()
            ->whereHas('person', fn (Builder $query) => $query->where('user_id', $user->id))
            ->whereHas('node', fn (Builder $query) => $query->where('kind', 'position'))
            ->where($current)->with('node:id,title')->orderBy('id')->get();

        foreach ($assignments as $assignment) {
            if (($clubId = self::clubOf((int) $assignment->node_id, $all)) !== null) {
                $links[$clubId] ??= ['membership' => null, 'roles' => []];
                $links[$clubId]['roles'][] = (string) $assignment->node->title;
            }
        }

        return $links;
    }

    /**
     * Sous-arbre d'un club : départements et postes, dans l'ordre de l'organigramme.
     *
     * @param  array<int, array<int, int>>  $children
     * @param  Collection<int, OrgNode>  $all
     * @param  array<int, array{node: OrgNode, depth: int}>  $rows
     */
    private static function walkClub(int $nodeId, int $depth, array $children, Collection $all, array &$rows): void
    {
        foreach ($children[$nodeId] ?? [] as $childId) {
            $child = $all[$childId] ?? null;

            if ($child === null || count($rows) >= self::MAX_BUREAU_ROWS) {
                return;
            }

            if (! in_array($child->kind, ['position', 'club_department', 'unit', 'department'], true)) {
                continue;
            }

            $rows[] = ['node' => $child, 'depth' => $depth];
            self::walkClub($childId, $depth + 1, $children, $all, $rows);
        }
    }

    /**
     * Club auquel appartient un bloc : lui-même s'il en est un, sinon son plus proche parent qui en est un.
     *
     * @param  Collection<int, OrgNode>  $all
     */
    private static function clubOf(int $nodeId, Collection $all): ?int
    {
        $current = $all[$nodeId] ?? null;

        for ($guard = 0; $guard < 80 && $current !== null; $guard++) {
            if ($current->kind === 'club') {
                return (int) $current->id;
            }

            $current = $current->parent_id !== null ? ($all[$current->parent_id] ?? null) : null;
        }

        return null;
    }
}
