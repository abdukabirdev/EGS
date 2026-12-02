<?php

namespace App\Filament\Resources\ShippingRoutes\Tables;

use App\Enums\TransportMode;
use App\Filament\Support\ContentReviewStatus;
use App\Models\ShippingRoute;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ShippingRoutesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('origin')
                    ->label('Маршрут')
                    ->state(fn (ShippingRoute $record): string => $record->translate('origin').' → '.$record->translate('destination')),
                TextColumn::make('transport_modes')
                    ->label('Транспорт')
                    ->state(fn (ShippingRoute $record): array => ($record->transport_modes ?? collect())->map(fn (TransportMode $mode): string => $mode->getLabel())->all())
                    ->badge(),
                TextColumn::make('transit_time')
                    ->label('Срок')
                    ->state(fn (ShippingRoute $record): string => $record->translate('transit_time')),
                ToggleColumn::make('is_active')
                    ->label('На сайте'),
                ContentReviewStatus::column(),
            ])
            ->filters([
                ContentReviewStatus::filter(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
