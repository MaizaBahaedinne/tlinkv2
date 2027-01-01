<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\FoundationEvent;
use App\Models\SiteNews;
use App\Models\SiteProject;
use App\Support\Domains;
use App\Support\IndexNow;
use App\Support\LaunchGate;
use App\Support\PublicStats;
use App\Support\Seo;
use App\Support\ShowcaseImage;
use App\Support\Showcases;
use App\Support\SiteSettings;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Fichiers lus par les moteurs de recherche et les assistants IA : robots.txt, sitemap.xml et llms.txt.
 */
class SeoController extends Controller
{
    /** Pages fixes de la vitrine. */
    private const PAGES = ['site.home', 'site.about', 'site.projects', 'site.news', 'site.events', 'site.clubs', 'site.contact'];

    /** Un robots.txt par hôte : les outils internes ne sont pas explorés. */
    public function robots(Request $request): Response
    {
        $section = Domains::sectionOf($request);
        // Le plan du site de la Fondation contient aussi les vitrines, chacune à son adresse : leur robots.txt l'autorise.
        $sitemap = 'Sitemap: '.Domains::url('site', '/sitemap.xml');

        // Hôte qui n'est déclaré nulle part (sous-domaine oublié, adresse du serveur…) : il répète d'autres pages, rien à explorer.
        $unknown = Domains::host('app') !== null && Domains::enabled()
            && Domains::keyForHost($request->getHost()) === null && ! Domains::isProjectHost($request->getHost());

        $lines = match (true) {
            $unknown, $section === 'webmail' => ['User-agent: *', 'Disallow: /'],
            // Messenger : seule sa page de présentation est publique.
            $section === 'messenger' => ['User-agent: *', 'Allow: /$', 'Allow: /presentation/', 'Allow: /build/', 'Allow: /app-icons/', 'Allow: /vitrine/', 'Allow: /llms.txt', 'Allow: /indexnow.txt', 'Disallow: /', '', $sitemap],
            $section !== null => ['User-agent: *', 'Disallow: /admin', 'Disallow: /api/', '', $sitemap],
            default => [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /api/',
                'Disallow: /*/newsletter/desinscription/',
                '',
                $sitemap,
            ],
        };

        return $this->text($lines);
    }

    /** Preuve que la clé IndexNow vient bien de ce site. */
    public function indexNowKey(): Response
    {
        return $this->text([IndexNow::key() ?? abort(404)]);
    }

    public function sitemap(): Response
    {
        $locales = array_keys(config('site.locales'));
        $xml = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
        ];

        $news = SiteNews::query()->visible()->get();
        $events = $this->publicEvents()->orderByDesc('starts_at')->get(['id', 'cover_image_path', 'updated_at']);
        $updates = ['site.news' => $news->max('updated_at'), 'site.events' => $events->max('updated_at')];
        $updates['site.home'] = collect($updates)->filter()->max();

        foreach (self::PAGES as $name) {
            $this->addUrls($xml, $name, [], $locales, $updates[$name] ?? null);
        }

        foreach (SiteProject::publicPages() as $project) {
            // Ajoutée plus bas, à l'adresse de sa vitrine.
            if (Showcases::appOf($project->scope) === null && Showcases::isPublished($project->scope)) {
                continue;
            }

            $this->addUrls($xml, 'site.projects.show', ['slug' => $project->scope], $locales, $project->updated_at, $project->coverUrl());
        }

        foreach ($this->openShowcases() as $key) {
            $record = Showcases::record($key);
            $this->addEntries($xml, collect($locales)->mapWithKeys(fn (string $locale): array => [$locale => Showcases::url($key, $locale)]), $record?->updated_at, ShowcaseImage::url($key, $record));
        }

        foreach ($news as $item) {
            $this->addUrls($xml, 'site.news.show', ['news' => $item->id], $item->availableLocales(), $item->updated_at, $item->coverUrl());
        }

