<?php

namespace App\Filament\Pages;

use App\Filament\Support\ImageUpload;
use App\Filament\Support\TranslatableTabs;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts and photos of the "Our team" page; the people are in the team members list.
 */
class ManageTeamPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Наша команда';

    protected static ?string $title = 'Страница «Наша команда»';

    public static function groups(): array
    {
        return ['team_page'];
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
                            ->schema($this->pageHeaderFields('team_page')),
                        Tab::make('Жизнь компании')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("team_page.life_heading.{$locale}")
                                        ->label('Заголовок')
                                        ->rows(2),
                                    Textarea::make("team_page.life_text.{$locale}")
                                        ->label('Текст справа')
                                        ->rows(2),
                                ], 'life'),
                                ImageUpload::make('team_page.life_photos', 'team-life')
                                    ->label('Фотографии')
                                    ->helperText('Показываются рядами по три; первый ряд выше. Порядок меняется перетаскиванием.')
                                    ->multiple()
                                    ->reorderable()
                                    ->maxFiles(12)
                                    ->maxSize(5120),
                            ]),
                        Tab::make('Отделы и вакансии')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale): array => [
                                    Textarea::make("team_page.people_heading.{$locale}")
                                        ->label('Заголовок блока с сотрудниками')
                                        ->helperText('Сотрудники и отделы — в разделе «Команда и карьера».')
                                        ->rows(2),
                                    Textarea::make("team_page.join_heading.{$locale}")
                                        ->label('Заголовок баннера «Want to join»')
                                        ->rows(2),
                                    Textarea::make("team_page.join_text.{$locale}")
                                        ->label('Текст баннера')
                                        ->rows(2),
                                ], 'join'),
                                $this->imageUpload('team_page.join_image', 'Фон баннера'),
                            ]),
                    ])),
            ]);
    }
}
