<?php

namespace App\Filament\Resources\Departments\Tables;

use App\Filament\Resources\Departments\DepartmentResource;
use App\Filament\Support\ContentReviewStatus;
use App\Filament\Support\DeleteWhenUnused;
use App\Models\Department;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class DepartmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label('Название')
                    ->state(fn (Department $record): string => $record->translate('name')),
                TextColumn::make('team_members_count')
                    ->label('Сотрудников')
                    ->counts('teamMembers'),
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
                    DeleteWhenUnused::bulkAction(Department::class, DepartmentResource::isInUse(...), DepartmentResource::KEPT_WHEN_IN_USE),
                ]),
            ]);
    }
}
