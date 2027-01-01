<?php

namespace Tests\Feature;

use App\Models\FoundationEvent;
use App\Models\SiteNews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function news(array $attributes = []): SiteNews
    {
        return SiteNews::query()->create($attributes + [
            'title' => ['fr' => 'Un prix </script> africain'],
            'body' => ['fr' => 'Texte de l’article.'],
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
    }

    /**
     * @return array<string, array<string, mixed>> données structurées de la page, par type
     */
    private function schema(string $url): array
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $match));
        $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);

        return collect($data['@graph'])->keyBy('@type')->all();
    }

    public function test_sitemap_lists_public_content_only_with_its_languages(): void
    {
        $news = $this->news();
        $draft = $this->news(['status' => 'draft']);
        $event = FoundationEvent::query()->create(['title' => 'Forum', 'starts_at' => now()->addDays(3), 'status' => 'published']);
        $hidden = FoundationEvent::query()->create(['title' => 'Interne', 'starts_at' => now()->addDays(3), 'status' => 'draft']);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $urls = collect(iterator_to_array($xml->url, false))->map(fn ($url): string => (string) $url->loc);

        $this->assertContains(route('site.clubs', ['locale' => 'ar']), $urls);
        $this->assertContains($news->publicUrl('fr'), $urls);
        $this->assertNotContains($news->publicUrl('en'), $urls);
        $this->assertNotContains($draft->publicUrl('fr'), $urls);
        $this->assertContains(route('site.events.show', ['locale' => 'en', 'event' => $event->id]), $urls);
        $this->assertNotContains(route('site.events.show', ['locale' => 'fr', 'event' => $hidden->id]), $urls);
    }

    public function test_robots_and_llms_files_describe_the_site(): void
    {
        $this->news();

        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.url('/sitemap.xml'));
        $this->get('/llms.txt')->assertOk()->assertSee('# Fondation Tunivisions')->assertSee('africain');
    }

    public function test_canonical_address_ignores_filters_and_tracking_but_keeps_pagination(): void
    {
        $base = route('site.clubs', ['locale' => 'fr']);

        $this->get('/fr/clubs?q=tunis&utm_source=x')->assertSee('<link rel="canonical" href="'.$base.'">', false);
        $this->get('/fr/clubs?page=2&fbclid=x')->assertSee('<link rel="canonical" href="'.$base.'?page=2">', false)
            ->assertSee('hreflang="x-default" href="'.$base.'?page=2"', false);
    }

    public function test_an_untranslated_article_points_to_its_french_version(): void
    {
        $news = $this->news();

        $this->get('/en/actualites/'.$news->id)->assertOk()
            ->assertSee('<link rel="canonical" href="'.$news->publicUrl('fr').'">', false)
            ->assertDontSee('<link rel="alternate" hreflang="en"', false);
    }

    public function test_pages_expose_valid_structured_data(): void
    {
        $news = $this->news();
        $event = FoundationEvent::query()->create(['title' => 'Forum', 'starts_at' => now()->addDays(3), 'location' => 'Tunis', 'price' => 15, 'status' => 'published']);

        $home = $this->schema('/fr');
        $this->assertSame('Fondation Tunivisions', $home['NGO']['name']);
        $this->assertNotEmpty($home['FAQPage']['mainEntity']);
        $this->get('/fr')->assertSee($home['FAQPage']['mainEntity'][0]['name']);

        $this->assertSame('Un prix </script> africain', $this->schema('/fr/actualites/'.$news->id)['NewsArticle']['headline']);

        $schema = $this->schema('/fr/evenements/'.$event->id);
        $this->assertSame('Tunis', $schema['Event']['location']['name']);
        $this->assertSame('15.00', $schema['Event']['offers']['price']);
        $this->assertCount(3, $schema['BreadcrumbList']['itemListElement']);
    }

    public function test_every_page_has_its_own_description_in_every_language(): void
    {
        foreach (['fr', 'ar', 'en'] as $locale) {
            $descriptions = collect(['', '/a-propos', '/projets', '/actualites', '/evenements', '/clubs', '/contact'])->map(function (string $path) use ($locale): string {
                preg_match('/<meta name="description" content="([^"]+)">/', $this->get('/'.$locale.$path)->assertOk()->getContent(), $match);

                return $match[1];
            });

            $this->assertCount(7, $descriptions->unique());
        }
    }
}
