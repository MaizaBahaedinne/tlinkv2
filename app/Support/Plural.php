<?php

namespace App\Support;

/** Accord français d'un texte selon un nombre : « 0 inscription », « 1 inscription », « 7 inscriptions ». */
class Plural
{
    /** Nombre suivi des mots accordés : fr(2, 'poste(s) vacant(s)') donne « 2 postes vacants ». */
    public static function fr(?int $count, string $words): string
    {
        return (int) $count.' '.self::words($count, $words);
    }

    /** Mots accordés seuls, pour un nombre affiché à part. */
    public static function words(?int $count, string $words): string
    {
        return (string) preg_replace('/\(([sx])\)/', abs((int) $count) >= 2 ? '$1' : '', $words);
    }
}
