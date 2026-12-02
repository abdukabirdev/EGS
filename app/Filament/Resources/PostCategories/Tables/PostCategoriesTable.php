<?php

namespace App\Filament\Resources\PostCategories\Tables;

use App\Filament\Support\ContentReviewStatus;
use App\Models\PostCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PostCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->state(fn (PostCategory $record): string => $record->translate('name')),
                TextColumn::make('posts_count')
                    ->label('Новостей')
                    ->counts('posts'),
                ToggleColumn::make('is_active')
                    ->label('В фильтре'),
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
