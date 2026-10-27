<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Model;

/**
 * The "Order" field of the lists managed in the admin panel, stored in their unsigned integer `sort_order` column.
 */
class SortOrderInput
{
    /**
     * The largest value an unsigned integer column holds.
     */
    public const int MAX_VALUE = 4294967295;

    /**
     * A required whole number the column can hold; a new record goes to the end of its list.
     */
    public static function make(): TextInput
    {
        return TextInput::make('sort_order')
            ->label('Порядок')
            ->integer()
            ->minValue(0)
            ->maxValue(self::MAX_VALUE)
            ->required()
            ->default(fn (?string $model): int => self::nextPosition($model));
    }

    /**
     * The position right after the last record of the model's list, or 0 for an empty list.
     */
    public static function nextPosition(?string $model): int
    {
        if (! is_a($model, Model::class, allow_string: true)) {
            return 0;
        }

        $lastPosition = $model::query()->max('sort_order');

        return $lastPosition === null ? 0 : (int) $lastPosition + 1;
    }
}
