<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordResetCode;
use App\Support\EmailVerificationCodes;
use App\Support\LaunchGate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Mot de passe oublié : code par e-mail, à usage unique, sans jamais révéler qui a un compte. */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Nouveau-Mot-De-Passe-42';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function requestCode(User $user): string
    {
        $this->post('/mot-de-passe-oublie', ['email' => $user->email])->assertRedirect(route('password.reset'));
        $code = '';
        Notification::assertSentTo($user, PasswordResetCode::class, function (PasswordResetCode $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    private function change(string $code, string $password = self::NEW_PASSWORD): TestResponse
    {
        return $this->post('/mot-de-passe-oublie/code', ['code' => $code, 'password' => $password, 'password_confirmation' => $password]);
    }

    public function test_a_member_chooses_a_new_password_with_the_code(): void
    {
        $user = User::factory()->create(['email' => 'nour@example.test']);
        DB::table('sessions')->insert(['id' => 'autre-appareil', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->get('/connexion')->assertOk()->assertSee(route('password.request'), false);
        $code = $this->requestCode($user);
        $this->get('/mot-de-passe-oublie/code')->assertOk()->assertSee('nour@example.test');

        // Un mot de passe refusé ne consomme pas le code.
        $this->change($code, 'court')->assertSessionHasErrors('password');
        $this->change($code)->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'autre-appareil']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.password.reset', 'actor_id' => $user->id]);
        $this->assertGuest();
        $this->post('/connexion', ['email' => 'nour@example.test', 'password' => self::NEW_PASSWORD])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_page_never_says_whether_an_account_exists(): void
    {
        $inactive = User::factory()->create(['email' => 'inactif@example.test']);
        $inactive->forceFill(['is_active' => false])->save();

        foreach (['inconnu@example.test', 'inactif@example.test'] as $email) {
            $this->post('/mot-de-passe-oublie', ['email' => $email])->assertRedirect(route('password.reset'))->assertSessionHasNoErrors();
            $this->change('123456')->assertSessionHasErrors(['code' => 'Code incorrect ou expiré. Utilise le dernier code reçu, ou demandes-en un nouveau.']);
        }

        Notification::assertNothingSent();
    }

    public function test_a_code_is_refused_when_wrong_expired_or_meant_for_something_else(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;
        $code = $this->requestCode($user);

        $this->travel(EmailVerificationCodes::VALID_MINUTES + 1)->minutes();
        $this->change($code)->assertSessionHasErrors('code');

        $verification = EmailVerificationCodes::issue($user);
        $this->change($verification)->assertSessionHasErrors('code');

        $reset = EmailVerificationCodes::issue($user, EmailVerificationCodes::PASSWORD);
        foreach (range(1, EmailVerificationCodes::MAX_ATTEMPTS) as $attempt) {
            $this->change('faux')->assertSessionHasErrors('code');
        }
        $this->change($reset)->assertSessionHasErrors('code');
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_requests_are_limited_per_address(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/mot-de-passe-oublie', ['email' => 'nour@example.test'])->assertSessionHasNoErrors();
        }

        $this->post('/mot-de-passe-oublie', ['email' => 'NOUR@example.test'])->assertSessionHasErrors('email');
    }

    public function test_the_page_stays_open_before_the_launch(): void
    {
        LaunchGate::save(['enabled' => true, 'include_site' => true, 'include_app' => true, 'launch_at' => now()->addDays(10)->format('Y-m-d H:i')]);

        $this->get('/mot-de-passe-oublie')->assertOk();
        $this->get('/mot-de-passe-oublie/code')->assertRedirect(route('password.request'));
        $this->get('/inscription')->assertStatus(503);
    }
}
