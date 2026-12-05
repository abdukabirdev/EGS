<?php

namespace App\Support;

/**
 * Resolves content stored as `['en' => ..., 'ru' => ..., 'uz' => ...]` maps to the current website language.
 */
class Translation
{
    /**
     * Fields that are never taken from another language: a search title or description in the wrong language is worse
     * than none, as the page then falls back to its own heading and intro.
     *
     * @var list<string>
     */
    public const array WITHOUT_FALLBACK = ['seo_title', 'seo_description'];

    /**
     * Pick the translation for the given locale, falling back to the fallback locale when it is empty (unless the
     * fallback is turned off).
     *
     * @param  array<string, string|null>|string|null  $translations
     */
    public static function pick(array|string|null $translations, ?string $locale = null, bool $fallback = true): string
    {
        if (! is_array($translations)) {
            return (string) $translations;
        }

        $locale ??= app()->getLocale();

        if (filled($translations[$locale] ?? null)) {
            return (string) $translations[$locale];
        }

        return $fallback ? (string) ($translations[config('app.fallback_locale')] ?? '') : '';
    }

    /**
     * Whether the value has its own text in the given locale (not only through the fallback).
     *
     * @param  array<string, string|null>|string|null  $translations
     */
    public static function has(array|string|null $translations, ?string $locale = null): bool
    {
        return is_array($translations) ? filled($translations[$locale ?? app()->getLocale()] ?? null) : filled($translations);
    }

    /**
     * Resolve every translatable value of a settings group, leaving plain values (paths, emails) untouched.
     * Lists of items (e.g. the steps of a block, edited with a repeater) are resolved item by item.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function resolveAll(array $values, ?string $locale = null): array
    {
        return collect($values)
            ->map(fn (mixed $value, int|string $key): mixed => match (true) {
                static::isTranslationMap($value) => static::pick($value, $locale, fallback: ! in_array($key, self::WITHOUT_FALLBACK, true)),
                static::isItemList($value) => array_map(fn (array $item): array => static::resolveAll($item, $locale), $value),
                default => $value,
            })
            ->all();
    }

    /**
     * Whether the value is a list of items with fields of their own, e.g. `[['title' => [...], 'text' => [...]], ...]`.
     */
    public static function isItemList(mixed $value): bool
    {
        return is_array($value)
            && $value !== []
            && array_is_list($value)
            && collect($value)->every(fn (mixed $item): bool => is_array($item) && ! array_is_list($item));
    }

    /**
     * Whether the value is a map keyed only by supported locales.
     */
    public static function isTranslationMap(mixed $value): bool
    {
        return is_array($value)
            && $value !== []
            && array_diff(array_keys($value), array_keys(config('app.supported_locales'))) === [];
    }
}
