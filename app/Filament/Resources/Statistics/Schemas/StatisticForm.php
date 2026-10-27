<?php

namespace App\Filament\Resources\Statistics\Schemas;

use App\Enums\StatisticIcon;
use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StatisticForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("label.{$locale}")
                        ->label('Подпись')
                        ->placeholder('Clients Served')
                        ->required($isRequired)
                        ->maxLength(100),
                    TextInput::make("caption.{$locale}")
                        ->label('Пояснение (страница «О компании»)')
                        ->placeholder('On the market since 2014')
                        ->maxLength(120),
                ]),
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('value')
                            ->label('Значение')
                            ->placeholder('640+')
                            ->required()
                            ->maxLength(20),
                        Select::make('icon')
                            ->label('Иллюстрация (главная)')
                            ->options(StatisticIcon::class),
                        Toggle::make('show_on_home')
                            ->label('Показывать на главной')
                            ->default(true)
                            ->inline(false),
                        Toggle::make('show_on_about')
                            ->label('Показывать на странице «О компании»')
                            ->default(true)
                            ->inline(false),
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
