<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Renders a heading typed in the admin panel.
 */
class Headline
{
    /**
     * Escape the text and keep its line breaks on desktop only: on narrower screens the heading wraps by itself,
     * and a forced break would leave a single word on a line.
     */
    public static function html(?string $text): HtmlString
    {
        $lines = preg_split('/\R/u', trim((string) $text)) ?: [];

        return new HtmlString(implode('<br class="max-lg:hidden"> ', array_map(e(...), $lines)));
    }
}
