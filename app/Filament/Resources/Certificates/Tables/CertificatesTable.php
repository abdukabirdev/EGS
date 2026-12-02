<?php

namespace App\Filament\Resources\Certificates\Tables;

use App\Filament\Support\ContentReviewStatus;
use App\Models\Certificate;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('Скан')
                    ->disk('public'),
                TextColumn::make('title')
                    ->label('Название')
                    ->state(fn (Certificate $record): string => $record->translate('title'))
                    ->description(fn (Certificate $record): ?string => $record->issuer),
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
