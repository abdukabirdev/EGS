<?php

namespace App\Models\Concerns;

use App\Support\Localization;
use App\Support\Translation;

trait HasTranslations
{
    /**
     * Get the value of a translatable attribute for the given locale, falling back to the fallback locale.
     */
    public function translate(string $attribute, ?string $locale = null): string
    {
        return Translation::pick($this->getAttribute($attribute), $locale, fallback: ! in_array($attribute, Translation::WITHOUT_FALLBACK, true));
    }

    /**
     * Whether the record is written in the given language: none of the given attributes shows the text of the fallback
     * language there. A record that does is kept out of search engines in that language.
     *
     * @param  list<string>|null  $attributes  The main text of the record by default (its `MAIN_TEXT` constant).
     */
    public function isTranslatedTo(string $locale, ?array $attributes = null): bool
    {
        $attributes ??= defined(static::class.'::MAIN_TEXT') ? static::MAIN_TEXT : ['title'];

        return collect($attributes)->every(fn (string $attribute): bool => Translation::has($this->getAttribute($attribute), $locale)
            || ! Translation::has($this->getAttribute($attribute), config()->string('app.fallback_locale')));
    }

    /**
     * The website languages the record is written in.
     *
     * @param  list<string>|null  $attributes
     * @return list<string>
     */
    public function translatedLocales(?array $attributes = null): array
    {
        return array_values(array_filter(Localization::locales(), fn (string $locale): bool => $this->isTranslatedTo($locale, $attributes)));
    }

    /**
     * Get a list attribute (e.g. edited with a repeater) with the translatable fields of every item resolved.
     *
     * @return list<array<string, mixed>>
     */
    public function translateList(string $attribute, ?string $locale = null): array
    {
        $items = $this->getAttribute($attribute);

        if (! is_array($items)) {
            return [];
        }

        return array_values(array_map(fn (mixed $item): array => Translation::resolveAll((array) $item, $locale), $items));
    }
}
