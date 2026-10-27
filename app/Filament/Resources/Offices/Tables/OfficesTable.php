<?php

namespace App\Filament\Resources\Offices\Tables;

use App\Models\Office;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class OfficesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('city')
                    ->label('Город')
                    ->state(fn (Office $record): string => $record->translate('city'))
                    ->description(fn (Office $record): string => $record->translate('address')),
                TextColumn::make('phone')
                    ->label('Контакты')
                    ->description(fn (Office $record): ?string => $record->email),
                IconColumn::make('is_head_office')
                    ->label('Головной')
                    ->boolean(),
                ToggleColumn::make('is_active')
                    ->label('На сайте'),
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
