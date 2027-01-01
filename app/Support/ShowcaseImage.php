<?php

namespace App\Support;

use App\Models\ShowcasePage;
use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * Image de partage (Open Graph, 1200 × 630) d'une page vitrine : couleur, photo et logo du projet, son nom et « By Tunivisions Foundation ».
 * Dessinée une fois puis gardée ; son adresse change dès que la page change, pour que les réseaux sociaux la relisent.
 */
final class ShowcaseImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    private const MARGIN = 80;

    private const TILE = 300;

    public static function url(string $key, ?ShowcasePage $record): string
    {
        return route('showcase.image', ['showcase' => $key, 'v' => substr(self::version($key, $record), 0, 10)]);
    }

    /** Chemin (disque public) du fichier, créé au besoin ; null si le serveur ne sait pas dessiner de texte. */
    public static function path(string $key): ?string
    {
        if (! function_exists('imagettftext')) {
            return null;
        }

        $record = Showcases::record($key);
        $disk = Storage::disk('public');
        $path = "showcases/partage/{$key}-".self::version($key, $record).'.jpg';

        if (! $disk->exists($path)) {
            $outdated = array_filter($disk->files('showcases/partage'), fn (string $file): bool => preg_match('#/'.preg_quote($key, '#').'-[0-9a-f]{40}\.jpg$#', $file) === 1);
            $disk->put($path, self::draw($key, $record));
            $disk->delete(array_values($outdated));
        }

        return $path;
    }

    private static function version(string $key, ?ShowcasePage $record): string
    {
        return sha1(implode('|', ['1', Showcases::name($key, 'fr'), Showcases::color($key, $record), Showcases::coverFile($key, $record), Showcases::logoFile($key), config('mobile.icons_version')]));
    }

    private static function draw(string $key, ?ShowcasePage $record): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $rgb = array_map(hexdec(...), str_split(ltrim(Showcases::color($key, $record), '#'), 2));
        $shade = fn (float $part): array => array_map(fn (int $channel): int => (int) round($channel * $part), $rgb);
        $cover = self::open(Showcases::coverFile($key, $record));

        if ($cover !== null) {
            $scale = max(self::WIDTH / imagesx($cover), self::HEIGHT / imagesy($cover));
            [$width, $height] = [(int) round(self::WIDTH / $scale), (int) round(self::HEIGHT / $scale)];
            imagecopyresampled($image, $cover, 0, 0, intdiv(imagesx($cover) - $width, 2), intdiv(imagesy($cover) - $height, 2), self::WIDTH, self::HEIGHT, $width, $height);
        }

        // Dégradé aux couleurs du projet ; sur une photo, il reste assez opaque pour lire le texte blanc.
        for ($x = 0; $x < self::WIDTH; $x++) {
            $progress = $x / self::WIDTH;
            $alpha = $cover === null ? 0 : (int) round(12 + 50 * $progress);
            imageline($image, $x, 0, $x, self::HEIGHT, imagecolorallocatealpha($image, ...[...$shade(0.5 + 0.35 * $progress), $alpha]));
        }

        $logo = self::open(Showcases::logoFile($key));
        $textWidth = self::WIDTH - 2 * self::MARGIN - ($logo === null ? 0 : self::TILE + 60);
        $white = imagecolorallocate($image, 255, 255, 255);
        [$lines, $size] = self::fit(Showcases::name($key, 'fr'), $textWidth);
        $lineHeight = (int) round($size * 1.45);
        $y = intdiv(self::HEIGHT - count($lines) * $lineHeight - 50, 2) + (int) round($size * 1.15);

        foreach ($lines as $line) {
            imagettftext($image, $size, 0, self::MARGIN, $y, $white, self::font(), $line);
            $y += $lineHeight;
        }

        imagettftext($image, 25, 0, self::MARGIN + 3, $y, $white, self::font(), 'By Tunivisions Foundation');

        if ($logo !== null) {
            self::tile($image, $logo, $white);
        }

        ob_start();
        imagejpeg($image, null, 86);

        return (string) ob_get_clean();
    }

    /** Logo sur un carré blanc arrondi, à droite. */
    private static function tile(GdImage $image, GdImage $logo, int $white): void
    {
        $left = self::WIDTH - self::MARGIN - self::TILE;
        $top = intdiv(self::HEIGHT - self::TILE, 2);
        [$right, $bottom, $radius] = [$left + self::TILE, $top + self::TILE, 48];

        imagefilledrectangle($image, $left + $radius, $top, $right - $radius, $bottom, $white);
        imagefilledrectangle($image, $left, $top + $radius, $right, $bottom - $radius, $white);

        foreach ([[$left + $radius, $top + $radius], [$right - $radius, $top + $radius], [$left + $radius, $bottom - $radius], [$right - $radius, $bottom - $radius]] as [$x, $y]) {
            imagefilledellipse($image, $x, $y, 2 * $radius, 2 * $radius, $white);
        }

        $scale = min((self::TILE - 80) / imagesx($logo), (self::TILE - 80) / imagesy($logo));
        [$width, $height] = [(int) round(imagesx($logo) * $scale), (int) round(imagesy($logo) * $scale)];
        imagecopyresampled($image, $logo, $left + intdiv(self::TILE - $width, 2), $top + intdiv(self::TILE - $height, 2), 0, 0, $width, $height, imagesx($logo), imagesy($logo));
    }

    /** Plus grande taille qui tient en deux lignes. @return array{0: array<int, string>, 1: int} */
    private static function fit(string $text, int $maxWidth): array
    {
        $width = function (string $line, int $size): int {
            $box = imagettfbbox($size, 0, self::font(), $line);

            return $box[2] - $box[0];
        };
        $lines = [$text];

        for ($size = 76; $size >= 32; $size -= 4) {
            $lines = [''];

            foreach (explode(' ', $text) as $word) {
                $candidate = trim(end($lines).' '.$word);

                if (end($lines) === '' || $width($candidate, $size) <= $maxWidth) {
                    $lines[array_key_last($lines)] = $candidate;
                } else {
                    $lines[] = $word;
                }
            }

            if (count($lines) <= 2 && max(array_map(fn (string $line): int => $width($line, $size), $lines)) <= $maxWidth) {
                return [$lines, $size];
            }
        }

        return [array_slice($lines, 0, 2), 32];
    }

    private static function open(?string $file): ?GdImage
    {
        if ($file === null || ! is_file($file) || ! ($info = @getimagesize($file)) || $info[0] * $info[1] > 40_000_000) {
            return null;
        }

        return @imagecreatefromstring((string) file_get_contents($file)) ?: null;
    }

    private static function font(): string
    {
        return resource_path('fonts/SpaceGrotesk-Bold.ttf');
    }
}
