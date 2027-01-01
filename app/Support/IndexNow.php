<?php

namespace App\Support;

use App\Http\Controllers\Site\SeoController;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;

/**
 * IndexNow : prévient Bing (donc Copilot et la recherche de ChatGPT), Yandex et Seznam des pages publiques nouvelles ou modifiées.
 * Google n'y participe pas : il lit le plan du site. Inactif tant qu'aucune clé n'est configurée (INDEXNOW_KEY).
 */
final class IndexNow
{
    private const ENDPOINT = 'https://api.indexnow.org/indexnow';

    public static function key(): ?string
    {
        $key = (string) config('services.indexnow.key');

        return preg_match('/^[a-zA-Z0-9-]{8,128}$/', $key) === 1 ? $key : null;
    }

    /**
     * Adresses du plan du site, toutes ou seulement celles modifiées depuis une date.
     *
     * @return array<int, string>
     */
    public static function urls(?CarbonInterface $since = null): array
    {
        $urls = [];

        foreach (simplexml_load_string((string) app(SeoController::class)->sitemap()->getContent())->url as $entry) {
            $modified = (string) $entry->lastmod;

            if ($since === null || ($modified !== '' && CarbonImmutable::parse($modified)->gte($since))) {
                $urls[] = (string) $entry->loc;
            }
        }

        return $urls;
    }

    /**
     * Un envoi par adresse de site : chacune prouve sa clé par son propre fichier /indexnow.txt.
     *
     * @param  array<int, string>  $urls
     */
    public static function submit(array $urls): int
    {
        $key = self::key();

        if ($key === null || $urls === []) {
            return 0;
        }

        $sent = 0;

        foreach (collect($urls)->groupBy(fn (string $url): string => (string) parse_url($url, PHP_URL_HOST)) as $host => $pages) {
            $response = rescue(fn () => Http::timeout(10)->post(self::ENDPOINT, [
                'host' => $host,
                'key' => $key,
                'keyLocation' => "https://{$host}/indexnow.txt",
                'urlList' => $pages->values()->all(),
            ]));

            $sent += $response?->successful() ? $pages->count() : 0;
        }

        return $sent;
    }
}
