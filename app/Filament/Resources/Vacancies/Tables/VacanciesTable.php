<?php

namespace App\Filament\Resources\Vacancies\Tables;

use App\Models\Vacancy;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class VacanciesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Должность')
                    ->state(fn (Vacancy $record): string => $record->translate('title'))
                    ->description(fn (Vacancy $record): string => $record->translate('location')),
                TextColumn::make('department.name')
                    ->label('Отдел')
                    ->state(fn (Vacancy $record): ?string => $record->department?->translate('name'))
                    ->badge(),
                ToggleColumn::make('is_active')
                    ->label('Открыта'),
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
