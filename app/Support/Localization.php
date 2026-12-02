<?php

namespace App\Support;

use App\Http\Middleware\SetLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Language-prefixed website URLs: Russian pages live at `/about`, the other languages at `/en/about`, `/uz/about`.
 */
class Localization
{
    /**
     * Get the codes of the website languages, in the order of the language switcher.
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_map('strval', array_keys(config()->array('app.supported_locales')));
    }

    /**
     * Get the language whose pages have no URL prefix.
     */
    public static function defaultLocale(): string
    {
        return config()->string('app.site_default_locale');
    }

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, static::locales(), true);
    }

    /**
     * Register the given website routes once per language: unprefixed for the default language and under
     * `/{locale}` (with route names prefixed by `{locale}.`) for the others.
     */
    public static function routes(Closure $routes): void
    {
        foreach (static::locales() as $locale) {
            $group = Route::middleware(SetLocale::class.':'.$locale);

            if ($locale !== static::defaultLocale()) {
                $group->prefix($locale)->name("{$locale}.");
            }

            $group->group($routes);
        }
    }

    /**
     * Get the name of a website route in the given language (the current one by default), e.g. `ru.about`.
     */
    public static function routeName(string $name, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return static::isSupported($locale) && $locale !== static::defaultLocale() ? "{$locale}.{$name}" : $name;
    }

    /**
     * Generate the URL of a website page in the given language (the current one by default).
     */
    public static function route(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return route(static::routeName($name, $locale), $parameters, $absolute);
    }

    /**
     * Get the language of a URL path from its first segment.
     */
    public static function fromPath(string $path): string
    {
        $segment = explode('/', trim($path, '/'))[0];

        return static::isSupported($segment) ? $segment : static::defaultLocale();
    }

    /**
     * Get the URL of the given request's page in another language, keeping its query string.
     */
    public static function switchUrl(string $locale, ?Request $request = null, bool $withQuery = true): string
    {
        $request ??= request();

        $segments = array_values(array_filter(explode('/', trim($request->path(), '/')), fn (string $segment): bool => $segment !== ''));

        if (isset($segments[0]) && static::isSupported($segments[0]) && $segments[0] !== static::defaultLocale()) {
            array_shift($segments);
        }

        if ($locale !== static::defaultLocale()) {
            array_unshift($segments, $locale);
        }

        $query = $withQuery ? $request->getQueryString() : null;

        return url(implode('/', $segments)).($query ? "?{$query}" : '');
    }

    /**
     * Get the value of the `lang` attribute of the page in the given website language, e.g. `uz-Latn`.
     */
    public static function htmlLang(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'uz' ? 'uz-Latn' : str_replace('_', '-', $locale);
    }

    /**
     * Get the locale Carbon should use to format dates in the given website language (Uzbek pages use the Latin script).
     */
    public static function dateLocale(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === 'uz' ? 'uz_Latn' : $locale;
    }

    /**
     * Get the Open Graph locale of the given website language, e.g. `ru_RU`.
     */
    public static function openGraphLocale(?string $locale = null): string
    {
        return match ($locale ?? app()->getLocale()) {
            'ru' => 'ru_RU',
            'uz' => 'uz_UZ',
            default => 'en_US',
        };
    }
}
