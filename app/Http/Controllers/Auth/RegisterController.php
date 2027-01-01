<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\User;
use App\Rules\PersonName;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /** Temps minimal (en secondes) entre l'ouverture du formulaire et son envoi : un robot répond plus vite qu'une personne. */
    public const MIN_SECONDS = 3;

    public function show(Request $request): View
    {
        self::markOpened($request);

        return view('auth.register');
    }

    /** Heure d'ouverture du formulaire, contrôlée à l'envoi. */
    public static function markOpened(Request $request): void
    {
        if (! $request->session()->has('register_opened_at')) {
            $request->session()->put('register_opened_at', now()->getTimestamp());
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $this->createAccount($request, 'Ton inscription n’a pas pu être envoyée. Attends quelques secondes, puis réessaie.');

        return redirect()->route('home');
    }

    /**
     * Crée le compte et ouvre la session, pour T.Link comme pour la page d'inscription d'un projet.
     *
     * @param  array<string, string>  $messages
     * @param  array<string, string>  $attributes
     *
     * @throws ValidationException
     */
    public function createAccount(Request $request, string $refusal, array $messages = [], array $attributes = []): void
    {
        $this->refuseRobots($request, $refusal);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120', new PersonName],
            'last_name' => ['required', 'string', 'max:120', new PersonName],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], $messages, $attributes);

        $user = User::query()->create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        Profile::query()->create([
            'user_id' => $user->id,
            'headline' => 'Nouveau membre Fondation Tunivisions',
        ]);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->forget('register_opened_at');
    }

    /** Champ piège rempli, formulaire jamais ouvert ou envoyé trop vite : inscription refusée, avec un message utile à une vraie personne. */
    private function refuseRobots(Request $request, string $refusal): void
    {
        $openedAt = $request->session()->get('register_opened_at');

        if ($request->filled('website') || ! is_int($openedAt) || now()->getTimestamp() - $openedAt < self::MIN_SECONDS) {
            throw ValidationException::withMessages(['email' => $refusal]);
        }
    }
}
