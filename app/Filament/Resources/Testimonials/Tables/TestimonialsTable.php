<?php

namespace App\Filament\Resources\Testimonials\Tables;

use App\Filament\Support\ContentReviewStatus;
use App\Models\Testimonial;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TestimonialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('photo')
                    ->label('Фото')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('author_name')
                    ->label('Автор')
                    ->description(fn (Testimonial $record): string => $record->translate('author_position'))
                    ->searchable(),
                TextColumn::make('quote')
                    ->label('Отзыв')
                    ->state(fn (Testimonial $record): string => $record->translate('quote'))
                    ->limit(80)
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
