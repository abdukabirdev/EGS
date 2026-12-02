<?php

namespace App\Filament\Resources\Solutions\Tables;

use App\Filament\Resources\Solutions\SolutionResource;
use App\Filament\Support\ContentReviewStatus;
use App\Filament\Support\DeleteWhenUnused;
use App\Models\Solution;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class SolutionsTable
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
                TextColumn::make('title')
                    ->label('Название')
                    ->state(fn (Solution $record): string => $record->translate('title')),
                ToggleColumn::make('show_on_home')
                    ->label('На главной'),
                ToggleColumn::make('is_active')
                    ->label('В каталоге'),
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
                    DeleteWhenUnused::bulkAction(Solution::class, SolutionResource::isInUse(...), SolutionResource::KEPT_WHEN_IN_USE),
                ]),
            ]);
    }
}
