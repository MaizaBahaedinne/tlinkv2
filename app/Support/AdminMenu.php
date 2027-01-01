<?php

namespace App\Support;

use App\Models\ApprovalRequest;
use App\Models\ContactMessage;
use App\Models\IdentityVerification;
use App\Models\MarketingAccessRequest;
use App\Models\Membership;
use App\Models\MentoringTicket;
use App\Models\ModerationReport;
use App\Models\PositionApplication;
use App\Models\StoreOrder;
use App\Models\StoreReturn;
use App\Support\Mentoring\Mentoring;
use App\Support\Store\StoreSettings;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Construit la navigation de l'espace admin en fonction des permissions de l'utilisateur.
 */
class AdminMenu
{
    /**
     * Module du catalogue qui commande chaque entrée (clé : motif de route de l'entrée).
     * Une entrée sans module n'est commandée que par le niveau d'accès du poste.
     */
    public const MODULES = [
        'admin.roadmap.*' => 'governance.roadmap',
        'admin.mandates.*' => 'organization.mandates',
        'admin.launch.*' => 'website.launch',
        'admin.mail.*' => 'website.mail',
        'admin.openings.*' => 'governance.modules',
        'admin.modules.*' => 'governance.modules',
        'admin.audit.*' => 'governance.audit',
        'admin.releases.*' => 'governance.releases',
        'admin.deployment.*' => 'governance.deployment',
        'orgchart.*' => 'organization.chart',
        'admin.postes.*' => 'organization.positions',
        'admin.candidatures.*' => 'organization.applications',
        'admin.clubs.*' => 'organization.clubs',
        'admin.institutions.*' => 'organization.institutions',
        'admin.roles.*' => 'organization.positions',
        'admin.scopes.*' => 'organization.scopes',
        'admin.users.*' => 'members.users',
        'admin.onboarding.*' => 'members.users',
        'admin.memberships.*' => 'members.memberships',
        'admin.members.*' => 'members.entity_members',
        'admin.posts.*' => 'governance.moderation',
        'admin.moderation.*' => 'governance.moderation',
        'admin.site.*' => 'website.content',
        'admin.partners.*' => 'website.partners',
        'admin.adverts.*' => 'website.adverts',
        'admin.guides.*' => 'help.guides',
        'admin.projects.*' => 'website.projects',
        'admin.showcases.*' => 'website.projects',
        'admin.news.*' => 'website.news',
        'admin.info-session.*' => 'members.info_session',
        'admin.messages.*' => 'website.messages',
        'admin.newsletter.*' => 'website.newsletter',
        'admin.approvals.*' => 'governance.approvals',
        'admin.events.*' => 'events.events',
        'admin.challenges.*' => 'challenges.challenges',
        'admin.activities.*' => 'challenges.activities',
        'admin.marketing.accounts.*' => 'marketing.accounts',
        'admin.marketing.requests.*' => 'marketing.requests',
        'admin.marketing.review.*' => 'marketing.review',
        'admin.marketing.charters.*' => 'marketing.review',
        'admin.webmail.settings.*' => 'webmail.settings',
        'admin.webmail.mailboxes.*' => 'webmail.mailboxes',
        'admin.sponsors.*' => 'sponsoring.contacts',
        'admin.sponsor-leads.*' => 'sponsoring.leads',
        'admin.meetings.*' => 'meetings.meetings',
        'admin.checkpoint.*' => 'cards.checkpoint',
        'admin.checkpoint-history.*' => 'cards.checkpoint',
        'admin.premises.*' => 'cards.premises',
        'admin.cards.*' => 'cards.cards',
        'admin.badges.*' => 'gamification.badges',
        'admin.companies.*' => 'members.companies',
        'admin.verifications.*' => 'members.verification',
        'admin.academy.courses.*' => 'academy.courses',
        'admin.academy.sessions.*' => 'academy.sessions',
        'admin.academy.orders.*' => 'academy.orders',
        'admin.academy.settings.*' => 'academy.plans',
        'admin.store.index' => 'store.orders',
        'admin.store.products.*' => 'store.catalog',
        'admin.store.reviews.*' => 'store.catalog',
        'admin.store.packs.*' => 'store.catalog',
        'admin.store.refs.*' => 'store.catalog',
        'admin.store.stock.*' => 'store.stock',
        'admin.store.orders.*' => 'store.orders',
        'admin.store.returns.*' => 'store.returns',
        'admin.store.settings.*' => 'store.settings',
        'admin.mentoring.tickets.*' => 'mentoring.tickets',
        'admin.mentoring.mentors.*' => 'mentoring.tickets',
    ];

