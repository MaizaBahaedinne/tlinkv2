<?php

namespace App\Support;

use App\Models\AcademyCourse;
use App\Models\FoundationEvent;
use App\Models\Membership;
use App\Models\OrgNode;
use App\Models\ShowcasePage;
use App\Models\SiteProject;
use App\Models\StoreProduct;
use App\Support\Store\StoreSettings;
use Illuminate\Support\Facades\Storage;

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

    public const DEFAULT_COLOR = '#d00031';

    /** Textes traduisibles : clé => [libellé, longueur maximale, lignes]. */
    public const TEXTS = [
        'tagline' => ['Accroche (une phrase : à quoi sert le projet)', 200, 2],
        'problem' => ['Le constat : pourquoi ce projet existe', 1500, 4],
        'action' => ['Ce que fait le projet', 3000, 6],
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
            + SiteProject::allPages()->mapWithKeys(fn (SiteProject $project): array => [$project->scope => $project->text('name', 'fr')])->all();
    }

    public static function isApp(string $key): bool
    {
        return isset(self::APPS[$key]);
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
        $out = array_map(fn (string $field): string => $text($content[$field]), array_combine(array_keys(self::TEXTS), array_keys(self::TEXTS)));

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
            'facebook' => ($content['contact']['facebook'] ?? '') ?: ($pages['facebook'] ?? ''),
            'instagram' => ($content['contact']['instagram'] ?? '') ?: ($pages['instagram'] ?? ''),
        ];

        return $out;
    }

    /**
     * Chiffres calculés sur les données réelles, tant qu'aucun n'est saisi.
     *
     * @return array<int, array{value: string, label: string, source: string}>
     */
    private static function liveFigures(string $key): array
    {
        $clubs = fn () => OrgNode::query()->where('kind', 'club')->where('status', 'active');

        $counts = match ($key) {
            'tlink' => [
                'members' => Membership::query()->where('status', 'approved')->distinct()->count('user_id'),
                'clubs' => $clubs()->count(),
                'governorates' => $clubs()->whereNotNull('governorate_id')->distinct()->count('governorate_id'),
                'events' => FoundationEvent::query()->whereIn('status', ['published', 'completed'])->whereNotNull('starts_at')->count(),
            ],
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
        return array_fill_keys(array_keys(self::TEXTS + self::LISTS), []) + ['contact' => []];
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
