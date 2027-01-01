<?php

namespace Tests\Feature;

use App\Models\FoundationEvent;
use App\Models\Setting;
use App\Models\SiteNews;
use App\Models\SiteProject;
use App\Models\User;
use App\Support\OrgScopes;
use App\Support\Showcases;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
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
        $this->assertContains(route('site.events.show', ['locale' => 'fr', 'event' => $event->id]), $urls);
        $this->assertNotContains(route('site.events.show', ['locale' => 'en', 'event' => $event->id]), $urls);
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

    public function test_an_event_page_has_a_single_reference_address_and_a_readable_description(): void
    {
        $event = FoundationEvent::query()->create(['title' => 'Forum', 'description' => 'L\'Académie des jeunes', 'starts_at' => now()->addDays(3), 'status' => 'published']);

        $this->get('/en/evenements/'.$event->id)->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('site.events.show', ['locale' => 'fr', 'event' => $event->id]).'">', false)
            ->assertSee('<meta name="description" content="L&#039;Académie des jeunes">', false);
    }

    public function test_an_application_known_as_a_project_keeps_a_page_that_leads_to_it(): void
    {
        Setting::query()->updateOrCreate(['group' => 'org', 'key' => 'scopes_catalog'], ['value' => json_encode(['academy' => 'Academy', 'tunivisions-store' => 'Tunivisions Store', 'tuni-run' => 'Tuni-Run'] + OrgScopes::DEFAULT)]);
        OrgScopes::flushCache();

        $this->get('/fr/projets/tunivisions-store')->assertOk()->assertSee(Showcases::url('store', 'fr'), false)->assertSee('Découvrir la boutique');
        $this->get('/fr/projets/tuni-run')->assertOk()->assertSee('<meta name="description" content="Tuni-Run, un projet de la Fondation Tunivisions', false);

        $sitemap = $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString(Showcases::url('store', 'fr').'</loc>', $sitemap);
        $this->assertStringContainsString('fr/projets/tunivisions-store</loc>', $sitemap);
        $this->assertSame(1, substr_count($this->get('/llms.txt')->assertSee('## Questions fréquentes')->getContent(), '[Tunivisions Stores]'));
    }

    public function test_a_project_text_in_another_language_gives_way_to_the_translated_presentation(): void
    {
        Setting::query()->updateOrCreate(['group' => 'org', 'key' => 'scopes_catalog'], ['value' => json_encode(['academy' => 'Academy'] + OrgScopes::DEFAULT)]);
        OrgScopes::flushCache();
        SiteProject::blank('academy')->fill(['name' => ['fr' => 'Tunivisions Academy'], 'body' => ['fr' => 'The Academy is for the members of the clubs and their leaders.']])->save();

        $this->get('/fr/projets/academy')->assertOk()->assertSee('Découvrir les formations')->assertSee('Pour qui ?')->assertDontSee('The Academy is for');
        $this->get('/ar/projets/academy')->assertOk()->assertSee('لمن هذا المشروع؟')->assertDontSee('The Academy is for');
        $this->get('/en/projets/academy')->assertOk()->assertSee('The Academy is for');
    }

    public function test_the_member_area_stays_out_of_search_engines_but_sign_in_pages_describe_themselves(): void
    {
        $this->get('/connexion')->assertOk()->assertSee('<meta name="description"', false)->assertDontSee('content="noindex"', false);
        $this->get('/inscription')->assertOk()->assertSee('<meta name="description"', false)->assertDontSee('content="noindex"', false);
        $this->actingAs(User::factory()->create())->get('/agenda')->assertOk()->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_changed_pages_are_announced_only_when_a_key_is_configured(): void
    {
        Http::fake();
        $this->news();

        $this->get('/indexnow.txt')->assertNotFound();
        $this->artisan('seo:indexnow')->assertSuccessful();
        Http::assertNothingSent();

        config(['services.indexnow.key' => 'cle-de-test-123']);
        $old = $this->news();
        $old->timestamps = false;
        $old->forceFill(['updated_at' => now()->subDays(5)])->save();

        $this->assertSame("cle-de-test-123\n", $this->get('/indexnow.txt')->assertOk()->getContent());
        $this->artisan('seo:indexnow')->assertSuccessful();
        Http::assertSent(fn (Request $request): bool => $request['key'] === 'cle-de-test-123'
            && in_array(SiteNews::query()->oldest('id')->first()->publicUrl('fr'), $request['urlList'], true)
            && ! in_array($old->publicUrl('fr'), $request['urlList'], true));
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
