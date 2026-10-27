<?php

namespace App\Filament\Pages;

use App\Filament\Support\TranslatableTabs;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts of the solutions catalog and the texts shared by the pages of the services.
 */
class ManageSolutionsPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Услуги';

    protected static ?string $title = 'Страницы услуг';

    public static function groups(): array
    {
        return ['solutions_page', 'solution_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('sections')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Заголовок')
                            ->schema($this->pageHeaderFields('solutions_page')),
                        Tab::make('Как мы работаем')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("solutions_page.steps_heading.{$locale}")
                                        ->label('Заголовок')
                                        ->rows(2),
                                    Textarea::make("solutions_page.steps_text.{$locale}")
                                        ->label('Текст справа')
                                        ->rows(2),
                                ], 'steps'),
                                $this->itemsRepeater('solutions_page.steps', 'Шаги (номер ставится автоматически)', fn (): array => [
                                    $this->languages(fn (string $locale, bool $isRequired): TextInput => TextInput::make("title.{$locale}")
                                        ->label('Название')
                                        ->required($isRequired)
                                        ->maxLength(60)),
                                    $this->languages(fn (string $locale): Textarea => Textarea::make("text.{$locale}")
                                        ->label('Текст')
                                        ->rows(2)
                                        ->maxLength(200)),
                                ]),
                            ]),
                        Tab::make('Маршруты')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("solutions_page.routes_heading.{$locale}")
                                        ->label('Заголовок блока «Popular routes»')
                                        ->helperText('Сами маршруты — в разделе «Услуги → Популярные маршруты».')
                                        ->rows(2),
                                    Textarea::make("solutions_page.routes_text.{$locale}")
                                        ->label('Текст справа')
                                        ->rows(2),
                                ], 'routes'),
                            ]),
                        Tab::make('Страница услуги')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("solution_page.other_heading.{$locale}")
                                        ->label('Заголовок блока «Другие услуги»')
                                        ->rows(2),
                                    Textarea::make("solution_page.quote_text.{$locale}")
                                        ->label('Текст рядом с формой быстрого расчёта')
                                        ->helperText('Заголовок формы задаётся у каждой услуги.')
                                        ->rows(2),
                                ], 'service'),
                                $this->itemsRepeater('solution_page.quote_points', 'Пункты с галочками рядом с формой', fn (): array => [
                                    $this->languages(fn (string $locale, bool $isRequired): TextInput => TextInput::make("text.{$locale}")
                                        ->label('Текст')
                                        ->required($isRequired)
                                        ->maxLength(80)),
                                ], 'text'),
                            ]),
                    ]),
            ]);
    }
}
