<?php

namespace App\Filament\Resources\QuoteRequests\Schemas;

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
                            ->label('Имя'),
                        TextEntry::make('company')
                            ->label('Компания')
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->copyable(),
                        TextEntry::make('phone')
                            ->label('Телефон')
                            ->copyable(),
                    ]),
                Section::make('Груз')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('origin')
                            ->label('Откуда'),
                        TextEntry::make('destination')
                            ->label('Куда'),
                        TextEntry::make('solution.title')
                            ->label('Вид перевозки')
                            ->state(fn (QuoteRequest $record): ?string => $record->solution?->translate('title'))
                            ->placeholder('Не выбран'),
                        TextEntry::make('locale')
                            ->label('Язык сайта')
                            ->badge(),
                        TextEntry::make('cargo_details')
                            ->label('Детали груза')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                Section::make('Обработка')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')
                            ->label('Статус')
                            ->badge(),
                        TextEntry::make('created_at')
                            ->label('Получена')
                            ->dateTime('d.m.Y H:i'),
                        TextEntry::make('admin_notes')
                            ->label('Заметки менеджера')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
