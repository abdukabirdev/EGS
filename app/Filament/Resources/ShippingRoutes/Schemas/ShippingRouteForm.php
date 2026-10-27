<?php

namespace App\Filament\Resources\ShippingRoutes\Schemas;

use App\Enums\TransportMode;
use App\Filament\Support\SortOrderInput;
use App\Filament\Support\TranslatableTabs;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ShippingRouteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslatableTabs::make(fn (string $locale, bool $isRequired): array => [
                    TextInput::make("origin.{$locale}")
                        ->label('Откуда')
                        ->placeholder('China')
                        ->required($isRequired)
                        ->maxLength(80),
                    TextInput::make("destination.{$locale}")
                        ->label('Куда')
                        ->placeholder('Uzbekistan')
                        ->required($isRequired)
                        ->maxLength(80),
                    TextInput::make("transit_time.{$locale}")
                        ->label('Срок в пути')
                        ->placeholder('7–14 days')
                        ->maxLength(40),
                ]),
                Section::make()
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        CheckboxList::make('transport_modes')
                            ->label('Виды транспорта')
                            ->options(TransportMode::class)
                            ->columns(2),
                        SortOrderInput::make(),
                        Toggle::make('is_active')
                            ->label('Показывать на сайте')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
