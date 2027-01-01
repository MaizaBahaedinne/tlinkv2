<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Connexion et inscription depuis la page vitrine d'un projet : même compte que T.Link, mais aux couleurs et à l'adresse du projet,
 * où l'on revient ensuite. Google et le mot de passe oublié passent par l'hôte de T.Link : la page de départ est gardée en session.
 */
final class ShowcaseAccount
{
    private const SESSION_KEY = 'showcase_login';

    /** T.Link garde sa propre page de connexion. */
    public static function loginUrl(string $key, ?string $locale = null, bool $evenWhenClosed = false): string
    {
        return self::pageUrl($key, 'connexion', $locale, $evenWhenClosed ? LaunchGate::loginParameters() : []);
    }

    public static function registerUrl(string $key, ?string $locale = null): string
    {
        return self::pageUrl($key, 'inscription', $locale);
    }

    /** Page de T.Link (Google, mot de passe oublié) qui ramènera à la page vitrine. @param array<string, string> $parameters */
    public static function viaAppUrl(string $routeName, array $parameters, string $key, string $locale): string
    {
        return Domains::url('app', route($routeName, $parameters + ['vitrine' => $key, 'langue' => $locale], false));
    }

    /** Retient la page vitrine de départ, ou l'oublie quand on vient d'ailleurs. */
    public static function remember(Request $request): void
    {
        $key = $request->query('vitrine');

        if (is_string($key) && $key !== 'tlink' && array_key_exists($key, Showcases::all()) && Showcases::isPublished($key)) {
            $request->session()->put(self::SESSION_KEY, [$key, self::locale($request)]);
        } else {
            $request->session()->forget(self::SESSION_KEY);
        }
    }

    /** Page de connexion où revenir : celle du projet de départ, sinon celle de T.Link. */
    public static function returnUrl(): string
    {
        $origin = session(self::SESSION_KEY);

        return is_array($origin) ? self::loginUrl($origin[0], $origin[1], true) : LaunchGate::loginUrl();
    }

    /** Destination après une connexion commencée sur une page vitrine et terminée sur T.Link ; null si elle vient d'ailleurs. */
    public static function pullDestination(Request $request): ?string
    {
        $origin = $request->session()->pull(self::SESSION_KEY);

        return is_array($origin) ? self::destination($request, $origin[0], $origin[1]) : null;
    }

    /**
     * Où va le membre qui vient de se connecter : la page qu'il demandait sur cette adresse, sinon l'application si elle est ouverte
     * et son intégration terminée, sinon la page vitrine.
     */
    public static function destination(Request $request, string $key, string $locale): string
    {
        $showcase = Showcases::url($key, $locale);
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && parse_url($intended, PHP_URL_HOST) === parse_url($showcase, PHP_URL_HOST)) {
            return $intended;
        }

        return Showcases::isApp($key) && MemberModules::isOpen($key) && ! Onboarding::inProgress($request->user())
            ? route($key.'.index')
            : $showcase;
    }

    /** Langue demandée (lien ou formulaire), sinon celle du navigateur. */
    public static function locale(Request $request): string
    {
        $locales = array_keys(config('site.locales'));
        $asked = $request->input('langue');

        return in_array($asked, $locales, true) ? $asked : ($request->getPreferredLanguage($locales) ?? config('site.default_locale'));
    }

    /** @param array<string, int> $parameters */
    private static function pageUrl(string $key, string $page, ?string $locale, array $parameters = []): string
    {
        $parameters += array_filter(['langue' => $key === 'tlink' ? null : $locale]);
        $query = $parameters === [] ? '' : '?'.http_build_query($parameters);

        return match (true) {
            $key === 'tlink' => Domains::url('app', '/'.$page),
            Showcases::isApp($key) && Domains::host($key) !== null => Domains::url($key, '/'.$page),
            Domains::projectHost($key) !== null => Domains::projectUrl($key, '/'.$page),
            default => route($page === 'connexion' ? 'showcase.login' : 'showcase.register', $key),
        }.$query;
    }
}
