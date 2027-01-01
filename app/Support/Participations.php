<?php

namespace App\Support;

use App\Models\ActivityRegistration;
use App\Models\ClubActivity;
use App\Models\EventRegistration;
use App\Models\Profile;
use App\Models\User;
use App\Support\Challenges\Challenges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Bloc « Participations » du profil : événements et activités de clubs passés, du plus récent au plus ancien.
 * Les autres membres n'y voient que les présences confirmées, et rien si le membre a choisi de les masquer.
 */
final class Participations
{
    /** Réglage du membre, dans `privacy_settings`. */
    public const HIDDEN = 'hide_participations';

    public static function hidden(Profile $profile): bool
    {
        return (bool) (is_array($profile->privacy_settings) ? ($profile->privacy_settings[self::HIDDEN] ?? false) : false);
    }

    /** @return Collection<int, array{kind: string, title: string, date: Carbon, place: string, url: string|null, attended: bool}> */
    public static function for(User $member, Profile $profile, bool $own): Collection
    {
        if (! $own && self::hidden($profile)) {
            return collect();
        }

        $linkable = Challenges::enabled();
        $past = fn (Builder $query) => $query->where('starts_at', '<', now())
            ->where(fn (Builder $end) => $end->whereNull('ends_at')->orWhere('ends_at', '<', now()));

        $events = EventRegistration::query()
            ->where('user_id', $member->id)->whereIn('status', $own ? ['attended', 'confirmed'] : ['attended'])
            ->whereHas('event', fn (Builder $query) => $past($query->whereIn('status', ['published', 'completed'])))
            ->with('event')->get()
            ->map(fn (EventRegistration $registration): array => [
                'kind' => 'Événement',
                'title' => $registration->event->title,
                'date' => $registration->event->starts_at,
                'place' => (string) $registration->event->location,
                'url' => route('member.events.show', ['event' => $registration->event->id]),
                'attended' => $registration->status === 'attended',
            ]);

        $activities = ActivityRegistration::query()
            ->where('user_id', $member->id)->where('status', 'registered')
            ->when(! $own, fn (Builder $query) => $query->whereNotNull('checked_in_at'))
            ->whereHas('activity', fn (Builder $query) => $past($query->where('status', 'published')))
            ->with('activity.club:id,title')->get()
            ->map(fn (ActivityRegistration $registration): array => [
                'kind' => ClubActivity::TYPES[$registration->activity->type] ?? 'Activité',
                'title' => $registration->activity->title,
                'date' => $registration->activity->starts_at,
                'place' => (string) $registration->activity->club?->title,
                'url' => $linkable ? route('activities.show', $registration->activity) : null,
                'attended' => $registration->checked_in_at !== null,
            ]);

        return $events->toBase()->concat($activities)->sortByDesc(fn (array $row): int => $row['date']->getTimestamp())->values();
    }
}
