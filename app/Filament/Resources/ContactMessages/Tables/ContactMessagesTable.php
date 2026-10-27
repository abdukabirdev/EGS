<?php

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Enums\ContactMessageStatus;
use App\Enums\ContactTopic;
use App\Filament\Support\StatusSelectColumn;
use App\Models\ContactMessage;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Получено')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Отправитель')
                    ->description(fn (ContactMessage $record): ?string => $record->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('phone')
                    ->label('Телефон')
                    ->searchable(),
                TextColumn::make('topic')
                    ->label('Тема')
                    ->badge(),
                TextColumn::make('message')
                    ->label('Сообщение')
                    ->limit(60)
                    ->wrap(),
                StatusSelectColumn::make(ContactMessageStatus::class),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(ContactMessageStatus::class),
                SelectFilter::make('topic')
                    ->label('Тема')
                    ->options(ContactTopic::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
