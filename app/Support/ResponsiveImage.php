<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Smaller WebP copies of the website photos (uploads and bundled images) for the `srcset` of their `<img>` tags, so a
 * phone downloads a 480–800 px WebP instead of the full JPEG or PNG. The copies are made with GD once, kept on the
 * public disk under `image-variants/` and named after the file and its last change, so a replaced upload gets new ones.
 */
class ResponsiveImage
{
    /**
     * Widths of the copies, in pixels; only the ones narrower than the original are made, plus the original width.
     *
     * @var list<int>
     */
    public const array WIDTHS = [480, 800, 1200, 1600, 2000];

    public const string DIRECTORY = 'image-variants';

    public const int QUALITY = 80;

    /**
     * The `srcset` of the image at the given public URL, or null when it can't have one (an external or missing file,
     * an SVG, or no WebP support in GD).
     */
    public static function srcset(?string $url): ?string
    {
        $file = static::localFile($url);

        if ($file === null) {
            return null;
        }

        $variants = static::variants($file);

        if ($variants === []) {
            return null;
        }

        return collect($variants)
            ->map(fn (string $path, int $width): string => Storage::disk('public')->url($path)." {$width}w")
            ->implode(', ');
    }

    /**
     * Make (once) the WebP copies of a local image file.
     *
     * @return array<int, string> paths on the public disk, keyed by width
     */
    public static function variants(string $file): array
    {
        if (! function_exists('imagewebp') || ! is_file($file)) {
            return [];
        }

        $size = @getimagesize($file);

        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return [];
        }

        $originalWidth = (int) $size[0];
        $widths = collect(self::WIDTHS)
            ->filter(fn (int $width): bool => $width < $originalWidth)
            ->push(min($originalWidth, max(self::WIDTHS)))
            ->unique()
            ->sort()
            ->values();

        $name = substr(md5($file.'|'.filemtime($file)), 0, 16);
        $disk = Storage::disk('public');
        $paths = $widths->mapWithKeys(fn (int $width): array => [$width => self::DIRECTORY."/{$name}-{$width}.webp"])->all();
        $missing = array_filter($paths, fn (string $path): bool => ! $disk->exists($path));

        if ($missing === []) {
            return $paths;
        }

        $image = static::open($file, $size[2]);

        if ($image === null) {
            return [];
        }

        try {
            foreach ($missing as $width => $path) {
                $copy = $width < $originalWidth ? imagescale($image, $width) : $image;

                if ($copy === false) {
                    return [];
                }

                imagepalettetotruecolor($copy);
                imagealphablending($copy, false);
                imagesavealpha($copy, true);

                $disk->makeDirectory(self::DIRECTORY);
                imagewebp($copy, $disk->path($path), self::QUALITY);
            }
        } catch (Throwable) {
            return [];
        }

        return $paths;
    }

    /**
     * The file on this server behind a public URL of the website: an upload (`/storage/...`) or a bundled image.
     */
    public static function localFile(?string $url): ?string
    {
        $path = rawurldecode((string) parse_url((string) $url, PHP_URL_PATH));

        if ($path === '' || str_contains($path, '..') || ! preg_match('/\.(jpe?g|png|webp)$/i', $path)) {
            return null;
        }

        $storagePrefix = (string) parse_url(Storage::disk('public')->url(''), PHP_URL_PATH);

        $file = $storagePrefix !== '' && str_starts_with($path, rtrim($storagePrefix, '/').'/')
            ? Storage::disk('public')->path(substr($path, strlen(rtrim($storagePrefix, '/')) + 1))
            : public_path(ltrim($path, '/'));

        return is_file($file) ? $file : null;
    }

    protected static function open(string $file, int $type): ?GdImage
    {
        try {
            $image = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
                IMAGETYPE_PNG => @imagecreatefrompng($file),
                IMAGETYPE_WEBP => @imagecreatefromwebp($file),
                default => false,
            };
        } catch (Throwable) {
            return null;
        }

        return $image instanceof GdImage ? $image : null;
    }
}
