<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Dates d'un parcours en français : « depuis septembre 2026 », « septembre 2024 – août 2025 », « Mandat 2019-2020 ». */
final class FrenchDate
{
    /** Mois d'une date saisie (AAAA, AAAA-MM ou AAAA-MM-JJ) ; un autre texte est rendu tel quel. */
    public static function month(?string $date): string
    {
        $date = trim((string) $date);

        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])(?:-\d{2})?(?:\s.*)?$/', $date, $parts) !== 1) {
            return $date;
        }

        return Carbon::create((int) $parts[1], (int) $parts[2], 1)->locale('fr')->translatedFormat('F Y');
    }

    public static function period(?string $start, ?string $end): string
    {
        $from = self::month($start);
        $to = self::month($end);

        return match (true) {
            $from === '' && $to === '' => '',
            $to === '' => 'depuis '.$from,
            $from === '' => 'jusqu’en '.$to,
            $from === $to => $from,
            default => $from.' – '.$to,
        };
    }

    /** Période d'une adhésion : sans date de fin, elle est en cours si elle a commencé dans l'année universitaire actuelle, sinon elle ne vaut que pour celle de son début. */
    public static function membership(?string $start, ?string $end): string
    {
        if (filled($end) || blank($start)) {
            return self::period($start, $end);
        }

        $year = self::academicYear(Carbon::parse($start));

        return $year >= self::academicYear(now()) ? self::period($start, null) : 'Mandat '.$year.'-'.($year + 1);
    }

    /** Nom d'un mandat, sans répéter le mot « Mandat » quand il en fait déjà partie. */
    public static function mandate(string $label): string
    {
        return preg_match('/^mandat\b/iu', $label) === 1 ? $label : 'Mandat '.$label;
    }

    /** Mandats qui se suivent : « 2021 à aujourd'hui », « 2019 à 2022 » (années universitaires de début, la dernière comprise). */
    public static function years(int $first, int $last): string
    {
        return $first.' à '.($last >= self::academicYear(now()) ? 'aujourd’hui' : $last + 1);
    }

    /** Année de début de l'année universitaire (1er septembre – 31 août) qui contient la date. */
    public static function academicYear(\DateTimeInterface $date): int
    {
        return (int) $date->format('Y') - ((int) $date->format('n') < 9 ? 1 : 0);
    }
}