    /**
     * Entrée de menu qui couvre cette route : permissions du niveau d'accès et module commandé.
     *
     * @return array{perms: array<int, string>, module: string}|null
     */
    public static function itemFor(?string $routeName): ?array
    {
        if ($routeName === null) {
            return null;
        }

        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                $module = self::MODULES[$item['match']] ?? null;

                if ($module !== null && $item['perms'] !== null && Str::is($item['match'], $routeName)) {
                    return ['perms' => $item['perms'], 'module' => $module];
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, array{title: string, items: array<int, array<string, mixed>>}>
     */
    private static function groups(): array
    {
        $groups = [
            [
                'title' => 'Pilotage',
                'items' => [
                    ['label' => 'Tableau de bord', 'route' => 'admin.dashboard', 'icon' => 'home', 'match' => 'admin.dashboard', 'perms' => null],
                    ['label' => 'Feuille de route', 'route' => 'admin.roadmap.index', 'icon' => 'map', 'match' => 'admin.roadmap.*', 'perms' => ['entity.manage']],
                    ['label' => 'Mandats', 'route' => 'admin.mandates.index', 'icon' => 'calendar', 'match' => 'admin.mandates.*', 'perms' => ['entity.manage']],
                    ['label' => 'Lancement du site', 'route' => 'admin.launch.edit', 'icon' => 'rocket', 'match' => 'admin.launch.*', 'perms' => ['entity.manage']],
                    ['label' => 'Ouverture des modules', 'route' => 'admin.openings.index', 'icon' => 'layers', 'match' => 'admin.openings.*', 'perms' => ['entity.manage']],
                    ['label' => 'Messagerie (e-mails)', 'route' => 'admin.mail.edit', 'icon' => 'file-text', 'match' => 'admin.mail.*', 'perms' => ['entity.manage']],
                    ['label' => 'Journal d\'audit', 'route' => 'admin.audit.index', 'icon' => 'activity', 'match' => 'admin.audit.*', 'perms' => ['entity.manage']],
                ],
            ],
            [
                'title' => 'Organisation',
                'items' => [
                    ['label' => 'Organigramme', 'route' => 'orgchart.index', 'icon' => 'network', 'match' => 'orgchart.*', 'perms' => ['entity.manage']],
                    ['label' => 'Postes et droits', 'route' => 'admin.postes.index', 'icon' => 'key', 'match' => 'admin.postes.*', 'perms' => ['entity.manage']],
                    ['label' => 'Candidatures aux postes', 'route' => 'admin.candidatures.index', 'icon' => 'user-check', 'match' => 'admin.candidatures.*', 'perms' => ['entity.manage'], 'badge' => 'applications'],
                    ['label' => 'Clubs', 'route' => 'admin.clubs.index', 'icon' => 'building', 'match' => 'admin.clubs.*', 'perms' => ['entity.manage']],
                    ['label' => 'Établissements', 'route' => 'admin.institutions.index', 'icon' => 'graduation', 'match' => 'admin.institutions.*', 'perms' => ['entity.manage']],
                    ['label' => 'Modèles de clubs', 'route' => 'admin.templates.home', 'icon' => 'shield', 'match' => 'admin.templates.*', 'perms' => ['entity.manage']],
                    ['label' => 'Périmètres', 'route' => 'admin.scopes.edit', 'icon' => 'network', 'match' => 'admin.scopes.*', 'perms' => ['entity.manage']],
                ],
            ],
            [
                'title' => 'Communauté',
                'items' => [
                    ['label' => 'Utilisateurs', 'route' => 'admin.users.index', 'icon' => 'user', 'match' => 'admin.users.*', 'perms' => ['entity.manage', 'membership.manage']],
                    ['label' => 'Intégration des membres', 'route' => 'admin.onboarding.index', 'icon' => 'user-check', 'match' => 'admin.onboarding.*', 'perms' => ['entity.manage']],
                    ['label' => 'Adhésions', 'route' => 'admin.memberships.index', 'icon' => 'user-check', 'match' => 'admin.memberships.*', 'perms' => ['membership.manage'], 'badge' => 'memberships'],
                    ['label' => 'Membres de mon entité', 'route' => 'admin.members.index', 'icon' => 'user', 'match' => 'admin.members.*', 'perms' => ['membership.manage']],
                    ['label' => 'Badges et missions', 'route' => 'admin.badges.index', 'icon' => 'award', 'match' => 'admin.badges.*', 'perms' => ['entity.manage']],
                    ['label' => 'Entreprises', 'route' => 'admin.companies.index', 'icon' => 'building', 'match' => 'admin.companies.*', 'perms' => ['entity.manage']],
                    ['label' => 'Vérifications d’identité', 'route' => 'admin.verifications.index', 'icon' => 'shield', 'match' => 'admin.verifications.*', 'perms' => ['entity.manage'], 'badge' => 'verifications'],
                ],
            ],
            [
                'title' => 'Contenu',
                'items' => [
                    ['label' => 'Publications', 'route' => 'admin.posts.index', 'icon' => 'file-text', 'match' => 'admin.posts.*', 'perms' => ['post.moderate']],
                    ['label' => 'Modération', 'route' => 'admin.moderation.index', 'icon' => 'flag', 'match' => 'admin.moderation.*', 'perms' => ['post.moderate'], 'badge' => 'reports'],
                    ['label' => 'Site public', 'route' => 'admin.site.edit', 'icon' => 'external', 'match' => 'admin.site.*', 'perms' => ['entity.manage']],
                    ['label' => 'Partenaires', 'route' => 'admin.partners.index', 'icon' => 'building', 'match' => 'admin.partners.*', 'perms' => ['entity.manage']],
                    ['label' => 'Publicités du fil', 'route' => 'admin.adverts.index', 'icon' => 'megaphone', 'match' => 'admin.adverts.*', 'perms' => ['entity.manage']],
                    ['label' => 'Guides d’utilisation', 'route' => 'admin.guides.index', 'icon' => 'graduation', 'match' => 'admin.guides.*', 'perms' => ['entity.manage']],
                    ['label' => 'Projets', 'route' => 'admin.projects.index', 'icon' => 'layers', 'match' => 'admin.projects.*', 'perms' => ['entity.manage']],
                    ['label' => 'Pages vitrines', 'route' => 'admin.showcases.index', 'icon' => 'star', 'match' => 'admin.showcases.*', 'perms' => ['entity.manage']],
                    ['label' => 'Actualités du site', 'route' => 'admin.news.index', 'icon' => 'file-text', 'match' => 'admin.news.*', 'perms' => ['entity.manage']],
                    ['label' => 'Info session et quiz', 'route' => 'admin.info-session.edit', 'icon' => 'graduation', 'match' => 'admin.info-session.*', 'perms' => ['entity.manage']],
                    ['label' => 'Messages du site', 'route' => 'admin.messages.index', 'icon' => 'file-text', 'match' => 'admin.messages.*', 'perms' => ['entity.manage'], 'badge' => 'messages'],
                    ['label' => 'Newsletter', 'route' => 'admin.newsletter.index', 'icon' => 'user', 'match' => 'admin.newsletter.*', 'perms' => ['entity.manage']],
                ],
            ],
            [
                'title' => 'Tunivisions Academy',
                'items' => [
                    ['label' => 'Cours', 'route' => 'admin.academy.courses.index', 'icon' => 'graduation', 'match' => 'admin.academy.courses.*', 'perms' => ['entity.manage']],
                    ['label' => 'Calendrier des sessions', 'route' => 'admin.academy.sessions.index', 'icon' => 'calendar', 'match' => 'admin.academy.sessions.*', 'perms' => ['event.manage']],
                    ['label' => 'Commandes et paiements', 'route' => 'admin.academy.orders.index', 'icon' => 'file-text', 'match' => 'admin.academy.orders.*', 'perms' => ['entity.manage']],
                    ['label' => 'Abonnements et réglages', 'route' => 'admin.academy.settings.edit', 'icon' => 'layers', 'match' => 'admin.academy.settings.*', 'perms' => ['entity.manage']],
                ],
            ],
            [
                'title' => 'Tunivisions Stores',
                'items' => [
                    ['label' => 'Tunivisions Stores', 'route' => 'admin.store.index', 'icon' => 'shopping-bag', 'match' => 'admin.store.index', 'perms' => ['entity.manage'], 'tabs' => 'admin.store.*'],
                    ['label' => 'Commandes', 'route' => 'admin.store.orders.index', 'icon' => 'shopping-bag', 'match' => 'admin.store.orders.*', 'perms' => ['entity.manage'], 'badge' => 'store_orders'],
                    ['label' => 'Retours', 'route' => 'admin.store.returns.index', 'icon' => 'inbox', 'match' => 'admin.store.returns.*', 'perms' => ['entity.manage'], 'badge' => 'store_returns'],
                    ['label' => 'Articles', 'route' => 'admin.store.products.index', 'icon' => 'package', 'match' => 'admin.store.products.*', 'perms' => ['entity.manage']],
                    ['label' => 'Packs', 'route' => 'admin.store.packs.index', 'icon' => 'layers', 'match' => 'admin.store.packs.*', 'perms' => ['entity.manage']],
                    ['label' => 'Avis des acheteurs', 'route' => 'admin.store.reviews.index', 'icon' => 'star', 'match' => 'admin.store.reviews.*', 'perms' => ['entity.manage']],
                    ['label' => 'Stock', 'route' => 'admin.store.stock.index', 'icon' => 'activity', 'match' => 'admin.store.stock.*', 'perms' => ['entity.manage']],
                    ['label' => 'Catégories, couleurs, tailles', 'route' => 'admin.store.refs.index', 'icon' => 'file-text', 'match' => 'admin.store.refs.*', 'perms' => ['entity.manage']],
                    ['label' => 'Réglages, livraison, paiement', 'route' => 'admin.store.settings.edit', 'icon' => 'key', 'match' => 'admin.store.settings.*', 'perms' => ['entity.manage']],
                ],
            ],
            [
                'title' => 'Mentorat',
                'items' => [
                    ['label' => 'Tickets de mentorat', 'route' => 'admin.mentoring.tickets.index', 'icon' => 'file-text', 'match' => 'admin.mentoring.tickets.*', 'perms' => ['mentoring.manage'], 'badge' => 'mentoring'],
                    ['label' => 'Mentors', 'route' => 'admin.mentoring.mentors.index', 'icon' => 'users', 'match' => 'admin.mentoring.mentors.*', 'perms' => ['mentoring.manage', 'mentoring.roster']],
                ],
            ],
            [
                'title' => 'Gouvernance',
                'items' => [
                    ['label' => 'Approbations', 'route' => 'admin.approvals.index', 'icon' => 'shield', 'match' => 'admin.approvals.*', 'perms' => ['approval.review'], 'badge' => 'approvals'],
                    ['label' => 'Événements', 'route' => 'admin.events.index', 'icon' => 'calendar', 'match' => 'admin.events.*', 'perms' => ['event.manage']],
                    ['label' => 'Défis', 'route' => 'admin.challenges.index', 'icon' => 'award', 'match' => 'admin.challenges.*', 'perms' => ['event.manage']],
                    ['label' => 'Activités des clubs', 'route' => 'admin.activities.index', 'icon' => 'calendar', 'match' => 'admin.activities.*', 'perms' => ['event.manage']],
                    ['label' => 'Réunions', 'route' => 'admin.meetings.index', 'icon' => 'users', 'match' => 'admin.meetings.*', 'perms' => ['event.manage']],
                ],
            ],
            [
                'title' => 'Marketing et partenariats',
                'items' => [
                    ['label' => 'Pages et comptes', 'route' => 'admin.marketing.accounts.index', 'icon' => 'key', 'match' => 'admin.marketing.accounts.*', 'perms' => ['event.manage']],
                    ['label' => 'Demandes d’accès', 'route' => 'admin.marketing.requests.index', 'icon' => 'users', 'match' => 'admin.marketing.requests.*', 'perms' => ['event.manage']],
                    ['label' => 'Validation des accès', 'route' => 'admin.marketing.review.index', 'icon' => 'shield', 'match' => 'admin.marketing.review.*', 'perms' => ['event.manage'], 'badge' => 'marketing_requests'],
                    ['label' => 'Charte des réseaux', 'route' => 'admin.marketing.charters.index', 'icon' => 'file-text', 'match' => 'admin.marketing.charters.*', 'perms' => ['event.manage']],
                    ['label' => 'Sponsors et partenaires', 'route' => 'admin.sponsors.index', 'icon' => 'award', 'match' => 'admin.sponsors.*', 'perms' => ['event.manage']],
                    ['label' => 'Pistes de sponsoring', 'route' => 'admin.sponsor-leads.index', 'icon' => 'target', 'match' => 'admin.sponsor-leads.*', 'perms' => ['event.manage']],
                ],
            ],
            [
                'title' => 'Webmail',
                'items' => [
                    ['label' => 'Boîtes des entités', 'route' => 'admin.webmail.mailboxes.index', 'icon' => 'users', 'match' => 'admin.webmail.mailboxes.*', 'perms' => ['event.manage']],
                    ['label' => 'Connexion OVH', 'route' => 'admin.webmail.settings.edit', 'icon' => 'key', 'match' => 'admin.webmail.settings.*', 'perms' => ['entity.manage']],
                ],
            ],
            [
                'title' => 'Cartes et pointage',
                'items' => [
                    ['label' => 'Pointage', 'route' => 'admin.checkpoint.index', 'icon' => 'check', 'match' => 'admin.checkpoint.*', 'perms' => ['event.manage']],
                    ['label' => 'Historique des pointages', 'route' => 'admin.checkpoint-history.index', 'icon' => 'clock', 'match' => 'admin.checkpoint-history.*', 'perms' => ['event.manage']],
                    ['label' => 'Locaux', 'route' => 'admin.premises.index', 'icon' => 'building', 'match' => 'admin.premises.*', 'perms' => ['event.manage']],
                    ['label' => 'Cartes de membre', 'route' => 'admin.cards.index', 'icon' => 'user-check', 'match' => 'admin.cards.*', 'perms' => ['membership.manage']],
                ],
            ],
            [
                'title' => 'Système',
                'items' => [
                    ['label' => 'Modules de l\'application', 'route' => 'admin.modules.index', 'icon' => 'network', 'match' => 'admin.modules.*', 'perms' => ['entity.manage']],
                    ['label' => 'Versions et changements', 'route' => 'admin.releases.index', 'icon' => 'layers', 'match' => 'admin.releases.*', 'perms' => ['entity.manage']],
                    ['label' => 'Déploiement', 'route' => 'admin.deployment.index', 'icon' => 'server', 'match' => 'admin.deployment.*', 'perms' => ['entity.manage']],
                    ['label' => 'Simulateur de rôles', 'route' => 'admin.simulator.index', 'icon' => 'eye', 'match' => 'admin.simulator.*', 'perms' => null, 'simulator' => true],
                ],
            ],
        ];

        return $groups;
    }

    /**
     * Menu latéral. Une section qui a ses propres onglets (clé « tabs ») n'y garde que sa page d'accueil, avec le total de ses compteurs,
     * sauf si le poste ne donne pas accès à cette page : ses onglets restent alors dans le menu.
     *
     * @return array<int, array{title: string, items: array<int, array{label: string, route: string, icon: string, match: string, badge: int|null}>}>
     */
    public static function build(AdminContext $context): array
    {
        return array_map(function (array $group): array {
            $home = collect($group['items'])->first(fn (array $item): bool => $item['tabs'] !== null);

            if ($home !== null) {
                $group['items'] = [['match' => $home['tabs'], 'badge' => array_sum(array_column($group['items'], 'badge')) ?: null] + $home];
            }

            return $group;
        }, self::pages($context));
    }

    /**
     * Compteurs non nuls du menu, pour le bloc « À traiter » du tableau de bord.
     *
     * @return array<string, array{count: int, route: string}>
     */
    public static function pending(AdminContext $context): array
    {
        $pending = [];

        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                if (isset($item['badge']) && self::visible($item, $context) && ($count = self::badge($item['badge'], $context)) !== null) {
                    $pending[$item['badge']] = ['count' => $count, 'route' => $item['route']];
                }
            }
        }

        return $pending;
    }

