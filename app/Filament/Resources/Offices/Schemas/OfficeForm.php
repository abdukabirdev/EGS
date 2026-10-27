<?php

namespace App\Filament\Resources\Offices\Schemas;

use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OfficeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("city.{$locale}")
                        ->label('Город')
                        ->placeholder('Tashkent')
                        ->required($isRequired)
                        ->maxLength(80),
                    TextInput::make("address.{$locale}")
                        ->label('Адрес')
                        ->placeholder('Amir Temur Ave. 107B, office 12, Tashkent, Uzbekistan')
                        ->maxLength(200),
                    TextInput::make("working_hours.{$locale}")
                        ->label('Часы работы')
                        ->placeholder('Mon–Sat, 09:00–18:00')
                        ->maxLength(80),
                ]),
                Section::make('Контакты')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('phone')
                            ->label('Телефон')
                            ->tel()
                            ->maxLength(40),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(160),
                    ]),
                Section::make('Карта')
                    ->description('Координаты офиса: в Google Maps нажмите правой кнопкой на здание и скопируйте два числа.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('latitude')
                            ->label('Широта')
                            ->placeholder('41.3388')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90),
                        TextInput::make('longitude')
                            ->label('Долгота')
                            ->placeholder('69.2848')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180),
                    ]),
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('is_head_office')
                            ->label('Головной офис')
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
