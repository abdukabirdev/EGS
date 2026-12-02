<?php

namespace App\Filament\Resources\TeamMembers\Tables;

use App\Filament\Support\ContentReviewStatus;
use App\Models\Department;
use App\Models\TeamMember;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TeamMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('photo')
                    ->label('Фото')
                    ->disk('public'),
                TextColumn::make('name')
                    ->label('Сотрудник')
                    ->description(fn (TeamMember $record): string => $record->translate('position'))
                    ->searchable(),
                TextColumn::make('department.name')
                    ->label('Отдел')
                    ->state(fn (TeamMember $record): ?string => $record->department?->translate('name'))
                    ->badge(),
                ToggleColumn::make('is_leader')
                    ->label('Руководство'),
                ToggleColumn::make('is_active')
                    ->label('На сайте'),
                ContentReviewStatus::column(),
            ])
            ->filters([
                SelectFilter::make('department_id')
                    ->label('Отдел')
                    ->relationship('department', 'slug')
                    ->getOptionLabelFromRecordUsing(fn (Department $record): string => $record->translate('name')),
                TernaryFilter::make('is_leader')
                    ->label('Руководство'),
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
