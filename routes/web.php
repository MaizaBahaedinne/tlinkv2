<?php

use App\Http\Controllers\AcademyController;
use App\Http\Controllers\AcademyQuizController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AppManifestController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NativeAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ShowcaseAuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\EventCompletionController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HistoryOnboardingController;
use App\Http\Controllers\IdentityVerificationController;
use App\Http\Controllers\InfoSessionController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\MarketingAccessController;
use App\Http\Controllers\MemberCardController;
use App\Http\Controllers\MemberEventController;
use App\Http\Controllers\MemberProfileController;
use App\Http\Controllers\MembershipRequestController;
use App\Http\Controllers\MentoringController;
use App\Http\Controllers\MessengerController;
use App\Http\Controllers\MyMeetingsController;
use App\Http\Controllers\MyOfficeController;
use App\Http\Controllers\NotificationPageController;
use App\Http\Controllers\OrgChartController;
use App\Http\Controllers\PositionJoinController;
use App\Http\Controllers\PrivateMediaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushDeviceController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShowcaseController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\SponsorshipController;
use App\Http\Controllers\StoreCartController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\StoreOrderController;
use App\Http\Controllers\StoreReviewController;
use App\Http\Controllers\StoryController;
use App\Http\Controllers\WebmailController;
use App\Http\Controllers\WebPushController;
use App\Support\ClubPage;
use App\Support\Domains;
use App\Support\OrgChart\ClubTemplates;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Support\Facades\Route;

// Site vitrine de la Fondation : racine du site (/ puis /fr, /ar, /en).
require base_path('routes/site.php');

// À l'adresse d'une vitrine : sa connexion, son inscription et son résumé pour les assistants IA.
$showcasePages = function (string $showcase, bool $signIn = true): void {
    if ($signIn) {
        Route::get('/connexion', [ShowcaseAuthController::class, 'login'])->defaults('showcase', $showcase)->name('showcase.login.on.'.$showcase);
        Route::post('/connexion', [ShowcaseAuthController::class, 'storeLogin'])->defaults('showcase', $showcase)->middleware('throttle:login')->name('showcase.login.store.on.'.$showcase);
        Route::get('/inscription', [ShowcaseAuthController::class, 'register'])->defaults('showcase', $showcase)->name('showcase.register.on.'.$showcase);
        Route::post('/inscription', [ShowcaseAuthController::class, 'storeAccount'])->defaults('showcase', $showcase)->middleware('throttle:register')->name('showcase.register.store.on.'.$showcase);
    }

    Route::get('/llms.txt', [SeoController::class, 'showcaseLlms'])->defaults('showcase', $showcase)->name('seo.llms.'.$showcase);
};

// Pages vitrines publiques : à la racine de leur sous-domaine pour Store et Academy, sous /presentation sinon. Chacune a une adresse
// par langue. Déclarées avant la racine de T.Link, qui ne doit pas répondre à leur place.
foreach (['store' => '/boutique', 'academy' => '/academy', 'messenger' => '/messagerie', 'app' => ''] as $section => $prefix) {
    $hasHost = Domains::host($section) !== null;
    $base = ($hasHost ? '' : $prefix).'/presentation';
    $showcase = $section === 'app' ? 'tlink' : $section;

    Domains::on($section)->group(function () use ($section, $hasHost, $base, $showcase, $showcasePages): void {
        Route::get($hasHost && in_array($section, ['store', 'academy'], true) ? '/' : $base, [ShowcaseController::class, 'show'])->defaults('showcase', $showcase)->name($section.'.showcase');
        Route::get($base.'/{locale}', [ShowcaseController::class, 'show'])->whereIn('locale', array_keys(config('site.locales')))->defaults('showcase', $showcase)->name($section.'.showcase.locale');

        // Store, Academy et Messenger ont leur propre page de connexion ; T.Link garde la sienne.
        if ($hasHost) {
            $showcasePages($showcase, $section !== 'app');
        }
    });
}

// Projets qui ont leur propre adresse (DOMAIN_PROJECTS).
foreach (Domains::projectHosts() as $showcase => $host) {
    Route::domain($host)->group(function () use ($showcase, $showcasePages): void {
        Route::get('/', [ShowcaseController::class, 'show'])->defaults('showcase', $showcase)->name('projects.'.$showcase.'.showcase');
        Route::get('/{locale}', [ShowcaseController::class, 'show'])->whereIn('locale', array_keys(config('site.locales')))->defaults('showcase', $showcase)->name('projects.'.$showcase.'.showcase.locale');
        $showcasePages($showcase);
    });
}

Route::post('/vitrine/{showcase}/contact', [ShowcaseController::class, 'contact'])->where('showcase', '[a-z0-9-]+')->middleware('throttle:5,10')->name('showcase.contact');
// Image de partage (Open Graph) d'une vitrine.
Route::get('/vitrine/{showcase}/partage.jpg', [ShowcaseController::class, 'image'])->where('showcase', '[a-z0-9-]+')->name('showcase.image');

// Connexion et inscription d'une vitrine qui n'a pas sa propre adresse.
Route::where(['showcase' => '[a-z0-9-]+'])->name('showcase.')->group(function (): void {
    Route::get('/connexion/{showcase}', [ShowcaseAuthController::class, 'login'])->name('login');
    Route::post('/connexion/{showcase}', [ShowcaseAuthController::class, 'storeLogin'])->middleware('throttle:login')->name('login.store');
    Route::get('/inscription/{showcase}', [ShowcaseAuthController::class, 'register'])->name('register');
    Route::post('/inscription/{showcase}', [ShowcaseAuthController::class, 'storeAccount'])->middleware('throttle:register')->name('register.store');
});

// Racine de l'hôte Webmail : directement la boîte de réception.
if (Domains::host('webmail') !== null) {
    Route::domain(Domains::host('webmail'))->get('/', fn () => redirect()->route('webmail.index'))->name('webmail.root');
}

// Racine de l'hôte Messenger : la messagerie, ou sa présentation pour un visiteur (déclarée avant la racine de T.Link).
if (Domains::host('messenger') !== null) {
    Route::domain(Domains::host('messenger'))->get('/', [ShowcaseController::class, 'root'])->defaults('showcase', 'messenger')->name('messenger.root');
}

if (Domains::enabled()) {
    // Racine de l'hôte T.Link : le fil d'actualité, ou la présentation de T.Link pour un visiteur.
    Route::get('/', [ShowcaseController::class, 'root'])->defaults('showcase', 'tlink')->name('app.root');
}

// Certificat Academy : page publique, vérifiable grâce à son code.
Domains::on('academy')->get('/certificats/{code}', [AcademyController::class, 'certificate'])->where('code', 'TA-[A-Z0-9]{10}')->middleware('throttle:certificate-check')->name('academy.certificate');

