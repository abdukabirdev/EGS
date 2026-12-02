<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;

/**
 * The title and description of a page in search results and AI answers, in every language. Empty fields fall back to
 * the page heading and its intro.
 */
class SeoFields
{
    /**
     * @param  string  $prefix  the state path in front of the fields, e.g. `about_page.` on a page of texts
     */
    public static function section(string $prefix = '', string $name = 'seo'): Section
    {
        return Section::make('SEO: заголовок и описание в Google, Яндексе и ответах ИИ')
            ->description('Если оставить пустым, берётся заголовок страницы с « — EGS Group» и описание под заголовком.')
            ->collapsible()
            ->columnSpanFull()
            ->schema([
                TranslatableTabs::make(fn (string $locale): array => [
                    TextInput::make("{$prefix}seo_title.{$locale}")
                        ->label('SEO-заголовок (title)')
                        ->helperText('Главный запрос + город/направление + бренд, до 60 символов. Пример: «Автоперевозки из Китая в Ташкент — EGS Group».')
                        ->maxLength(70),
                    Textarea::make("{$prefix}seo_description.{$locale}")
                        ->label('SEO-описание (description)')
                        ->helperText('1–2 предложения, 140–160 символов: что, откуда/куда, сроки или выгода, призыв.')
                        ->rows(2)
                        ->maxLength(200),
                ], $name),
            ]);
    }
}
