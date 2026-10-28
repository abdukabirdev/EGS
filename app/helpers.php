<?php

use App\Support\Localization;

if (! function_exists('localized_route')) {
    /**
     * Generate the URL of a website page in the current language (or the given one), e.g. `/ru/about`.
     */
    function localized_route(string $name, mixed $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        return Localization::route($name, $parameters, $locale, $absolute);
    }
}
