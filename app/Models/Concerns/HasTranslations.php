<?php

namespace App\Models\Concerns;

use App\Support\Translation;

trait HasTranslations
{
    /**
     * Get the value of a translatable attribute for the given locale, falling back to the fallback locale.
     */
    public function translate(string $attribute, ?string $locale = null): string
    {
        return Translation::pick($this->getAttribute($attribute), $locale);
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
