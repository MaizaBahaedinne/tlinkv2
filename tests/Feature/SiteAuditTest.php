<?php

namespace Tests\Feature;

use App\Models\FoundationEvent;
use App\Support\OrgScopes;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_scope_without_translation_shows_its_label(): void
    {
        $this->assertSame('tuni-run-inconnu', OrgScopes::publicName('tuni-run-inconnu'));

        foreach (['fr', 'ar', 'en'] as $locale) {
            foreach (['actualites', 'evenements', 'clubs'] as $page) {
                $this->get("/{$locale}/{$page}")->assertOk()->assertDontSee('site.scopes.');
            }
        }
    }

    public function test_numbers_keep_their_order_in_arabic_and_are_complete_without_javascript(): void
    {
        $this->assertSame("8\u{00A0}290", Seo::number(8290));
        $this->blade('<x-site.number :value="8290" />')->assertSee("<bdi dir=\"ltr\" data-count=\"8290\">8\u{00A0}290</bdi>", false);
    }

    public function test_members_area_opens_the_login_page(): void
    {
        $html = $this->get('/fr')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('login'), '#').'"[^>]*>Se connecter<#', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('register'), '#').'"[^>]*>Créer un compte<#', $html);
    }

    public function test_a_past_event_is_listed_as_past_with_its_year_and_without_price(): void
    {
        $event = FoundationEvent::query()->create(['title' => 'GEN-T', 'starts_at' => now()->subDays(7), 'price' => 300, 'status' => 'published']);

        $this->get('/fr/evenements')->assertSeeInOrder(['Événements passés', 'GEN-T'])->assertSee($event->starts_at->format('Y'))->assertDontSee('300 TND');
        $this->assertFalse((new FoundationEvent(['starts_at' => now()->subHour(), 'ends_at' => now()->addDay(), 'status' => 'published']))->isOver());
    }
}
