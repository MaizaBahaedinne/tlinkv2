<?php

namespace Tests\Feature;

use App\Models\Governorate;
use App\Models\Mandate;
use App\Models\Membership;
use App\Models\OrgNode;
use App\Models\User;
use App\Support\AuditLogger;
use App\Support\LaunchGate;
use App\Support\OrgChart\OrgChartInstaller;
use Database\Seeders\GovernorateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\GrantsAccess;
use Tests\TestCase;

/** Espace admin : bloc « À traiter », recherche globale, menu regroupé, tri et filtres des listes, clubs à constituer. */
class AdminDashboardAndListsTest extends TestCase
{
    use GrantsAccess;
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['name' => 'Admin Global']);
        $this->seed(GovernorateSeeder::class);
        $this->grantPlatformAdmin($user);
        // Les clubs régionaux créés avec l'organigramme sont mis de côté : chaque test crée les siens.
        OrgNode::query()->where('kind', 'club')->update(['status' => 'inactive']);

        return $user;
    }

    private function club(string $name, bool $withTeam = true): OrgNode
    {
        $branch = OrgNode::query()->where('system_key', 'university-clubs')->firstOrFail();
        $club = app(OrgChartInstaller::class)->createClub($branch, $name, 'university_club', Governorate::query()->first(), $withTeam);
        $club->update(['status' => 'active']);

        return $club;
    }

    public function test_the_dashboard_lists_only_what_needs_an_action(): void
    {
        $this->actingAs($admin = $this->admin());
        $this->get('/admin')->assertOk()->assertSee('mandat en cours à définir');

        Mandate::query()->create(['label' => '2026-2027', 'start_year' => 2026, 'end_year' => 2027, 'bureau_name' => 'Bureau national', 'status' => Mandate::STATUS_CURRENT]);
        $this->get('/admin')->assertOk()->assertSee('Rien à traiter')->assertDontSee('mandat en cours à définir')->assertDontSee('à examiner');

        Membership::query()->create(['user_id' => $admin->id, 'scope' => 'university', 'status' => 'pending']);
        User::factory()->create(['name' => 'Gagnez 500 euros']);
        $this->club('ESPRIT');
        LaunchGate::save(['enabled' => true, 'include_site' => true, 'include_app' => true, 'launch_at' => now()->addDays(3)->format('Y-m-d H:i')]);

        $this->get('/admin')->assertOk()->assertDontSee('Rien à traiter')
            ->assertSee('adhésion à examiner')->assertSee('compte au nom suspect')->assertSee('club actif sans président')
            ->assertSee('Le site et T.Link sont fermés au public')->assertSee('Ouverture dans 3 jours')
            ->assertDontSee('signalement');
    }

    public function test_repeated_actions_take_one_line(): void
    {
        $admin = $this->admin();
        foreach (range(1, 4) as $i) {
            AuditLogger::record($admin->id, 'admin.user.updated', User::class, $admin->id, [], null);
        }

        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Utilisateur modifié · 4 fois');
    }

    public function test_the_global_search_finds_members_and_clubs_within_the_rights_of_the_account(): void
    {
        $admin = $this->admin();
        $this->club('ESPRIT', false);
        $inside = User::factory()->create(['name' => 'Salma Espritova']);
        User::factory()->create(['name' => 'Karim Espritov']);
        Membership::query()->create(['user_id' => $inside->id, 'scope' => 'university', 'status' => 'approved']);

        $this->actingAs($admin)->getJson('/admin/recherche?q=esprit')->assertOk()
            ->assertJsonPath('groups.0.title', 'Membres')->assertJsonCount(2, 'groups.0.items')->assertJsonPath('groups.1.title', 'Clubs');

        $manager = User::factory()->create();
        $this->grantAccess($manager, 'manager', 'university');
        $this->actingAs($manager)->getJson('/admin/recherche?q=esprit')->assertOk()
            ->assertJsonCount(1, 'groups')->assertJsonPath('groups.0.items.0.label', 'Salma Espritova')->assertJsonCount(1, 'groups.0.items');

        $this->actingAs($inside)->getJson('/admin/recherche?q=esprit')->assertForbidden();
    }

    public function test_the_store_keeps_one_menu_entry_unless_its_home_is_closed_to_the_position(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()
            ->assertSee('href="'.route('admin.store.index').'"', false)->assertDontSee('href="'.route('admin.store.products.index').'"', false);

        $seller = User::factory()->create();
        $this->grantAccess($seller, 'entity_admin', 'university')->update(['module_permissions' => ['store.catalog' => ['read']]]);
        $this->actingAs($seller)->get('/admin')->assertOk()->assertSee('href="'.route('admin.store.products.index').'"', false);
        $this->get('/admin/boutique/avis')->assertOk();
    }

    public function test_users_are_sorted_paged_and_filtered(): void
    {
        $admin = $this->admin();
        $club = $this->club('INSAT');
        $zied = User::factory()->create(['name' => 'Zied Mansour', 'created_at' => '2026-02-10 10:00:00']);
        User::factory()->create(['name' => 'Amel Bouzid', 'created_at' => '2026-05-10 10:00:00']);
        User::factory()->count(25)->create(['name' => 'Membre Test']);
        Membership::query()->create(['user_id' => $zied->id, 'scope' => 'university', 'node_id' => $club->id, 'status' => 'approved']);

        $this->actingAs($admin)->get('/admin/utilisateurs?sort=name&dir=desc')->assertOk()->assertSee('Zied Mansour')->assertDontSee('Amel Bouzid');
        $this->get('/admin/utilisateurs?sort=name&dir=asc&per_page=50')->assertOk()->assertSeeInOrder(['Amel Bouzid', 'Zied Mansour']);
        $this->get('/admin/utilisateurs?club='.$club->id)->assertOk()->assertSee('Zied Mansour')->assertDontSee('Amel Bouzid');
        $this->get('/admin/utilisateurs?from=2026-05-01&to=2026-05-31')->assertOk()->assertSee('Amel Bouzid')->assertDontSee('Zied Mansour');
        $this->get('/admin/utilisateurs?activity=member')->assertOk()->assertSee('Zied Mansour')->assertDontSee('Amel Bouzid');
        $this->get('/admin/utilisateurs?position=Poste+de+test&activity=position')->assertOk();
        $this->get('/admin/utilisateurs?sort=password')->assertOk();
    }

    public function test_an_active_club_without_team_is_shown_as_to_build(): void
    {
        $admin = $this->admin();
        $empty = $this->club('Club Vide');
        $staffed = $this->club('Club Complet');
        $president = OrgNode::query()->where('title', 'like', 'Président%')->get()->first(fn (OrgNode $node): bool => $this->clubOf($node) === $staffed->id);
        $this->placeOn($president, User::factory()->create());

        $this->actingAs($admin)->get('/admin/structure/clubs')->assertOk()->assertSee('À constituer : 1');
        foreach (['to_build', 'no_president'] as $status) {
            $this->get('/admin/structure/clubs?status='.$status)->assertOk()
                ->assertSee('/admin/structure/clubs/'.$empty->id, false)->assertDontSee('/admin/structure/clubs/'.$staffed->id, false);
        }

        // L'action groupée « toute la liste » respecte aussi ce filtre calculé.
        $this->post('/admin/structure/clubs/statut', ['status' => 'inactive', 'all_filtered' => '1', 'filter_status' => 'to_build'])->assertSessionHasNoErrors();
        $this->assertSame('inactive', $empty->fresh()->status);
        $this->assertSame('active', $staffed->fresh()->status);
    }

    private function clubOf(OrgNode $node): ?int
    {
        while ($node && $node->kind !== 'club') {
            $node = OrgNode::query()->find($node->parent_id);
        }

        return $node?->id;
    }
}
