<?php

namespace App\Support;

use App\Models\Membership;
use App\Models\OrgAssignment;
use App\Models\OrgNode;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Qui peut lire une publication du fil, selon la visibilité choisie par son auteur :
 * - public : tout le monde ; authenticated : tout membre connecté ;
 * - entity : les membres du même périmètre ; club : les membres du même club ;
 * - department : les titulaires d'un poste dans le même département ;
 * - restricted : l'auteur seul.
 * L'auteur voit toujours ses publications, et la modération globale voit tout.
 */
final class PostAudience
{
    private const DEPARTMENT_KINDS = ['department', 'club_department'];

    /**
     * @param  Builder<Post>  $query
     * @return Builder<Post>
     */
    public static function apply(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query->where('posts.visibility', 'public');
        }

        if (in_array(null, OrgAccess::grants($user)['post.moderate'] ?? [], true)) {
            return $query;
        }

        $memberships = self::activeMemberships()->where('user_id', $user->id)->get(['scope', 'node_id']);
        $scopes = $memberships->pluck('scope')->filter()->unique()->values()->all();
        $clubs = $memberships->pluck('node_id')->filter()->unique()->values()->all();
        $departmentPositions = self::departmentPositionIds($user);

        return $query->where(fn (Builder $visible) => $visible
            ->whereIn('posts.visibility', ['public', 'authenticated'])
            ->orWhere('posts.user_id', $user->id)
            ->orWhere(fn (Builder $entity) => self::sharedWith($entity, 'entity', 'scope', $scopes))
            ->orWhere(fn (Builder $club) => self::sharedWith($club, 'club', 'node_id', $clubs))
            ->orWhere(fn (Builder $department) => $department
                ->where('posts.visibility', 'department')
                ->whereHas('author.orgPerson.assignments', fn (Builder $assignment) => self::current($assignment)->whereIn('node_id', $departmentPositions))));
    }

    /**
     * Publication rattachée à l'un des périmètres (ou clubs) donnés ; sans rattachement, ce sont les adhésions de l'auteur qui comptent.
     *
     * @param  Builder<Post>  $query
     * @param  array<int, int|string>  $values
     */
    private static function sharedWith(Builder $query, string $visibility, string $column, array $values): void
    {
        $query->where('posts.visibility', $visibility)
            ->where(fn (Builder $attached) => $attached
                ->whereIn('posts.'.$column, $values)
                ->orWhere(fn (Builder $unattached) => $unattached
                    ->whereNull('posts.'.$column)
                    ->whereIn('posts.user_id', self::activeMemberships()->whereIn($column, $values)->select('user_id'))));
    }

    /** @return Builder<Membership> */
    private static function activeMemberships(): Builder
    {
        return self::current(Membership::query()->where('status', 'approved'));
    }

    private static function current(Builder $query): Builder
    {
        return $query->where(fn (Builder $period) => $period->whereNull('ends_at')->orWhere('ends_at', '>=', now()->toDateString()));
    }

    /**
     * Blocs situés dans les départements où l'utilisateur occupe un poste.
     *
     * @return array<int, int>
     */
    private static function departmentPositionIds(User $user): array
    {
        $held = self::current(OrgAssignment::query())
            ->whereHas('person', fn (Builder $person) => $person->where('user_id', $user->id))
            ->pluck('node_id');

        if ($held->isEmpty()) {
            return [];
        }

        $nodes = OrgNode::query()->toBase()->get(['id', 'parent_id', 'kind'])->keyBy('id');
        $departments = $held->map(fn (int $id): ?int => self::departmentOf($id, $nodes))->filter()->unique()->all();

        if ($departments === []) {
            return [];
        }

        return $nodes->keys()->filter(fn (int $id): bool => in_array(self::departmentOf($id, $nodes), $departments, true))->values()->all();
    }

    /** @param  Collection<int, \stdClass>  $nodes */
    private static function departmentOf(int $nodeId, $nodes): ?int
    {
        $node = $nodes->get($nodeId);

        for ($guard = 0; $node !== null && $guard < 80; $guard++) {
            if (in_array($node->kind, self::DEPARTMENT_KINDS, true)) {
                return (int) $node->id;
            }

            $node = $nodes->get($node->parent_id);
        }

        return null;
    }
}
