<?php

namespace App\Filament\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Table search in a column stored as `['en' => ..., 'ru' => ..., 'uz' => ...]` JSON.
 */
class TranslatableSearch
{
    /**
     * Find the text in any website language of the column, ignoring letter case; the language keys of the JSON never match.
     *
     * @param  literal-string  $column
     * @return Closure(Builder<Model> $query, string $search): Builder<Model>
     */
    public static function in(string $column): Closure
    {
        return function (Builder $query, string $search) use ($column): Builder {
            $translation = match ($query->getModel()->getConnection()->getDriverName()) {
                'mysql', 'mariadb' => "json_unquote(json_extract({$column}, ?))",
                default => "json_extract({$column}, ?)",
            };
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%';

            return $query->where(function (Builder $query) use ($translation, $pattern): void {
                foreach (array_keys(config()->array('app.supported_locales')) as $locale) {
                    $query->orWhereRaw("lower({$translation}) like ? escape '!'", ["$.{$locale}", $pattern]);
                }
            });
        };
    }
}