        // Le texte d'un événement n'existe qu'en une langue : une seule adresse de référence.
        foreach ($events as $event) {
            $this->addUrls($xml, 'site.events.show', ['event' => $event->id], [config('site.default_locale')], $event->updated_at, $event->coverUrl());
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
            '## Faits clés',
            '',
            ...$this->facts($site),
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
            'Services en ligne' => collect($this->openShowcases())->filter(Showcases::isApp(...))->map(fn (string $key): string => $line(Showcases::name($key), Showcases::url($key, 'fr'), Showcases::localized($key, Showcases::record($key), 'fr')['tagline'])),
            'Projets' => SiteProject::publicPages()
                ->reject(fn (SiteProject $project): bool => Showcases::appOf($project->scope) !== null)
                ->map(fn (SiteProject $project): string => $line($project->text('name'), Showcases::projectUrl($project->scope, 'fr'), $project->text('summary') ?: __('site.seo.project', ['name' => $project->text('name')]))),
            'Actualités récentes' => SiteNews::query()->visible()->limit(10)->get()->map(fn (SiteNews $news): string => $line($news->text('title'), $news->publicUrl('fr'), $news->published_at->format('d/m/Y').'. '.$news->summary())),
            'Événements à venir' => $this->publicEvents()->where('status', 'published')->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(10)->get()
                ->map(fn (FoundationEvent $event): string => $line($event->title, $page('site.events.show', ['event' => $event->id]), $event->starts_at->format('d/m/Y').'. '.$event->location)),
        ];

        foreach ($sections as $title => $items) {
            if ($items->isNotEmpty()) {
                array_push($lines, '', '## '.$title, '', ...$items->values()->all());
            }
        }

        array_push($lines, '', '## Questions fréquentes');

        foreach (Seo::faq(PublicStats::all()) as $item) {
            array_push($lines, '', '### '.$item['question'], '', $item['answer']);
        }

        array_push($lines, '', '## Autres langues', '', '- [English]('.route('site.home', ['locale' => 'en']).')', '- [العربية]('.route('site.home', ['locale' => 'ar']).')');

