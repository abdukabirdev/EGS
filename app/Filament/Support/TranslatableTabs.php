<?php

namespace App\Filament\Support;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * Builds one tab per website language for fields stored as `['en' => ..., 'ru' => ..., 'uz' => ...]` JSON.
 */
class TranslatableTabs
{
    /**
     * The cookie that remembers the language last chosen in any language tabs, so every language tabs open on it.
     */
    public const string LANGUAGE_COOKIE = 'admin_language';

    /**
     * The language tabs all follow the language chosen in any of them: the others on the page switch at once and the
     * tabs of the pages opened later start on it.
     *
     * @param  Closure(string $locale, bool $isFallbackLocale): array<Component|Field>  $fields
     */
    public static function make(Closure $fields, string $name = 'translations'): Tabs
    {
        $fallbackLocale = config()->string('app.fallback_locale');
        $locales = array_keys(config()->array('app.supported_locales'));

        $tabs = collect(config()->array('app.supported_locales'))
            ->map(fn (string $language, string $locale): Tab => Tab::make($language)
                ->key("{$name}-{$locale}")
                // The tab's attributes go on both its button and its panel; only the button switches the language.
                ->extraAttributes([
                    'data-language' => $locale,
                    'x-on:click.capture' => "if (\$el.classList.contains('fi-tabs-item')) { document.cookie = '".self::LANGUAGE_COOKIE."={$locale}; path=/; max-age=31536000; samesite=lax'; \$dispatch('admin-language-selected', '{$locale}') }",
                ])
                ->schema($fields($locale, $locale === $fallbackLocale)))
            ->values()
            ->all();

        return Tabs::make($name)
            ->tabs($tabs)
            ->activeTab(fn (): int => (int) array_search(request()->cookie(self::LANGUAGE_COOKIE, $fallbackLocale), $locales, true) + 1)
            ->extraAttributes([
                'x-on:admin-language-selected.window' => "selectTab(\$el.querySelector('.fi-tabs-item[data-language=' + \$event.detail + ']')?.dataset.tabKey)",
            ])
            ->columnSpanFull();
    }

    /**
     * One field per website language side by side, marked with the language code — for repeater items, where tabs take too much room.
     *
     * @param  Closure(string $locale, bool $isFallbackLocale): Field  $field
     * @return list<Field>
     */
    public static function inline(Closure $field): array
    {
        $fallbackLocale = config()->string('app.fallback_locale');

        return array_values(collect(config()->array('app.supported_locales'))
            ->map(fn (string $language, string $locale): Field => $field($locale, $locale === $fallbackLocale)->hint(mb_strtoupper($locale)))
            ->all());
    }

    /**
     * A one-line text for the side-by-side language fields: a long text wraps onto the next lines instead of hiding its
     * end, while Enter adds no line break and pasted line breaks are saved as spaces.
     */
    public static function wrappingTextInput(string $name): Textarea
    {
        return Textarea::make($name)
            ->rows(1)
            ->autosize()
            ->extraInputAttributes(['x-on:keydown.enter.prevent' => ''])
            ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : preg_replace('/\s*\R\s*/u', ' ', $state));
    }
}
