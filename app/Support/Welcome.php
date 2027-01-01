<?php

namespace App\Support;

use App\Models\Membership;
use App\Models\User;
use App\Support\Challenges\MyTasks;
use Illuminate\Support\Carbon;

/** Bannière d'accueil du fil : le prénom du membre, ses badges et la prochaine chose utile à faire. */
final class Welcome
{
    /**
     * @param  array<int, array<string, mixed>>  $upcoming  Activités à venir (ActivityCalendar::for)
     * @return array{first_name: string, badges: int, action: array{text: string, label: string, href: string}}
     */
    public static function for(User $user, array $upcoming, int $badges): array
    {
        return [
            'first_name' => $user->first_name ?: (string) (User::splitName((string) $user->name)[0] ?? $user->name),
            'badges' => $badges,
            'action' => self::nextAction($user, $upcoming),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $upcoming
     * @return array{text: string, label: string, href: string}
     */
    private static function nextAction(User $user, array $upcoming): array
    {
        $unseen = MyTasks::counts($user)['unseen'];

        if ($unseen > 0) {
            return self::action($unseen > 1 ? "{$unseen} nouvelles tâches t’attendent." : 'Une nouvelle tâche t’attend.', 'Voir mes tâches', route('tasks.mine'));
        }

        $registered = collect($upcoming)->firstWhere('state', 'registered');

        if ($registered !== null) {
            $day = Carbon::parse($registered['day'])->locale('fr')->isoFormat('dddd D MMMM');

            return self::action("Prochain rendez-vous : {$registered['title']}, {$day} à {$registered['time']}.", 'Voir l’activité', $registered['url']);
        }

        if (! $user->profile?->photo_path) {
            return self::action('Ajoute ta photo pour que les autres membres te reconnaissent.', 'Compléter mon profil', route('profile.show'));
        }

        $open = collect($upcoming)->firstWhere('state', 'open');

        if ($open !== null) {
            return self::action("Les inscriptions sont ouvertes : {$open['title']}.", 'Voir l’activité', $open['url']);
        }

        if (! MyOffice::holdsPosition($user) && ! Membership::query()->where('user_id', $user->id)->whereIn('status', ['pending', 'approved'])->exists()) {
            return self::action('Trouve le club qui te ressemble et rejoins-le.', 'Explorer les clubs', route('club.index'));
        }

        return self::action('Découvre ce que préparent les clubs du réseau.', 'Explorer les clubs', route('club.index'));
    }

    /** @return array{text: string, label: string, href: string} */
    private static function action(string $text, string $label, string $href): array
    {
        return compact('text', 'label', 'href');
    }
}
