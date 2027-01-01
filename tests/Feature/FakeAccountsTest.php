<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use App\Support\Plural;
use App\Support\SuspiciousName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\GrantsAccess;
use Tests\TestCase;

/** Faux comptes : inscription protégée contre les robots, repérage et actions groupées dans Administration → Utilisateurs. */
class FakeAccountsTest extends TestCase
{
    use GrantsAccess;
    use RefreshDatabase;

    /** @return array<string, string> */
    private function form(array $changes = []): array
    {
        return $changes + [
            'first_name' => 'Leïla', 'last_name' => 'Ben Ali', 'email' => 'leila@example.test',
            'password' => 'Mot-De-Passe-Solide-42', 'password_confirmation' => 'Mot-De-Passe-Solide-42',
        ];
    }

    private function openForm(int $seconds = 5): void
    {
        $this->get('/inscription')->assertOk();
        $this->travel($seconds)->seconds();
    }

    public function test_a_robot_cannot_register(): void
    {
        $this->freezeTime();
        $this->post('/inscription', $this->form())->assertSessionHasErrors('email');

        $this->openForm(1);
        $this->post('/inscription', $this->form())->assertSessionHasErrors('email');

        $this->travel(10)->seconds();
        $this->post('/inscription', $this->form(['website' => 'https://spam.test']))->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 0);

        $this->post('/inscription', $this->form())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'leila@example.test']);
    }

    #[DataProvider('refusedNames')]
    public function test_links_and_digits_are_refused_in_names(string $name): void
    {
        $this->openForm();
        $this->post('/inscription', $this->form(['first_name' => $name]))->assertSessionHasErrors('first_name');
        $this->postJson('/api/v1/auth/register', $this->form(['last_name' => $name]))->assertJsonValidationErrors('last_name');
    }

    /** @return array<string, array{string}> */
    public static function refusedNames(): array
    {
        return ['lien' => ['https://gagner.test'], 'domaine' => ['gagner.com'], 'chiffres' => ['SCAM SERVICE 24/7']];
    }

    public function test_real_names_of_every_alphabet_are_accepted(): void
    {
        $this->openForm();
        $this->post('/inscription', $this->form(['first_name' => 'محمد', 'last_name' => 'Ben-M’Barek']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['first_name' => 'محمد']);
    }

    public function test_registrations_in_series_are_slowed_down(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/register', [])->assertTooManyRequests();
    }

    public function test_suspicious_names_are_detected_without_flagging_real_ones(): void
    {
        foreach (['SCAM SERVICE 24/7 www.x.test', 'xKdQpRtLmW', 'Bcdfghjkl Test'] as $name) {
            $this->assertTrue(SuspiciousName::matches($name), $name);
        }

        foreach (['Mohamed Ben Khlifa', 'Chrystèle Schwartz', 'McDonald O’Brien', 'محمد علي', 'Cherif MBarek'] as $name) {
            $this->assertFalse(SuspiciousName::matches($name), $name);
        }
    }

    public function test_an_admin_filters_suspends_then_deletes_fake_accounts(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Global']);
        $this->grantAccess($admin);
        $fake = User::factory()->create(['name' => 'Gagnez 500 euros']);
        $member = User::factory()->create(['name' => 'Salma Trabelsi']);
        Membership::query()->create(['user_id' => $member->id, 'scope' => 'university', 'status' => 'approved']);

        $this->actingAs($admin)->get('/admin/utilisateurs?status=suspects')->assertOk()
            ->assertSee('Gagnez 500 euros')->assertSee('Suspect')->assertDontSee('Salma Trabelsi');

        // Un compte encore actif n'est pas supprimé.
        $this->post('/admin/utilisateurs/actions', ['action' => 'delete', 'users' => [$fake->id]])->assertSessionHas('error');
        $this->assertModelExists($fake);

        // L'adhérent et l'administrateur lui-même sont ignorés.
        $this->post('/admin/utilisateurs/actions', ['action' => 'suspend', 'users' => [$fake->id, $member->id, $admin->id]])
            ->assertSessionHas('status', fn (string $status): bool => str_starts_with($status, '1 compte suspendu. 2 comptes ignorés'));
        $this->assertFalse($fake->fresh()->is_active);
        $this->assertTrue($member->fresh()->is_active);
        $this->assertTrue($admin->fresh()->is_active);

        $this->post('/admin/utilisateurs/actions', ['action' => 'delete', 'users' => [$fake->id, $member->id]])->assertSessionHas('status');
        $this->assertModelMissing($fake);
        $this->assertModelExists($member);
    }

    public function test_bulk_actions_are_reserved_to_global_admins(): void
    {
        $manager = User::factory()->create();
        $this->grantAccess($manager, 'entity_admin', 'university');
        $fake = User::factory()->create();

        $this->actingAs($manager)->post('/admin/utilisateurs/actions', ['action' => 'suspend', 'users' => [$fake->id]])->assertForbidden();
        $this->assertTrue($fake->fresh()->is_active);
    }

    public function test_french_plurals_follow_the_count(): void
    {
        $this->assertSame('0 poste vacant', Plural::fr(0, 'poste(s) vacant(s)'));
        $this->assertSame('1 niveau', Plural::fr(1, 'niveau(x)'));
        $this->assertSame('7 inscriptions', Plural::fr(7, 'inscription(s)'));
    }
}