// Lien d'inscription direct d'un poste de l'organigramme (public : jeton non devinable, candidature a valider).
Route::get('/rejoindre/{token}', [PositionJoinController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('position.join');
Route::post('/rejoindre/{token}', [PositionJoinController::class, 'store'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,10')->name('position.join.store');
// Invitation personnelle envoyée par e-mail : création du compte puis candidature au poste.
Route::get('/invitation/{token}', [PositionJoinController::class, 'showInvitation'])->where('token', '[A-Za-z0-9]{40}')->name('position.invitation');
Route::post('/invitation/{token}', [PositionJoinController::class, 'storeInvitation'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,10')->name('position.invitation.store');

// Inscrits importés d'un événement : chacun ouvre sa fiche avec son lien personnel signé et la complète (public, limité en débit).
Route::prefix('inscription-evenement/{event}')->whereNumber('event')->group(function (): void {
    Route::get('/', [EventCompletionController::class, 'show'])->name('event.complete');
    // Les paramètres de suivi ajoutés par les messageries et les réseaux ne doivent pas invalider le lien.
    Route::get('/fiche/{entry}', [EventCompletionController::class, 'open'])->whereNumber('entry')
        ->middleware([ValidateSignature::relative(['fbclid', 'gclid', 'utm_source', 'utm_medium', 'utm_campaign']), 'throttle:30,1'])->name('event.complete.open');
    Route::post('/changer', [EventCompletionController::class, 'forget'])->name('event.complete.forget');
    Route::get('/postes', [EventCompletionController::class, 'positions'])->middleware('throttle:60,1')->name('event.complete.positions');
    Route::post('/', [EventCompletionController::class, 'store'])->middleware('throttle:10,10')->name('event.complete.store');
});

// Identité installable de chaque sous-domaine (nom, logo) et liens vérifiés Android (ouvrir l'application installée).
Route::get('/manifest.webmanifest', [AppManifestController::class, 'manifest'])->name('manifest');
Route::get('/.well-known/assetlinks.json', [AppManifestController::class, 'assetLinks'])->name('well-known.assetlinks');

// Connexion des applications mobiles par le navigateur du téléphone (voir NativeAuthController).
Route::get('/auth/native/start', [NativeAuthController::class, 'start'])->middleware('throttle:30,1')->name('native.start');
Route::get('/auth/native/{token}', [NativeAuthController::class, 'consume'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:30,1')->name('native.consume');

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', [LoginController::class, 'show'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::get('/inscription', [RegisterController::class, 'show'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'store'])->middleware('throttle:register')->name('register.store');

    // Mot de passe oublié : code à 6 chiffres envoyé par e-mail.
    Route::get('/mot-de-passe-oublie', [PasswordResetController::class, 'show'])->name('password.request');
    Route::post('/mot-de-passe-oublie', [PasswordResetController::class, 'send'])->middleware('throttle:password-code')->name('password.email');
    Route::get('/mot-de-passe-oublie/code', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/mot-de-passe-oublie/code', [PasswordResetController::class, 'update'])->middleware('throttle:password-change')->name('password.update');

    // Connexion / inscription via un compte Google.
    Route::get('/auth/{provider}/redirect', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');
});

Route::post('/deconnexion', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::post('/impersonation/quitter', [Admin\ImpersonationController::class, 'stop'])
    ->middleware('auth')
    ->name('impersonation.stop');

Route::post('/simulation/quitter', [Admin\RoleSimulatorController::class, 'stop'])
    ->middleware('auth')
    ->name('simulation.stop');

// Simulateur de rôles : réservé aux administrateurs globaux et aux comptes qu'ils autorisent (contrôle dans le contrôleur,
// car un compte autorisé n'a pas forcément de droit d'administration).
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('simulateur', [Admin\RoleSimulatorController::class, 'index'])->name('simulator.index');
    Route::post('simulateur/acces', [Admin\RoleSimulatorController::class, 'grantAccess'])->name('simulator.access.store');
    Route::delete('simulateur/acces/{user}', [Admin\RoleSimulatorController::class, 'revokeAccess'])->whereNumber('user')->name('simulator.access.destroy');
    Route::post('simulateur/{node}', [Admin\RoleSimulatorController::class, 'start'])->whereNumber('node')->name('simulator.start');
});

// Gestion d'un événement (billetterie, programme, intervenants, sponsors, paiements, équipe OC) : les droits viennent du poste
// (responsable de l'organisation) ou du rôle dans l'équipe OC de l'événement — contrôlés dans les contrôleurs (EventAccess).
Route::middleware('auth')->prefix('admin')->name('admin.events.')->group(function (): void {
    Route::get('mes-evenements', [Admin\Events\EventOverviewController::class, 'mine'])->name('oc');

    Route::prefix('evenements/{event}')->whereNumber('event')->group(function (): void {
        Route::get('apercu', [Admin\Events\EventOverviewController::class, 'overview'])->name('overview');
        Route::get('inscriptions', [Admin\Events\EventOverviewController::class, 'registrations'])->name('registrations');

        Route::get('billetterie', [Admin\Events\EventTicketController::class, 'index'])->name('tickets.index');
        Route::post('billetterie', [Admin\Events\EventTicketController::class, 'store'])->name('tickets.store');
        Route::put('billetterie/{release}', [Admin\Events\EventTicketController::class, 'update'])->whereNumber('release')->name('tickets.update');
        Route::delete('billetterie/{release}', [Admin\Events\EventTicketController::class, 'destroy'])->whereNumber('release')->name('tickets.destroy');

        Route::get('programme', [Admin\Events\EventProgramController::class, 'index'])->name('program.index');
        Route::post('programme', [Admin\Events\EventProgramController::class, 'store'])->name('program.store');
        Route::put('programme/{session}', [Admin\Events\EventProgramController::class, 'update'])->whereNumber('session')->name('program.update');
        Route::delete('programme/{session}', [Admin\Events\EventProgramController::class, 'destroy'])->whereNumber('session')->name('program.destroy');

        Route::get('intervenants', [Admin\Events\EventSpeakerController::class, 'index'])->name('speakers.index');
        Route::post('intervenants', [Admin\Events\EventSpeakerController::class, 'store'])->name('speakers.store');
        Route::put('intervenants/{speaker}', [Admin\Events\EventSpeakerController::class, 'update'])->whereNumber('speaker')->name('speakers.update');
        Route::delete('intervenants/{speaker}', [Admin\Events\EventSpeakerController::class, 'destroy'])->whereNumber('speaker')->name('speakers.destroy');

        Route::get('sponsors', [Admin\Events\EventSponsorController::class, 'index'])->name('sponsors.index');
        Route::post('sponsors/niveaux', [Admin\Events\EventSponsorController::class, 'storeLevel'])->name('sponsors.levels.store');
        Route::put('sponsors/niveaux/{level}', [Admin\Events\EventSponsorController::class, 'updateLevel'])->whereNumber('level')->name('sponsors.levels.update');
        Route::delete('sponsors/niveaux/{level}', [Admin\Events\EventSponsorController::class, 'destroyLevel'])->whereNumber('level')->name('sponsors.levels.destroy');
        Route::post('sponsors', [Admin\Events\EventSponsorController::class, 'store'])->name('sponsors.store');
        Route::put('sponsors/{sponsor}', [Admin\Events\EventSponsorController::class, 'update'])->whereNumber('sponsor')->name('sponsors.update');
        Route::delete('sponsors/{sponsor}', [Admin\Events\EventSponsorController::class, 'destroy'])->whereNumber('sponsor')->name('sponsors.destroy');

        Route::get('paiements', [Admin\Events\EventPaymentController::class, 'index'])->name('payments.index');
        Route::put('paiements/moyens', [Admin\Events\EventPaymentController::class, 'updateMethods'])->name('payments.methods');
        Route::post('paiements', [Admin\Events\EventPaymentController::class, 'store'])->name('payments.store');
        Route::post('paiements/{payment}/valider', [Admin\Events\EventPaymentController::class, 'validatePayment'])->whereNumber('payment')->name('payments.validate');
        Route::post('paiements/{payment}/rejeter', [Admin\Events\EventPaymentController::class, 'reject'])->whereNumber('payment')->name('payments.reject');
        Route::get('paiements/{payment}/preuve', [Admin\Events\EventPaymentController::class, 'proof'])->whereNumber('payment')->name('payments.proof');

        Route::get('equipe', [Admin\Events\EventTeamController::class, 'index'])->name('team.index');
        Route::get('equipe/membres', [Admin\Events\EventTeamController::class, 'search'])->middleware('throttle:60,1')->name('team.search');
        Route::post('equipe', [Admin\Events\EventTeamController::class, 'store'])->name('team.store');
        Route::put('equipe/{member}', [Admin\Events\EventTeamController::class, 'update'])->whereNumber('member')->name('team.update');
        Route::delete('equipe/{member}', [Admin\Events\EventTeamController::class, 'destroy'])->whereNumber('member')->name('team.destroy');

        $transport = Admin\Events\EventTransportController::class;
        Route::get('transport', [$transport, 'index'])->name('transport.index');
        Route::get('transport/membres', [$transport, 'search'])->middleware('throttle:60,1')->name('transport.search');
        Route::post('transport/regions', [$transport, 'storeRegion'])->name('transport.regions.store');
        Route::delete('transport/regions/{region}', [$transport, 'destroyRegion'])->whereNumber('region')->name('transport.regions.destroy');
        Route::post('transport/points', [$transport, 'storePoint'])->name('transport.points.store');
        Route::put('transport/points/{point}', [$transport, 'updatePoint'])->whereNumber('point')->name('transport.points.update');
        Route::delete('transport/points/{point}', [$transport, 'destroyPoint'])->whereNumber('point')->name('transport.points.destroy');
        Route::post('transport/bus', [$transport, 'storeBus'])->name('transport.bus.store');
        Route::get('transport/bus/{bus}', [$transport, 'bus'])->whereNumber('bus')->name('transport.bus.show');
        Route::put('transport/bus/{bus}', [$transport, 'updateBus'])->whereNumber('bus')->name('transport.bus.update');
        Route::delete('transport/bus/{bus}', [$transport, 'destroyBus'])->whereNumber('bus')->name('transport.bus.destroy');
        Route::post('transport/bus/{bus}/arrets', [$transport, 'storeStop'])->whereNumber('bus')->name('transport.stops.store');
        Route::put('transport/arrets/{stop}', [$transport, 'updateStop'])->whereNumber('stop')->name('transport.stops.update');
        Route::delete('transport/arrets/{stop}', [$transport, 'destroyStop'])->whereNumber('stop')->name('transport.stops.destroy');
        Route::post('transport/bus/{bus}/responsables', [$transport, 'storeManager'])->whereNumber('bus')->name('transport.managers.store');
        Route::delete('transport/responsables/{manager}', [$transport, 'destroyManager'])->whereNumber('manager')->name('transport.managers.destroy');
        Route::patch('transport/reservations/{booking}/presence', [$transport, 'presence'])->whereNumber('booking')->name('transport.presence');
        Route::post('transport/bus/{bus}/message', [$transport, 'message'])->whereNumber('bus')->middleware('throttle:20,1')->name('transport.message');
        Route::patch('transport/bus/{bus}/reservations/{booking}/affectation', [$transport, 'assign'])->whereNumber('bus')->whereNumber('booking')->name('transport.assign');
        Route::post('transport/bus/{bus}/reservations/{booking}/prise-en-charge', [$transport, 'claim'])->whereNumber('bus')->whereNumber('booking')->name('transport.claim');
    });
});

Route::get('/posts/attachments/{attachment}', [FeedController::class, 'showAttachment'])
    ->name('posts.attachments.show');

Route::middleware('auth')->group(function (): void {
    // Parcours d'intégration : hub, confirmation de l'e-mail (code à 6 chiffres), renvoi et correction de l'adresse.
    Route::get('/integration', [IntegrationController::class, 'show'])->name('integration.show');
    Route::post('/email/verifier', [IntegrationController::class, 'verify'])->middleware('throttle:10,1')->name('verification.verify');
    Route::post('/email/verification', [IntegrationController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');
    Route::post('/integration/email', [IntegrationController::class, 'changeEmail'])->middleware('throttle:3,10')->name('integration.email');
    Route::post('/integration/profil', [IntegrationController::class, 'saveProfile'])->middleware('throttle:30,10')->name('integration.profile');
    Route::post('/integration/statut', [IntegrationController::class, 'saveStatus'])->middleware('throttle:30,10')->name('integration.status');

    // Fil d'actualite de l'application T.Link (reserve aux membres connectes).
    Route::get('/feed', [FeedController::class, 'index'])->name('home');
    Route::get('/feed/posts', [FeedController::class, 'latest'])->middleware('throttle:60,1')->name('feed.posts');
    Route::get('/feed/posts/{post}/precedentes', [FeedController::class, 'older'])->whereNumber('post')->middleware('throttle:60,1')->name('feed.older');
    Route::post('/posts/{post}/view', [FeedController::class, 'view'])->name('posts.view');

    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');

    // Événements : inscription par release, paiement avec preuve, étapes du programme.
    Route::prefix('evenement/{event}')->whereNumber('event')->name('member.events.')->group(function (): void {
        Route::get('/', [MemberEventController::class, 'show'])->name('show');
        Route::post('inscription', [MemberEventController::class, 'register'])->middleware('throttle:20,1')->name('register');
        Route::delete('inscription', [MemberEventController::class, 'cancel'])->name('cancel');
        Route::post('paiement', [MemberEventController::class, 'pay'])->middleware('throttle:10,1')->name('pay');
        Route::post('etapes/{session}', [MemberEventController::class, 'registerSession'])->whereNumber('session')->name('sessions.register');
        Route::delete('etapes/{session}', [MemberEventController::class, 'cancelSession'])->whereNumber('session')->name('sessions.cancel');
        Route::post('transport', [MemberEventController::class, 'saveTransport'])->name('transport');
    });
    Route::get('/badges', [BadgeController::class, 'index'])->name('badges.index');

    // Mes adhésions : suivi et demande d'adhésion à une entité ou à un club.
    Route::get('/adhesions', [MembershipRequestController::class, 'index'])->name('memberships.index');
    Route::post('/adhesions', [MembershipRequestController::class, 'store'])->middleware('throttle:10,10')->name('memberships.store');
    Route::delete('/adhesions/{membership}', [MembershipRequestController::class, 'destroy'])->name('memberships.destroy');
    Route::get('/adhesions/postes', [MembershipRequestController::class, 'positions'])->name('memberships.positions');
    Route::post('/adhesions/mandats', [MembershipRequestController::class, 'storePast'])->middleware('throttle:20,10')->name('memberships.past');
    Route::delete('/adhesions/mandats/{participation}', [MembershipRequestController::class, 'destroyPast'])->name('memberships.past.destroy');

    // Ma carte de membre : une par adhésion validée et par mandat, avec un QR code qui change toutes les 30 secondes.
    Route::get('/ma-carte', [MemberCardController::class, 'show'])->name('card.show');
    Route::get('/ma-carte/{card}/code', [MemberCardController::class, 'code'])->whereNumber('card')->middleware('throttle:120,1')->name('card.code');

    // Parrainage : appeler des personnes vers les postes situés sous le mien (lien, QR code ou e-mail).
    Route::get('/parrainage', [SponsorshipController::class, 'index'])->name('sponsorship.index');
    Route::post('/parrainage/postes/{node}/invitation', [SponsorshipController::class, 'invite'])->whereNumber('node')->middleware('throttle:20,10')->name('sponsorship.invite');

    // Guides d'utilisation : bibliothèque de guides animés pas à pas, avec suivi de la progression.
    Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
    Route::get('/guides/{slug}', [GuideController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('guides.show');
    Route::post('/guides/{slug}/progression', [GuideController::class, 'progress'])->where('slug', '[a-z0-9\-]+')->middleware('throttle:120,1')->name('guides.progress');

    // Tunivisions Stores : boutique, panier, commande, suivi et retours (fermée tant que l'administration ne l'ouvre pas).
    Domains::on('store')->prefix('boutique')->name('store.')->middleware('store.open')->group(function (): void {
        Route::get('/', [StoreController::class, 'index'])->name('index');
        Route::get('/articles/{product:slug}', [StoreController::class, 'showProduct'])->name('products.show');
        Route::post('/articles/{product:slug}/avis', [StoreReviewController::class, 'store'])->middleware('throttle:store-action')->name('reviews.store');
        Route::get('/packs/{pack:slug}', [StoreController::class, 'showPack'])->name('packs.show');
        Route::get('/panier', [StoreCartController::class, 'index'])->name('cart.index');
        Route::post('/panier/articles', [StoreCartController::class, 'addProduct'])->middleware('throttle:store-action')->name('cart.add');
        Route::post('/panier/packs/{pack}', [StoreCartController::class, 'addPack'])->whereNumber('pack')->middleware('throttle:store-action')->name('cart.add-pack');
        Route::patch('/panier/{item}', [StoreCartController::class, 'update'])->whereNumber('item')->name('cart.update');
        Route::delete('/panier/{item}', [StoreCartController::class, 'remove'])->whereNumber('item')->name('cart.remove');
        Route::get('/commander', [StoreOrderController::class, 'checkout'])->name('checkout');
        Route::post('/commander', [StoreOrderController::class, 'place'])->middleware('throttle:store-action')->name('checkout.place');
        Route::get('/commandes', [StoreOrderController::class, 'index'])->name('orders.index');
        Route::get('/commandes/{order}', [StoreOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
        Route::post('/commandes/{order}/annuler', [StoreOrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
        Route::post('/commandes/{order}/retour', [StoreOrderController::class, 'requestReturn'])->whereNumber('order')->middleware('throttle:store-action')->name('orders.return');
    });

    // Tunivisions Academy : catalogue, cours, leçons, commandes et calendrier.
    Domains::on('academy')->prefix('academy')->name('academy.')->group(function (): void {
        Route::get('/', [AcademyController::class, 'index'])->name('index');
        Route::get('/calendrier', [AcademyController::class, 'calendar'])->name('calendar');
        Route::get('/cours/{course:slug}', [AcademyController::class, 'show'])->name('courses.show');
        Route::post('/cours/{course:slug}/commencer', [AcademyController::class, 'start'])->name('courses.start');
        Route::post('/cours/{course:slug}/acheter', [AcademyController::class, 'buyCourse'])->middleware('throttle:academy-action')->name('courses.buy');
        Route::post('/cours/{course:slug}/avis', [AcademyController::class, 'review'])->middleware('throttle:academy-action')->name('courses.review');
        Route::get('/lecons/{lesson}', [AcademyController::class, 'lesson'])->whereNumber('lesson')->name('lessons.show');
        Route::post('/lecons/{lesson}/terminer', [AcademyController::class, 'complete'])->whereNumber('lesson')->name('lessons.complete');
        Route::post('/abonnements/{plan}/souscrire', [AcademyController::class, 'subscribe'])->whereNumber('plan')->middleware('throttle:academy-action')->name('plans.subscribe');
        Route::get('/commandes/{order}', [AcademyController::class, 'order'])->whereNumber('order')->name('orders.show');
        Route::get('/quiz/{quiz}', [AcademyQuizController::class, 'show'])->whereNumber('quiz')->name('quizzes.show');
        Route::post('/quiz/{quiz}/commencer', [AcademyQuizController::class, 'start'])->whereNumber('quiz')->middleware('throttle:academy-quiz')->name('quizzes.start');
        Route::get('/quiz/tentatives/{attempt}', [AcademyQuizController::class, 'attempt'])->whereNumber('attempt')->name('attempts.show');
        Route::post('/quiz/tentatives/{attempt}', [AcademyQuizController::class, 'submit'])->whereNumber('attempt')->middleware('throttle:academy-quiz')->name('attempts.submit');
    });
    Route::get('/membres/{user}', [MemberProfileController::class, 'show'])->whereNumber('user')->name('member.show');
    Route::get('/membres/{user}/publications', [MemberProfileController::class, 'posts'])->whereNumber('user')->middleware('throttle:60,1')->name('member.posts');

    // Page profil d'un club : onglets chargés à la demande, actualités publiées par le club.
    Route::get('/clubs', [ClubController::class, 'index'])->name('club.index');
    Route::get('/clubs/{club}', [ClubController::class, 'show'])->whereNumber('club')->name('club.show');
    Route::get('/clubs/{club}/onglets/{tab}', [ClubController::class, 'tab'])->whereNumber('club')->whereIn('tab', array_keys(ClubPage::TABS))->name('club.tab');
    Route::post('/clubs/{club}/actualites', [ClubController::class, 'storeNews'])->whereNumber('club')->middleware('throttle:10,10')->name('club.news.store');
    Route::delete('/clubs/{club}/actualites/{news}', [ClubController::class, 'destroyNews'])->whereNumber(['club', 'news'])->name('club.news.destroy');

    // Applications mobiles : enregistrement de l'appareil pour les notifications push.
    Route::post('/appareils', [PushDeviceController::class, 'store'])->middleware('throttle:20,1')->name('devices.store');
    Route::delete('/appareils', [PushDeviceController::class, 'destroy'])->middleware('throttle:20,1')->name('devices.destroy');
    Route::post('/appareils/diagnostic', [PushDeviceController::class, 'diagnostic'])->middleware('throttle:20,1')->name('devices.diagnostic');
    // Notifications push dans le navigateur (Web Push).
    Route::post('/appareils/navigateur', [WebPushController::class, 'store'])->middleware('throttle:20,1')->name('devices.web.store');
    Route::delete('/appareils/navigateur', [WebPushController::class, 'destroy'])->middleware('throttle:20,1')->name('devices.web.destroy');
    Route::post('/appareils/navigateur/test', [WebPushController::class, 'test'])->middleware('throttle:6,1')->name('devices.web.test');

    // T.Link Messenger : messagerie instantanée (pages + JSON interrogé par le navigateur).
    Route::prefix('messagerie')->name('messenger.')->group(function (): void {
        Route::get('/', [MessengerController::class, 'index'])->name('index');
        Route::get('/conversations', [MessengerController::class, 'conversations'])->middleware('throttle:messenger-poll')->name('conversations');
        Route::get('/non-lus', [MessengerController::class, 'unread'])->middleware('throttle:messenger-poll')->name('unread');
        Route::get('/membres', [MessengerController::class, 'members'])->middleware('throttle:messenger-action')->name('members');
        Route::post('/directe/{user}', [MessengerController::class, 'direct'])->whereNumber('user')->middleware('throttle:messenger-start')->name('direct');
        Route::post('/groupes', [MessengerController::class, 'storeGroup'])->middleware('throttle:messenger-start')->name('groups.store');
        Route::post('/bloquer/{user}', [MessengerController::class, 'block'])->whereNumber('user')->name('block');
        Route::delete('/bloquer/{user}', [MessengerController::class, 'unblock'])->whereNumber('user')->name('unblock');
        Route::delete('/messages/{message}', [MessengerController::class, 'destroyMessage'])->whereNumber('message')->name('messages.destroy');
        Route::get('/messages/{message}/image', [MessengerController::class, 'image'])->whereNumber('message')->name('image');
        Route::get('/messages/{message}/audio', [MessengerController::class, 'audio'])->whereNumber('message')->name('audio');
        Route::get('/{conversation}', [MessengerController::class, 'index'])->whereNumber('conversation')->name('show');
        Route::get('/{conversation}/messages', [MessengerController::class, 'messages'])->whereNumber('conversation')->middleware('throttle:messenger-poll')->name('messages');
        Route::post('/{conversation}/messages', [MessengerController::class, 'send'])->whereNumber('conversation')->middleware('throttle:messenger-action')->name('send');
        Route::post('/{conversation}/lu', [MessengerController::class, 'read'])->whereNumber('conversation')->middleware('throttle:messenger-action')->name('read');
        Route::post('/{conversation}/ecriture', [MessengerController::class, 'typing'])->whereNumber('conversation')->middleware('throttle:messenger-action')->name('typing');
        Route::post('/{conversation}/quitter', [MessengerController::class, 'leave'])->whereNumber('conversation')->name('leave');
    });

    // T.Link Webmail : lecture et envoi depuis les boîtes partagées des entités (droits du poste, module « Lecture et envoi »).
    Route::prefix('webmail')->name('webmail.')->group(function (): void {
        Route::get('/', [WebmailController::class, 'index'])->name('index');
        Route::get('/{mailbox}/messages/{uid}', [WebmailController::class, 'show'])->whereNumber(['mailbox', 'uid'])->name('show');
        Route::get('/{mailbox}/messages/{uid}/pieces/{index}', [WebmailController::class, 'attachment'])->whereNumber(['mailbox', 'uid', 'index'])->middleware('throttle:60,1')->name('attachment');
        Route::post('/{mailbox}/messages/{uid}/marquer', [WebmailController::class, 'mark'])->whereNumber(['mailbox', 'uid'])->name('mark');
        Route::post('/{mailbox}/messages/{uid}/deplacer', [WebmailController::class, 'move'])->whereNumber(['mailbox', 'uid'])->name('move');
        Route::post('/{mailbox}/messages/{uid}/etiquettes', [WebmailController::class, 'tag'])->whereNumber(['mailbox', 'uid'])->name('tag');
        Route::delete('/{mailbox}/messages/{uid}', [WebmailController::class, 'trash'])->whereNumber(['mailbox', 'uid'])->name('trash');
        Route::get('/{mailbox}/ecrire', [WebmailController::class, 'compose'])->whereNumber('mailbox')->name('compose');
        Route::post('/{mailbox}/envoyer', [WebmailController::class, 'send'])->whereNumber('mailbox')->middleware('throttle:20,1')->name('send');
        Route::get('/{mailbox}/reglages', [WebmailController::class, 'settings'])->whereNumber('mailbox')->name('settings');
        Route::put('/{mailbox}/signature', [WebmailController::class, 'signature'])->whereNumber('mailbox')->name('signature');
        Route::post('/{mailbox}/etiquettes', [WebmailController::class, 'storeLabel'])->whereNumber('mailbox')->name('labels.store');
        Route::delete('/{mailbox}/etiquettes/{label}', [WebmailController::class, 'destroyLabel'])->whereNumber(['mailbox', 'label'])->name('labels.destroy');
        Route::post('/{mailbox}/contacts', [WebmailController::class, 'storeContact'])->whereNumber('mailbox')->name('contacts.store');
        Route::delete('/{mailbox}/contacts/{contact}', [WebmailController::class, 'destroyContact'])->whereNumber(['mailbox', 'contact'])->name('contacts.destroy');
    });

    // Mentorat : les membres remontent demandes et incidents, le manager mentor qualifie et affecte, le mentor accompagne et rédige le REX.
    Route::prefix('mentorat')->name('mentoring.')->group(function (): void {
        Route::get('/', [MentoringController::class, 'index'])->name('index');
        Route::get('/nouvelle', [MentoringController::class, 'create'])->name('create');
        Route::post('/', [MentoringController::class, 'store'])->middleware('throttle:mentoring-submit')->name('store');
        Route::get('/accompagnements', [MentoringController::class, 'assigned'])->name('assigned');
        // Anciennes adresses de la gestion : elle se fait désormais dans l'administration.
        Route::redirect('/gestion', '/admin/mentorat');
        Route::redirect('/mentors', '/admin/mentorat/mentors');
        Route::get('/{ticket}', [MentoringController::class, 'show'])->whereNumber('ticket')->name('show');
        Route::middleware('throttle:mentoring-action')->group(function (): void {
            Route::post('/{ticket}/commentaires', [MentoringController::class, 'comment'])->whereNumber('ticket')->name('comment');
            Route::post('/{ticket}/qualification', [MentoringController::class, 'qualify'])->whereNumber('ticket')->name('qualify');
            Route::post('/{ticket}/rejet', [MentoringController::class, 'reject'])->whereNumber('ticket')->name('reject');
            Route::post('/{ticket}/affectation', [MentoringController::class, 'assign'])->whereNumber('ticket')->name('assign');
            Route::post('/{ticket}/demarrer', [MentoringController::class, 'start'])->whereNumber('ticket')->name('start');
            Route::put('/{ticket}/rex', [MentoringController::class, 'rex'])->whereNumber('ticket')->name('rex');
            Route::post('/{ticket}/resolution', [MentoringController::class, 'resolve'])->whereNumber('ticket')->name('resolve');
            Route::post('/{ticket}/cloture', [MentoringController::class, 'close'])->whereNumber('ticket')->name('close');
            Route::post('/{ticket}/reouverture', [MentoringController::class, 'reopen'])->whereNumber('ticket')->name('reopen');
        });
    });

    // Défis thématiques et activités des clubs : consultation, inscription, présence par QR code, notation du comité.
    Route::middleware('challenges.open')->group(function (): void {
        Route::get('/defis', [ChallengeController::class, 'index'])->name('challenges.index');
        Route::get('/defis/{challenge}', [ChallengeController::class, 'show'])->whereNumber('challenge')->name('challenges.show');
        Route::get('/defis/{challenge}/evaluation', [ChallengeController::class, 'evaluation'])->whereNumber('challenge')->name('challenges.evaluation');
        Route::post('/defis/{challenge}/evaluation/{activity}', [ChallengeController::class, 'score'])->whereNumber(['challenge', 'activity'])->middleware('throttle:60,1')->name('challenges.score');
        Route::get('/activites/{activity}', [ActivityController::class, 'show'])->whereNumber('activity')->name('activities.show');
        Route::post('/activites/{activity}/inscription', [ActivityController::class, 'register'])->whereNumber('activity')->middleware('throttle:20,1')->name('activities.register');
        Route::delete('/activites/{activity}/inscription', [ActivityController::class, 'cancel'])->whereNumber('activity')->name('activities.cancel');
        Route::get('/scanner', [ActivityController::class, 'scan'])->name('activities.scan');
        Route::get('/activites/{activity}/presence/{token}', [ActivityController::class, 'checkin'])->whereNumber('activity')->middleware('throttle:30,1')->name('activities.checkin');
        Route::post('/activites/{activity}/presence/{token}', [ActivityController::class, 'feedback'])->whereNumber('activity')->middleware('throttle:30,1')->name('activities.feedback');
    });

    // Recherche de la barre de navigation : page de résultats + suggestions (JSON).
    // « Mes tâches » fait partie de l'agenda ; l'ancienne adresse reste valable (notifications déjà envoyées).
    Route::get('/mes-taches', fn () => redirect()->to(route('agenda.index').'#taches'))->name('tasks.mine');

    // Accès aux réseaux sociaux des entités : suivi des demandes, charte d'usage à signer, mots de passe.
    Route::get('/mes-acces-reseaux', [MarketingAccessController::class, 'index'])->name('marketing-access.index');
    Route::get('/mes-acces-reseaux/{accessRequest}/charte', [MarketingAccessController::class, 'charter'])->whereNumber('accessRequest')->name('marketing-access.charter');
    Route::post('/mes-acces-reseaux/{accessRequest}/charte', [MarketingAccessController::class, 'sign'])->whereNumber('accessRequest')->name('marketing-access.sign');
    Route::get('/mes-acces-reseaux/{accessRequest}/acces', [MarketingAccessController::class, 'secrets'])->whereNumber('accessRequest')->middleware('throttle:20,1')->name('marketing-access.secrets');
    Route::get('/mes-reunions', [MyMeetingsController::class, 'index'])->name('meetings.mine');
    Route::post('/mes-reunions/{meeting}/reponse', [MyMeetingsController::class, 'respond'])->whereNumber('meeting')->middleware('throttle:30,1')->name('meetings.respond');
    Route::get('/recherche', [SearchController::class, 'index'])->name('search.index');
    Route::get('/recherche/suggestions', [SearchController::class, 'suggest'])->middleware('throttle:search-suggest')->name('search.suggest');

    // Mon bureau : supérieurs, équipe, et gestion des titulaires des postes situés sous les siens.
    Route::get('/mon-bureau', [MyOfficeController::class, 'index'])->name('office.index');
    // Agenda : tout ce qui a une date (ancien calendrier de « Mon bureau »).
    Route::get('/agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::post('/mon-bureau/postes/{node}/titulaires', [MyOfficeController::class, 'assign'])->middleware('throttle:office-assign')->name('office.assign');
    Route::delete('/mon-bureau/postes/{node}/titulaires/{person}', [MyOfficeController::class, 'unassign'])->name('office.unassign');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profil/parcours/{section}/{index}', [ProfileController::class, 'destroyJourneyEntry'])
        ->whereIn('section', ProfileController::JOURNEY_SECTIONS)->whereNumber('index')->name('profile.journey.destroy');
    Route::get('/profil/verification', [IdentityVerificationController::class, 'show'])->name('profile.verification');
    Route::post('/profil/verification', [IdentityVerificationController::class, 'store'])->middleware('throttle:5,60')->name('profile.verification.store');

    // Info session (video) puis quiz : reussir le quiz valide le compte.
    Route::get('/info-session', [InfoSessionController::class, 'show'])->name('info-session.show');
    Route::post('/info-session/quiz', [InfoSessionController::class, 'start'])->middleware('throttle:8,10')->name('info-session.start');
    Route::get('/info-session/quiz/{attempt}', [InfoSessionController::class, 'quiz'])->name('info-session.quiz');
    Route::post('/info-session/quiz/{attempt}', [InfoSessionController::class, 'submit'])->middleware('throttle:20,10')->name('info-session.submit');
    // Après la validation : ancien ou nouveau membre, mandat et poste d'arrivée (historique de la Fondation).
    Route::get('/bienvenue', [HistoryOnboardingController::class, 'show'])->name('onboarding.history');
    Route::redirect('/bienvenue/origine', '/bienvenue');
    Route::redirect('/bienvenue/arrivee', '/bienvenue');
    Route::post('/bienvenue/origine', [HistoryOnboardingController::class, 'origin'])->middleware('throttle:20,10')->name('onboarding.origin');
    Route::post('/bienvenue/arrivee', [HistoryOnboardingController::class, 'entry'])->middleware('throttle:20,10')->name('onboarding.entry');
    Route::post('/posts', [FeedController::class, 'storePost'])->name('posts.store');
    Route::patch('/posts/{post}', [FeedController::class, 'updatePost'])->name('posts.update');
    Route::delete('/posts/{post}', [FeedController::class, 'destroyPost'])->name('posts.destroy');
    Route::patch('/posts/{post}/comments-state', [FeedController::class, 'toggleComments'])->name('posts.comments-state');
    Route::post('/posts/{post}/react', [FeedController::class, 'react'])->name('posts.react');
    Route::post('/posts/{post}/comment', [FeedController::class, 'comment'])->name('posts.comment');
    Route::post('/posts/{post}/share', [FeedController::class, 'share'])->name('posts.share');

    // Stories 24 h du fil.
    Route::post('/stories', [StoryController::class, 'store'])->middleware('throttle:20,10')->name('stories.store');
    Route::get('/stories/{story}/media', [StoryController::class, 'media'])->whereNumber('story')->name('stories.media');
    Route::post('/stories/{story}/vue', [StoryController::class, 'view'])->whereNumber('story')->middleware('throttle:240,1')->name('stories.view');
    Route::delete('/stories/{story}', [StoryController::class, 'destroy'])->whereNumber('story')->name('stories.destroy');
    Route::get('/notifications', [NotificationPageController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/non-lues', [NotificationPageController::class, 'unread'])->middleware('throttle:60,1')->name('notifications.unread');
    Route::post('/notifications/{notification}/read', [NotificationPageController::class, 'markRead'])->name('notifications.mark-read');
    Route::post('/notifications/read-all', [NotificationPageController::class, 'markAllRead'])->name('notifications.mark-all-read');
    Route::get('/media/{mediaFile}/download', [PrivateMediaController::class, 'download'])
        ->middleware('signed')
        ->name('media.download');
});

/*
|--------------------------------------------------------------------------
| Organigramme de la Fondation
|--------------------------------------------------------------------------
| Lecture pour tout utilisateur connecte ; l'ecriture exige `entity.manage`
| en perimetre global (verifie dans le controleur).
*/
Route::middleware('auth')->prefix('organigramme')->name('orgchart.')->group(function (): void {
    Route::get('/', [OrgChartController::class, 'index'])->name('index');
    Route::get('donnees', [OrgChartController::class, 'data'])->name('data');
    Route::get('historique', [OrgChartController::class, 'history'])->name('history');
    Route::get('export.json', [OrgChartController::class, 'exportJson'])->name('export.json');
    Route::get('export.csv', [OrgChartController::class, 'exportCsv'])->name('export.csv');
    Route::post('synchroniser', [OrgChartController::class, 'sync'])->name('sync');

    Route::post('blocs', [OrgChartController::class, 'storeNode'])->name('nodes.store');
    Route::patch('blocs/{node}', [OrgChartController::class, 'updateNode'])->name('nodes.update');
    Route::delete('blocs/{node}', [OrgChartController::class, 'destroyNode'])->name('nodes.destroy');
    Route::post('blocs/{node}/ordre', [OrgChartController::class, 'reorder'])->name('nodes.reorder');
    Route::put('blocs/{node}/affectations', [OrgChartController::class, 'syncAssignments'])->name('nodes.assignments');
    Route::post('blocs/{node}/modele', [OrgChartController::class, 'applyTemplate'])->name('nodes.template');
    Route::post('blocs/{node}/lien-inscription', [OrgChartController::class, 'regenerateJoinLink'])->name('nodes.join-link');
    Route::post('blocs/{node}/invitations', [OrgChartController::class, 'invite'])->middleware('throttle:20,10')->name('nodes.invitations');
    Route::post('invitations/{invitation}/renvoyer', [OrgChartController::class, 'resendInvitation'])->middleware('throttle:20,10')->name('invitations.resend');
    Route::delete('invitations/{invitation}', [OrgChartController::class, 'revokeInvitation'])->name('invitations.revoke');
    Route::post('disposition', [OrgChartController::class, 'saveLayout'])->name('layout.save');
    Route::post('clubs', [OrgChartController::class, 'storeClub'])->name('clubs.store');

    Route::get('utilisateurs', [OrgChartController::class, 'searchUsers'])->name('users.search');
    Route::post('blocs/{node}/utilisateurs', [OrgChartController::class, 'assignUser'])->name('nodes.users');
    Route::post('personnes', [OrgChartController::class, 'storePerson'])->name('people.store');
    Route::patch('personnes/{person}', [OrgChartController::class, 'updatePerson'])->name('people.update');
    Route::delete('personnes/{person}', [OrgChartController::class, 'destroyPerson'])->name('people.destroy');

    Route::post('import', [OrgChartController::class, 'import'])->name('import');
});

/*
|--------------------------------------------------------------------------
| Espace d'administration
|--------------------------------------------------------------------------
| Chaque section est protegee par `admin.can:<permissions>` (au moins une).
| Le perimetre (global ou limite a des perimetres) est ensuite applique dans les controleurs.
*/
Route::middleware(['auth', 'admin.can:entity.manage,membership.manage,approval.review,post.moderate,event.manage,mentoring.manage,mentoring.roster', 'admin.module'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('recherche', Admin\SearchController::class)->middleware('throttle:search-suggest')->name('search');

        // Organisation + pilotage (entity.manage)
        Route::middleware('admin.can:entity.manage')->group(function (): void {
            Route::get('feuille-de-route', [Admin\RoadmapController::class, 'index'])->name('roadmap.index');
            Route::post('feuille-de-route', [Admin\RoadmapController::class, 'update'])->name('roadmap.update');
            Route::get('mandats', [Admin\MandateController::class, 'index'])->name('mandates.index');
            Route::get('lancement', [Admin\LaunchController::class, 'edit'])->name('launch.edit');
            Route::get('ouverture-modules', [Admin\ModuleOpeningController::class, 'index'])->name('openings.index');
            Route::put('ouverture-modules/{module}', [Admin\ModuleOpeningController::class, 'update'])->name('openings.update');
            Route::get('modules', [Admin\AppModuleController::class, 'index'])->name('modules.index');
            Route::post('modules', [Admin\AppModuleController::class, 'store'])->name('modules.store');
            Route::post('modules/completer', [Admin\AppModuleController::class, 'sync'])->name('modules.sync');
            Route::put('modules/{module}', [Admin\AppModuleController::class, 'update'])->name('modules.update');
            Route::delete('modules/{module}', [Admin\AppModuleController::class, 'destroy'])->name('modules.destroy');
            Route::put('lancement', [Admin\LaunchController::class, 'update'])->name('launch.update');
            Route::get('messagerie', [Admin\MailController::class, 'edit'])->name('mail.edit');
            Route::put('messagerie/{profile}', [Admin\MailController::class, 'update'])->name('mail.update');
            Route::post('messagerie/{profile}/test', [Admin\MailController::class, 'test'])->middleware('throttle:6,1')->name('mail.test');
            Route::get('messagerie-journal', [Admin\MailLogController::class, 'index'])->name('mail.logs');
            Route::get('messagerie-modeles', [Admin\MailTemplateController::class, 'index'])->name('mail.templates');
            Route::get('messagerie-modeles/{template}', [Admin\MailTemplateController::class, 'edit'])->name('mail.templates.edit');
            Route::put('messagerie-modeles/{template}', [Admin\MailTemplateController::class, 'update'])->name('mail.templates.update');
            Route::delete('messagerie-modeles/{template}', [Admin\MailTemplateController::class, 'reset'])->name('mail.templates.reset');
            Route::post('messagerie-modeles/{template}/apercu', [Admin\MailTemplateController::class, 'preview'])->name('mail.templates.preview');
            Route::post('messagerie-modeles/{template}/test', [Admin\MailTemplateController::class, 'test'])->middleware('throttle:6,1')->name('mail.templates.test');
            Route::post('mandats', [Admin\MandateController::class, 'store'])->name('mandates.store');
            Route::put('mandats/{mandate}', [Admin\MandateController::class, 'update'])->name('mandates.update');
            Route::patch('mandats/{mandate}/statut', [Admin\MandateController::class, 'updateStatus'])->name('mandates.status');
            Route::delete('mandats/{mandate}', [Admin\MandateController::class, 'destroy'])->name('mandates.destroy');
            Route::get('journal', [Admin\AuditLogController::class, 'index'])->name('audit.index');

            // Journal des versions et état du déploiement (administration globale)
            Route::get('versions', [Admin\ReleaseController::class, 'index'])->name('releases.index');
            Route::get('versions/nouvelle', [Admin\ReleaseController::class, 'create'])->name('releases.create');
            Route::post('versions', [Admin\ReleaseController::class, 'store'])->name('releases.store');
            Route::get('versions/{release}/modifier', [Admin\ReleaseController::class, 'edit'])->whereNumber('release')->name('releases.edit');
            Route::put('versions/{release}', [Admin\ReleaseController::class, 'update'])->whereNumber('release')->name('releases.update');
            Route::patch('versions/{release}/publication', [Admin\ReleaseController::class, 'toggle'])->whereNumber('release')->name('releases.toggle');
            Route::delete('versions/{release}', [Admin\ReleaseController::class, 'destroy'])->whereNumber('release')->name('releases.destroy');
            Route::get('deploiement', [Admin\DeploymentController::class, 'index'])->name('deployment.index');
            Route::post('deploiement/caches', [Admin\DeploymentController::class, 'clearCaches'])->middleware('throttle:6,1')->name('deployment.caches');
            Route::post('deploiement/maintenance', [Admin\DeploymentController::class, 'enableMaintenance'])->middleware('throttle:6,1')->name('deployment.maintenance.on');
            Route::delete('deploiement/maintenance', [Admin\DeploymentController::class, 'disableMaintenance'])->middleware('throttle:6,1')->name('deployment.maintenance.off');
            Route::get('utilisateurs/{user}/modifier', [Admin\UserController::class, 'edit'])->name('users.edit');
            Route::put('utilisateurs/{user}', [Admin\UserController::class, 'update'])->name('users.update');
            Route::post('utilisateurs/{user}/se-connecter-en-tant-que', [Admin\ImpersonationController::class, 'start'])->name('users.impersonate');
            Route::get('integration', [Admin\OnboardingController::class, 'index'])->name('onboarding.index');
            Route::post('integration/{user}/relancer', [Admin\OnboardingController::class, 'restart'])->whereNumber('user')->name('onboarding.restart');

            // Site public de la Fondation
            Route::get('site-public', [Admin\SiteSettingsController::class, 'edit'])->name('site.edit');
            Route::put('site-public', [Admin\SiteSettingsController::class, 'update'])->name('site.update');
            Route::get('badges', [Admin\BadgeController::class, 'index'])->name('badges.index');
            Route::post('badges', [Admin\BadgeController::class, 'store'])->name('badges.store');
            Route::post('badges/recalculer', [Admin\BadgeController::class, 'sync'])->name('badges.sync');
            Route::get('badges/{badge}/modifier', [Admin\BadgeController::class, 'edit'])->name('badges.edit');
            Route::put('badges/{badge}', [Admin\BadgeController::class, 'update'])->name('badges.update');
            Route::delete('badges/{badge}', [Admin\BadgeController::class, 'destroy'])->name('badges.destroy');
            Route::post('badges/{badge}/missions', [Admin\BadgeController::class, 'storeMission'])->name('badges.missions.store');
            Route::put('badges/missions/{mission}', [Admin\BadgeController::class, 'updateMission'])->name('badges.missions.update');
            Route::delete('badges/missions/{mission}', [Admin\BadgeController::class, 'destroyMission'])->name('badges.missions.destroy');
            Route::post('badges/missions/{mission}/points', [Admin\BadgeController::class, 'storeCheckpoint'])->name('badges.checkpoints.store');
            Route::put('badges/points/{checkpoint}', [Admin\BadgeController::class, 'updateCheckpoint'])->name('badges.checkpoints.update');
            Route::delete('badges/points/{checkpoint}', [Admin\BadgeController::class, 'destroyCheckpoint'])->name('badges.checkpoints.destroy');
            Route::get('etablissements', [Admin\InstitutionController::class, 'index'])->name('institutions.index');
            Route::post('etablissements', [Admin\InstitutionController::class, 'store'])->name('institutions.store');

            // Tunivisions Stores : catalogue, stock, packs, commandes, retours et réglages
            Route::prefix('boutique')->name('store.')->group(function (): void {
                Route::get('/', [Admin\StoreDashboardController::class, 'index'])->name('index');
                Route::get('articles', [Admin\StoreProductController::class, 'index'])->name('products.index');
                Route::get('articles/creer', [Admin\StoreProductController::class, 'create'])->name('products.create');
                Route::post('articles', [Admin\StoreProductController::class, 'store'])->name('products.store');
                Route::get('articles/{product}/modifier', [Admin\StoreProductController::class, 'edit'])->whereNumber('product')->name('products.edit');
                Route::put('articles/{product}', [Admin\StoreProductController::class, 'update'])->whereNumber('product')->name('products.update');
                Route::delete('articles/{product}', [Admin\StoreProductController::class, 'destroy'])->whereNumber('product')->name('products.destroy');
                Route::post('articles/{product}/variantes', [Admin\StoreProductController::class, 'storeVariants'])->whereNumber('product')->name('products.variants.store');
                Route::post('articles/{product}/photos', [Admin\StoreProductController::class, 'storeImages'])->whereNumber('product')->name('products.images.store');
                Route::put('photos/{image}', [Admin\StoreProductController::class, 'updateImage'])->whereNumber('image')->name('products.images.update');
                Route::delete('photos/{image}', [Admin\StoreProductController::class, 'destroyImage'])->whereNumber('image')->name('products.images.destroy');
                Route::get('avis', [Admin\StoreReviewController::class, 'index'])->name('reviews.index');
                Route::put('avis/{review}', [Admin\StoreReviewController::class, 'update'])->whereNumber('review')->name('reviews.update');
                Route::delete('avis/{review}', [Admin\StoreReviewController::class, 'destroy'])->whereNumber('review')->name('reviews.destroy');
                Route::put('variantes/{variant}', [Admin\StoreProductController::class, 'updateVariant'])->whereNumber('variant')->name('products.variants.update');
                Route::delete('variantes/{variant}', [Admin\StoreProductController::class, 'destroyVariant'])->whereNumber('variant')->name('products.variants.destroy');
                Route::get('packs', [Admin\StorePackController::class, 'index'])->name('packs.index');
                Route::get('packs/creer', [Admin\StorePackController::class, 'create'])->name('packs.create');
                Route::post('packs', [Admin\StorePackController::class, 'store'])->name('packs.store');
                Route::get('packs/{pack}/modifier', [Admin\StorePackController::class, 'edit'])->whereNumber('pack')->name('packs.edit');
                Route::put('packs/{pack}', [Admin\StorePackController::class, 'update'])->whereNumber('pack')->name('packs.update');
                Route::delete('packs/{pack}', [Admin\StorePackController::class, 'destroy'])->whereNumber('pack')->name('packs.destroy');
                Route::get('referentiels', [Admin\StoreReferenceController::class, 'index'])->name('refs.index');
                Route::post('referentiels/{kind}', [Admin\StoreReferenceController::class, 'store'])->where('kind', 'categories|types|colors|sizes')->name('refs.store');
                Route::put('referentiels/{kind}/{id}', [Admin\StoreReferenceController::class, 'update'])->where('kind', 'categories|types|colors|sizes')->whereNumber('id')->name('refs.update');
                Route::delete('referentiels/{kind}/{id}', [Admin\StoreReferenceController::class, 'destroy'])->where('kind', 'categories|types|colors|sizes')->whereNumber('id')->name('refs.destroy');
                Route::get('stock', [Admin\StoreStockController::class, 'index'])->name('stock.index');
                Route::post('stock/{variant}', [Admin\StoreStockController::class, 'adjust'])->whereNumber('variant')->name('stock.adjust');
                Route::get('commandes', [Admin\StoreOrderController::class, 'index'])->name('orders.index');
                Route::get('commandes/{order}', [Admin\StoreOrderController::class, 'show'])->whereNumber('order')->name('orders.show');
                Route::post('commandes/{order}/statut', [Admin\StoreOrderController::class, 'status'])->whereNumber('order')->name('orders.status');
                Route::post('commandes/{order}/paiement', [Admin\StoreOrderController::class, 'pay'])->whereNumber('order')->name('orders.pay');
                Route::post('commandes/{order}/annuler', [Admin\StoreOrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
                Route::put('commandes/{order}/suivi', [Admin\StoreOrderController::class, 'tracking'])->whereNumber('order')->name('orders.tracking');
                Route::get('retours', [Admin\StoreReturnController::class, 'index'])->name('returns.index');
                Route::get('retours/{storeReturn}', [Admin\StoreReturnController::class, 'show'])->whereNumber('storeReturn')->name('returns.show');
                Route::post('retours/{storeReturn}/decision', [Admin\StoreReturnController::class, 'decide'])->whereNumber('storeReturn')->name('returns.decide');
                Route::post('retours/{storeReturn}/reception', [Admin\StoreReturnController::class, 'receive'])->whereNumber('storeReturn')->name('returns.receive');
                Route::post('retours/{storeReturn}/cloture', [Admin\StoreReturnController::class, 'complete'])->whereNumber('storeReturn')->name('returns.complete');
                Route::get('reglages', [Admin\StoreSettingsController::class, 'edit'])->name('settings.edit');
                Route::put('reglages', [Admin\StoreSettingsController::class, 'update'])->name('settings.update');
                Route::post('reglages/livraison', [Admin\StoreSettingsController::class, 'storeDelivery'])->name('settings.delivery.store');
                Route::put('reglages/livraison/{method}', [Admin\StoreSettingsController::class, 'updateDelivery'])->whereNumber('method')->name('settings.delivery.update');
                Route::delete('reglages/livraison/{method}', [Admin\StoreSettingsController::class, 'destroyDelivery'])->whereNumber('method')->name('settings.delivery.destroy');
                Route::put('reglages/paiement/{method}', [Admin\StoreSettingsController::class, 'updatePayment'])->whereNumber('method')->name('settings.payment.update');
            });

            // Tunivisions Academy : cours, commandes, abonnements et réglages
            Route::get('academy/cours', [Admin\AcademyCourseController::class, 'index'])->name('academy.courses.index');
            Route::get('academy/cours/creer', [Admin\AcademyCourseController::class, 'create'])->name('academy.courses.create');
            Route::post('academy/cours', [Admin\AcademyCourseController::class, 'store'])->name('academy.courses.store');
            Route::get('academy/cours/{course}/modifier', [Admin\AcademyCourseController::class, 'edit'])->whereNumber('course')->name('academy.courses.edit');
            Route::put('academy/cours/{course}', [Admin\AcademyCourseController::class, 'update'])->whereNumber('course')->name('academy.courses.update');
            Route::delete('academy/cours/{course}', [Admin\AcademyCourseController::class, 'destroy'])->whereNumber('course')->name('academy.courses.destroy');
            Route::post('academy/cours/{course}/modules', [Admin\AcademyCourseController::class, 'storeModule'])->whereNumber('course')->name('academy.courses.modules.store');
            Route::put('academy/modules/{module}', [Admin\AcademyCourseController::class, 'updateModule'])->whereNumber('module')->name('academy.courses.modules.update');
            Route::delete('academy/modules/{module}', [Admin\AcademyCourseController::class, 'destroyModule'])->whereNumber('module')->name('academy.courses.modules.destroy');
            Route::post('academy/modules/{module}/lecons', [Admin\AcademyCourseController::class, 'storeLesson'])->whereNumber('module')->name('academy.courses.lessons.store');
            Route::put('academy/lecons/{lesson}', [Admin\AcademyCourseController::class, 'updateLesson'])->whereNumber('lesson')->name('academy.courses.lessons.update');
            Route::delete('academy/lecons/{lesson}', [Admin\AcademyCourseController::class, 'destroyLesson'])->whereNumber('lesson')->name('academy.courses.lessons.destroy');
            Route::post('academy/cours/{course}/quiz', [Admin\AcademyQuizController::class, 'store'])->whereNumber('course')->name('academy.courses.quiz.store');
            Route::get('academy/quiz/{quiz}/modifier', [Admin\AcademyQuizController::class, 'edit'])->whereNumber('quiz')->name('academy.courses.quiz.edit');
            Route::put('academy/quiz/{quiz}', [Admin\AcademyQuizController::class, 'update'])->whereNumber('quiz')->name('academy.courses.quiz.update');
            Route::delete('academy/quiz/{quiz}', [Admin\AcademyQuizController::class, 'destroy'])->whereNumber('quiz')->name('academy.courses.quiz.destroy');
            Route::post('academy/quiz/{quiz}/questions', [Admin\AcademyQuizController::class, 'storeQuestion'])->whereNumber('quiz')->name('academy.courses.quiz.questions.store');
            Route::put('academy/quiz/questions/{question}', [Admin\AcademyQuizController::class, 'updateQuestion'])->whereNumber('question')->name('academy.courses.quiz.questions.update');
            Route::delete('academy/quiz/questions/{question}', [Admin\AcademyQuizController::class, 'destroyQuestion'])->whereNumber('question')->name('academy.courses.quiz.questions.destroy');
            Route::patch('academy/avis/{review}', [Admin\AcademyReviewController::class, 'toggle'])->whereNumber('review')->name('academy.courses.reviews.toggle');
            Route::delete('academy/avis/{review}', [Admin\AcademyReviewController::class, 'destroy'])->whereNumber('review')->name('academy.courses.reviews.destroy');
            Route::get('academy/commandes', [Admin\AcademyOrderController::class, 'index'])->name('academy.orders.index');
            Route::post('academy/commandes/{order}/payer', [Admin\AcademyOrderController::class, 'pay'])->whereNumber('order')->name('academy.orders.pay');
            Route::post('academy/commandes/{order}/annuler', [Admin\AcademyOrderController::class, 'cancel'])->whereNumber('order')->name('academy.orders.cancel');
            Route::post('academy/commandes/{order}/rembourser', [Admin\AcademyOrderController::class, 'refund'])->whereNumber('order')->name('academy.orders.refund');
            Route::get('academy/reglages', [Admin\AcademySettingsController::class, 'edit'])->name('academy.settings.edit');
            Route::put('academy/reglages', [Admin\AcademySettingsController::class, 'update'])->name('academy.settings.update');
            Route::put('academy/reglages/certificat', [Admin\AcademySettingsController::class, 'updateCertificate'])->name('academy.settings.certificate');
            Route::post('academy/reglages/abonnements', [Admin\AcademySettingsController::class, 'storePlan'])->name('academy.settings.plans.store');
            Route::put('academy/reglages/abonnements/{plan}', [Admin\AcademySettingsController::class, 'updatePlan'])->whereNumber('plan')->name('academy.settings.plans.update');
            Route::delete('academy/reglages/abonnements/{plan}', [Admin\AcademySettingsController::class, 'destroyPlan'])->whereNumber('plan')->name('academy.settings.plans.destroy');
            Route::put('etablissements/{institution}', [Admin\InstitutionController::class, 'update'])->name('institutions.update');
            Route::delete('etablissements/{institution}', [Admin\InstitutionController::class, 'destroy'])->name('institutions.destroy');
            Route::get('verifications', [Admin\IdentityVerificationController::class, 'index'])->name('verifications.index');
            Route::get('verifications/{verification}', [Admin\IdentityVerificationController::class, 'show'])->whereNumber('verification')->name('verifications.show');
            Route::get('verifications/{verification}/{document}', [Admin\IdentityVerificationController::class, 'document'])->whereNumber('verification')->whereIn('document', ['front', 'back', 'selfie'])->name('verifications.document');
            Route::post('verifications/{verification}/valider', [Admin\IdentityVerificationController::class, 'approve'])->whereNumber('verification')->name('verifications.approve');
            Route::post('verifications/{verification}/refuser', [Admin\IdentityVerificationController::class, 'reject'])->whereNumber('verification')->name('verifications.reject');
            Route::get('entreprises', [Admin\CompanyController::class, 'index'])->name('companies.index');
            Route::post('entreprises', [Admin\CompanyController::class, 'store'])->name('companies.store');
            Route::put('entreprises/{company}', [Admin\CompanyController::class, 'update'])->name('companies.update');
            Route::delete('entreprises/{company}', [Admin\CompanyController::class, 'destroy'])->name('companies.destroy');
            Route::get('partenaires', [Admin\PartnerController::class, 'index'])->name('partners.index');
            Route::post('partenaires', [Admin\PartnerController::class, 'store'])->name('partners.store');
            Route::put('partenaires/{partner}', [Admin\PartnerController::class, 'update'])->name('partners.update');
            Route::delete('partenaires/{partner}', [Admin\PartnerController::class, 'destroy'])->name('partners.destroy');
            Route::get('publicites', [Admin\AdvertController::class, 'index'])->name('adverts.index');
            Route::post('publicites', [Admin\AdvertController::class, 'store'])->name('adverts.store');
            Route::put('publicites/{advert}', [Admin\AdvertController::class, 'update'])->name('adverts.update');
            Route::delete('publicites/{advert}', [Admin\AdvertController::class, 'destroy'])->name('adverts.destroy');
            Route::get('guides', [Admin\GuideController::class, 'index'])->name('guides.index');
            Route::get('guides/nouveau', [Admin\GuideController::class, 'create'])->name('guides.create');
            Route::post('guides', [Admin\GuideController::class, 'store'])->name('guides.store');
            Route::get('guides/{guide:id}/modifier', [Admin\GuideController::class, 'edit'])->whereNumber('guide')->name('guides.edit');
            Route::put('guides/{guide:id}', [Admin\GuideController::class, 'update'])->whereNumber('guide')->name('guides.update');
            Route::post('guides/{guide:id}/publication', [Admin\GuideController::class, 'toggle'])->whereNumber('guide')->name('guides.toggle');
            Route::delete('guides/{guide:id}', [Admin\GuideController::class, 'destroy'])->whereNumber('guide')->name('guides.destroy');
            Route::post('guides/{guide:id}/etapes', [Admin\GuideController::class, 'storeStep'])->whereNumber('guide')->name('guides.steps.store');
            Route::put('guides/{guide:id}/etapes/{step}', [Admin\GuideController::class, 'updateStep'])->whereNumber(['guide', 'step'])->name('guides.steps.update');
            Route::post('guides/{guide:id}/etapes/{step}/deplacer', [Admin\GuideController::class, 'moveStep'])->whereNumber(['guide', 'step'])->name('guides.steps.move');
            Route::delete('guides/{guide:id}/etapes/{step}', [Admin\GuideController::class, 'destroyStep'])->whereNumber(['guide', 'step'])->name('guides.steps.destroy');
            Route::get('vitrines', [Admin\ShowcaseController::class, 'index'])->name('showcases.index');
            Route::get('vitrines/{showcase}', [Admin\ShowcaseController::class, 'edit'])->name('showcases.edit');
            Route::put('vitrines/{showcase}', [Admin\ShowcaseController::class, 'update'])->name('showcases.update');
            Route::delete('vitrines/{showcase}', [Admin\ShowcaseController::class, 'destroy'])->name('showcases.destroy');
            Route::get('projets', [Admin\ProjectController::class, 'index'])->name('projects.index');
            Route::get('projets/{scope}/modifier', [Admin\ProjectController::class, 'edit'])->name('projects.edit');
            Route::put('projets/{scope}', [Admin\ProjectController::class, 'update'])->name('projects.update');
            Route::delete('projets/{scope}', [Admin\ProjectController::class, 'destroy'])->name('projects.destroy');
            Route::get('actualites', [Admin\NewsController::class, 'index'])->name('news.index');
            Route::get('actualites/nouvelle', [Admin\NewsController::class, 'create'])->name('news.create');
            Route::post('actualites', [Admin\NewsController::class, 'store'])->name('news.store');
            Route::get('actualites/{news}/modifier', [Admin\NewsController::class, 'edit'])->whereNumber('news')->name('news.edit');
            Route::put('actualites/{news}', [Admin\NewsController::class, 'update'])->whereNumber('news')->name('news.update');
            Route::delete('actualites/{news}', [Admin\NewsController::class, 'destroy'])->whereNumber('news')->name('news.destroy');
            Route::get('info-session', [Admin\InfoSessionController::class, 'edit'])->name('info-session.edit');
            Route::put('info-session', [Admin\InfoSessionController::class, 'update'])->name('info-session.update');
            Route::get('messages', [Admin\ContactMessageController::class, 'index'])->name('messages.index');
            Route::patch('messages/{message}', [Admin\ContactMessageController::class, 'update'])->name('messages.update');
            Route::delete('messages/{message}', [Admin\ContactMessageController::class, 'destroy'])->name('messages.destroy');
            Route::get('newsletter', [Admin\NewsletterController::class, 'index'])->name('newsletter.index');
            Route::get('newsletter/export', [Admin\NewsletterController::class, 'export'])->name('newsletter.export');
            Route::delete('newsletter/{subscriber}', [Admin\NewsletterController::class, 'destroy'])->name('newsletter.destroy');

            // Structure : tableaux et fiches (postes, droits, titulaires, clubs)
            Route::get('structure/postes', [Admin\StructureController::class, 'index'])->name('postes.index');
            Route::post('structure/postes', [Admin\StructureController::class, 'store'])->name('postes.store');
            Route::post('structure/postes/droits', [Admin\StructureController::class, 'savePermissions'])->name('postes.permissions');
            Route::get('structure/postes/{node}/modifier', [Admin\StructureController::class, 'edit'])->name('postes.edit');
            Route::put('structure/postes/{node}', [Admin\StructureController::class, 'update'])->name('postes.update');
            Route::put('structure/postes/{node}/habilitations', [Admin\StructureController::class, 'saveModulePermissions'])->name('postes.modules');
            Route::delete('structure/postes/{node}', [Admin\StructureController::class, 'destroy'])->name('postes.destroy');
            Route::post('structure/postes/{node}/modele', [Admin\StructureController::class, 'applyTemplate'])->name('postes.template');
            Route::post('structure/postes/{node}/titulaires', [Admin\StructureController::class, 'assign'])->name('postes.assign');
            Route::delete('structure/postes/{node}/titulaires/{person}', [Admin\StructureController::class, 'unassign'])->name('postes.unassign');
            Route::get('structure/candidatures', [Admin\PositionApplicationController::class, 'index'])->name('candidatures.index');
            Route::post('structure/candidatures/{application}', [Admin\PositionApplicationController::class, 'decide'])->name('candidatures.decide');
            Route::get('structure/clubs', [Admin\StructureController::class, 'clubs'])->name('clubs.index');
            Route::post('structure/clubs', [Admin\StructureController::class, 'storeClub'])->name('clubs.store');
            Route::post('structure/clubs/aligner', [Admin\StructureController::class, 'alignClubs'])->name('clubs.align');
            Route::post('structure/clubs/statut', [Admin\StructureController::class, 'bulkClubStatus'])->name('clubs.status');
            Route::get('structure/clubs/{node}', [Admin\StructureController::class, 'showClub'])->name('clubs.show');
            Route::post('structure/clubs/{node}/statut', [Admin\StructureController::class, 'setClubStatus'])->whereNumber('node')->name('clubs.set_status');
            Route::post('structure/clubs/{node}/postes/{position}/invitation', [Admin\StructureController::class, 'invitePosition'])->whereNumber(['node', 'position'])->middleware('throttle:20,10')->name('clubs.invite');
            Route::get('structure/roles', fn () => redirect()->route('admin.templates.index', ['category' => 'university_club']))->name('roles.index');
            Route::get('structure/modeles', fn () => redirect()->route('admin.templates.index', ['category' => 'university_club']))->name('templates.home');
            Route::get('structure/modeles/{category}', [Admin\ClubTemplateController::class, 'index'])->whereIn('category', array_keys(ClubTemplates::CATEGORIES))->name('templates.index');
            Route::put('structure/modeles/{category}', [Admin\ClubTemplateController::class, 'update'])->whereIn('category', array_keys(ClubTemplates::CATEGORIES))->name('templates.update');
            Route::post('structure/modeles/{category}/blocs', [Admin\ClubTemplateController::class, 'store'])->whereIn('category', array_keys(ClubTemplates::CATEGORIES))->name('templates.store');
            Route::post('structure/modeles/{category}/appliquer', [Admin\ClubTemplateController::class, 'apply'])->whereIn('category', array_keys(ClubTemplates::CATEGORIES))->name('templates.apply');
            Route::patch('structure/modeles/{category}/blocs/{key}', [Admin\ClubTemplateController::class, 'updateSlot'])->whereIn('category', array_keys(ClubTemplates::CATEGORIES))->name('templates.slot');
            Route::post('structure/modeles/{category}/blocs/{key}/deplacer', [Admin\ClubTemplateController::class, 'move'])->whereIn('category', array_keys(ClubTemplates::CATEGORIES))->name('templates.move');
            Route::delete('structure/modeles/{category}/blocs/{key}', [Admin\ClubTemplateController::class, 'destroy'])->whereIn('category', array_keys(ClubTemplates::CATEGORIES))->name('templates.destroy');
            Route::get('structure/perimetres', [Admin\ScopeSettingsController::class, 'edit'])->name('scopes.edit');
            Route::put('structure/perimetres', [Admin\ScopeSettingsController::class, 'update'])->name('scopes.update');
            Route::post('structure/perimetres/{scope}/validateurs', [Admin\ScopeValidatorController::class, 'store'])->name('scopes.validators.store');
            Route::delete('structure/perimetres/{scope}/validateurs/{user}', [Admin\ScopeValidatorController::class, 'destroy'])->whereNumber('user')->name('scopes.validators.destroy');
        });

        // Mentorat : tickets (manager mentor, selon la matrice du poste) et annuaire des mentors. Les actions sur un ticket
        // (qualifier, affecter, clore…) sont les routes `mentoring.*`, qui contrôlent elles-mêmes le rôle de l'utilisateur.
        Route::middleware('admin.can:mentoring.manage,mentoring.roster')->prefix('mentorat')->name('mentoring.mentors.')->group(function (): void {
            Route::get('mentors', [Admin\MentoringController::class, 'mentors'])->name('index');
            Route::post('mentors', [Admin\MentoringController::class, 'storeMentor'])->name('store');
            Route::patch('mentors/{mentor}', [Admin\MentoringController::class, 'updateMentor'])->whereNumber('mentor')->name('update');
            Route::delete('mentors/{mentor}', [Admin\MentoringController::class, 'destroyMentor'])->whereNumber('mentor')->name('destroy');
        });

        Route::middleware('admin.can:mentoring.manage')->prefix('mentorat')->name('mentoring.tickets.')->group(function (): void {
            Route::get('/', [Admin\MentoringController::class, 'index'])->name('index');
            Route::get('{ticket}', [Admin\MentoringController::class, 'show'])->whereNumber('ticket')->name('show');
        });

        // Communaute
        Route::middleware('admin.can:entity.manage,membership.manage')->group(function (): void {
            Route::get('utilisateurs', [Admin\UserController::class, 'index'])->name('users.index');
            Route::post('utilisateurs/actions', [Admin\UserController::class, 'bulk'])->name('users.bulk');
            Route::get('utilisateurs/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        });

        Route::middleware('admin.can:membership.manage')->group(function (): void {
            Route::get('adhesions', [Admin\MembershipController::class, 'index'])->name('memberships.index');
            Route::patch('adhesions/{membership}', [Admin\MembershipController::class, 'update'])->name('memberships.update');
            Route::patch('adhesions/{membership}/decision', [Admin\MembershipController::class, 'decide'])->name('memberships.decide');
            Route::get('membres', [Admin\EntityMemberController::class, 'index'])->name('members.index');
            Route::post('membres', [Admin\EntityMemberController::class, 'store'])->name('members.store');
            Route::patch('membres/{membership}', [Admin\EntityMemberController::class, 'update'])->name('members.update');
            Route::get('cartes', [Admin\MemberCardController::class, 'index'])->name('cards.index');
            Route::patch('cartes/{card}/suspendre', [Admin\MemberCardController::class, 'suspend'])->whereNumber('card')->name('cards.suspend');
            Route::patch('cartes/{card}/reactiver', [Admin\MemberCardController::class, 'reactivate'])->whereNumber('card')->name('cards.reactivate');
        });

        // Contenu
        Route::middleware('admin.can:post.moderate')->group(function (): void {
            Route::get('publications', [Admin\PostController::class, 'index'])->name('posts.index');
            Route::patch('publications/{post}/commentaires', [Admin\PostController::class, 'toggleComments'])->name('posts.comments');
            Route::delete('publications/{post}', [Admin\PostController::class, 'destroy'])->name('posts.destroy');
            Route::get('moderation', [Admin\ModerationController::class, 'index'])->name('moderation.index');
            Route::patch('moderation/{report}', [Admin\ModerationController::class, 'update'])->name('moderation.update');
        });

        // Gouvernance
        Route::middleware('admin.can:approval.review')->group(function (): void {
            Route::get('approbations', [Admin\ApprovalController::class, 'index'])->name('approvals.index');
            Route::post('approbations/{approvalRequest}', [Admin\ApprovalController::class, 'decide'])->name('approvals.decide');
        });

        Route::middleware('admin.can:event.manage')->group(function (): void {

            // Comptes marketing (coffre des accès Facebook / Instagram / e-mail).
            Route::get('marketing/comptes', [Admin\MarketingAccountController::class, 'index'])->name('marketing.accounts.index');
            Route::get('marketing/comptes/creer', [Admin\MarketingAccountController::class, 'create'])->name('marketing.accounts.create');
            Route::post('marketing/comptes', [Admin\MarketingAccountController::class, 'store'])->name('marketing.accounts.store');
            Route::get('marketing/comptes/{account}/modifier', [Admin\MarketingAccountController::class, 'edit'])->whereNumber('account')->name('marketing.accounts.edit');
            Route::put('marketing/comptes/{account}', [Admin\MarketingAccountController::class, 'update'])->whereNumber('account')->name('marketing.accounts.update');
            Route::delete('marketing/comptes/{account}', [Admin\MarketingAccountController::class, 'destroy'])->whereNumber('account')->name('marketing.accounts.destroy');
            Route::get('marketing/comptes/{account}/secret', [Admin\MarketingAccountController::class, 'secret'])->whereNumber('account')->middleware('throttle:30,1')->name('marketing.accounts.secret');

            // Demandes d'accès aux comptes : déposées par les postes d'une entité, validées par le digital manager de la Fondation.
            Route::get('marketing/demandes', [Admin\MarketingRequestController::class, 'index'])->name('marketing.requests.index');
            Route::get('marketing/demandes/creer', [Admin\MarketingRequestController::class, 'create'])->name('marketing.requests.create');
            Route::post('marketing/demandes', [Admin\MarketingRequestController::class, 'store'])->name('marketing.requests.store');
            Route::get('marketing/demandes/{accessRequest}', [Admin\MarketingRequestController::class, 'show'])->whereNumber('accessRequest')->name('marketing.requests.show');
            Route::delete('marketing/demandes/{accessRequest}', [Admin\MarketingRequestController::class, 'destroy'])->whereNumber('accessRequest')->name('marketing.requests.destroy');

            Route::get('marketing/validation', [Admin\MarketingReviewController::class, 'index'])->name('marketing.review.index');
            Route::get('marketing/validation/{accessRequest}', [Admin\MarketingReviewController::class, 'show'])->whereNumber('accessRequest')->name('marketing.review.show');
            Route::post('marketing/validation/{accessRequest}/valider', [Admin\MarketingReviewController::class, 'approve'])->whereNumber('accessRequest')->name('marketing.review.approve');
            Route::post('marketing/validation/{accessRequest}/refuser', [Admin\MarketingReviewController::class, 'refuse'])->whereNumber('accessRequest')->name('marketing.review.refuse');
            Route::post('marketing/validation/{accessRequest}/portfolio-meta', [Admin\MarketingReviewController::class, 'meta'])->whereNumber('accessRequest')->name('marketing.review.meta');
            Route::post('marketing/validation/{accessRequest}/retirer', [Admin\MarketingReviewController::class, 'revoke'])->whereNumber('accessRequest')->name('marketing.review.revoke');

            Route::get('marketing/chartes', [Admin\MarketingCharterController::class, 'index'])->name('marketing.charters.index');
            Route::get('marketing/chartes/modifier', [Admin\MarketingCharterController::class, 'edit'])->name('marketing.charters.edit');
            Route::put('marketing/chartes', [Admin\MarketingCharterController::class, 'update'])->name('marketing.charters.update');
            Route::post('marketing/chartes/supprimer', [Admin\MarketingCharterController::class, 'destroy'])->name('marketing.charters.destroy');

            // Webmail des entités : connexion OVH et boîtes partagées (la lecture et l'envoi se font dans l'application T.Link Webmail).
            Route::get('webmail/connexion', [Admin\WebmailSettingsController::class, 'edit'])->name('webmail.settings.edit');
            Route::put('webmail/connexion', [Admin\WebmailSettingsController::class, 'update'])->name('webmail.settings.update');
            Route::post('webmail/connexion/test', [Admin\WebmailSettingsController::class, 'test'])->middleware('throttle:6,1')->name('webmail.settings.test');

            Route::get('webmail/boites', [Admin\WebmailMailboxController::class, 'index'])->name('webmail.mailboxes.index');
            Route::get('webmail/boites/creer', [Admin\WebmailMailboxController::class, 'create'])->name('webmail.mailboxes.create');
            Route::post('webmail/boites', [Admin\WebmailMailboxController::class, 'store'])->middleware('throttle:10,1')->name('webmail.mailboxes.store');
            Route::get('webmail/boites/{mailbox}/modifier', [Admin\WebmailMailboxController::class, 'edit'])->whereNumber('mailbox')->name('webmail.mailboxes.edit');
            Route::put('webmail/boites/{mailbox}', [Admin\WebmailMailboxController::class, 'update'])->whereNumber('mailbox')->name('webmail.mailboxes.update');
            Route::post('webmail/boites/{mailbox}/mot-de-passe', [Admin\WebmailMailboxController::class, 'password'])->whereNumber('mailbox')->middleware('throttle:10,1')->name('webmail.mailboxes.password');
            Route::post('webmail/boites/{mailbox}/test', [Admin\WebmailMailboxController::class, 'check'])->whereNumber('mailbox')->middleware('throttle:10,1')->name('webmail.mailboxes.check');
            Route::get('webmail/boites/{mailbox}/comptes/recherche', [Admin\WebmailMailboxController::class, 'searchUsers'])->whereNumber('mailbox')->middleware('throttle:60,1')->name('webmail.mailboxes.users.search');
            Route::post('webmail/boites/{mailbox}/comptes', [Admin\WebmailMailboxController::class, 'grantUser'])->whereNumber('mailbox')->middleware('throttle:30,1')->name('webmail.mailboxes.users.store');
            Route::put('webmail/boites/{mailbox}/comptes/{user}', [Admin\WebmailMailboxController::class, 'updateUser'])->whereNumber(['mailbox', 'user'])->name('webmail.mailboxes.users.update');
            Route::delete('webmail/boites/{mailbox}/comptes/{user}', [Admin\WebmailMailboxController::class, 'revokeUser'])->whereNumber(['mailbox', 'user'])->name('webmail.mailboxes.users.destroy');
            Route::delete('webmail/boites/{mailbox}', [Admin\WebmailMailboxController::class, 'destroy'])->whereNumber('mailbox')->name('webmail.mailboxes.destroy');

            // Sponsors et partenaires : carnet d'adresses et pistes de sponsoring.
            Route::get('sponsors', [Admin\SponsorController::class, 'index'])->name('sponsors.index');
            Route::post('sponsors', [Admin\SponsorController::class, 'store'])->name('sponsors.store');
            Route::get('sponsors/{sponsor}', [Admin\SponsorController::class, 'show'])->whereNumber('sponsor')->name('sponsors.show');
            Route::put('sponsors/{sponsor}', [Admin\SponsorController::class, 'update'])->whereNumber('sponsor')->name('sponsors.update');
            Route::delete('sponsors/{sponsor}', [Admin\SponsorController::class, 'destroy'])->whereNumber('sponsor')->name('sponsors.destroy');
            Route::post('sponsors/{sponsor}/contacts', [Admin\SponsorController::class, 'storeContact'])->whereNumber('sponsor')->name('sponsors.contacts.store');
            Route::put('sponsors/{sponsor}/contacts/{contact}', [Admin\SponsorController::class, 'updateContact'])->whereNumber(['sponsor', 'contact'])->name('sponsors.contacts.update');
            Route::delete('sponsors/{sponsor}/contacts/{contact}', [Admin\SponsorController::class, 'destroyContact'])->whereNumber(['sponsor', 'contact'])->name('sponsors.contacts.destroy');
            Route::get('pistes-sponsoring', [Admin\SponsorLeadController::class, 'index'])->name('sponsor-leads.index');
            Route::post('pistes-sponsoring', [Admin\SponsorLeadController::class, 'store'])->name('sponsor-leads.store');
            Route::put('pistes-sponsoring/{lead}', [Admin\SponsorLeadController::class, 'update'])->whereNumber('lead')->name('sponsor-leads.update');
            Route::delete('pistes-sponsoring/{lead}', [Admin\SponsorLeadController::class, 'destroy'])->whereNumber('lead')->name('sponsor-leads.destroy');

            // Réunions : ordre du jour, invités, présences, décisions.
            Route::get('reunions', [Admin\MeetingController::class, 'index'])->name('meetings.index');
            Route::get('reunions/creer', [Admin\MeetingController::class, 'create'])->name('meetings.create');
            Route::post('reunions', [Admin\MeetingController::class, 'store'])->name('meetings.store');
            Route::get('reunions/{meeting}', [Admin\MeetingController::class, 'show'])->whereNumber('meeting')->name('meetings.show');
            Route::get('reunions/{meeting}/modifier', [Admin\MeetingController::class, 'edit'])->whereNumber('meeting')->name('meetings.edit');
            Route::put('reunions/{meeting}', [Admin\MeetingController::class, 'update'])->whereNumber('meeting')->name('meetings.update');
            Route::delete('reunions/{meeting}', [Admin\MeetingController::class, 'destroy'])->whereNumber('meeting')->name('meetings.destroy');
            Route::post('reunions/{meeting}/statut', [Admin\MeetingController::class, 'status'])->whereNumber('meeting')->name('meetings.status');
            Route::put('reunions/{meeting}/compte-rendu', [Admin\MeetingController::class, 'minutes'])->whereNumber('meeting')->name('meetings.minutes');
            Route::post('reunions/{meeting}/points', [Admin\MeetingController::class, 'storeItem'])->whereNumber('meeting')->name('meetings.items.store');
            Route::put('reunions/{meeting}/points/{item}', [Admin\MeetingController::class, 'updateItem'])->whereNumber(['meeting', 'item'])->name('meetings.items.update');
            Route::delete('reunions/{meeting}/points/{item}', [Admin\MeetingController::class, 'destroyItem'])->whereNumber(['meeting', 'item'])->name('meetings.items.destroy');
            Route::post('reunions/{meeting}/points/{item}/deplacer', [Admin\MeetingController::class, 'moveItem'])->whereNumber(['meeting', 'item'])->name('meetings.items.move');
            Route::post('reunions/{meeting}/invites', [Admin\MeetingController::class, 'addAttendees'])->whereNumber('meeting')->name('meetings.attendees.store');
            Route::delete('reunions/{meeting}/invites/{attendee}', [Admin\MeetingController::class, 'removeAttendee'])->whereNumber(['meeting', 'attendee'])->name('meetings.attendees.destroy');
            Route::put('reunions/{meeting}/presences', [Admin\MeetingController::class, 'attendance'])->whereNumber('meeting')->name('meetings.attendance');
            Route::post('reunions/{meeting}/invitations', [Admin\MeetingController::class, 'sendInvitations'])->whereNumber('meeting')->name('meetings.invitations');
            Route::get('evenements', [Admin\EventController::class, 'index'])->name('events.index');
            Route::get('evenements/creer', [Admin\EventController::class, 'create'])->name('events.create');
            Route::post('evenements', [Admin\EventController::class, 'store'])->name('events.store');
            Route::get('evenements/{event}', [Admin\EventController::class, 'show'])->name('events.show');
            Route::get('evenements/{event}/modifier', [Admin\EventController::class, 'edit'])->name('events.edit');
            Route::put('evenements/{event}', [Admin\EventController::class, 'update'])->name('events.update');
            Route::delete('evenements/{event}', [Admin\EventController::class, 'destroy'])->name('events.destroy');
            Route::post('evenements/{event}/inscrits-importes', [Admin\EventController::class, 'importRegistrations'])->whereNumber('event')->name('events.imports.store');
            Route::delete('evenements/{event}/inscrits-importes/{entry}', [Admin\EventController::class, 'destroyImport'])->whereNumber(['event', 'entry'])->name('events.imports.destroy');

            // Défis thématiques (bureaux de chapitres et de projets) et activités des clubs.
            Route::get('defis', [Admin\ChallengeController::class, 'index'])->name('challenges.index');
            Route::get('defis/creer', [Admin\ChallengeController::class, 'create'])->name('challenges.create');
            Route::post('defis', [Admin\ChallengeController::class, 'store'])->name('challenges.store');
            Route::get('defis/{challenge}', [Admin\ChallengeController::class, 'show'])->whereNumber('challenge')->name('challenges.show');
            Route::get('defis/{challenge}/modifier', [Admin\ChallengeController::class, 'edit'])->whereNumber('challenge')->name('challenges.edit');
            Route::put('defis/{challenge}', [Admin\ChallengeController::class, 'update'])->whereNumber('challenge')->name('challenges.update');
            Route::delete('defis/{challenge}', [Admin\ChallengeController::class, 'destroy'])->whereNumber('challenge')->name('challenges.destroy');

            Route::get('activites', [Admin\ActivityController::class, 'index'])->name('activities.index');
            Route::get('activites/creer', [Admin\ActivityController::class, 'create'])->name('activities.create');
            Route::get('activites/comite', [Admin\ActivityController::class, 'committee'])->middleware('throttle:60,1')->name('activities.committee');
            Route::post('activites', [Admin\ActivityController::class, 'store'])->name('activities.store');
            Route::get('activites/{activity}', [Admin\ActivityController::class, 'show'])->whereNumber('activity')->name('activities.show');
            Route::get('activites/{activity}/modifier', [Admin\ActivityController::class, 'edit'])->whereNumber('activity')->name('activities.edit');
            Route::put('activites/{activity}', [Admin\ActivityController::class, 'update'])->whereNumber('activity')->name('activities.update');
            Route::delete('activites/{activity}', [Admin\ActivityController::class, 'destroy'])->whereNumber('activity')->name('activities.destroy');
            Route::get('activites/{activity}/qr', [Admin\ActivityController::class, 'qr'])->whereNumber('activity')->name('activities.qr');
            Route::get('activites/{activity}/compte-rendu', [Admin\ActivityReportController::class, 'show'])->whereNumber('activity')->name('activities.report');
            Route::put('activites/{activity}/compte-rendu', [Admin\ActivityReportController::class, 'update'])->whereNumber('activity')->name('activities.report.update');
            Route::post('activites/{activity}/compte-rendu/valider', [Admin\ActivityReportController::class, 'approve'])->whereNumber('activity')->name('activities.report.approve');
            Route::post('activites/{activity}/compte-rendu/renvoyer', [Admin\ActivityReportController::class, 'sendBack'])->whereNumber('activity')->name('activities.report.return');
            Route::post('activites/{activity}/co-organisateurs', [Admin\ActivityController::class, 'addOrganizer'])->whereNumber('activity')->name('activities.organizers.store');
            Route::patch('activites/co-organisateurs/{organizer}', [Admin\ActivityController::class, 'respondOrganizer'])->whereNumber('organizer')->name('activities.organizers.respond');
            Route::delete('activites/co-organisateurs/{organizer}', [Admin\ActivityController::class, 'removeOrganizer'])->whereNumber('organizer')->name('activities.organizers.destroy');
            Route::patch('activites/{activity}/inscriptions/{registration}', [Admin\ActivityController::class, 'updateRegistration'])->whereNumber(['activity', 'registration'])->name('activities.registrations.update');
            Route::get('activites/{activity}/taches', [Admin\ActivityTaskController::class, 'board'])->whereNumber('activity')->name('activities.tasks.board');
            Route::patch('activites/{activity}/taches/{task}/statut', [Admin\ActivityTaskController::class, 'move'])->whereNumber(['activity', 'task'])->name('activities.tasks.move');
            Route::post('activites/{activity}/taches/modele', [Admin\ActivityTaskController::class, 'importTemplate'])->whereNumber('activity')->name('activities.tasks.template');
            Route::post('activites/{activity}/taches', [Admin\ActivityTaskController::class, 'store'])->whereNumber('activity')->name('activities.tasks.store');
            Route::patch('activites/{activity}/taches/{task}', [Admin\ActivityTaskController::class, 'update'])->whereNumber(['activity', 'task'])->name('activities.tasks.update');
            Route::delete('activites/{activity}/taches/{task}', [Admin\ActivityTaskController::class, 'destroy'])->whereNumber(['activity', 'task'])->name('activities.tasks.destroy');

            // Pointage par carte de membre (QR code) : scanner, historique et locaux.
            Route::get('pointage', [Admin\CheckpointController::class, 'index'])->name('checkpoint.index');
            Route::post('pointage', [Admin\CheckpointController::class, 'scan'])->middleware('throttle:180,1')->name('checkpoint.scan');
            Route::get('pointage/historique', [Admin\CheckpointController::class, 'history'])->name('checkpoint-history.index');
            Route::get('locaux', [Admin\PremisesController::class, 'index'])->name('premises.index');
            Route::post('locaux', [Admin\PremisesController::class, 'store'])->name('premises.store');
            Route::put('locaux/{premises}', [Admin\PremisesController::class, 'update'])->whereNumber('premises')->name('premises.update');
            Route::delete('locaux/{premises}', [Admin\PremisesController::class, 'destroy'])->whereNumber('premises')->name('premises.destroy');

            // Tunivisions Academy : calendrier des sessions en direct
            Route::get('academy/sessions', [Admin\AcademySessionController::class, 'index'])->name('academy.sessions.index');
            Route::post('academy/sessions', [Admin\AcademySessionController::class, 'store'])->name('academy.sessions.store');
            Route::put('academy/sessions/{session}', [Admin\AcademySessionController::class, 'update'])->whereNumber('session')->name('academy.sessions.update');
            Route::delete('academy/sessions/{session}', [Admin\AcademySessionController::class, 'destroy'])->whereNumber('session')->name('academy.sessions.destroy');
        });
    });

// Sous-domaines : une ancienne adresse (/boutique, /academy, /certificats, /fr…) demandée sur un autre hôte est redirigée vers l'hôte
// de sa section ; tout le reste est une 404 normale.
if (Domains::enabled()) {
    Route::fallback(function (Request $request) {
        $owner = Domains::ownerOfPath($request);

        // Ancienne adresse ouverte depuis le site vitrine, un h\u00f4te inconnu ou pour le site lui-m\u00eame : on suit l'application. Depuis une autre application, c'est un 404.
        if ($owner !== null && ($owner === 'site' || Domains::sectionOf($request) === null) && strtolower($request->getHost()) !== Domains::host($owner)) {
            return redirect()->to(Domains::url($owner, $request->getRequestUri()), 301);
        }

        abort(404);
    });
}
