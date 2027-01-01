<?php

namespace App\Support;

use App\Models\StoreVariant;
use App\Support\Store\StoreSettings;

/** Bloc « À traiter » du tableau de bord : uniquement ce qui attend une action, selon les droits du compte. */
class AdminTodo
{
    /** Compteurs du menu : libellé accordé et icône. */
    private const LABELS = [
        'memberships' => ['adhésion(s) à examiner', 'user-check'],
        'approvals' => ['approbation(s) en attente de votre réponse', 'shield'],
        'reports' => ['signalement(s) à modérer', 'flag'],
        'messages' => ['message(s) du site à lire', 'mail'],
        'applications' => ['candidature(s) à un poste', 'user-check'],
        'verifications' => ['identité(s) à vérifier', 'shield'],
        'marketing_requests' => ['demande(s) d’accès aux réseaux à valider', 'key'],
        'mentoring' => ['ticket(s) de mentorat à prendre en charge', 'message'],
        'store_orders' => ['commande(s) en attente à la boutique', 'shopping-bag'],
        'store_returns' => ['retour(s) demandé(s) à la boutique', 'inbox'],
    ];

    /** @return array<int, array{count: int, label: string, icon: string, url: string}> */
    public static function items(AdminContext $context): array
    {
        $items = [];
        $add = function (int $count, string $label, string $icon, string $url) use (&$items): void {
            if ($count > 0) {
                $items[] = ['count' => $count, 'label' => Plural::words($count, $label), 'icon' => $icon, 'url' => $url];
            }
        };

        // Sans mandat en cours, l'étape « adhésion » de l'intégration est dispensée : tout nouveau compte entre sans validation.
        if ($context->isGlobal('entity.manage') && $context->allowsModule(['entity.manage'], 'organization.mandates') && Onboarding::currentMandate() === null) {
            $add(1, 'mandat en cours à définir : sans lui, les nouveaux comptes entrent sans validation', 'calendar', route('admin.mandates.index'));
        }

        foreach (AdminMenu::pending($context) as $type => $pending) {
            [$label, $icon] = self::LABELS[$type];
            $add($pending['count'], $label, $icon, route($pending['route'], $type === 'memberships' ? ['status' => 'pending'] : []));
        }

        if ($context->allowsModule(['entity.manage'], 'organization.clubs')) {
            $stats = ClubTeams::stats(OrgAccess::manageableClubIds($context->user, 'entity.manage'));
            $add(count(ClubTeams::withoutPresident($stats)), 'club(s) actif(s) sans président', 'building', route('admin.clubs.index', ['status' => 'no_president']));
        }

        if ($context->allowsModule(['entity.manage'], 'store.stock') && StoreSettings::tablesReady()) {
            $add(StoreVariant::query()->where('is_active', true)->where('stock', 0)->count(), 'variante(s) épuisée(s) à la boutique', 'package', route('admin.store.stock.index', ['filter' => 'out']));
        }

        if ($context->isGlobal('entity.manage') && $context->allowsModule(['entity.manage'], 'members.users')) {
            $add(count(SuspiciousName::userIds()), 'compte(s) au nom suspect', 'user', route('admin.users.index', ['status' => 'suspects']));
        }

        return $items;
    }

    /** @return array{label: string, detail: string, url: string}|null Ouverture à venir, pour qui gère le lancement. */
    public static function launch(AdminContext $context): ?array
    {
        $settings = LaunchGate::settings();

        if (! $context->allowsModule(['entity.manage'], 'website.launch') || ! LaunchGate::isClosed($settings)) {
            return null;
        }

        $at = LaunchGate::launchAt($settings);
        $closed = match (true) {
            $settings['include_site'] && $settings['include_app'] => 'Le site et T.Link sont fermés au public',
            $settings['include_app'] => 'T.Link est fermé au public',
            default => 'Le site est fermé au public',
        };

        if ($at === null) {
            return ['label' => $closed, 'detail' => 'Aucune date d’ouverture n’est réglée.', 'url' => route('admin.launch.edit')];
        }

        $days = (int) now()->startOfDay()->diffInDays($at->startOfDay());

        return [
            'label' => $closed.' jusqu’au '.$at->locale('fr')->translatedFormat('j F Y à H:i'),
            'detail' => $days === 0 ? 'Ouverture aujourd’hui.' : 'Ouverture dans '.Plural::fr($days, 'jour(s)').'.',
            'url' => route('admin.launch.edit'),
        ];
    }
}
