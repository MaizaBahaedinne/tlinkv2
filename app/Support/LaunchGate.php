<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Compte à rebours de lancement du site de la Fondation Tunivisions : tant que la date n'est pas atteinte, le site public
 * n'affiche qu'un compte à rebours (avec inscription à la newsletter), sauf aux administrateurs globaux (et à leurs sessions
 * d'incarnation) et aux comptes de la liste d'accès anticipé. Les options « include_site » et « include_app » choisissent ce qui
 * est fermé : le site seul, T.Link seul (connexion comprise) ou les deux.
 * Réglages stockés en base (groupe « site », clé « launch »), modifiables depuis l'administration.
 */
class LaunchGate
{
    public const GROUP = 'site';

    public const KEY = 'launch';

    public const DEFAULT_TITLE = 'Bientôt disponible';

    public const DEFAULT_MESSAGE = 'Le nouveau site de la Fondation Tunivisions ouvre bientôt ses portes. Laissez-nous votre e-mail pour être prévenu(e) dès l’ouverture.';

    public const DEFAULT_APP_TITLE = 'T.Link arrive bientôt';

    public const DEFAULT_APP_MESSAGE = 'La plateforme des membres de la Fondation Tunivisions ouvre bientôt. Laissez-nous votre e-mail pour être prévenu(e) dès l’ouverture.';

    /** Ce que ferme le compte à rebours : cible => libellé de l'administration. */
    public const TARGETS = [
        'site' => 'Le site web de la Fondation seulement',
        'app' => 'L’application T.Link seulement (connexion, inscription, fil, boutique, cours, messagerie, webmail, applis mobiles) ; le site web reste ouvert',
        'all' => 'Le site web et l’application T.Link',
    ];

    /** Paramètre de /connexion qui affiche le formulaire malgré la fermeture (lien « Accès administrateur »). Ce n'est pas une protection : un membre connecté retrouve le compte à rebours. */
    public const LOGIN_PARAMETER = 'acces';

    /** Chemins restant accessibles pendant la fermeture : connexion, mot de passe oublié, liens de candidature et d'invitation aux postes, fiches d'inscrits à un événement et santé du serveur. */
    private const OPEN_PATHS = ['up', 'robots.txt', 'indexnow.txt', 'deconnexion', 'mot-de-passe-oublie', 'mot-de-passe-oublie/*', 'auth/*', 'rejoindre/*', 'invitation/*', 'inscription-evenement/*', 'impersonation/quitter', 'api/v1/auth/login', 'api/v1/auth/logout', 'api/v1/auth/me', 'manifest.webmanifest', '.well-known/*'];

    /**
     * @return array{enabled: bool, include_site: bool, include_app: bool, launch_at: string, title: string, message: string, allowed_user_ids: array<int, int>}
     */
    public static function settings(): array
    {
        try {
            $value = Setting::query()->where('group', self::GROUP)->where('key', self::KEY)->value('value');
        } catch (\Throwable) {
            $value = null;
        }

        $data = $value ? json_decode((string) $value, true) : null;
        $data = is_array($data) ? $data : [];

        return [
            'enabled' => (bool) ($data['enabled'] ?? false),
            'include_site' => (bool) ($data['include_site'] ?? true),
            'include_app' => (bool) ($data['include_app'] ?? false),
            'launch_at' => (string) ($data['launch_at'] ?? ''),
            'title' => trim((string) ($data['title'] ?? '')),
            'message' => trim((string) ($data['message'] ?? '')),
            'allowed_user_ids' => array_values(array_unique(array_map('intval', (array) ($data['allowed_user_ids'] ?? [])))),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function save(array $values): Setting
    {
        return Setting::query()->updateOrCreate(
            ['group' => self::GROUP, 'key' => self::KEY],
            ['value' => json_encode($values, JSON_UNESCAPED_UNICODE)],
        );
    }

    /** Date de lancement (fuseau de l'application), ou null si absente ou illisible. */
    public static function launchAt(?array $settings = null): ?CarbonImmutable
    {
        $raw = ($settings ?? self::settings())['launch_at'];

        if ($raw === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    /** Le site est fermé : réglage actif et date de lancement pas encore atteinte. */
    public static function isClosed(?array $settings = null): bool
    {
        $settings ??= self::settings();

        if (! $settings['enabled']) {
            return false;
        }

        $launchAt = self::launchAt($settings);

        // Sans date valide on reste fermé : c'est l'administrateur qui ouvre en désactivant le réglage.
        return $launchAt === null || now()->lt($launchAt);
    }

    /** Le site vitrine lui-même est fermé (et pas seulement T.Link). */
    public static function isSiteClosed(): bool
    {
        $settings = self::settings();

        return $settings['include_site'] && self::isClosed($settings);
    }

    /** Adresse du formulaire de connexion, y compris quand le compte à rebours remplace la page /connexion. */
    public static function loginUrl(): string
    {
        return route('login', self::loginParameters());
    }

    /** Paramètre à ajouter à une page de connexion tant que T.Link est fermé. @return array<string, int> */
    public static function loginParameters(): array
    {
        $settings = self::settings();

        return $settings['include_app'] && self::isClosed($settings) ? [self::LOGIN_PARAMETER => 1] : [];
    }

    /**
     * @param  array{include_site: bool, include_app: bool}  $settings
     */
    public static function target(array $settings): string
    {
        return match (true) {
            ! $settings['include_site'] => 'app',
            $settings['include_app'] => 'all',
            default => 'site',
        };
    }

    public static function isOpenPath(Request $request): bool
    {
        // Connexion : l'envoi du formulaire reste ouvert, mais sa page n'apparaît que par le lien « Accès administrateur ».
        if ($request->is('connexion', 'connexion/*')) {
            return ! $request->isMethodSafe() || $request->has(self::LOGIN_PARAMETER);
        }

        $locales = array_keys(config('site.locales'));
        $newsletter = [];

        // Inscription et désinscription à la newsletter : le compte à rebours en propose le formulaire.
        foreach ($locales as $locale) {
            $newsletter[] = $locale.'/newsletter';
            $newsletter[] = $locale.'/newsletter/desinscription/*';
        }

        return $request->is([...self::OPEN_PATHS, ...$newsletter]);
    }

    /** Page du site vitrine (racine et préfixes de langue) ; le reste (feed, profil, API…) appartient à T.Link. */
    public static function isSitePath(Request $request): bool
    {
        // Avec des sous-domaines dédiés, la racine et les langues n'appartiennent au site vitrine que sur son propre hôte.
        if (Domains::enabled() && ! in_array(Domains::keyForHost($request->getHost()), [null, 'site'], true)) {
            return false;
        }

        $patterns = ['/', 'sitemap.xml', 'llms.txt'];

        foreach (array_keys(config('site.locales')) as $locale) {
            $patterns[] = $locale;
            $patterns[] = $locale.'/*';
        }

        return $request->is($patterns);
    }

    /** Le compte à rebours s'applique à cette requête, selon ce que l'administrateur a choisi de fermer. */
    public static function covers(Request $request, array $settings): bool
    {
        if (self::isSitePath($request)) {
            return $settings['include_site'];
        }

        return $settings['include_app'] && ($settings['include_site'] || ! self::isPublicCompanion($request));
    }

    /**
     * Ce qui accompagne le site quand lui reste ouvert : vitrines Store et Academy, vérification d'un certificat, médias et
     * redirections d'anciennes adresses. Une route sans nom (API) n'en fait pas partie.
     */
    private static function isPublicCompanion(Request $request): bool
    {
        $route = $request->route();
        $name = $route?->getName();

        // La racine de T.Link est T.Link ; se connecter depuis la vitrine d'un projet, c'est aussi se connecter à T.Link.
        if ($request->routeIs('app.root', 'showcase.login*', 'showcase.register*')) {
            return false;
        }

        return ($route?->isFallback ?? false)
            || ($name !== null && ($request->routeIs('store.showcase*', 'academy.showcase*', 'academy.certificate') || Domains::isSharedRoute($name)));
    }

    /** Administrateur global, administrateur en train d'incarner un autre utilisateur, ou compte autorisé dans la liste d'accès anticipé. */
    public static function bypasses(Request $request): bool
    {
        $user = $request->user();

        if (! $user) {
            return false;
        }

        return $request->hasSession() && $request->session()->has('impersonator_id')
            || (RoleSimulator::active() && RoleSimulator::isGlobalAdmin($user))
            || in_array($user->id, self::settings()['allowed_user_ids'], true)
            || AdminContext::of($request)->isGlobal('entity.manage');
    }
}
