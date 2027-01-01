<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** La connexion se ferme une minute après cinq essais sur un même compte, formulaire et API confondus. */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private function exhaust(string $email): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->from('/connexion')->post('/connexion', ['email' => $email, 'password' => "faux-{$attempt}"])
                ->assertSessionHasErrors(['email' => 'Identifiants invalides.']);
        }
    }

    public function test_the_right_password_is_refused_after_five_attempts_then_accepted_a_minute_later(): void
    {
        $user = User::factory()->create(['email' => 'nour@example.test', 'password' => Hash::make('Secret-1234')]);
        $this->exhaust('nour@example.test');

        $blocked = $this->from('/connexion')->post('/connexion', ['email' => 'NOUR@example.test', 'password' => 'Secret-1234'])
            ->assertRedirect('/connexion')->assertSessionHasErrors('email');
        $this->assertStringContainsString('Trop de tentatives', $blocked->getSession()->get('errors')->first('email'));
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/connexion', ['email' => 'nour@example.test', 'password' => 'Secret-1234'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_api_shares_the_same_limit(): void
    {
        $this->exhaust('nour@example.test');

        $this->postJson('/api/v1/auth/login', ['email' => 'nour@example.test', 'password' => 'x'])->assertTooManyRequests();
    }

    public function test_another_account_on_the_same_network_can_still_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'sami@example.test', 'password' => Hash::make('Secret-1234')]);
        $this->exhaust('nour@example.test');

        $this->post('/connexion', ['email' => 'sami@example.test', 'password' => 'Secret-1234'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }
}
