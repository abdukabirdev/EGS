<?php

namespace App\Filament\Resources\QuoteRequests\Schemas;

use App\Enums\QuoteRequestStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Staff only manage the processing status and internal notes; the submitted details stay as the client sent them.
 */
class QuoteRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Обработка заявки')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('status')
                            ->label('Статус')
                            ->options(QuoteRequestStatus::class)
                            ->required(),
                        Textarea::make('admin_notes')
                            ->label('Заметки менеджера')
                            ->rows(4)
                            ->maxLength(2000),
                    ]),
            ]);
    }
}
