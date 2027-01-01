<?php

namespace Tests\Feature;

use App\Models\FoundationEvent;
use App\Models\Setting;
use App\Models\ShowcasePage;
use App\Models\SiteNews;
use App\Models\User;
use App\Support\OrgScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GrantsAccess;
use Tests\TestCase;

/** Pages vitrines publiques des applications et des projets (sans sous-domaines ; avec : voir SubdomainsTest). */
class ShowcaseTest extends TestCase
{
    use GrantsAccess;
    use RefreshDatabase;

    public function test_store_showcase_is_public_and_announces_the_opening(): void
    {
        $this->withHeader('Accept-Language', 'fr')->get('/boutique/presentation')
            ->assertOk()
            ->assertSee('Tunivisions Stores')
            ->assertSee('Ouverture prochainement');
    }

    public function test_store_showcase_links_to_the_shop_once_open(): void
    {
        Setting::query()->create(['group' => 'store', 'key' => 'config', 'value' => json_encode(['enabled' => true])]);

        $this->withHeader('Accept-Language', 'fr')->get('/boutique/presentation')
            ->assertOk()
            ->assertDontSee('Ouverture prochainement')
            ->assertSee(route('store.index'), false);
    }

    public function test_academy_showcase_is_public(): void
    {
        $this->get('/academy/presentation')
            ->assertOk()
            ->assertSee('Tunivisions Academy')
            ->assertSee(route('academy.index'), false);
    }

    /** @return array<string, array{string, string}> */
    public static function applications(): array
    {
        return [
            'T.Link' => ['/presentation', 'T.Link'],
            'Messenger' => ['/messagerie/presentation', 'T.Link Messenger'],
            'Store' => ['/boutique/presentation', 'Tunivisions Stores'],
            'Academy' => ['/academy/presentation', 'Tunivisions Academy'],
        ];
    }

    #[DataProvider('applications')]
    public function test_each_application_has_a_page_in_three_languages_signed_by_the_foundation(string $path, string $name): void
    {
        foreach (['fr' => 'Comment faire ?', 'en' => 'How does it work?', 'ar' => 'كيف تشارك؟'] as $locale => $heading) {
            $this->get("{$path}/{$locale}")->assertOk()
                ->assertSee('<html lang="'.$locale.'"', false)
                ->assertSee($name)
                ->assertSee($heading)
                ->assertSee('By Tunivisions Foundation')
                ->assertSee('hreflang="ar" href="'.url($path.'/ar').'"', false)
                ->assertSee('"FAQPage"', false);
        }
    }

