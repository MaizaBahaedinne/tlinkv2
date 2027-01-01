<?php

namespace Tests\Feature;

use App\Models\PushDevice;
use App\Models\Setting;
use App\Models\ShowcasePage;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Support\Domains;
use App\Support\LaunchGate;
use App\Support\OrgScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Découpage en sous-domaines : les hôtes sont lus au démarrage (les routes en dépendent), on les fixe donc avant de créer l'application.
 */
class SubdomainsTest extends TestCase
{
    use RefreshDatabase;

    private const HOSTS = [
        'DOMAIN_SITE' => 'example.test',
        'DOMAIN_APP' => 'link.example.test',
        'DOMAIN_STORE' => 'store.example.test',
        'DOMAIN_ACADEMY' => 'academy.example.test',
        'DOMAIN_MESSENGER' => 'messenger.example.test',
        'DOMAIN_WEBMAIL' => 'webmail.example.test',
        'DOMAIN_PROJECTS' => 'we-are-carthage=carthage.example.test, we-are-campers=campers.example.test',
    ];

    protected function setUp(): void
    {
        foreach (self::HOSTS as $key => $value) {
            putenv("$key=$value");
            $_ENV[$key] = $_SERVER[$key] = $value;
        }

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (array_keys(self::HOSTS) as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }
    }

    public function test_urls_are_generated_on_the_host_of_each_section(): void
    {
        $this->assertSame(Domains::url('store', '/boutique'), route('store.index'));
        $this->assertSame(Domains::url('academy', '/academy'), route('academy.index'));
        $this->assertSame(Domains::url('site', '/fr'), route('site.home', ['locale' => 'fr']));
    }

    public function test_site_is_served_on_its_host_only(): void
    {
        $this->get('http://example.test/fr')->assertOk();
        $this->get('http://link.example.test/fr')->assertStatus(301)->assertRedirect(Domains::url('site', '/fr'));
        $this->get('http://link.example.test/de')->assertNotFound();
    }

    public function test_www_redirects_permanently_to_the_website_host(): void
    {
        $this->get('http://www.example.test/')->assertStatus(301)->assertRedirect(Domains::url('site', '/'));
        $this->get('http://www.example.test/fr/clubs?gov=1')->assertStatus(301)->assertRedirect(Domains::url('site', '/fr/clubs?gov=1'));
    }

    public function test_each_host_has_its_own_robots_file(): void
    {
        $this->get('http://example.test/robots.txt')->assertOk()->assertSee('Sitemap: '.Domains::url('site', '/sitemap.xml'));
        $this->get('http://link.example.test/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: '.Domains::url('site', '/sitemap.xml'));
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('http://webmail.example.test/robots.txt')->getContent());
        $this->get('http://link.example.test/sitemap.xml')->assertNotFound();
        $this->assertSame("User-agent: *\nDisallow: /\n", $this->get('http://oublie.example.test/robots.txt')->getContent());
        $this->assertStringContainsString('Disallow: /admin', $this->get('http://carthage.example.test/robots.txt')->getContent());

        config(['services.indexnow.key' => 'cle-de-test-123']);

