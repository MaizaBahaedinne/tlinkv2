<?php

namespace App\Providers;

use App\Models\AppNotification;
use App\Models\MailLog;
use App\Models\Mandate;
use App\Models\Membership;
use App\Models\OrgAssignment;
use App\Support\AdminContext;
use App\Support\AdminMenu;
use App\Support\Cards\MemberCards;
use App\Support\Challenges\Challenges;
use App\Support\Challenges\MyTasks;
use App\Support\Gamification\ActivityCatalog;
use App\Support\MailSettings;
use App\Support\Mentoring\Mentoring;
use App\Support\Messenger\Messenger;
use App\Support\MyOffice;
use App\Support\MyOfficeSpace;
use App\Support\PositionMemberships;
use App\Support\RoleSimulator;
use App\Support\Store\StoreCart;
use App\Support\Store\StoreSettings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Boîtes d'envoi enregistrées en administration (Messagerie) : elles priment sur le .env quand elles sont actives.
        MailSettings::apply();

        // Journal des e-mails (Admin > Messagerie > Journal) : une ligne par destinataire, confirmée à l'envoi.
        Event::listen(MessageSending::class, [MailLog::class, 'recordSending']);
        Event::listen(MessageSent::class, [MailLog::class, 'recordSent']);

        // Badges : le recalcul se déclenche à l'enregistrement des modèles listés dans le catalogue d'activités.
        ActivityCatalog::listen();

        // Cartes de membre : émises à la validation d'une adhésion, renouvelées ou expirées au changement de mandat.
        // Une erreur de synchronisation est journalisée mais ne doit jamais bloquer la validation d'une adhésion.
        Membership::saved(fn (Membership $membership) => rescue(fn () => MemberCards::sync($membership->user_id)));
        // Titulaire d'un poste du mandat en cours = adhérent validé de ce mandat.
        OrgAssignment::saved(function (OrgAssignment $assignment): void {
            $userId = $assignment->person?->user_id;

            if ($userId !== null) {
                rescue(fn () => PositionMemberships::sync((int) $userId));
            }
        });
        Mandate::saved(function (Mandate $mandate): void {
            if ($mandate->wasRecentlyCreated || $mandate->wasChanged('status')) {
                rescue(fn () => PositionMemberships::sync());
                rescue(fn () => MemberCards::sync());
            }
        });

        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip();

            return [
                Limit::perMinute(120)->by($key),
            ];
        });

        // Connexion (formulaire et API, compteur commun) : contre les essais de mots de passe. La limite par adresse IP reste large,
        // car tout un campus peut partager la même.
        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $account = is_string($email) ? Str::lower(trim($email)) : '';
            $refuse = function (Request $request, array $headers) {
                $message = 'Trop de tentatives de connexion. Réessaie dans '.($headers['Retry-After'] ?? 60).' secondes.';

                return $request->expectsJson() || $request->is('api/*')
                    ? response()->json(['message' => $message], 429, $headers)
                    : back(fallback: route('login'))->withInput($request->only('email'))->withErrors(['email' => $message]);
            };

            return [
                Limit::perMinute(5)->by('account:'.$account.'|'.$request->ip())->response($refuse),
                Limit::perMinute(60)->by('ip:'.$request->ip())->response($refuse),
            ];
        });

        // Mot de passe oublié : peu d'envois par adresse e-mail (boîte du membre épargnée, codes impossibles à deviner), davantage par connexion.
        RateLimiter::for('password-code', function (Request $request): array {
            $email = $request->input('email');
            $account = is_string($email) ? Str::lower(trim($email)) : '';
            $refuse = fn (Request $request, array $headers) => redirect()->route('password.request')->withInput($request->only('email'))
                ->withErrors(['email' => 'Trop de demandes. Réessaie dans '.max(1, (int) ceil(($headers['Retry-After'] ?? 60) / 60)).' min.']);

            return [
                Limit::perHour(5)->by('password-account:'.$account)->response($refuse),
                Limit::perHour(60)->by('password-ip:'.$request->ip())->response($refuse),
            ];
        });

        // Inscription (formulaire et API) : freine les créations de comptes en série. Limite par adresse IP assez large pour un stand ou un campus.
        RateLimiter::for('register', function (Request $request): array {
            $refuse = function (Request $request, array $headers) {
                $message = 'Trop d’inscriptions depuis cette connexion. Réessaie dans quelques minutes.';

                return $request->expectsJson() || $request->is('api/*')
                    ? response()->json(['message' => $message], 429, $headers)
                    : back(fallback: route('register'))->withInput($request->only('first_name', 'last_name', 'email'))->withErrors(['email' => $message]);
            };

            return [
                Limit::perMinute(30)->by('register-minute:'.$request->ip())->response($refuse),
                Limit::perHour(300)->by('register-hour:'.$request->ip())->response($refuse),
            ];
        });

        // Limiteurs nommés : un « throttle:N,M » sans nom partage un seul compteur par utilisateur entre toutes les routes,
        // ce qui provoquait des 429 sur les actions ponctuelles à cause de l'interrogation continue de la messagerie.
        foreach ([
            'messenger-poll' => 240,
            'messenger-action' => 120,
            'messenger-start' => 30,
            'mentoring-submit' => 10,
            'mentoring-action' => 60,
            'search-suggest' => 60,
            'academy-action' => 20,
            'academy-quiz' => 30,
            'store-action' => 60,
            'certificate-check' => 60,
            'office-assign' => 30,
            'password-change' => 30,
        ] as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($perMinute)
                ->by($request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip()));
        }

        View::composer('admin.layouts.app', function ($view): void {
            $request = request();

            if ($request->user()) {
                $context = AdminContext::of($request);
                $view->with('adminUser', $request->user());
                $view->with('adminNav', AdminMenu::build($context));
                $view->with('adminPages', collect(AdminMenu::pages($context))->flatMap(fn (array $group): array => array_map(
                    fn (array $item): array => ['label' => $item['label'], 'detail' => $group['title'], 'url' => route($item['route'])],
                    $group['items'],
                ))->all());
            }
        });

        // Les liens « Administration » de l'application suivent les mêmes droits que le menu admin.
        View::composer(['app', 'profile.show', 'partials.app-header'], function ($view): void {
            $request = request();

            $view->with('canAdmin', $request->user() !== null && AdminMenu::hasAccess(AdminContext::of($request)));
            $view->with('canSimulate', $request->user() !== null && RoleSimulator::available($request->user()));
            $view->with('hasOffice', $request->user() !== null && MyOffice::enabled() && (MyOffice::holdsPosition($request->user()) || MyOfficeSpace::hasActivity($request->user())));
            // Parrainage (menu du compte) : réservé aux membres qui occupent un poste.
            $view->with('canSponsor', $request->user() !== null && MyOffice::holdsPosition($request->user()));
        });

        // Pastille de notifications non lues de la barre de navigation T.Link.
        View::composer('partials.app-header', function ($view): void {
            $user = request()->user();

            $view->with('unreadNotifications', $user === null ? 0 : AppNotification::query()->where('user_id', $user->id)->whereNull('read_at')->count());

            // T.Link Messenger : lien et pastille des messages non lus (uniquement si la messagerie est ouverte).
            $messengerOpen = $user !== null && Messenger::enabled();
            $view->with('messengerEnabled', $messengerOpen);
            $view->with('unreadMessages', $messengerOpen ? Messenger::unreadCount($user) : 0);

            // Mentorat : entrée de la navigation (uniquement si le module est ouvert).
            $view->with('mentoringEnabled', $user !== null && Mentoring::enabled());

            // Défis et activités des clubs : entrée de la navigation (module actif).
            $view->with('challengesEnabled', $user !== null && Challenges::enabled());

            // Mes tâches : icône toujours présente, pastille pour les affectations non vues.
            $myTasks = ($user !== null && Schema::hasTable('activity_task_assignees')) ? MyTasks::counts($user) : ['total' => 0, 'unseen' => 0];
            $view->with('myTasksTotal', $myTasks['total']);
            $view->with('myTasksUnseen', $myTasks['unseen']);

            // Tunivisions Stores : entrée de la navigation (uniquement si la boutique est ouverte) et pastille du panier.
            $storeOpen = $user !== null && StoreSettings::enabled();
            $view->with('storeEnabled', $storeOpen);
            $view->with('storeCartCount', $storeOpen ? StoreCart::count($user) : 0);
        });
    }
}
