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
 * Edits the texts of the contacts page; the phone, email and address come from the site contacts and the offices list.
 */
class ManageContactsPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?int $navigationSort = 8;

    protected static ?string $navigationLabel = 'Контакты';

    protected static ?string $title = 'Страница «Контакты»';

    public static function groups(): array
    {
        return ['contacts_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ...$this->pageHeaderFields('contacts_page'),
                Section::make('Блоки страницы')
                    ->description('Телефон, email, адрес и соцсети редактируются на странице «Главная и контакты», офисы — в разделе «О компании → Офисы».')
                    ->columnSpanFull()
                    ->schema([
                        TranslatableTabs::make(fn (string $locale): array => [
                            TextInput::make("contacts_page.form_heading.{$locale}")
                                ->label('Заголовок формы')
                                ->placeholder('Write to us'),
                            Textarea::make("contacts_page.form_text.{$locale}")
                                ->label('Текст под заголовком формы')
                                ->rows(2),
                            TextInput::make("contacts_page.quote_heading.{$locale}")
                                ->label('Плашка «Need a price?» — заголовок'),
                            TextInput::make("contacts_page.quote_text.{$locale}")
                                ->label('Плашка «Need a price?» — текст'),
                            Textarea::make("contacts_page.offices_heading.{$locale}")
                                ->label('Заголовок блока офисов')
                                ->rows(2),
                            Textarea::make("contacts_page.offices_text.{$locale}")
                                ->label('Текст справа')
                                ->rows(2),
                        ], 'blocks'),
                    ]),
            ]);
    }
}
