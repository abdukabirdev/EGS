<?php

namespace App\Filament\Resources\Statistics\Tables;

use App\Filament\Support\ContentReviewStatus;
use App\Models\Statistic;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class StatisticsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('label')
                    ->label('Подпись')
                    ->state(fn (Statistic $record): string => $record->translate('label')),
                TextColumn::make('value')
                    ->label('Значение'),
                TextColumn::make('icon')
                    ->label('Иллюстрация')
                    ->badge(),
                ToggleColumn::make('show_on_home')
                    ->label('На главной'),
                ToggleColumn::make('show_on_about')
                    ->label('«О компании»'),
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