    public function test_a_project_page_shows_its_own_events_and_news_and_those_chosen_by_hand(): void
    {
        $this->defineProject();
        $event = fn (string $title, ?string $scope, int $days): FoundationEvent => FoundationEvent::query()->create(['title' => $title, 'scope' => $scope, 'status' => 'published', 'starts_at' => now()->addDays($days)]);
        $news = fn (string $title, ?string $scope): SiteNews => SiteNews::query()->create(['title' => ['fr' => $title], 'body' => ['fr' => 'Texte'], 'scope' => $scope, 'status' => 'published', 'published_at' => now()->subDay()]);

        $event('Visite à venir', 'we-are-carthage', 5);
        $event('Visite passée', 'we-are-carthage', -5);
        $event('Autre événement', 'university', 5);
        $chosen = $event('Événement choisi', 'university', 6);
        $news('Article du projet', 'we-are-carthage');
        $news('Article ailleurs', 'university');

        ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => [], 'event_ids' => [$chosen->id]]);

        $this->get('/fr/projets/we-are-carthage')->assertOk()
            ->assertSeeInOrder(['id="evenements"', 'Visite à venir', 'Événement choisi', 'Visite passée', 'id="actualites"', 'Article du projet'], false)
            ->assertDontSee('Autre événement')->assertDontSee('Article ailleurs');
    }

    public function test_an_empty_section_is_hidden(): void
    {
        $this->defineProject();
        ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => ['services' => [['title' => ['fr' => 'Visites guidées']]]]]);

        $this->get('/en/projets/we-are-carthage')->assertOk()
            ->assertSee('id="services"', false)->assertSee('Visites guidées')
            ->assertDontSee('id="objectif"', false)->assertDontSee('id="evenements"', false)->assertDontSee('id="actualites"', false);
    }

    public function test_a_message_is_kept_with_its_page_and_copied_to_the_project(): void
    {
        $this->defineProject();
        ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => ['contact' => ['email' => 'projet@example.test']]]);
        $message = ['locale' => 'fr', 'name' => 'Visiteur', 'email' => 'visiteur@example.test', 'subject' => 'Partenariat', 'message' => 'Bonjour, parlons de votre projet.'];

        $this->post('/vitrine/we-are-carthage/contact', ['message' => 'court'] + $message)
            ->assertRedirect(url('/fr/projets/we-are-carthage#contact'))->assertSessionHasErrors('message');
        $this->post('/vitrine/we-are-carthage/contact', $message)->assertRedirect(url('/fr/projets/we-are-carthage#contact'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contact_messages', 1);
        $this->assertDatabaseHas('contact_messages', ['showcase' => 'we-are-carthage', 'subject' => 'Partenariat']);

        $sent = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertSame('projet@example.test', $sent[0]->getEnvelope()->getRecipients()[0]->getAddress());

        $this->post('/vitrine/inconnu/contact', $message)->assertNotFound();

        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/messages?vitrine=we-are-carthage')->assertOk()->assertSee('Partenariat');
        $this->actingAs($admin)->get('/admin/messages?vitrine=store')->assertOk()->assertDontSee('Partenariat');
    }

    public function test_an_administrator_edits_a_page(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.showcases.index'))->assertOk()->assertSee('T.Link Messenger');
        $this->actingAs($admin)->get(route('admin.showcases.edit', 'academy'))->assertOk()->assertSee('Apprenez à votre rythme');

        $data = [
            'color' => '#123456', 'is_published' => 1,
            'tagline' => ['fr' => 'Nouvelle accroche'],
            'figures' => [['value' => '85 %', 'label' => ['fr' => 'Réussite'], 'source' => ['fr' => 'Bilan 2026']], ['value' => '', 'label' => ['fr' => 'Incomplet']]],
            'photos' => [UploadedFile::fake()->image('une.jpg'), UploadedFile::fake()->image('deux.jpg')],
        ];

        $this->put(route('admin.showcases.update', 'academy'), ['color' => '#ffe100'] + $data)->assertSessionHasErrors('color');
        $this->put(route('admin.showcases.update', 'academy'), $data)->assertSessionHasNoErrors();

        $page = ShowcasePage::query()->where('key', 'academy')->sole();
        $this->assertCount(1, $page->content['figures']);
        $this->assertCount(2, $page->gallery);
        $this->get('/academy/presentation/fr')->assertSee('Nouvelle accroche')->assertSee('#123456')->assertSee('Bilan 2026')->assertDontSee('id="services"', false);

        [$first, $second] = $page->gallery;
        $this->put(route('admin.showcases.update', 'academy'), ['gallery_remove' => [$first], 'photos' => []] + $data)->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first)->assertExists($second);

        $this->delete(route('admin.showcases.destroy', 'academy'))->assertRedirect(route('admin.showcases.index'));
        $this->get('/academy/presentation/fr')->assertSee('Apprenez à votre rythme');
        Storage::disk('public')->assertMissing($second);
    }

    public function test_a_visitor_signs_in_from_a_project_page_and_sees_their_name_in_the_header(): void
    {
        $this->defineProject();
        $page = ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => []]);
        $user = User::factory()->create(['first_name' => 'Amira', 'last_name' => 'Ben Salah']);

        $this->get('/fr/projets/we-are-carthage')->assertSee(route('showcase.login', 'we-are-carthage'), false)->assertDontSee('Se déconnecter');
        $this->from('/connexion/we-are-carthage')->post('/connexion/we-are-carthage', ['email' => $user->email, 'password' => 'faux', 'langue' => 'fr'])
            ->assertRedirect('/connexion/we-are-carthage')->assertSessionHasErrors(['email' => 'E-mail ou mot de passe incorrect.']);
        $this->assertGuest();

        $this->post('/connexion/we-are-carthage', ['email' => $user->email, 'password' => 'password', 'langue' => 'fr'])->assertRedirect('/fr/projets/we-are-carthage');
        $this->get('/fr/projets/we-are-carthage')->assertSee('Amira Ben Salah')->assertSee('Se déconnecter');

        $this->post('/deconnexion', ['vitrine' => 'we-are-carthage', 'langue' => 'fr'])->assertRedirect('/fr/projets/we-are-carthage');
        $page->update(['is_published' => false]);
        $this->get('/connexion/we-are-carthage')->assertNotFound();
        $this->get('/connexion/inconnu')->assertNotFound();
    }

    public function test_a_disabled_account_cannot_sign_in_from_a_project_page(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/connexion/academy', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_visitor_creates_an_account_from_a_project_page(): void
    {
        $this->defineProject();
        ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => []]);
        $account = ['first_name' => 'Amira', 'last_name' => 'Ben Salah', 'email' => 'amira@example.test', 'password' => 'Secret-1234', 'password_confirmation' => 'Secret-1234', 'langue' => 'fr'];

        $this->get('/inscription/we-are-carthage?langue=fr')->assertOk()->assertSee('Créer un compte');
        $this->post('/inscription/we-are-carthage', $account)->assertSessionHasErrors('email'); // envoyé trop vite

        $this->travel(10)->seconds();
        $this->post('/inscription/we-are-carthage', $account)->assertSessionHasNoErrors()->assertRedirect('/fr/projets/we-are-carthage');
        $this->assertAuthenticatedAs(User::query()->where('email', 'amira@example.test')->sole());
    }

    public function test_a_forgotten_password_leads_back_to_the_project_sign_in_page(): void
    {
        $this->get('/mot-de-passe-oublie?vitrine=academy&langue=fr')->assertOk()->assertSee(route('showcase.login', 'academy'), false);
        $this->get('/mot-de-passe-oublie?vitrine=inconnu')->assertOk()->assertDontSee('/connexion/', false);
    }

    public function test_each_project_shows_its_own_social_networks_only(): void
    {
        $this->defineProject();
        $admin = $this->admin();
        $save = fn (array $contact) => $this->actingAs($admin)->put(route('admin.showcases.update', 'we-are-carthage'), ['color' => '#0f6b5c', 'is_published' => 1, 'contact' => $contact]);

        $save(['tiktok' => 'https://facebook.com/carthage'])->assertSessionHasErrors('contact.tiktok');
        $save(['instagram' => 'https://notinstagram.com/carthage'])->assertSessionHasErrors('contact.instagram');
        $save(['instagram' => 'https://www.instagram.com/carthage', 'tiktok' => 'https://www.tiktok.com/@carthage'])->assertSessionHasNoErrors();

        $this->get('/fr/projets/we-are-carthage')->assertSee('https://www.tiktok.com/@carthage', false)->assertSee('https://www.instagram.com/carthage', false)->assertDontSee('YouTube');
        $this->get('/academy/presentation/fr')->assertDontSee('@carthage', false);
    }

    public function test_a_page_describes_itself_to_search_engines_and_social_networks(): void
    {
        Storage::fake('public');
        $this->defineProject();
        ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => [
            'tagline' => ['fr' => 'Faire vivre Carthage'], 'action' => ['fr' => 'We Are Carthage organise des visites.'],
            'seo_title' => ['fr' => 'Visites guidées de Carthage'], 'contact' => ['facebook' => 'https://www.facebook.com/carthage'],
        ]]);

        $html = $this->get('/fr/projets/we-are-carthage')->assertOk()
            ->assertSee('<title>Visites guidées de Carthage</title>', false)
            ->assertSee('<meta property="og:title" content="Visites guidées de Carthage">', false)->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $script);
        $graph = collect(json_decode($script[1], true, 512, JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');
        $this->assertSame(['https://www.facebook.com/carthage'], $graph['Project']['sameAs']);
        $this->assertSame('We Are Carthage organise des visites.', $graph['FAQPage']['mainEntity'][0]['acceptedAnswer']['text']);
        $this->assertSame('fr', $graph['WebPage']['inLanguage']);

        preg_match('#<meta property="og:image" content="([^"]+)">#', $html, $image);
        $response = $this->get(html_entity_decode($image[1]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame([1200, 630], array_slice(getimagesizefromstring($response->streamedContent()), 0, 2));
        $this->get('/vitrine/inconnu/partage.jpg')->assertNotFound();
    }

    public function test_a_member_cannot_edit_a_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.showcases.index'))->assertForbidden();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $this->grantPlatformAdmin($admin);

        return $admin;
    }

    private function defineProject(): void
    {
        Setting::query()->updateOrCreate(['group' => 'org', 'key' => 'scopes_catalog'], ['value' => json_encode(['we-are-carthage' => 'We Are Carthage'] + OrgScopes::DEFAULT)]);
        OrgScopes::flushCache();
    }

    public function test_foundation_navbar_and_projects_page_link_to_the_showcases(): void
    {
        $this->get('/fr')->assertOk()->assertSee(route('store.showcase'), false)->assertSee(route('academy.showcase'), false);

        $this->get('/fr/projets')
            ->assertOk()
            ->assertSee(__('site.showcase.services_title'))
            ->assertSee('Tunivisions Stores')
            ->assertSee('Tunivisions Academy');
    }
}
