<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Enums\ContactMessageStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Staff only manage the processing status and internal notes; the message stays as the visitor sent it.
 */
class ContactMessageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Обработка сообщения')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->label('Статус')
                            ->options(ContactMessageStatus::class)
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Заметки менеджера')
                            ->rows(4)
                            ->maxLength(2000),
                    ]),
            ]);
    }
}
