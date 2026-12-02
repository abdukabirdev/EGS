<?php

namespace App\Filament\Resources\Directions\Tables;

use App\Filament\Support\ContentReviewStatus;
use App\Models\Direction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class DirectionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('Фото')
                    ->disk('public'),
                TextColumn::make('country')
                    ->label('Страна')
                    ->state(fn (Direction $record): string => $record->translate('country')),
                TextColumn::make('title')
                    ->label('Заголовок страницы')
                    ->state(fn (Direction $record): string => $record->translate('title'))
                    ->wrap(),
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
