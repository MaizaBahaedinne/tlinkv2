<?php

namespace App\Support;

/** Compétences saisies séparées par des virgules : une virgule entre parenthèses fait partie de la compétence. */
final class SkillList
{
    /** @return list<string> */
    public static function split(?string $text): array
    {
        return self::repair(explode(',', (string) $text));
    }

    /**
     * Recolle les morceaux d'une compétence coupée entre ses parenthèses : « Protection des données (RGPD » et « CCPA) ».
     * Une parenthèse jamais refermée ne regroupe rien.
     *
     * @param  array<array-key, mixed>  $items
     * @return list<string>
     */
    public static function repair(array $items): array
    {
        $items = array_values(array_filter(array_map(fn (mixed $item): string => is_scalar($item) ? trim((string) $item) : '', $items), fn (string $item): bool => $item !== ''));
        $skills = [];

        for ($i = 0, $count = count($items); $i < $count; $i++) {
            $skill = $items[$i];

            for ($end = $i, $joined = $skill; self::isOpen($joined) && $end + 1 < $count;) {
                $joined .= ', '.$items[++$end];

                if (! self::isOpen($joined)) {
                    [$skill, $i] = [$joined, $end];
                }
            }

            $skills[] = $skill;
        }

        return $skills;
    }

    private static function isOpen(string $text): bool
    {
        return substr_count($text, '(') > substr_count($text, ')');
    }
}
