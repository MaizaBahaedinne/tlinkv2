<?php

namespace App\Http\Controllers\Admin;

use App\Support\MemberModules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Ouvre ou ferme aux membres chaque module de T.Link (réservé à l'administration globale). */
class ModuleOpeningController extends AdminController
{
    public function index(Request $request): View
    {
        $this->authorizeGlobal($request);

        $modules = collect(MemberModules::MODULES)->map(fn (array $module, string $key): array => $module + ['open' => MemberModules::isOpen($key)]);

        return view('admin.openings.index', ['modules' => $modules, 'openCount' => $modules->where('open', true)->count()]);
    }

    public function update(Request $request, string $module): RedirectResponse
    {
        $this->authorizeGlobal($request);
        abort_unless(array_key_exists($module, MemberModules::MODULES), 404);

        $open = (bool) $request->validate(['open' => ['required', 'boolean']])['open'];

        MemberModules::set($module, $open);

        $this->audit($request, $open ? 'admin.module.opened' : 'admin.module.closed', $request->user(), ['module' => $module]);

        $name = MemberModules::MODULES[$module]['name'];

        return redirect()->to(route('admin.openings.index').'#module-'.$module)
            ->with('status', $open ? "{$name} : ouvert aux membres." : "{$name} : fermé aux membres.");
    }

    private function authorizeGlobal(Request $request): void
    {
        abort_unless($this->context($request)->isGlobal('entity.manage'), 403, 'Réservé à l’administration globale.');
    }
}
