<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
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

    /**
     * Send an address that found the record by another spelling of its slug (`/solutions/Road-Freight`: the database
     * compares slugs case-insensitively) to the page's own address, so search engines see one copy of the page.
     */
    public static function redirectToOwnSlug(string $parameter, string $slug, string $url): void
    {
        $requested = request()->route()?->originalParameter($parameter);

        if ($requested !== null && $requested !== $slug) {
            throw new HttpResponseException(redirect()->to($url, 301));
        }
    }

    public static function oneLine(mixed $text): string
    {
        return is_string($text) ? Str::squish(strip_tags($text)) : '';
    }
}
