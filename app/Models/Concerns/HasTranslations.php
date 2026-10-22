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
}