        foreach (['example.test', 'link.example.test', 'store.example.test', 'messenger.example.test', 'carthage.example.test'] as $host) {
            $this->get("http://{$host}/indexnow.txt")->assertOk()->assertSee('cle-de-test-123');
        }
    }

    public function test_closing_tlink_alone_leaves_the_website_host_open(): void
    {
        LaunchGate::save(['enabled' => true, 'include_site' => false, 'include_app' => true, 'launch_at' => now()->addDays(5)->format('Y-m-d\TH:i')]);

        $this->get('http://example.test/fr')->assertOk();
        $this->get('http://example.test/boutique')->assertStatus(301);
        $this->get('http://store.example.test/')->assertOk();
        $this->get('http://link.example.test/connexion')->assertStatus(503)->assertSee('T.Link arrive bientôt');
        $this->actingAs(User::factory()->create())->get('http://messenger.example.test/messagerie')->assertStatus(503);
    }

    public function test_legacy_paths_redirect_from_the_site_host_but_are_not_found_from_another_application(): void
    {
        $this->get('http://example.test/boutique/panier?x=1')->assertStatus(301)->assertRedirect(Domains::url('store', '/boutique/panier?x=1'));
        $this->get('http://example.test/academy')->assertStatus(301)->assertRedirect(Domains::url('academy', '/academy'));
        $this->get('http://example.test/certificats/TA-ABCDEFGHIJ')->assertStatus(301)->assertRedirect(Domains::url('academy', '/certificats/TA-ABCDEFGHIJ'));
        $this->get('http://link.example.test/n-importe-quoi')->assertNotFound();

        // Chaque application est cloisonnée : l'ancien chemin d'une autre application n'y existe plus.
        $this->get('http://link.example.test/boutique/panier')->assertNotFound();
        $this->get('http://link.example.test/certificats/TA-ABCDEFGHIJ')->assertNotFound();
        $this->get('http://store.example.test/academy')->assertNotFound();
        $this->get('http://messenger.example.test/boutique')->assertNotFound();
    }

    public function test_sign_in_pages_requested_on_other_hosts_redirect_to_the_app_host(): void
    {
        $this->get('http://example.test/connexion')->assertStatus(301)->assertRedirect(Domains::url('app', '/connexion'));
        $this->get('http://webmail.example.test/connexion')->assertStatus(301)->assertRedirect(Domains::url('app', '/connexion'));
        $this->post('http://webmail.example.test/connexion', [])->assertStatus(308)->assertRedirect(Domains::url('app', '/connexion'));
        $this->get('http://link.example.test/connexion')->assertOk();
    }

    public function test_store_visitors_sign_in_on_the_store_host_and_return_to_the_page_they_asked_for(): void
    {
        $user = User::factory()->create();
        $requested = $this->get('http://store.example.test/boutique/panier');
        $requested->assertRedirect('http://store.example.test/connexion');

        $this->get('http://store.example.test/connexion')->assertOk()->assertSee('Tunivisions Stores')->assertSee('noindex', false);
        $this->post('http://store.example.test/connexion', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('http://store.example.test/boutique/panier');
        $this->assertAuthenticatedAs($user);
    }

    public function test_signing_in_on_a_project_host_stays_on_the_project_and_so_does_signing_out(): void
    {
        $this->publishCarthage();
        $user = User::factory()->create(['first_name' => 'Amira', 'last_name' => 'Ben Salah']);

        $this->get('http://carthage.example.test/connexion?langue=fr')->assertOk()->assertSee('We Are Carthage');
        $this->post('http://carthage.example.test/connexion', ['email' => $user->email, 'password' => 'password', 'langue' => 'fr'])
            ->assertRedirect(Domains::projectUrl('we-are-carthage', '/fr'));

        $this->get('http://carthage.example.test/fr')->assertOk()->assertSee('Amira Ben Salah')->assertDontSee('carthage.example.test:8000/connexion', false);
        $this->get('http://carthage.example.test/connexion?langue=fr')->assertRedirect(Domains::projectUrl('we-are-carthage', '/fr'));

        $this->post('http://carthage.example.test/deconnexion', ['vitrine' => 'we-are-carthage', 'langue' => 'fr'])
            ->assertRedirect(Domains::projectUrl('we-are-carthage', '/fr'));
        $this->assertGuest();
    }

    public function test_closing_tlink_also_closes_the_sign_in_pages_of_the_projects(): void
    {
        $this->publishCarthage();
        LaunchGate::save(['enabled' => true, 'include_site' => false, 'include_app' => true, 'launch_at' => now()->addDays(5)->format('Y-m-d\TH:i')]);

        $this->get('http://carthage.example.test/fr')->assertOk();

        foreach (['link.example.test/', 'store.example.test/connexion', 'carthage.example.test/connexion', 'carthage.example.test/inscription', 'example.test/connexion/we-are-carthage'] as $page) {
            $this->get('http://'.$page)->assertStatus(503);
        }

        $sitemap = $this->get('http://example.test/sitemap.xml')->assertOk();
        $sitemap->assertSee('carthage.example.test')->assertSee('store.example.test')->assertDontSee('messenger.example.test');
    }

    public function test_each_showcase_host_publishes_a_summary_for_ai_assistants(): void
    {
        $this->publishCarthage();

        $this->get('http://carthage.example.test/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# We Are Carthage')->assertSee('Faire vivre Carthage')->assertSee('piloté par la Fondation Tunivisions');
        $this->get('http://store.example.test/llms.txt')->assertOk()->assertSee('# Tunivisions Stores')->assertDontSee('Carthage');
    }

    private function publishCarthage(): void
    {
        Setting::query()->updateOrCreate(['group' => 'org', 'key' => 'scopes_catalog'], ['value' => json_encode(['we-are-carthage' => 'We Are Carthage'] + OrgScopes::DEFAULT)]);
        OrgScopes::flushCache();
        ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => ['tagline' => ['fr' => 'Faire vivre Carthage']]]);
    }

    public function test_each_application_cannot_reach_the_pages_of_the_others(): void
    {
        $user = User::factory()->create();

        foreach (['store', 'academy', 'messenger', 'webmail'] as $host) {
            $this->actingAs($user)->get("http://{$host}.example.test/feed")->assertNotFound();
            $this->actingAs($user)->get("http://{$host}.example.test/notifications")->assertNotFound();
            $this->actingAs($user)->get("http://{$host}.example.test/recherche")->assertNotFound();
            $this->actingAs($user)->post("http://{$host}.example.test/posts", [])->assertNotFound();
        }

        foreach (['link', 'store', 'academy'] as $host) {
            $this->actingAs($user)->get("http://{$host}.example.test/messagerie")->assertNotFound();
            $this->actingAs($user)->getJson("http://{$host}.example.test/messagerie/non-lus")->assertNotFound();
        }

        $this->actingAs($user)->get('http://link.example.test/feed')->assertOk();
        $this->actingAs($user)->get('http://messenger.example.test/messagerie')->assertOk();
    }

    public function test_technical_routes_stay_available_on_every_host(): void
    {
        foreach (['link', 'store', 'academy', 'messenger', 'webmail'] as $host) {
            $this->get("http://{$host}.example.test/manifest.webmanifest")->assertOk();
        }

        $user = User::factory()->create();

        $this->actingAs($user)->post('http://store.example.test/deconnexion')->assertRedirect();
    }

    public function test_logged_in_members_opening_the_sign_in_page_return_to_their_own_application(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('http://link.example.test/connexion')->assertRedirect(route('home'));
    }

    public function test_each_subdomain_publishes_its_own_manifest_with_its_logo(): void
    {
        $expected = [
            'link' => ['T.Link', '/feed', 'com.tunivisions.tlink', 'link'],
            'store' => ['Tunivisions Stores', '/boutique', 'com.tunivisions.stores', 'store'],
            'academy' => ['Tunivisions Academy', '/academy', 'com.tunivisions.academy', 'academy'],
            'messenger' => ['T.Link Messenger', '/messagerie', 'com.tunivisions.messenger', 'messenger'],
            'webmail' => ['T.Link Webmail', '/webmail', 'com.tunivisions.webmail', 'webmail'],
        ];

        foreach ($expected as $sub => [$name, $start, $package, $icons]) {
            $response = $this->get("http://{$sub}.example.test/manifest.webmanifest")->assertOk();
            $response->assertHeader('Content-Type', 'application/manifest+json');
            $response->assertJsonPath('name', $name)->assertJsonPath('start_url', $start)->assertJsonPath('related_applications.0.id', $package);

            foreach ($response->json('icons') as $icon) {
                $this->assertStringContainsString("/app-icons/{$icons}/icon-", $icon['src']);
                $this->assertFileExists(public_path(parse_url($icon['src'], PHP_URL_PATH)));
            }
        }
    }

    public function test_android_app_links_are_declared_per_host_with_valid_fingerprints_only(): void
    {
        $fingerprint = implode(':', array_fill(0, 32, 'AB'));

        $this->get('http://messenger.example.test/.well-known/assetlinks.json')->assertOk()->assertExactJson([]);

        config(['mobile.android_fingerprints' => [$fingerprint, 'pas-une-empreinte']]);

        $this->get('http://messenger.example.test/.well-known/assetlinks.json')->assertOk()->assertExactJson([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => ['namespace' => 'android_app', 'package_name' => 'com.tunivisions.messenger', 'sha256_cert_fingerprints' => [$fingerprint]],
        ]]);
        $this->get('http://store.example.test/.well-known/assetlinks.json')->assertJsonPath('0.target.package_name', 'com.tunivisions.stores');
    }

    public function test_the_messenger_is_only_served_on_its_own_host_and_not_linked_from_the_others(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('http://messenger.example.test/messagerie')->assertOk();
        $this->actingAs($user)->get('http://link.example.test/messagerie')->assertNotFound();
        $this->actingAs($user)->get('http://store.example.test/messagerie/12')->assertNotFound();

        // T.Link propose le bouton Messenger, qui redirige vers l'application (autre hôte) ; ni tiroir de messages ni appel de comptage inter-hôtes.
        $this->actingAs($user)->get('http://link.example.test/feed')->assertOk()
            ->assertSee('id="nav-messages"', false)
            ->assertSee('href="'.Domains::url('messenger', '/messagerie').'"', false)
            ->assertDontSee('id="mg-dock"', false)
            ->assertDontSee('data-url-list', false);
    }

    public function test_the_install_app_button_is_in_the_headers_and_the_manifest_detects_installed_apps(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('http://link.example.test/feed')->assertOk()->assertSee('data-install-app', false)->assertSee('Installer T.Link');
        $this->actingAs($user)->get('http://messenger.example.test/messagerie')->assertOk()->assertSee('data-install-app', false)->assertSee('Installer T.Link Messenger');

        $this->get('http://link.example.test/manifest.webmanifest')->assertOk()
            ->assertJsonPath('related_applications.0.platform', 'play')
            ->assertJsonPath('related_applications.1.platform', 'webapp')
            ->assertJsonPath('related_applications.1.url', 'http://link.example.test/manifest.webmanifest');
    }

    public function test_section_headers_only_contain_their_own_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('http://messenger.example.test/messagerie')->assertOk()
            ->assertSee('T.Link Messenger')
            ->assertDontSee(route('home'), false)
            ->assertDontSee(route('notifications.index'), false)
            ->assertDontSee(route('academy.index'), false)
            ->assertDontSee(route('store.index'), false)
            ->assertDontSee('id="nav-search"', false);

        // Seul le menu des applications de T.Link renvoie vers les autres applications, chacune dans une nouvelle page.
        $this->actingAs($user)->get('http://link.example.test/feed')->assertOk()
            ->assertSee('id="nav-apps"', false)
            ->assertSee('href="'.Domains::url('academy', '/academy').'" target="_blank"', false)
            ->assertSee('href="'.Domains::url('messenger', '/messagerie').'" target="_blank"', false);
    }

    public function test_messenger_host_opens_the_messenger_and_serves_its_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->create())->get('http://messenger.example.test/')->assertRedirect('http://messenger.example.test/messagerie');
        $this->actingAs($user)->getJson('http://messenger.example.test/messagerie/non-lus')->assertOk()->assertJson(['unread' => 0]);
        $this->assertSame('messenger.example.test', Domains::host('messenger'));
    }

    public function test_webmail_is_its_own_application_on_its_host(): void
    {
        $user = User::factory()->create();

        $this->get('http://webmail.example.test/')->assertRedirect('http://webmail.example.test/webmail');
        $this->actingAs($user)->get('http://webmail.example.test/webmail')->assertOk()->assertSee('T.Link Webmail')->assertSee('Aucune boîte à lire');
        $this->actingAs($user)->get('http://webmail.example.test/messagerie')->assertNotFound();

        foreach (['link', 'store', 'academy', 'messenger'] as $host) {
            $this->actingAs($user)->get("http://{$host}.example.test/webmail")->assertNotFound();
        }

        $this->assertSame('webmail.example.test', Domains::host('webmail'));
    }

    public function test_app_and_messenger_roots_present_the_application_to_visitors_and_open_it_for_members(): void
    {
        $this->withHeader('Accept-Language', 'fr')->get('http://link.example.test/')->assertOk()->assertSee('Le réseau qui relie')->assertSee('href="'.Domains::url('app', '/inscription').'"', false);
        $this->get('http://messenger.example.test/')->assertOk()->assertSee('T.Link Messenger');

        $this->withHeader('Accept-Language', 'fr')->get('http://store.example.test/')->assertOk()->assertSee('Tunivisions Stores')->assertSee('Ouverture prochainement');
        $this->withHeader('Accept-Language', 'fr')->get('http://academy.example.test/')->assertOk()->assertSee('Tunivisions Academy');

        $member = User::factory()->create();
        $this->actingAs($member)->get('http://link.example.test/')->assertRedirect('http://link.example.test/feed');
        $this->actingAs($member)->get('http://messenger.example.test/')->assertRedirect('http://messenger.example.test/messagerie');
    }

    public function test_a_project_page_lives_on_its_own_host_once_published(): void
    {
        Setting::query()->updateOrCreate(['group' => 'org', 'key' => 'scopes_catalog'], ['value' => json_encode(['we-are-carthage' => 'We Are Carthage'] + OrgScopes::DEFAULT)]);
        OrgScopes::flushCache();

        // Pas encore publiée : la fiche du site de la Fondation reste la référence, sans boucle de redirection.
        $this->get('http://carthage.example.test/')->assertRedirect('http://example.test/fr/projets/we-are-carthage');
        $this->get('http://example.test/fr/projets/we-are-carthage')->assertOk();

        ShowcasePage::query()->create(['key' => 'we-are-carthage', 'content' => ['tagline' => ['fr' => 'Faire vivre Carthage']]]);

        $this->get('http://example.test/fr/projets/we-are-carthage')->assertStatus(301)->assertRedirect(Domains::projectUrl('we-are-carthage', '/fr'));
        $this->get('http://carthage.example.test/fr')->assertOk()->assertSee('Faire vivre Carthage')->assertSee('By Tunivisions Foundation')
            ->assertSee('<link rel="canonical" href="'.Domains::projectUrl('we-are-carthage', '/fr').'">', false);
        $this->get('http://example.test/sitemap.xml')->assertDontSee('projets/we-are-carthage')->assertSee(Domains::projectUrl('we-are-carthage', '/fr'));

        // Son adresse ne sert rien d'autre.
        $this->get('http://carthage.example.test/feed')->assertNotFound();
        $this->get('http://carthage.example.test/admin')->assertNotFound();
    }

    public function test_showcases_keep_visitors_on_their_own_host(): void
    {
        $this->get('http://store.example.test/')
            ->assertSee(Domains::url('store', '/connexion'), false)
            ->assertDontSee('link.example.test', false)
            ->assertDontSee(route('site.about'), false)
            ->assertDontSee(route('academy.showcase'), false);

        $this->get('http://academy.example.test/')
            ->assertDontSee(route('store.showcase'), false)
            ->assertDontSee(route('site.about'), false);
    }

    public function test_push_devices_and_browsers_are_scoped_to_their_application(): void
    {
        $user = User::factory()->create();

        foreach (['app', 'messenger', 'store'] as $app) {
            PushDevice::query()->create(['user_id' => $user->id, 'token' => 'jeton-'.$app, 'platform' => 'android', 'app' => $app]);
            WebPushSubscription::query()->create([
                'user_id' => $user->id, 'app' => $app, 'endpoint_hash' => WebPushSubscription::hashEndpoint('https://fcm.googleapis.com/'.$app),
                'endpoint' => 'https://fcm.googleapis.com/'.$app, 'public_key' => 'k', 'auth_token' => 'a',
            ]);
        }

        $this->assertSame(['jeton-messenger'], PushDevice::query()->forSection('messenger')->pluck('token')->all());
        $this->assertSame(['jeton-app'], PushDevice::query()->forSection('app')->pluck('token')->all());
        $this->assertSame(['https://fcm.googleapis.com/store'], WebPushSubscription::query()->forSection('store')->pluck('endpoint')->all());
        // Pas de sous-domaine propre pour Academy : aucun filtrage.
        config(['domains.hosts.academy' => null]);
        $this->assertCount(3, PushDevice::query()->forSection('academy')->get());
    }

    public function test_each_application_uses_its_own_favicons(): void
    {
        $this->get('http://store.example.test/')->assertSee('app-icons/store/favicon.ico', false);
        $this->get('http://academy.example.test/')->assertSee('app-icons/academy/favicon-32x32.png', false);
        $this->get('http://link.example.test/connexion')->assertSee('app-icons/link/favicon.ico', false);
        $this->actingAs(User::factory()->create())->get('http://messenger.example.test/messagerie')->assertSee('app-icons/messenger/apple-touch-icon.png', false);

        $this->withHeader('Accept-Language', 'fr')->get('http://example.test/fr')->assertSee('favicon-white-32x32.png', false)->assertDontSee('app-icons/', false);
    }

    public function test_launch_countdown_only_covers_the_site_host_root(): void
    {
        $this->assertTrue(LaunchGate::isSitePath(Request::create('http://example.test/fr')));
        $this->assertFalse(LaunchGate::isSitePath(Request::create('http://store.example.test/')));
        $this->assertFalse(LaunchGate::isSitePath(Request::create('http://academy.example.test/')));
    }

    public function test_launch_countdown_does_not_cover_the_app_host_root(): void
    {
        $this->assertTrue(LaunchGate::isSitePath(Request::create('http://example.test/fr')));
        $this->assertFalse(LaunchGate::isSitePath(Request::create('http://link.example.test/fr')));
    }
}
