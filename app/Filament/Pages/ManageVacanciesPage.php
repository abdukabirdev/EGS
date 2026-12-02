<?php

namespace App\Filament\Pages;

use App\Enums\FeatureIcon;
use App\Filament\Support\TranslatableTabs;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts of the vacancies page; the positions are in the vacancies list.
 */
class ManageVacanciesPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Вакансии';

    protected static ?string $title = 'Страница «Вакансии»';

    /**
     * The vacancies are published on the external careers site, so the page is hidden from the admin panel.
     */
    public static function canAccess(): bool
    {
        return false;
    }

    public static function groups(): array
    {
        return ['vacancies_page'];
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
                            ->schema($this->pageHeaderFields('vacancies_page')),
                        Tab::make('Почему EGS')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("vacancies_page.perks_heading.{$locale}")
                                        ->label('Заголовок')
                                        ->rows(2),
                                    Textarea::make("vacancies_page.perks_text.{$locale}")
                                        ->label('Текст справа')
                                        ->rows(2),
                                ], 'perks'),
                                $this->itemsRepeater('vacancies_page.perks', 'Карточки', fn (): array => [
                                    Select::make('icon')
                                        ->label('Иконка')
                                        ->options(FeatureIcon::class)
                                        ->required(),
                                    $this->languages(fn (string $locale, bool $isRequired): Textarea => TranslatableTabs::wrappingTextInput("title.{$locale}")
                                        ->label('Заголовок')
                                        ->required($isRequired)
                                        ->maxLength(60)),
                                    $this->languages(fn (string $locale): Textarea => Textarea::make("text.{$locale}")
                                        ->label('Текст')
                                        ->rows(2)
                                        ->maxLength(200)),
                                ]),
                            ]),
                        Tab::make('Нет вакансий')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    TextInput::make("vacancies_page.empty_heading.{$locale}")
                                        ->label('Заголовок, когда открытых вакансий нет'),
                                    Textarea::make("vacancies_page.empty_text.{$locale}")
                                        ->label('Текст')
                                        ->rows(2),
                                ], 'empty'),
                                TextInput::make('vacancies_page.cv_url')
                                    ->label('Ссылка кнопки «Send your CV»')
                                    ->helperText('Страница компании на hh.uz или ссылка mailto: на почту отдела кадров.')
                                    ->maxLength(255),
                            ]),
                    ])),
            ]);
    }
}
