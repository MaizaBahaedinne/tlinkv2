<?php

namespace App\Support;

use App\Models\FoundationEvent;
use App\Models\Membership;
use App\Models\OrgNode;

/**
 * Chiffres publics de la Fondation : les mêmes sur le site, dans les données structurées et dans llms.txt.
 */
final class PublicStats
{
    /** @return array{members: int, clubs: int, governorates: int, events: int} */
    public static function all(): array
    {
        $clubs = fn () => OrgNode::query()->where('kind', 'club')->where('status', 'active');

        return [
            'members' => Membership::query()->where('status', 'approved')->distinct()->count('user_id'),
            'clubs' => $clubs()->count(),
            'governorates' => $clubs()->whereNotNull('governorate_id')->distinct()->count('governorate_id'),
            'events' => FoundationEvent::query()->whereIn('status', ['published', 'completed'])->whereNotNull('starts_at')->count(),
        ];
    }
}
