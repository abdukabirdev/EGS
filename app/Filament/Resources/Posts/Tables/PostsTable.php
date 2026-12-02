<?php

namespace App\Filament\Resources\Posts\Tables;

use App\Filament\Support\ContentReviewStatus;
use App\Filament\Support\TranslatableSearch;
use App\Models\Post;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('category'))
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('image')
                    ->label('Обложка')
                    ->disk('public'),
                TextColumn::make('title')
                    ->label('Заголовок')
                    ->state(fn (Post $record): string => $record->translate('title'))
                    ->description(fn (Post $record): ?string => $record->category?->translate('name'))
                    ->searchable(query: TranslatableSearch::in('title'))
                    ->wrap(),
                TextColumn::make('published_at')
                    ->label('Дата публикации')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                ToggleColumn::make('is_featured')
                    ->label('Главная новость'),
                ToggleColumn::make('is_published')
                    ->label('Опубликовано'),
                ContentReviewStatus::column(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Опубликовано'),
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
