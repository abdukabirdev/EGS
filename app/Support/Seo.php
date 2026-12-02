<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The title and description of a page for search engines: the SEO texts from the admin panel when they are filled in,
 * otherwise the page heading (with the company name) and its intro.
 */
class Seo
{
    public const string TITLE_SUFFIX = ' — EGS Group';

    /**
     * The name of the page: its heading on one line, or the given default.
     *
     * @param  array<string, mixed>  $content
     */
    public static function name(array $content, string $default): string
    {
        return static::oneLine($content['title'] ?? null) ?: $default;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function title(array $content, string $default): string
    {
        return static::oneLine($content['seo_title'] ?? null) ?: static::name($content, $default).self::TITLE_SUFFIX;
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function description(array $content, string $fallbackKey = 'intro'): ?string
    {
        return static::oneLine($content['seo_description'] ?? null) ?: (static::oneLine($content[$fallbackKey] ?? null) ?: null);
    }

    public static function oneLine(mixed $text): string
    {
        return is_string($text) ? Str::squish(strip_tags($text)) : '';
    }
}
