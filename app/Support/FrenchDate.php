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

    /** Jour exact : « 1er septembre 2026 », « 19 novembre 2026 ». */
    public static function day(string $date): string
    {
        $day = Carbon::parse($date)->locale('fr');

        return ($day->day === 1 ? '1er' : $day->day).' '.$day->translatedFormat('F Y');
    }

    /** Période au jour près : « depuis le 19 novembre 2026 », « du 1er septembre 2024 au 31 août 2025 ». */
    public static function exactPeriod(?string $start, ?string $end): string
    {
        return match (true) {
            blank($start) && blank($end) => '',
            blank($end) => (Carbon::parse($start)->isFuture() ? 'à partir du ' : 'depuis le ').self::day($start),
            blank($start) => 'jusqu’au '.self::day($end),
            $start === $end => 'le '.self::day($start),
            default => 'du '.self::day($start).' au '.self::day($end),
        };
    }

    /** Période d'une adhésion au jour près ; une ancienne adhésion sans date de fin ne vaut que pour le mandat de son début. */
    public static function exactMembership(?string $start, ?string $end): string
    {
        if (blank($end) && filled($start) && ($year = self::academicYear(Carbon::parse($start))) < self::academicYear(now())) {
            return 'Mandat '.$year.'-'.($year + 1).', adhésion le '.self::day($start);
        }

        return self::exactPeriod($start, $end);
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