    /**
     * Toutes les pages ouvertes à ce compte, onglets compris (recherche globale).
     *
     * @return array<int, array{title: string, items: array<int, array{label: string, route: string, icon: string, match: string, badge: int|null, tabs: string|null}>}>
     */
    public static function pages(AdminContext $context): array
    {
        $groups = self::groups();
        $result = [];

        foreach ($groups as $group) {
            $items = [];

            foreach ($group['items'] as $item) {
                // Simulateur : proposé aux comptes autorisés (même sans droit d'administration), masqué pendant une simulation.
                if (($item['simulator'] ?? false) && ! RoleSimulator::available($context->user)) {
                    continue;
                }

                if ($item['perms'] !== null && ! self::visible($item, $context)) {
                    continue;
                }

                $items[] = [
                    'label' => $item['label'],
                    'route' => $item['route'],
                    'icon' => $item['icon'],
                    'match' => $item['match'],
                    'badge' => isset($item['badge']) ? self::badge($item['badge'], $context) : null,
                    'tabs' => $item['tabs'] ?? null,
                ];
            }

            if ($items !== []) {
                $result[] = ['title' => $group['title'], 'items' => $items];
            }
        }

        return $result;
    }

    /**
     * L'utilisateur voit-il au moins une entrée de l'administration (hors tableau de bord) ?
     * C'est la condition d'affichage de tous les liens « Administration » de l'application.
     */
    public static function hasAccess(AdminContext $context): bool
    {
        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                if ($item['perms'] !== null && self::visible($item, $context)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private static function visible(array $item, AdminContext $context): bool
    {

        $module = self::MODULES[$item['match']] ?? null;

        return $module === null
            ? $context->canAny($item['perms'])
            : $context->allowsModule($item['perms'], $module);
    }

    private static function badge(string $type, AdminContext $context): ?int
    {
        $count = match ($type) {
            'memberships' => ($context->scope('membership.manage') ?? []) === []
                ? Membership::query()->where('status', 'pending')->count()
                : MembershipResponsibility::of($context->user, 'membership.manage')
                    ->apply(Membership::query()->where('status', 'pending'))
                    ->count(),
            'approvals' => ApprovalRequest::query()->awaiting($context->user)->count(),
            'reports' => ModerationReport::query()->where('status', 'pending')->count(),
            'messages' => ContactMessage::query()->where('status', 'new')->count(),
            'applications' => PositionApplication::query()->where('status', 'pending')->count(),
            'verifications' => Schema::hasTable('identity_verifications')
                ? IdentityVerification::query()->where('status', 'pending')->count()
                : 0,
            'marketing_requests' => Schema::hasTable('marketing_access_requests')
                ? MarketingAccessRequest::query()->where('status', 'pending')->count()
                : 0,
            'mentoring' => Mentoring::manageable() ? MentoringTicket::query()->where('status', 'new')->count() : 0,
            'store_orders' => StoreSettings::tablesReady() ? StoreOrder::query()->where('status', 'pending')->count() : 0,
            'store_returns' => StoreSettings::tablesReady() ? StoreReturn::query()->where('status', 'requested')->count() : 0,
            default => 0,
        };

        return $count > 0 ? $count : null;
    }
}
