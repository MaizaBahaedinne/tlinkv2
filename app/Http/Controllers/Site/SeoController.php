<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\FoundationEvent;
use App\Models\SiteNews;
use App\Models\SiteProject;
use App\Support\Domains;
use App\Support\Showcases;
use App\Support\SiteSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Fichiers lus par les moteurs de recherche et les assistants IA : robots.txt, sitemap.xml et llms.txt.
 */
class SeoController extends Controller
{
    /** Pages fixes de la vitrine. */
    private const PAGES = ['site.home', 'site.about', 'site.projects', 'site.news', 'site.events', 'site.clubs', 'site.contact'];

    /** Un robots.txt par hôte : seule la vitrine publie un plan de site, les outils internes ne sont pas explorés. */
    public function robots(Request $request): Response
    {
        $section = Domains::sectionOf($request);

        $lines = match (true) {
            $section === 'webmail' => ['User-agent: *', 'Disallow: /'],
            // Messenger : seule sa page de présentation est publique.
            $section === 'messenger' => ['User-agent: *', 'Allow: /$', 'Allow: /presentation/', 'Allow: /build/', 'Allow: /app-icons/', 'Disallow: /'],
            $section !== null => ['User-agent: *', 'Disallow: /admin', 'Disallow: /api/'],
            default => [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /api/',
                'Disallow: /*/newsletter/desinscription/',
                '',
                'Sitemap: '.Domains::url('site', '/sitemap.xml'),
            ],
        };

        return $this->text($lines);
    }

    public function sitemap(): Response
    {
        $locales = array_keys(config('site.locales'));
        $xml = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
        ];

        foreach (self::PAGES as $name) {
            $this->addUrls($xml, $name, [], $locales);
        }

        foreach (SiteProject::publicPages() as $project) {
            // Une page à sa propre adresse n'est plus sur ce site.
            if (Domains::projectHost($project->scope) !== null && Showcases::isPublished($project->scope)) {
                continue;
            }

            $this->addUrls($xml, 'site.projects.show', ['slug' => $project->scope], $locales, $project->updated_at);
        }

        foreach (SiteNews::query()->visible()->get() as $news) {
            $this->addUrls($xml, 'site.news.show', ['news' => $news->id], $news->availableLocales(), $news->updated_at);
        }

        foreach ($this->publicEvents()->orderByDesc('starts_at')->get(['id', 'updated_at']) as $event) {
            $this->addUrls($xml, 'site.events.show', ['event' => $event->id], $locales, $event->updated_at);
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml)."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Résumé factuel de la Fondation pour les assistants IA (format llmstxt.org). */
    public function llms(): Response
    {
        app()->setLocale('fr');
        $site = new SiteSettings;
        $page = fn (string $name, array $parameters = []): string => route($name, ['locale' => 'fr'] + $parameters);
        $line = fn (string $title, string $url, string $text): string => '- ['.Str::squish($title).']('.$url.')'.(($text = Str::squish(strip_tags($text))) !== '' ? ' : '.Str::limit($text, 200) : '');

        $lines = [
            '# '.__('site.name'),
            '',
            '> '.Str::squish($site->get('about_body')),
            '',
            '## Pages principales',
            '',
            $line(__('site.about.title'), $page('site.about'), __('site.seo.about')),
            $line(__('site.clubs.title'), $page('site.clubs'), __('site.seo.clubs')),
            $line(__('site.projects.title'), $page('site.projects'), __('site.projects.intro')),
            $line(__('site.news.title'), $page('site.news'), __('site.seo.news')),
            $line(__('site.events.title'), $page('site.events'), __('site.seo.events')),
            $line(__('site.contact.title'), $page('site.contact'), __('site.seo.contact')),
        ];

        $sections = [
            'Projets' => SiteProject::publicPages()->map(fn (SiteProject $project): string => $line($project->text('name'), $page('site.projects.show', ['slug' => $project->scope]), $project->text('summary'))),
            'Actualités récentes' => SiteNews::query()->visible()->limit(10)->get()->map(fn (SiteNews $news): string => $line($news->text('title'), $news->publicUrl('fr'), $news->published_at->format('d/m/Y').'. '.$news->summary())),
            'Événements à venir' => $this->publicEvents()->where('status', 'published')->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(10)->get()
                ->map(fn (FoundationEvent $event): string => $line($event->title, $page('site.events.show', ['event' => $event->id]), $event->starts_at->format('d/m/Y').'. '.$event->location)),
        ];

        foreach ($sections as $title => $items) {
            if ($items->isNotEmpty()) {
                array_push($lines, '', '## '.$title, '', ...$items->values()->all());
            }
        }

        array_push($lines, '', '## Autres langues', '', '- [English]('.route('site.home', ['locale' => 'en']).')', '- [العربية]('.route('site.home', ['locale' => 'ar']).')');

        return $this->text($lines);
    }

    /**
     * Une entrée par langue, chacune déclarant toutes ses versions.
     *
     * @param  array<int, string>  $xml
     * @param  array<string, mixed>  $parameters
     * @param  array<int, string>  $locales
     */
    private function addUrls(array &$xml, string $name, array $parameters, array $locales, ?CarbonInterface $updatedAt = null): void
    {
        $urls = collect($locales)->mapWithKeys(fn (string $locale): array => [$locale => e(route($name, ['locale' => $locale] + $parameters))]);
        $alternates = $urls->map(fn (string $url, string $locale): string => '<xhtml:link rel="alternate" hreflang="'.$locale.'" href="'.$url.'"/>')->implode('');
        $alternates .= '<xhtml:link rel="alternate" hreflang="x-default" href="'.$urls->get(config('site.default_locale'), $urls->first()).'"/>';
        $lastModified = $updatedAt ? '<lastmod>'.$updatedAt->toAtomString().'</lastmod>' : '';

        foreach ($urls as $url) {
            $xml[] = '<url><loc>'.$url.'</loc>'.$lastModified.$alternates.'</url>';
        }
    }

    private function publicEvents(): Builder
    {
        return FoundationEvent::query()->whereIn('status', ['published', 'completed'])->whereNotNull('starts_at');
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function text(array $lines): Response
    {
        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
