<?php

namespace App\Support;

use App\Models\OrgAssignment;
use App\Models\OrgNode;

/** Équipes des clubs, calculées depuis l'organigramme : postes, postes pourvus et présidence. */
class ClubTeams
{
    /**
     * @param  array<int, int>|null  $clubIds  null = tous les clubs
     * @return array<int, array{status: ?string, departments: int, positions: int, filled: int, president_id: ?int, has_president: bool}>
     */
    public static function stats(?array $clubIds = null): array
    {
        $nodes = OrgNode::query()->toBase()->orderBy('id')->get(['id', 'parent_id', 'kind', 'title', 'status']);
        $children = $nodes->groupBy('parent_id');
        $today = now()->toDateString();
        $held = OrgAssignment::query()
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $today))
            ->distinct()->pluck('node_id')->flip();
        $wanted = $clubIds === null ? null : array_flip($clubIds);
        $stats = [];

        foreach ($nodes as $club) {
            if ($club->kind !== 'club' || ($wanted !== null && ! isset($wanted[$club->id]))) {
                continue;
            }

            $row = ['status' => $club->status, 'departments' => 0, 'positions' => 0, 'filled' => 0, 'president_id' => null, 'has_president' => false];
            $queue = [$club->id];

            while ($queue !== []) {
                foreach ($children[array_shift($queue)] ?? [] as $node) {
                    $queue[] = $node->id;
                    $row['departments'] += $node->kind === 'club_department' ? 1 : 0;

                    if ($node->kind !== 'position') {
                        continue;
                    }

                    $row['positions']++;
                    $row['filled'] += isset($held[$node->id]) ? 1 : 0;

                    if ($row['president_id'] === null && str_starts_with((string) $node->title, 'Président')) {
                        $row['president_id'] = $node->id;
                        $row['has_president'] = isset($held[$node->id]);
                    }
                }
            }

            $stats[$club->id] = $row;
        }

        return $stats;
    }

    /**
     * Clubs actifs dont aucun poste n'est pourvu : « À constituer ». Calculé, jamais enregistré : le statut du club ne change pas.
     *
     * @return array<int, int>
     */
    public static function toBuild(array $stats): array
    {
        return array_keys(array_filter($stats, fn (array $row): bool => $row['status'] === 'active' && $row['filled'] === 0));
    }

    /** @return array<int, int> Clubs actifs sans président en poste. */
    public static function withoutPresident(array $stats): array
    {
        return array_keys(array_filter($stats, fn (array $row): bool => $row['status'] === 'active' && ! $row['has_president']));
    }

    /** @return array<int, int> Le club et tous les blocs de son équipe. */
    public static function nodeIds(int $clubId): array
    {
        $children = OrgNode::query()->toBase()->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [$clubId];

        for ($i = 0; $i < count($ids); $i++) {
            foreach ($children[$ids[$i]] ?? [] as $node) {
                $ids[] = $node->id;
            }
        }

        return $ids;
    }
}
