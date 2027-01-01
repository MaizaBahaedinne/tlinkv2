<?php

namespace App\Support;

use App\Models\User;

/** Repère les noms de comptes qui ressemblent à du spam. Simple signalement : c'est toujours un administrateur qui décide. */
class SuspiciousName
{
    public static function matches(string $name): bool
    {
        // Chiffres, adresse web ou symboles : jamais dans un vrai nom.
        if (preg_match('~[0-9@/:$€£%#*_=+<>|]|www\.|\.(com|net|org|info|ru|xyz|top|site|online|shop|link|io|me)\b~iu', $name) === 1) {
            return true;
        }

        foreach (preg_split('/[^a-z]+/i', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            // Suite de lettres aléatoires : majuscules éparpillées (« xKdQpRtLm ») ou sept consonnes de suite.
            if (preg_match_all('/[a-z][A-Z]/', $word) >= 3 || preg_match('/[bcdfghjklmnpqrstvwxz]{7,}/i', $word) === 1) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, int> Comptes encore actifs : un compte suspendu est déjà traité. */
    public static function userIds(): array
    {
        return User::query()->where('is_active', true)->toBase()->pluck('name', 'id')
            ->filter(fn (?string $name): bool => self::matches((string) $name))
            ->keys()->all();
    }
}
