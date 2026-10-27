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
 * Edits the texts of the news page and the article sidebar; the posts themselves are in the news list.
 */
class ManageNewsPage extends ManageSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 7;

    protected static ?string $navigationLabel = 'Новости';

    protected static ?string $title = 'Страница «Новости»';

    public static function groups(): array
    {
        return ['news_page'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ...$this->pageHeaderFields('news_page'),
                Section::make('Подписка на Telegram и блок в статье')
                    ->description('Баннер подписки показывается, когда в «Главная и контакты → Контакты» указан Telegram-канал.')
                    ->columnSpanFull()
                    ->schema([
                        TranslatableTabs::make(fn (string $locale): array => [
                            TextInput::make("news_page.telegram_heading.{$locale}")
                                ->label('Заголовок баннера подписки'),
                            Textarea::make("news_page.telegram_text.{$locale}")
                                ->label('Текст баннера')
                                ->rows(2),
                            TextInput::make("news_page.cta_label.{$locale}")
                                ->label('Надпись над призывом в статье')
                                ->placeholder('Shipping on this route?'),
                            Textarea::make("news_page.cta_heading.{$locale}")
                                ->label('Призыв рассчитать доставку (справа от статьи)')
                                ->rows(2),
                        ], 'telegram'),
                    ]),
            ]);
    }
}
