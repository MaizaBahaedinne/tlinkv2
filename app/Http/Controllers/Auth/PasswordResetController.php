<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordResetCode;
use App\Support\AuditLogger;
use App\Support\EmailVerificationCodes;
use App\Support\ShowcaseAccount;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Mot de passe oublié : un code à 6 chiffres envoyé à l'adresse du compte permet d'en choisir un nouveau.
 * Les réponses sont les mêmes que l'adresse ait un compte ou non : la page ne dit jamais qui est inscrit.
 */
class PasswordResetController extends Controller
{
    private const SESSION_KEY = 'password_reset_email';

    public function show(Request $request): View
    {
        ShowcaseAccount::remember($request);

        return view('auth.forgot-password');
    }

    public function send(Request $request): RedirectResponse
    {
        $email = $request->validate(['email' => ['required', 'string', 'email', 'max:255']])['email'];
        $request->session()->put(self::SESSION_KEY, $email);

        // Envoi après la réponse : sa durée ne révèle pas non plus si le compte existe.
        defer(function () use ($email): void {
            $user = $this->account($email);

            if ($user !== null) {
                rescue(fn () => $user->notify(new PasswordResetCode(EmailVerificationCodes::issue($user, EmailVerificationCodes::PASSWORD))));
            }
        });

        return redirect()->route('password.reset');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEY);

        return is_string($email)
            ? view('auth.reset-password', ['email' => $email, 'minutes' => EmailVerificationCodes::VALID_MINUTES])
            : redirect()->route('password.request');
    }

    public function update(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEY);

        if (! is_string($email)) {
            return redirect()->route('password.request');
        }

        // Le mot de passe est contrôlé avant le code, qui ne sert qu'une fois.
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $this->account($email);

        if ($user === null || EmailVerificationCodes::check($user, $data['code'], EmailVerificationCodes::PASSWORD) !== EmailVerificationCodes::OK) {
            throw ValidationException::withMessages(['code' => 'Code incorrect ou expiré. Utilise le dernier code reçu, ou demandes-en un nouveau.']);
        }

        // Toutes les connexions ouvertes sont fermées : si quelqu'un d'autre utilisait le compte, il en sort.
        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();

        $request->session()->forget(self::SESSION_KEY);
        event(new PasswordReset($user));
        AuditLogger::record($user->id, 'auth.password.reset', User::class, $user->id, [], $request->ip());

        return redirect()->to(ShowcaseAccount::returnUrl())->with('status', 'Ton mot de passe est changé. Connecte-toi avec le nouveau.')->withInput(['email' => $email]);
    }

    private function account(string $email): ?User
    {
        return User::query()->where('email', $email)->where('is_active', true)->first();
    }
}
