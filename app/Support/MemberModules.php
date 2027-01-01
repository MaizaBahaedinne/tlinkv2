<?php

namespace App\Support;

use App\Models\AppModule;
use App\Models\Setting;
use App\Support\Store\StoreSettings;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Ouverture des modules aux membres, décidée dans « Ouverture des modules ». Un module fermé disparaît des menus de T.Link
 * et ses pages ne répondent plus ; ses données et ses pages d'administration restent intactes, pour le préparer avant l'ouverture.
 */
final class MemberModules
{
    private const GROUP = 'modules';

    private const KEY = 'closed';

    /** Pages publiques ou compteurs qui répondent même module fermé. */
    private const ALWAYS = ['store.showcase', 'academy.showcase', 'academy.certificate', 'messenger.unread'];

    /**
     * « catalogue » : module technique qui doit aussi être actif (droits des postes) ; null s'il n'en dépend pas.
     *
     * @var array<string, array{name: string, description: string, icon: string, routes: array<int, string>, catalogue: string|null}>
     */
    public const MODULES = [
        'agenda' => ['name' => 'Agenda', 'description' => 'Calendrier du membre et ses tâches.', 'icon' => 'calendar', 'routes' => ['agenda.*', 'tasks.mine'], 'catalogue' => null],
        'challenges' => ['name' => 'Activités et défis', 'description' => 'Activités des clubs, inscriptions, présence par QR code et défis.', 'icon' => 'flag', 'routes' => ['challenges.*', 'activities.*'], 'catalogue' => 'challenges.challenges'],
        'office' => ['name' => 'Mon bureau / Mon club', 'description' => 'Espace du membre dans son club : équipe, tâches et organigramme.', 'icon' => 'building', 'routes' => ['office.*'], 'catalogue' => 'organization.my_office'],
        'mentoring' => ['name' => 'Mentorat', 'description' => 'Demandes d’accompagnement et suivi par les mentors.', 'icon' => 'users', 'routes' => ['mentoring.*'], 'catalogue' => 'mentoring.tickets'],
        'messenger' => ['name' => 'Messenger', 'description' => 'Messages privés et groupes.', 'icon' => 'send', 'routes' => ['messenger.*'], 'catalogue' => 'messenger.chat'],
        'academy' => ['name' => 'Academy', 'description' => 'Cours, quiz, calendrier des formations et certificats.', 'icon' => 'graduation', 'routes' => ['academy.*'], 'catalogue' => null],
        'store' => ['name' => 'Boutique', 'description' => 'Tunivisions Stores : articles, packs, panier et commandes.', 'icon' => 'shopping-bag', 'routes' => ['store.*'], 'catalogue' => 'store.catalog'],
        'webmail' => ['name' => 'Webmail', 'description' => 'Boîtes e-mail attribuées aux postes.', 'icon' => 'mail', 'routes' => ['webmail.*'], 'catalogue' => null],
        'card' => ['name' => 'Carte de membre', 'description' => 'Carte du mandat et QR code présenté à l’entrée.', 'icon' => 'user-check', 'routes' => ['card.*'], 'catalogue' => null],
        'stories' => ['name' => 'Stories', 'description' => 'Photos et vidéos de 24 heures en haut du fil.', 'icon' => 'eye', 'routes' => ['stories.*'], 'catalogue' => 'feed.stories'],
    ];

    public static function isOpen(string $key): bool
    {
        $catalogue = self::MODULES[$key]['catalogue'] ?? null;

        if ($catalogue !== null && ! ModuleCatalog::isActive($catalogue)) {
            return false;
        }

        // La boutique garde son propre réglage d'ouverture : une seule source, modifiable des deux pages.
        return $key === 'store' ? (bool) StoreSettings::get('enabled') : ! in_array($key, self::closed(), true);
    }

    /** Module auquel appartient une route de l'espace membre, ou null. */
    public static function ofRoute(?string $route): ?string
    {
        if ($route === null || in_array($route, self::ALWAYS, true)) {
            return null;
        }

        foreach (self::MODULES as $key => $module) {
            if (Str::is($module['routes'], $route)) {
                return $key;
            }
        }

        return null;
    }

    public static function set(string $key, bool $open): void
    {
        $catalogue = self::MODULES[$key]['catalogue'];

        // Ouvrir un module coupé dans le catalogue technique l'y réactive, sinon l'interrupteur resterait sans effet.
        if ($open && $catalogue !== null && ! ModuleCatalog::isActive($catalogue)) {
            AppModule::query()->whereIn('key', [$catalogue, Str::before($catalogue, '.')])->update(['is_active' => true]);
            ModuleCatalog::forget();
        }

        if ($key === 'store') {
            StoreSettings::save(['enabled' => $open]);

            return;
        }

        $closed = array_values(array_diff(self::closed(), [$key]));

        if (! $open) {
            $closed[] = $key;
        }

        Setting::query()->updateOrCreate(['group' => self::GROUP, 'key' => self::KEY], ['value' => json_encode($closed)]);
        request()->attributes->remove(self::class);
    }

    /** @return array<int, string> */
    private static function closed(): array
    {
        $attributes = request()->attributes;

        if (! $attributes->has(self::class)) {
            $stored = Schema::hasTable('settings')
                ? json_decode((string) Setting::query()->where('group', self::GROUP)->where('key', self::KEY)->value('value'), true)
                : null;
            $attributes->set(self::class, is_array($stored) ? $stored : []);
        }

        return $attributes->get(self::class);
    }
}
