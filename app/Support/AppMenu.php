<?php

namespace App\Support;

use App\Models\User;
use App\Support\Messenger\Messenger;
use App\Support\Store\StoreCart;
use App\Support\Store\StoreSettings;
use App\Support\Webmail\WebmailAccess;
use Illuminate\Http\Request;

/** Menu latéral du fil : une entrée par espace ouvert au membre, dans l'ordre d'affichage. */
final class AppMenu
{
    /**
     * « Mon bureau » pour un titulaire de poste, « Mon club » pour un simple membre ou inscrit.
     */
    public static function officeLabel(User $user): string
    {
        return MyOffice::holdsPosition($user) ? 'Mon bureau' : 'Mon club';
    }

    /**
     * Espaces qui ne sont pas déjà dans la barre du haut (Accueil, Activités, Mon bureau, Agenda, Mentorat).
     *
     * @return array<int, array{key: string, label: string, href: string, icon: string, tone: string, badge: int, logo: string|null}>
     */
    public static function for(Request $request): array
    {
        $user = $request->user();

        if ($user === null) {
            return [];
        }

        $item = static fn (string $key, string $label, string $href, string $icon, string $tone, int $badge = 0): array => compact('key', 'label', 'href', 'icon', 'tone', 'badge')
            + ['logo' => in_array($key, ['messenger', 'academy', 'store', 'webmail'], true) ? asset("app-icons/{$key}/icon.svg").'?v='.config('mobile.icons_version') : null];

        $items = [$item('clubs', 'Clubs', route('club.index'), 'fa-solid fa-people-roof', 'bg-rose-50 text-tlink-blue')];

        $section = Domains::sectionOf($request);

        if (Messenger::enabled() && Domains::reachableFrom($section, 'messenger')) {
            $items[] = $item('messenger', 'Messenger', Domains::url('messenger', route('messenger.index', [], false)), 'fa-regular fa-comments', 'bg-sky-50 text-sky-700', Messenger::unreadCount($user));
        }

        if (MemberModules::isOpen('academy') && Domains::reachableFrom($section, 'academy')) {
            $items[] = $item('academy', 'Academy', route('academy.index'), 'fa-solid fa-graduation-cap', 'bg-violet-50 text-violet-700');
        }

        if (StoreSettings::enabled() && Domains::reachableFrom($section, 'store')) {
            $items[] = $item('store', 'Boutique', route('store.index'), 'fa-solid fa-bag-shopping', 'bg-amber-50 text-amber-700', StoreCart::count($user));
        }

        if (Domains::reachableFrom($section, 'webmail') && WebmailAccess::available($user)) {
            $items[] = $item('webmail', 'Webmail', Domains::url('webmail', route('webmail.index', [], false)), 'fa-regular fa-envelope', 'bg-rose-50 text-rose-700', WebmailAccess::unseen($user));
        }

        if (MemberModules::isOpen('card')) {
            $items[] = $item('card', 'Ma carte de membre', route('card.show'), 'fa-regular fa-id-card', 'bg-emerald-50 text-emerald-700');
        }

        if (AdminMenu::hasAccess(AdminContext::of($request))) {
            $items[] = $item('admin', 'Administration', route('admin.dashboard'), 'fa-solid fa-list-check', 'bg-slate-100 text-slate-700');
        }

        return $items;
    }
}
