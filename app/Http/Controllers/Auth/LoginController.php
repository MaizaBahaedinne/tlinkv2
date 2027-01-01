<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\ShowcaseAccount;
use App\Support\Showcases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('auth.login');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authenticate($request, 'Identifiants invalides.');

        return redirect()->intended(route('home'));
    }

    /**
     * Ouvre la session, pour T.Link comme pour la page de connexion d'un projet.
     *
     * @param  array<string, string>  $messages
     * @param  array<string, string>  $attributes
     *
     * @throws ValidationException
     */
    public function authenticate(Request $request, string $refusal, array $messages = [], array $attributes = []): void
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], $messages, $attributes);

        // Un compte desactive (exclu, demissionnaire, supprime) ne peut plus se connecter.
        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => $refusal,
            ]);
        }

        $request->session()->regenerate();
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Déconnexion depuis une page vitrine : on reste sur cette page.
        $showcase = $request->input('vitrine');

        return is_string($showcase) && array_key_exists($showcase, Showcases::all())
            ? redirect()->to(Showcases::url($showcase, ShowcaseAccount::locale($request)))
            : redirect()->route('site.root');
    }
}
