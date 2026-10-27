<?php

namespace App\Filament\Resources\QuoteRequests\Schemas;

use App\Filament\Support\MultilineTextEntry;
use App\Models\QuoteRequest;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QuoteRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Клиент')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Имя')
                            ->placeholder('—'),
                        TextEntry::make('company')
                            ->label('Компания')
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->placeholder('—')
                            ->copyable(),
                        TextEntry::make('phone')
                            ->label('Телефон')
                            ->copyable(),
                    ]),
                Section::make('Маршрут и груз')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('origin_country')
                            ->label('Откуда')
                            ->state(fn (QuoteRequest $record): string => $record->origin())
                            ->placeholder('—'),
                        TextEntry::make('destination_country')
                            ->label('Куда')
                            ->state(fn (QuoteRequest $record): string => $record->destination())
                            ->placeholder('—'),
                        TextEntry::make('cargo_type')
                            ->label('Тип груза')
                            ->badge()
                            ->placeholder('—'),
                        TextEntry::make('cargo_name')
                            ->label('Наименование груза')
                            ->placeholder('—'),
                        TextEntry::make('weight')
                            ->label('Вес, кг')
                            ->numeric(maxDecimalPlaces: 2, locale: 'ru')
                            ->placeholder('—'),
                        TextEntry::make('places')
                            ->label('Количество мест')
                            ->placeholder('—'),
                        TextEntry::make('solution.title')
                            ->label('Услуга')
                            ->state(fn (QuoteRequest $record): ?string => $record->solution?->translate('title'))
                            ->placeholder('Не выбрана'),
                        MultilineTextEntry::make('comment')
                            ->label('Комментарий')
                            ->placeholder('—'),
                    ]),
                Section::make('Обработка')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('number')
                            ->label('Номер заявки')
                            ->state(fn (QuoteRequest $record): string => $record->number())
                            ->copyable(),
                        TextEntry::make('status')
                            ->label('Статус')
                            ->badge(),
                        TextEntry::make('source')
                            ->label('Откуда пришла')
                            ->badge(),
                        TextEntry::make('locale')
                            ->label('Язык сайта')
                            ->badge(),
                        TextEntry::make('created_at')
                            ->label('Получена')
                            ->dateTime('d.m.Y H:i'),
                        MultilineTextEntry::make('admin_notes')
                            ->label('Заметки менеджера')
                            ->placeholder('—'),
                    ]),
            ]);
    }
}
