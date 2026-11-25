<?php

namespace App\Filament\Pages;

use App\Filament\Support\TranslatableTabs;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts around the form of the "Request a quote" page.
 */
class ManageQuotePage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?int $navigationSort = 9;

    protected static ?string $navigationLabel = 'Расчёт стоимости';

    protected static ?string $title = 'Страница «Расчёт стоимости»';

    public static function groups(): array
    {
        return ['quote_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ...$this->pageHeaderFields('quote_page'),
                Section::make('Боковая колонка')
                    ->columnSpanFull()
                    ->schema([
                        $this->itemsRepeater('quote_page.steps', 'Что будет дальше (шаги)', fn (): array => [
                            $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("title.{$locale}")
                                ->label('Заголовок')
                                ->required($isRequired)
                                ->maxLength(60)),
                            $this->languages(fn (string $locale): Textarea => Textarea::make("text.{$locale}")
                                ->label('Текст')
                                ->rows(2)
                                ->maxLength(200)),
                        ]),
                        TranslatableTabs::make(fn (string $locale): array => [
                            TextInput::make("quote_page.talk_note.{$locale}")
                                ->label('Подпись под телефоном')
                                ->placeholder('Mon–Sat, 09:00–18:00 · replies in Telegram within 15 min'),
                        ], 'talk'),
                        $this->itemsRepeater('quote_page.trust', 'Цифры под блоком', fn (): array => [
                            TextInput::make('value')
                                ->label('Значение')
                                ->placeholder('640+')
                                ->required()
                                ->maxLength(10),
                            $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("label.{$locale}")
                                ->label('Подпись')
                                ->required($isRequired)
                                ->maxLength(40)),
                        ], 'value')
                            ->maxItems(3),
                    ]),
            ]);
    }
}
