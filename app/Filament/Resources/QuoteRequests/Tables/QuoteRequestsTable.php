<?php

namespace App\Filament\Resources\QuoteRequests\Tables;

use App\Enums\QuoteRequestSource;
use App\Enums\QuoteRequestStatus;
use App\Filament\Support\StatusSelectColumn;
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
                    ->description(fn (QuoteRequest $record): string => $record->number())
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Клиент')
                    ->state(fn (QuoteRequest $record): string => $record->name ?? '—')
                    ->description(fn (QuoteRequest $record): ?string => $record->company)
                    ->searchable(['name', 'company']),
                TextColumn::make('phone')
                    ->label('Контакты')
                    ->description(fn (QuoteRequest $record): ?string => $record->email)
                    ->searchable(['phone', 'email']),
                TextColumn::make('origin_country')
                    ->label('Маршрут')
                    ->state(fn (QuoteRequest $record): string => "{$record->origin()} → {$record->destination()}")
                    ->description(fn (QuoteRequest $record): ?string => $record->cargo_type?->getLabel())
                    ->searchable(['origin_country', 'origin_city', 'destination_country', 'destination_city'])
                    ->wrap(),
                TextColumn::make('source')
                    ->label('Форма')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                StatusSelectColumn::make(QuoteRequestStatus::class),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(QuoteRequestStatus::class),
                SelectFilter::make('source')
                    ->label('Форма')
                    ->options(QuoteRequestSource::class),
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
