<?php

namespace App\Support;

use App\Models\FoundationEvent;
use App\Models\SiteNews;
use App\Models\SiteProject;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Référencement du site vitrine : adresses canoniques, versions linguistiques et données structurées (schema.org).
 */
class Seo
{
    /** Codes de langue attendus par Open Graph. */
    public const OG_LOCALES = ['fr' => 'fr_FR', 'ar' => 'ar_AR', 'en' => 'en_US'];

    /** Filtres de liste : une liste filtrée n'est qu'une vue de la liste complète, qui reste l'adresse de référence. */
    private const FILTERS = ['scope', 'gov', 'q'];

    /**
     * Adresse de la page courante dans une langue, sans filtre ni paramètre de suivi (utm, fbclid…) ; seule la pagination est conservée.
     */
    public static function localizedUrl(Request $request, string $locale): string
    {
        $route = $request->route();
        $page = (int) $request->query('page', '1');
        $filtered = collect(self::FILTERS)->contains(fn (string $filter): bool => $request->filled($filter));
        $query = $page > 1 && ! $filtered ? ['page' => $page] : [];

        return route($route->getName(), ['locale' => $locale] + $route->parameters() + $query);
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes  données propres à la page
     */
    public static function jsonLd(SiteSettings $site, array $nodes = []): string
    {
        return (string) json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [self::organization($site), self::website(), ...$nodes],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    }

    /**
     * @return array<string, mixed>
     */
    private static function organization(SiteSettings $site): array
    {
        $email = $site->get('contact_email');
        $phone = $site->get('contact_phone');
        $address = $site->get('contact_address');

        return array_filter([
            '@type' => 'NGO',
            '@id' => self::organizationId(),
            'name' => __('site.name'),
            'alternateName' => ['Tunivisions', 'Tunivisions Foundation', 'Fondation Tunivisions'],
            'url' => Domains::url('site'),
            'logo' => ['@type' => 'ImageObject', 'url' => asset('logoFondation.png'), 'width' => 1600, 'height' => 441],
            'description' => Str::limit(Str::squish(strip_tags($site->get('about_body'))), 500),
            'areaServed' => ['@type' => 'Country', 'name' => 'Tunisia'],
            'email' => $email,
            'telephone' => $phone,
            'address' => $address !== '' ? ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressCountry' => 'TN'] : null,
            'sameAs' => array_values(array_filter(array_map($site->link(...), ['facebook_url', 'instagram_url', 'linkedin_url', 'youtube_url']))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => Domains::url('site').'#website',
            'url' => Domains::url('site'),
            'name' => __('site.name'),
            'inLanguage' => array_keys(config('site.locales')),
            'publisher' => ['@id' => self::organizationId()],
        ];
    }

    private static function organizationId(): string
    {
        return Domains::url('site').'#organization';
    }

    /**
     * Fil d'Ariane, précédé de l'accueil.
     *
     * @param  array<string, string>  $items  libellé => adresse
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $items): array
    {
        $position = 0;

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect([__('site.nav.home') => route('site.home')] + $items)
                ->map(function (string $url, string $name) use (&$position): array {
                    return ['@type' => 'ListItem', 'position' => ++$position, 'name' => $name, 'item' => $url];
                })
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(SiteNews $news): array
    {
        return array_filter([
            '@type' => 'NewsArticle',
            'headline' => Str::limit($news->text('title'), 110, '…'),
            'description' => Str::limit($news->summary(), 160),
            'image' => self::absolute($news->coverUrl()),
            'datePublished' => $news->published_at?->toIso8601String(),
            'dateModified' => ($news->updated_at?->gt($news->published_at) ? $news->updated_at : $news->published_at)?->toIso8601String(),
            'mainEntityOfPage' => $news->publicUrl(app()->getLocale()),
            'author' => ['@id' => self::organizationId()],
            'publisher' => ['@id' => self::organizationId()],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function event(FoundationEvent $event): array
    {
        $url = route('site.events.show', ['event' => $event->id]);
        $governorate = $event->governorate?->name;

        return array_filter([
            '@type' => 'Event',
            'name' => $event->title,
            'description' => Str::limit(Str::squish(strip_tags((string) $event->description)), 500),
            'image' => self::absolute($event->coverUrl()),
            'url' => $url,
            'startDate' => $event->starts_at->toIso8601String(),
            'endDate' => $event->ends_at?->toIso8601String(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'location' => $event->location || $governorate ? [
                '@type' => 'Place',
                'name' => $event->location ?: $governorate,
                'address' => array_filter(['@type' => 'PostalAddress', 'addressRegion' => $governorate, 'addressCountry' => 'TN']),
            ] : null,
            'organizer' => ['@id' => self::organizationId()],
            'offers' => $event->price !== null ? ['@type' => 'Offer', 'price' => (string) $event->price, 'priceCurrency' => 'TND', 'url' => $url] : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function project(SiteProject $project): array
    {
        return array_filter([
            '@type' => 'Project',
            'name' => $project->text('name'),
            'description' => Str::limit(Str::squish(strip_tags($project->text('summary') ?: $project->text('body'))), 500),
            'image' => self::absolute($project->coverUrl()),
            'logo' => self::absolute($project->logoUrl()),
            'url' => route('site.projects.show', ['slug' => $project->scope]),
            'foundingDate' => $project->started_year ? (string) $project->started_year : null,
            'sameAs' => $project->safeUrl(),
            'parentOrganization' => ['@id' => self::organizationId()],
        ]);
    }

    /**
     * Page vitrine d'une application ou d'un projet, rattachée à la Fondation.
     *
     * @return array<string, mixed>
     */
    public static function showcase(string $name, string $description, string $url, ?string $logo, bool $isApp): array
    {
        return array_filter([
            '@type' => $isApp ? 'Service' : 'Project',
            'name' => $name,
            'description' => $description,
            'url' => $url,
            $isApp ? 'image' : 'logo' => self::absolute($logo),
            $isApp ? 'provider' : 'parentOrganization' => ['@id' => self::organizationId()],
        ]);
    }

    /**
     * @param  array<int, array{question: string, answer: string}>  $items
     * @return array<string, mixed>
     */
    public static function faqPage(array $items): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
            ], $items),
        ];
    }

    /**
     * Questions fréquentes de l'accueil ; les chiffres viennent de la base.
     *
     * @param  array<string, int>  $stats
     * @return array<int, array{question: string, answer: string}>
     */
    public static function faq(array $stats): array
    {
        $numbers = array_map(self::number(...), $stats);

        return collect((array) trans('site.faq.items', $numbers))
            // Sans club actif, la question « combien de clubs ? » n'a pas de réponse utile.
            ->when($stats['clubs'] === 0, fn ($items) => $items->except('clubs'))
            ->values()
            ->all();
    }

    /** Nombre lisible ; l'espace insécable évite la coupure et garde l'ordre des chiffres dans un texte arabe. */
    public static function number(int $value): string
    {
        return number_format($value, 0, ',', "\u{00A0}");
    }

    private static function absolute(?string $url): ?string
    {
        return $url !== null ? url($url) : null;
    }
}
