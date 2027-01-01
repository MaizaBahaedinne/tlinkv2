<?php

namespace App\Http\Middleware;

use App\Support\Domains;
use App\Support\MemberModules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ferme les pages d'un module que l'administration n'a pas encore ouvert aux membres. */
class EnsureMemberModuleOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = MemberModules::ofRoute($request->route()?->getName());

        // Un visiteur suit le parcours habituel : la connexion d'abord.
        if ($key === null || $request->user() === null || MemberModules::isOpen($key)) {
            return $next($request);
        }

        $name = MemberModules::MODULES[$key]['name'];

        abort_if($request->expectsJson() || ! $request->isMethod('GET'), 404, "{$name} n’est pas ouvert pour le moment.");

        return response()->view('modules.closed', [
            'name' => $name,
            'homeUrl' => Domains::url('app', route('home', [], false)),
        ], 404);
    }
}
