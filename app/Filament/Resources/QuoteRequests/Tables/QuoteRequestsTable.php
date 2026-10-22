<?php

namespace App\Filament\Resources\QuoteRequests\Tables;

use App\Enums\QuoteRequestStatus;
use App\Models\QuoteRequest;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class QuoteRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Получена')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Клиент')
                    ->description(fn (QuoteRequest $record): ?string => $record->company)
                    ->searchable(['name', 'company']),
                TextColumn::make('phone')
                    ->label('Контакты')
                    ->description(fn (QuoteRequest $record): string => $record->email)
                    ->searchable(['phone', 'email']),
                TextColumn::make('origin')
                    ->label('Маршрут')
                    ->formatStateUsing(fn (QuoteRequest $record): string => "{$record->origin} → {$record->destination}")
                    ->searchable(['origin', 'destination']),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(QuoteRequestStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
