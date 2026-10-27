<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Filament\Support\MultilineTextEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ContactMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Отправитель')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Имя'),
                        TextEntry::make('phone')
                            ->label('Телефон')
                            ->copyable(),
                        TextEntry::make('email')
                            ->label('Email')
                            ->placeholder('—')
                            ->copyable(),
                        TextEntry::make('locale')
                            ->label('Язык сайта')
                            ->badge(),
                    ]),
                Section::make('Сообщение')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('topic')
                            ->label('Тема')
                            ->badge(),
                        TextEntry::make('created_at')
                            ->label('Получено')
                            ->dateTime('d.m.Y H:i'),
                        MultilineTextEntry::make('message')
                            ->label('Текст'),
                    ]),
                Section::make('Обработка')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')
                            ->label('Статус')
                            ->badge(),
                        MultilineTextEntry::make('admin_notes')
                            ->label('Заметки менеджера')
                            ->placeholder('—'),
                    ]),
            ]);
    }
}
