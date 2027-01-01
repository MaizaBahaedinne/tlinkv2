<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

use function Illuminate\Support\defer;

/**
 * Versions réduites (WebP) des images envoyées : un avatar de 4480 px n'est plus téléchargé pour être affiché à 40 px.
 * L'original n'est jamais modifié. Les GIF, peut-être animés, et les images illisibles gardent leur original.
 */
final class Thumbnail
{
    public const AVATAR = 320;

    public const LOGO = 320;

    public const BANNER = 1280;

    /** Largeurs proposées pour les photos des publications. */
    public const PHOTO_WIDTHS = [640, 1280];

    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    private const MAX_PIXELS = 60_000_000;

    private const QUALITY = 80;

    /**
     * Chemin (disque public) de la vignette d'une image publique, ou de l'original tant qu'elle n'existe pas :
     * elle est alors créée après l'envoi de la réponse, sans ralentir la page.
     */
    public static function publicPath(string $path, int $width): string
    {
        $disk = Storage::disk('public');
        $thumbnail = self::pathFor($path, $width);

        if ($disk->exists($thumbnail)) {
            return $thumbnail;
        }

        // Une seule tentative par heure : une image illisible n'est pas retentée à chaque page.
        if ($disk->exists($path) && Cache::add('thumbnail:'.$thumbnail, true, now()->addHour())) {
            defer(fn () => rescue(fn () => self::make('public', $path, $width, 'public')), 'thumbnail:'.$thumbnail);
        }

        return $path;
    }

    /** Adresse publique de {@see self::publicPath()}. */
    public static function url(string $path, int $width): string
    {
        return Storage::disk('public')->url(self::publicPath($path, $width));
    }

    /**
     * Crée au besoin la vignette et renvoie son chemin sur le disque de destination ; null si l'original doit être servi.
     */
    public static function make(string $disk, string $path, int $width, string $targetDisk): ?string
    {
        $target = Storage::disk($targetDisk);
        $thumbnail = self::pathFor($path, $width);

        if ($target->exists($thumbnail)) {
            return $thumbnail;
        }

        $file = Storage::disk($disk)->path($path);
        $size = is_file($file) ? @getimagesize($file) : false;

        if (! function_exists('imagewebp') || $size === false || ! in_array($size[2], self::TYPES, true) || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $previousLimit = ini_set('memory_limit', '512M');

        try {
            $content = self::encode($file, $size[2], $width);
        } finally {
            if ($previousLimit !== false) {
                @ini_set('memory_limit', $previousLimit);
            }
        }

        // Une petite image déjà légère ne gagne rien à être convertie.
        if ($content === null || strlen($content) >= filesize($file)) {
            return null;
        }

        return $target->put($thumbnail, $content) ? $thumbnail : null;
    }

    private static function pathFor(string $path, int $width): string
    {
        return "thumbs/{$width}/".sha1($path).'.webp';
    }

    private static function encode(string $file, int $type, int $width): ?string
    {
        $source = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            default => @imagecreatefromwebp($file),
        };

        if (! $source instanceof GdImage) {
            return null;
        }

        imagepalettetotruecolor($source);

        // Réduire d'abord, redresser ensuite : la rotation d'une photo entière doublerait la mémoire nécessaire.
        $rotation = $type === IMAGETYPE_JPEG ? self::rotation($file) : 0;
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $ratio = min(1, $width / ($rotation % 180 === 0 ? $sourceWidth : $sourceHeight));
        $image = imagecreatetruecolor(max(1, (int) round($sourceWidth * $ratio)), max(1, (int) round($sourceHeight * $ratio)));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, imagesx($image), imagesy($image), $sourceWidth, $sourceHeight);

        if ($rotation !== 0) {
            $image = imagerotate($image, $rotation, 0);
        }

        ob_start();
        $encoded = imagewebp($image, null, self::QUALITY);
        $content = (string) ob_get_clean();

        return $encoded && $content !== '' ? $content : null;
    }

    /** Rotation (sens antihoraire, comme imagerotate) indiquée par l'appareil photo. */
    private static function rotation(string $file): int
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($file) : false;

        return match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
    }
}
