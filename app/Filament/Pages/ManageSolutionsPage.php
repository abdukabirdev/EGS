<?php

namespace App\Filament\Pages;

use App\Filament\Support\TranslatableTabs;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts of the solutions catalog, the texts shared by the pages of the services and the header of the
 * shipping directions page.
 */
class ManageSolutionsPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Услуги';

    protected static ?string $title = 'Страницы услуг';

    public static function groups(): array
    {
        return ['solutions_page', 'solution_page', 'directions_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('sections')
                    ->persistTabInQueryString()
                    ->tabs($this->reviewTabs([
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
                                    $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("title.{$locale}")
                                        ->label('Название')
                                        ->required($isRequired)
                                        ->maxLength(60)),
                                    $this->languages(fn (string $locale): Textarea => Textarea::make("text.{$locale}")
                                        ->label('Текст')
                                        ->rows(2)
                                        ->maxLength(200)),
                                ]),
                                Section::make('Кто отвечает за груз')
                                    ->description('Блок под шагами: экспедитор или перевозчик и кто отвечает за груз на каждом этапе. Пустой список скрывает блок.')
                                    ->schema([
                                        TranslatableTabs::make(fn (string $locale): array => [
                                            Textarea::make("solutions_page.responsibility_heading.{$locale}")
                                                ->label('Заголовок')
                                                ->rows(2),
                                            Textarea::make("solutions_page.responsibility_text.{$locale}")
                                                ->label('Текст справа')
                                                ->rows(4)
                                                ->maxLength(500),
                                        ], 'responsibility'),
                                        $this->itemsRepeater('solutions_page.responsibility', 'Этапы', fn (): array => [
                                            $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("stage.{$locale}")
                                                ->label('Этап')
                                                ->required($isRequired)
                                                ->maxLength(60)),
                                            $this->languages(fn (string $locale): Textarea => Textarea::make("performer.{$locale}")
                                                ->label('Кто выполняет')
                                                ->rows(2)
                                                ->maxLength(120)),
                                            $this->languages(fn (string $locale): Textarea => Textarea::make("egs_role.{$locale}")
                                                ->label('За что отвечает EGS Group')
                                                ->rows(3)
                                                ->maxLength(300)),
                                        ], 'stage'),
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
                                    $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("text.{$locale}")
                                        ->label('Текст')
                                        ->required($isRequired)
                                        ->maxLength(80)),
                                ], 'text'),
                            ]),
                        Tab::make('Направления')
                            ->schema([
                                ...$this->pageHeaderFields('directions_page'),
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("directions_page.list_heading.{$locale}")
                                        ->label('Заголовок блока направлений на странице услуг')
                                        ->helperText('Сами направления — в разделе «Услуги → Направления».')
                                        ->rows(2),
                                ], 'directions'),
                            ]),
                    ])),
            ]);
    }
}