        return $this->text($lines);
    }

    /** @return array<int, string> */
    private function facts(SiteSettings $site): array
    {
        $stats = array_map(Seo::number(...), PublicStats::all());
        $facts = [
            'Nom officiel' => __('site.name').' (Tunivisions Foundation)',
            'Type' => 'organisation de jeunesse à but non lucratif',
            'Pays' => 'Tunisie',
            'Année de création' => Seo::FOUNDED,
            'Clubs actifs' => "{$stats['clubs']}, dans {$stats['governorates']} gouvernorats",
            'Membres' => $stats['members'],
            'Site officiel' => Domains::url('site'),
            'E-mail' => $site->get('contact_email'),
            'Téléphone' => $site->get('contact_phone'),
            'Adresse' => $site->get('contact_address'),
            'Pages officielles' => implode(', ', Seo::profiles($site)),
        ];

        return collect($facts)->filter()->map(fn (string $value, string $label): string => "- {$label} : {$value}")->values()->all();
    }

    /** Résumé factuel d'une application ou d'un projet, à son adresse, pour les assistants IA. */
    public function showcaseLlms(Request $request): Response
    {
        $key = (string) $request->route('showcase');
        abort_unless(in_array($key, $this->openShowcases(), true), 404);

        app()->setLocale('fr');
        $name = Showcases::name($key, 'fr');
        $content = Showcases::localized($key, Showcases::record($key), 'fr');
        $item = fn (string $title, string $text, string $note = ''): string => '- '.Str::squish($title).(Str::squish($text) !== '' ? ' : '.Str::squish($text) : '').($note !== '' ? ' ('.Str::squish($note).')' : '');
        $contact = array_filter(['E-mail' => $content['contact']['email'], 'Téléphone' => $content['contact']['phone']] + collect($content['social'])->mapWithKeys(fn (string $url, string $network): array => [Showcases::NETWORKS[$network][0] => $url])->all());

        $sections = [
            'Pourquoi' => array_filter([Str::squish($content['problem'])]),
            'Objectifs' => array_map(fn (array $row): string => $item($row['title'], $row['text']), $content['goals']),
            'Services' => array_map(fn (array $row): string => $item($row['title'], $row['text'], $row['audience']), $content['services']),
            'Chiffres' => array_map(fn (array $row): string => $item($row['label'], $row['value'], $row['source'] ?? ''), $content['figures']),
            'Comment participer' => array_map(fn (array $row, int $index): string => ($index + 1).'. '.Str::squish($row['title'].($row['text'] !== '' ? ' : '.$row['text'] : '')), $content['steps'], array_keys($content['steps'])),
            'Questions fréquentes' => collect(Showcases::questions($name, $content))->flatMap(fn (array $row): array => ['### '.Str::squish($row['question']), '', Str::squish($row['answer']), ''])->slice(0, -1)->all(),
            'Contact' => array_map($item, array_keys($contact), $contact),
            'Pages' => collect(config('site.locales'))->map(fn (array $meta, string $locale): string => '- ['.$meta['name'].']('.Showcases::url($key, $locale).')')->push('- [Fondation Tunivisions]('.route('site.home', ['locale' => 'fr']).')')->values()->all(),
        ];
        $lines = ['# '.$name, '', '> '.Showcases::seoDescription($name, $content), '', __('showcase.faq.who_answer', ['name' => $name])];

        foreach ($sections as $title => $items) {
            if ($items !== []) {
                array_push($lines, '', '## '.$title, '', ...array_values($items));
            }
        }

        return $this->text($lines);
    }

    /**
     * Une entrée par langue, chacune déclarant toutes ses versions.
     *
     * @param  array<int, string>  $xml
     * @param  array<string, mixed>  $parameters
     * @param  array<int, string>  $locales
     */
    private function addUrls(array &$xml, string $name, array $parameters, array $locales, ?CarbonInterface $updatedAt = null, ?string $image = null): void
    {
        $this->addEntries($xml, collect($locales)->mapWithKeys(fn (string $locale): array => [$locale => route($name, ['locale' => $locale] + $parameters)]), $updatedAt, $image);
    }

    /**
     * @param  array<int, string>  $xml
     * @param  Collection<string, string>  $urls  langue => adresse
     */
    private function addEntries(array &$xml, Collection $urls, ?CarbonInterface $updatedAt, ?string $image = null): void
    {
        $urls = $urls->map(fn (string $url): string => e($url));
        $alternates = $urls->map(fn (string $url, string $locale): string => '<xhtml:link rel="alternate" hreflang="'.$locale.'" href="'.$url.'"/>')->implode('');
        $alternates .= '<xhtml:link rel="alternate" hreflang="x-default" href="'.$urls->get(config('site.default_locale'), $urls->first()).'"/>';
        $lastModified = $updatedAt ? '<lastmod>'.$updatedAt->toAtomString().'</lastmod>' : '';
        $picture = $image ? '<image:image><image:loc>'.e(url($image)).'</image:loc></image:image>' : '';

        foreach ($urls as $url) {
            $xml[] = '<url><loc>'.$url.'</loc>'.$lastModified.$alternates.$picture.'</url>';
        }
    }

    /** Vitrines que tout le monde peut lire : T.Link et Messenger attendent l'ouverture de T.Link. @return array<int, string> */
    private function openShowcases(): array
    {
        $settings = LaunchGate::settings();
        $closed = $settings['include_app'] && LaunchGate::isClosed($settings) ? ['tlink', 'messenger'] : [];

        return array_values(array_filter(array_diff(array_keys(Showcases::all()), $closed), Showcases::isPublished(...)));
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
