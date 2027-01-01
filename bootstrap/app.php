<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\LaunchCountdown;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ErrorReport;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->prepend(\App\Http\Middleware\CanonicalSiteHost::class);
        // Compte a rebours de lancement : ferme le site (web + API) aux non-administrateurs globaux jusqu'a la date choisie.
        $middleware->web(append: [\App\Http\Middleware\IsolateSections::class, \App\Http\Middleware\ApplyRoleSimulation::class, LaunchCountdown::class, \App\Http\Middleware\EnsureOnboardingComplete::class]);
        // Le cloisonnement passe avant l'authentification : un visiteur non connecté ne doit pas être renvoyé vers /connexion depuis une page qui n'existe pas sur cet hôte.
        $middleware->prependToPriorityList(before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class, prepend: \App\Http\Middleware\IsolateSections::class);
        $middleware->api(append: [LaunchCountdown::class, \App\Http\Middleware\EnsureOnboardingComplete::class]);
        // Un utilisateur deja connecte qui ouvre /connexion ou /inscription arrive sur l'accueil de son application, pas sur la vitrine.
        $middleware->redirectUsersTo(fn (Request $request) => \App\Support\Domains::homeUrl($request));
        $middleware->alias([
            'admin.can' => EnsureAdminAccess::class,
            'admin.module' => \App\Http\Middleware\EnsureModuleAccess::class,
            'store.open' => \App\Http\Middleware\EnsureStoreOpen::class,
            'challenges.open' => \App\Http\Middleware\EnsureChallengesOpen::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Chaque erreur rapportée porte la référence affichée au membre : l'administrateur la retrouve dans les logs.
        $exceptions->context(fn () => ErrorReport::logContext());
        // Un envoi d'e-mail qui échoue (serveur SMTP, identifiants…) est marqué en échec dans le journal de la messagerie.
        $exceptions->report(function (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $exception): void {
            \App\Models\MailLog::failInFlight($exception);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
