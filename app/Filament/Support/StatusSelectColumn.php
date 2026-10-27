<?php

namespace App\Filament\Support;

use BackedEnum;
use Filament\Tables\Columns\SelectColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The processing status of a request from the site: changed right in the table and sorted in the order of the work
 * (the order of the enum cases, e.g. new → in progress → completed), not alphabetically.
 */
class StatusSelectColumn
{
    /**
     * @param  class-string<BackedEnum>  $statuses
     */
    public static function make(string $statuses): SelectColumn
    {
        return SelectColumn::make('status')
            ->label('Статус')
            ->options($statuses)
            ->selectablePlaceholder(false)
            ->rules(['required'])
            ->sortable(query: fn (Builder $query, string $direction): Builder => self::orderByWorkflow($query, $statuses, $direction));
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  class-string<BackedEnum>  $statuses
     * @return Builder<TModel>
     */
    public static function orderByWorkflow(Builder $query, string $statuses, string $direction): Builder
    {
        $positions = [];

        foreach ($statuses::cases() as $position => $status) {
            $positions[] = $status->value;
            $positions[] = $position;
        }

        return $query->orderByRaw(
            'case status'.str_repeat(' when ? then ?', count($statuses::cases())).' end '.($direction === 'desc' ? 'desc' : 'asc'),
            $positions,
        );
    }
}
