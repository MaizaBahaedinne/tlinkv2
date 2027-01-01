<?php

namespace App\Http\Middleware;

use App\Support\Domains;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le site vitrine n'a qu'une adresse : « www. » est renvoyé définitivement (301) vers l'hôte configuré (DOMAIN_SITE).
 * Sans cela, www est un hôte inconnu et sa racine ouvre T.Link au lieu de la vitrine.
 */
class CanonicalSiteHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = Domains::host('site');

        if ($host !== null && strtolower($request->getHost()) === 'www.'.$host) {
            // 308 conserve la méthode et le corps des requêtes non GET.
            return redirect()->to(Domains::url('site', $request->getRequestUri()), $request->isMethodSafe() ? 301 : 308);
        }

        return $next($request);
    }
}
