<?php

namespace App\Filament\Pages;

use App\Filament\Support\ArticleEditor;
use App\Filament\Support\TranslatableTabs;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edits the texts of the privacy policy and the terms of use pages.
 */
class ManageLegalPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 10;

    protected static ?string $navigationLabel = 'Правовые страницы';

    protected static ?string $title = 'Правовые страницы';

    public static function groups(): array
    {
        return ['legal_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->schema([
                        DatePicker::make('legal_page.updated_at')
                            ->label('Дата последнего обновления')
                            ->helperText('Показывается на обеих страницах.'),
                        Toggle::make('legal_page.noindex')
                            ->label('Скрыть обе страницы от поисковиков')
                            ->helperText('Включено, пока текст временный. Выключите, когда юристы дадут настоящий текст.')
                            ->formatStateUsing(fn (?bool $state): bool => $state ?? true),
                    ]),
                Tabs::make('sections')
                    ->persistTabInQueryString()
                    ->columnSpanFull()
                    ->tabs($this->reviewTabs([
                        Tab::make('Политика конфиденциальности')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    TextInput::make("legal_page.privacy_title.{$locale}")
                                        ->label('Заголовок')
                                        ->placeholder('Privacy Policy')
                                        ->required($isRequired)
                                        ->maxLength(120),
                                    ArticleEditor::make("legal_page.privacy_content.{$locale}")
                                        ->label('Текст')
                                        ->required($isRequired),
                                ], 'privacy'),
                            ]),
                        Tab::make('Условия использования')
                            ->schema([
                                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                                    TextInput::make("legal_page.terms_title.{$locale}")
                                        ->label('Заголовок')
                                        ->placeholder('Terms of Use')
                                        ->required($isRequired)
                                        ->maxLength(120),
                                    ArticleEditor::make("legal_page.terms_content.{$locale}")
                                        ->label('Текст')
                                        ->required($isRequired),
                                ], 'terms'),
                            ]),
                    ])),
            ]);
    }
}
