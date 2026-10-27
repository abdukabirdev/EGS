<?php

namespace App\Filament\Support;

use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\HtmlString;

/**
 * A long text typed by a person (a message, a comment, notes), shown with its line breaks.
 */
class MultilineTextEntry
{
    public static function make(string $name): TextEntry
    {
        return TextEntry::make($name)
            ->formatStateUsing(fn (?string $state): ?HtmlString => $state === null ? null : new HtmlString(nl2br(e($state), false)))
            ->columnSpanFull();
    }
}
