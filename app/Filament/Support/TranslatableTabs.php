<?php

namespace App\Filament\Support;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Builds one tab per website language for fields stored as `['en' => ..., 'ru' => ..., 'uz' => ...]` JSON.
 */
class TranslatableTabs
{
    /**
     * @param  Closure(string $locale, bool $isFallbackLocale): array<Component|Field>  $fields
     */
    public static function make(Closure $fields, string $name = 'translations'): Tabs
    {
        $fallbackLocale = config()->string('app.fallback_locale');

        $tabs = collect(config()->array('app.supported_locales'))
            ->map(fn (string $language, string $locale): Tab => Tab::make($language)
                ->key("{$name}-{$locale}")
                ->schema($fields($locale, $locale === $fallbackLocale)))
            ->values()
            ->all();

        return Tabs::make($name)
            ->tabs($tabs)
            ->columnSpanFull();
    }
}
