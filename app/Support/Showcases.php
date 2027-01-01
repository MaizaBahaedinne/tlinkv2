<?php

namespace App\Support;

use App\Models\AcademyCourse;
use App\Models\ShowcasePage;
use App\Models\SiteProject;
use App\Models\StoreProduct;
use App\Support\Store\StoreSettings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pages vitrines publiques : les quatre applications (textes de départ dans lang/*\/showcase.php) et les projets de la Fondation
 * (départ : leur fiche « Projets »). Un enregistrement ShowcasePage remplace ces textes de départ. Toutes partagent le même modèle de page.
 */
final class Showcases
{
    /** @var array<string, array{section: string, name: string, icon: string, color: string}> */
    public const APPS = [
        'tlink' => ['section' => 'app', 'name' => 'T.Link', 'icon' => 'link', 'color' => '#d00031'],
        'messenger' => ['section' => 'messenger', 'name' => 'T.Link Messenger', 'icon' => 'messenger', 'color' => '#0b62d6'],
        'store' => ['section' => 'store', 'name' => 'Tunivisions Stores', 'icon' => 'store', 'color' => '#b45309'],
        'academy' => ['section' => 'academy', 'name' => 'Tunivisions Academy', 'icon' => 'academy', 'color' => '#5b21c9'],
    ];

    /** Projets de la Fondation qui sont en fait une application : leur fiche sur le site mène à la vitrine de l'application. */
    private const PROJECT_APPS = [
        'academy' => 'academy', 'tunivisions-academy' => 'academy',
        'store' => 'store', 'stores' => 'store', 'tunivisions-store' => 'store', 'tunivisions-stores' => 'store',
    ];

    public const DEFAULT_COLOR = '#d00031';

    /** Textes traduisibles : clé => [libellé, longueur maximale, lignes]. */
    public const TEXTS = [
        'tagline' => ['Accroche (une phrase : à quoi sert le projet)', 200, 2],
        'problem' => ['Le constat : pourquoi ce projet existe', 1500, 4],
        'action' => ['Ce que fait le projet', 3000, 6],
    ];

    /** Textes lus par les moteurs de recherche et les réseaux sociaux ; vides, ils sont déduits du nom et de l'accroche. */
    public const SEO = [
        'seo_title' => ['Titre dans Google (60 caractères conseillés)', 90, 1],
        'seo_description' => ['Description dans Google et sur les réseaux (155 caractères conseillés)', 200, 2],
    ];

    /** Réseaux sociaux d'un projet : clé => [nom, tracé de l'icône, domaines acceptés]. */
    public const NETWORKS = [
        'facebook' => ['Facebook', 'M13.5 8H16V5h-2.5C11.6 5 10 6.6 10 8.5V11H8v3h2v6h3v-6h2.3l.7-3H13v-2.5c0-.3.2-.5.5-.5Z', ['facebook.com', 'fb.com']],
        'instagram' => ['Instagram', 'M7.5 3h9A4.5 4.5 0 0 1 21 7.5v9a4.5 4.5 0 0 1-4.5 4.5h-9A4.5 4.5 0 0 1 3 16.5v-9A4.5 4.5 0 0 1 7.5 3Zm0 1.8A2.7 2.7 0 0 0 4.8 7.5v9a2.7 2.7 0 0 0 2.7 2.7h9a2.7 2.7 0 0 0 2.7-2.7v-9a2.7 2.7 0 0 0-2.7-2.7h-9ZM12 7.7a4.3 4.3 0 1 1 0 8.6a4.3 4.3 0 0 1 0-8.6Zm0 1.8a2.5 2.5 0 1 0 0 5a2.5 2.5 0 0 0 0-5Zm4.7-3.1a1.05 1.05 0 1 1 0 2.1a1.05 1.05 0 0 1 0-2.1Z', ['instagram.com']],
        'tiktok' => ['TikTok', 'M16.2 3c.3 2.4 1.7 3.9 4 4.1v2.9c-1.5 0-2.8-.4-4-1.2v5.9c0 3.7-2.7 6.3-6 6.3a5.9 5.9 0 0 1-5.9-5.9c0-3.5 3-6.2 6.7-5.8v3c-1.9-.3-3.6.9-3.6 2.7 0 1.6 1.2 2.9 2.8 2.9 1.7 0 2.9-1.2 2.9-3.2V3h3.1Z', ['tiktok.com']],
        'youtube' => ['YouTube', 'M21.6 8.2a2.8 2.8 0 0 0-2-2c-1.8-.5-7.6-.5-7.6-.5s-5.8 0-7.6.5a2.8 2.8 0 0 0-2 2c-.5 1.8-.5 3.8-.5 3.8s0 2 .5 3.8a2.8 2.8 0 0 0 2 2c1.8.5 7.6.5 7.6.5s5.8 0 7.6-.5a2.8 2.8 0 0 0 2-2c.5-1.8.5-3.8.5-3.8s0-2-.5-3.8ZM10.2 15.8V8.2l6 3.8-6 3.8Z', ['youtube.com', 'youtu.be']],
        'linkedin' => ['LinkedIn', 'M6.5 8.5H3.8V20h2.7V8.5Zm-1.3-4A1.6 1.6 0 1 0 5.2 7.7A1.6 1.6 0 1 0 5.2 4.5ZM20 13.4c0-3.1-1.7-4.6-4-4.6-1.8 0-2.6 1-3.1 1.7v-2H10.2V20h2.7v-6.4c0-.3 0-.7.1-.9.2-.7.8-1.5 1.8-1.5 1.3 0 1.9 1 1.9 2.5V20H20v-6.6Z', ['linkedin.com']],
        'x' => ['X', 'M17.5 4h2.9l-6.3 7.2L21.5 20h-5.8l-4.5-5.5L6 20H3.1l6.7-7.7L2.7 4h5.9l4.1 5.1L17.5 4Zm-1 14.3h1.6L7.8 5.6H6.1l10.4 12.7Z', ['x.com', 'twitter.com']],
    ];

    /**
     * Listes : clé => libellé, nombre maximal, champ traduisible obligatoire en français, champs traduisibles et champs communs aux langues.
     *
     * @var array<string, array{label: string, hint: string, max: int, required: string, texts: array<string, array{0: string, 1: int, 2: int}>, plain: array<string, array{0: string, 1: int}>}>
     */
    public const LISTS = [
        'figures' => ['label' => 'Chiffres', 'hint' => 'Seulement des chiffres vérifiés, avec leur source ou leur année.', 'max' => 4, 'required' => 'label',
            'texts' => ['label' => ['Libellé', 80, 1], 'source' => ['Source ou année', 120, 1]], 'plain' => ['value' => ['Chiffre (ex. 1 200, 85 %)', 30]]],
        'goals' => ['label' => 'Objectifs', 'hint' => 'L’avancement est facultatif : un nombre de 0 à 100.', 'max' => 3, 'required' => 'title',
            'texts' => ['title' => ['Titre', 120, 1], 'text' => ['Texte', 400, 2]], 'plain' => ['progress' => ['Avancement en %', 3]]],
        'services' => ['label' => 'Services', 'hint' => 'Ce que le projet propose, et à qui.', 'max' => 6, 'required' => 'title',
            'texts' => ['title' => ['Titre', 120, 1], 'text' => ['Texte', 400, 2], 'audience' => ['Pour qui', 120, 1]], 'plain' => []],
        'steps' => ['label' => 'Comment faire', 'hint' => 'Les étapes pour participer, dans l’ordre.', 'max' => 4, 'required' => 'title',
            'texts' => ['title' => ['Étape', 120, 1], 'text' => ['Explication', 400, 2]], 'plain' => []],
        'faq' => ['label' => 'Questions fréquentes', 'hint' => '', 'max' => 6, 'required' => 'question',
            'texts' => ['question' => ['Question', 200, 1], 'answer' => ['Réponse', 1000, 3]], 'plain' => []],
    ];

    /** Pages gérées : clé => nom. @return array<string, string> */
    public static function all(): array
    {
        return array_map(fn (array $app): string => $app['name'], self::APPS)
            + SiteProject::allPages()->reject(fn (SiteProject $project): bool => isset(self::PROJECT_APPS[$project->scope]))->mapWithKeys(fn (SiteProject $project): array => [$project->scope => $project->text('name', 'fr')])->all();
    }

    public static function isApp(string $key): bool
    {
        return isset(self::APPS[$key]);
    }

    /** Application que présente ce projet de la Fondation, ou null si le projet n'en est pas une. */
    public static function appOf(?string $scope): ?string
    {
        return self::PROJECT_APPS[$scope] ?? null;
    }

    /** Adresse publique d'un projet, sans redirection : sa vitrine si elle est publiée, sinon sa fiche sur le site. */
    public static function projectUrl(string $scope, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return self::appOf($scope) === null && self::isPublished($scope)
            ? self::url($scope, $locale)
            : route('site.projects.show', ['locale' => $locale, 'slug' => $scope]);
    }

    /** Périmètres dont les actualités, les événements et l'équipe apparaissent sur la page. @return array<int, string> */
    public static function scopes(string $key): array
    {
        $scopes = self::isApp($key) ? array_intersect(array_keys(self::PROJECT_APPS, $key, true), OrgScopes::slugs()) : [$key];

        return array_values(array_unique(array_merge([], ...array_map(OrgScopes::withDescendants(...), array_values($scopes)))));
    }

    /**
     * Ce qui manque à la page pour convaincre un visiteur et un moteur de recherche.
     *
     * @return array<int, string>
     */
    public static function missing(string $key, ?ShowcasePage $record): array
    {
        $content = self::localized($key, $record, 'fr');

        return array_keys(array_filter([
            'accroche' => $content['tagline'] === '',
            'présentation du projet (100 mots au moins)' => ! self::isApp($key) && str_word_count($content['problem'].' '.$content['action']) < 100,
            'objectifs' => $content['goals'] === [],
            'services' => $content['services'] === [],
            'étapes pour participer' => $content['steps'] === [],
            'chiffres' => $content['figures'] === [],
            'questions fréquentes' => $content['faq'] === [],
            'photo d’accueil' => self::coverUrl($key, $record) === null,
            'galerie' => ($record->gallery ?? []) === [],
            'réseaux sociaux' => $content['social'] === [],
            'logo' => self::logoUrl($key) === null,
        ]));
    }

    public static function name(string $key, ?string $locale = null): string
    {
        return self::APPS[$key]['name'] ?? SiteProject::forScope($key)->text('name', $locale);
    }

    public static function record(string $key): ?ShowcasePage
    {
        return ShowcasePage::query()->where('key', $key)->first();
    }

    /** La page d'une application existe toujours, sauf si elle est masquée ; celle d'un projet n'existe qu'une fois publiée. */
    public static function isPublished(string $key): bool
    {
        return self::isApp($key)
            ? self::record($key)?->is_published ?? true
            : ShowcasePage::query()->where('key', $key)->where('is_published', true)->exists() && SiteProject::publicPages()->contains('scope', $key);
    }

    /** Adresse publique ; sans langue, la page s'affiche dans celle du navigateur. */
    public static function url(string $key, ?string $locale = null): string
    {
        if (self::isApp($key)) {
            $name = self::APPS[$key]['section'].'.showcase';

            return $locale === null ? route($name) : route($name.'.locale', ['locale' => $locale]);
        }

        return Domains::projectHost($key) !== null
            ? Domains::projectUrl($key, '/'.$locale)
            : route('site.projects.show', ['locale' => $locale ?? app()->getLocale(), 'slug' => $key]);
    }

    public static function color(string $key, ?ShowcasePage $record = null): string
    {
        return $record?->color ?: (self::APPS[$key]['color'] ?? self::DEFAULT_COLOR);
    }

    public static function logoUrl(string $key): ?string
    {
        return self::isApp($key)
            ? asset('app-icons/'.self::APPS[$key]['icon'].'/icon.svg').'?v='.config('mobile.icons_version')
            : SiteProject::forScope($key)->logoUrl();
    }

    public static function coverUrl(string $key, ?ShowcasePage $record): ?string
    {
        if ($record?->cover_path) {
            return Storage::disk('public')->url($record->cover_path);
        }

        return self::isApp($key) ? null : SiteProject::forScope($key)->coverUrl();
    }

    /** Fichier de la photo d'accueil, pour l'image de partage. */
    public static function coverFile(string $key, ?ShowcasePage $record): ?string
    {
        $path = $record?->cover_path ?: (self::isApp($key) ? null : SiteProject::forScope($key)->cover_path);

        return $path ? Storage::disk('public')->path($path) : null;
    }

    /** Fichier du logo, pour l'image de partage. */
    public static function logoFile(string $key): ?string
    {
        if (self::isApp($key)) {
            return public_path('app-icons/'.self::APPS[$key]['icon'].'/icon-512.png');
        }

        $path = OrgScopes::logos()[$key] ?? null;

        return $path ? Storage::disk('public')->path($path) : null;
    }

    /**
     * Contenu dans toutes les langues : celui enregistré, sinon les textes de départ.
     *
     * @return array<string, mixed>
     */
    public static function content(string $key, ?ShowcasePage $record = null): array
    {
        return ($record->content ?? []) + ($record ? self::blank() : self::defaults($key) + self::blank());
    }

    /**
     * Contenu dans une langue ; un texte non traduit s'affiche en français.
     *
     * @return array<string, mixed>
     */
    public static function localized(string $key, ?ShowcasePage $record, string $locale): array
    {
        $content = self::content($key, $record);
        $text = fn (mixed $values): string => trim((string) ($values[$locale] ?? '')) ?: trim((string) ($values['fr'] ?? ''));
        $out = collect(self::TEXTS + self::SEO)->map(fn (array $definition, string $field): string => $text($content[$field]))->all();

        foreach (self::LISTS as $list => $definition) {
            $out[$list] = collect($content[$list])
                ->map(fn (array $row): array => array_map($text, array_replace(array_fill_keys(array_keys($definition['texts']), []), array_intersect_key($row, $definition['texts'])))
                    + array_intersect_key($row, $definition['plain']))
                ->filter(fn (array $row): bool => $row[$definition['required']] !== '')
                ->values()->all();
        }

        if ($out['figures'] === []) {
            $out['figures'] = self::liveFigures($key);
        }

        $pages = self::isApp($key) ? [] : EntityPages::urls(null, $key);
        $out['contact'] = [
            'email' => (string) ($content['contact']['email'] ?? ''),
            'phone' => (string) ($content['contact']['phone'] ?? ''),
        ];
        // Chaque projet a ses propres pages ; à défaut, celles déposées pour lui dans le coffre marketing.
        $out['social'] = array_filter(collect(self::NETWORKS)->map(fn (array $network, string $name): string => ($content['contact'][$name] ?? '') ?: ($pages[$name] ?? ''))->all());

        return $out;
    }

    /**
     * Questions de la page : « Qu'est-ce que… ? » et « Qui pilote… ? » d'abord, avec une réponse directe, puis celles saisies.
     *
     * @param  array<string, mixed>  $content
     * @return array<int, array{question: string, answer: string}>
     */
    public static function questions(string $name, array $content): array
    {
        $what = $content['action'] ?: $content['tagline'];

        return array_values(array_filter([
            $what === '' ? null : ['question' => __('showcase.faq.what', ['name' => $name]), 'answer' => $what],
            ['question' => __('showcase.faq.who', ['name' => $name]), 'answer' => __('showcase.faq.who_answer', ['name' => $name])],
            ...$content['faq'],
        ]));
    }

    /** Titre de la page dans les résultats de recherche. @param array<string, mixed> $content */
    public static function seoTitle(string $name, array $content): string
    {
        return $content['seo_title'] ?: $name.' · '.__('site.name');
    }

    /** @param array<string, mixed> $content */
    public static function seoDescription(string $name, array $content): string
    {
        $text = $content['seo_description'] ?: Str::squish($content['tagline'].' '.$content['action']);

        return Str::limit($text !== '' ? $text : __('showcase.faq.who_answer', ['name' => $name]), 160, '…', preserveWords: true);
    }

    /**
     * Chiffres calculés sur les données réelles, tant qu'aucun n'est saisi.
     *
     * @return array<int, array{value: string, label: string, source: string}>
     */
    private static function liveFigures(string $key): array
    {
        $counts = match ($key) {
            'tlink' => PublicStats::all(),
            'academy' => [
                'courses' => AcademyCourse::query()->where('status', 'published')->count(),
                'lessons' => (int) AcademyCourse::query()->where('status', 'published')->withCount('lessons')->get()->sum('lessons_count'),
            ],
            'store' => StoreSettings::enabled() ? ['products' => StoreProduct::query()->where('is_active', true)->count()] : [],
            default => [],
        };

        return collect($counts)->filter()
            ->map(fn (int $count, string $name): array => ['value' => Seo::number($count), 'label' => __('showcase.figures.'.$name), 'source' => __('showcase.figures.live')])
            ->values()->all();
    }

    /** @return array<string, mixed> */
    private static function blank(): array
    {
        return array_fill_keys(array_keys(self::TEXTS + self::SEO + self::LISTS), []) + ['contact' => []];
    }

    /**
     * Textes de départ, même structure que le contenu enregistré.
     *
     * @return array<string, mixed>
     */
    private static function defaults(string $key): array
    {
        if (! self::isApp($key)) {
            return self::projectDefaults($key);
        }

        $defaults = self::translations("showcase.pages.{$key}");

        if ($key === 'store') {
            $defaults['contact'] = ['email' => StoreSettings::get('contact_email'), 'phone' => StoreSettings::get('contact_phone')];
        }

        return $defaults;
    }

    /** @return array<string, mixed> */
    private static function projectDefaults(string $key): array
    {
        $project = SiteProject::forScope($key);

        return [
            'tagline' => ['fr' => $project->text('summary', 'fr')] + (array) $project->summary,
            'action' => (array) $project->body,
            'figures' => array_slice((array) $project->stats, 0, self::LISTS['figures']['max']),
            'steps' => OrgScopes::openForMembership($key) ? self::translations('showcase.join_steps', true) : [],
        ];
    }

    /**
     * Réunit les fichiers de langue : chaque texte devient {fr, ar, en}.
     *
     * @return array<int|string, mixed>
     */
    private static function translations(string $path, bool $isList = false): array
    {
        $locales = array_keys(config('site.locales'));
        $byLocale = array_combine($locales, array_map(fn (string $locale): array => (array) trans($path, [], $locale), $locales));
        $rows = fn (callable $pick): array => collect($pick('fr'))
            ->map(fn (array $row, int $index): array => collect($row)->map(
                fn (string $value, string $field): array => collect($locales)->mapWithKeys(fn (string $locale): array => [$locale => $pick($locale)[$index][$field] ?? ''])->all()
            )->all())->all();

        if ($isList) {
            return $rows(fn (string $locale): array => $byLocale[$locale]);
        }

        $out = [];

        foreach ($byLocale['fr'] as $field => $value) {
            $out[$field] = is_array($value)
                ? $rows(fn (string $locale): array => $byLocale[$locale][$field] ?? [])
                : array_map(fn (array $texts): string => $texts[$field] ?? '', $byLocale);
        }

        return $out;
    }

    /** Contraste d'une couleur avec le blanc (les boutons portent un texte blanc : 4,5 au minimum). */
    public static function contrastWithWhite(string $hex): float
    {
        $channels = array_map(function (string $part): float {
            $value = hexdec($part) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 1.05 / (0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2] + 0.05);
    }
}
