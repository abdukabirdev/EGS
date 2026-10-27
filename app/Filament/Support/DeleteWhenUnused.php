<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

/**
 * Delete actions that keep the records still used elsewhere and tell the admin why.
 */
class DeleteWhenUnused
{
    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  Closure(TModel): bool  $isInUse
     */
    public static function action(string $model, Closure $isInUse, string $reason): DeleteAction
    {
        return DeleteAction::make()
            ->using(fn (Model $record): bool => ! self::isInUse($record, $model, $isInUse) && (bool) $record->delete())
            ->failureNotificationTitle('Не удалось удалить')
            ->failureNotificationBody($reason);
    }

    /**
     * Deletes the selected records that are not in use; the notification counts the kept ones and gives the reason.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  Closure(TModel): bool  $isInUse
     */
    public static function bulkAction(string $model, Closure $isInUse, string $reason): DeleteBulkAction
    {
        return DeleteBulkAction::make()
            ->using(function (DeleteBulkAction $action, Collection|LazyCollection $records) use ($model, $isInUse, $reason): void {
                $records->each(function (Model $record) use ($action, $model, $isInUse, $reason): void {
                    if (self::isInUse($record, $model, $isInUse)) {
                        $action->reportBulkProcessingFailure('in_use', $reason);

                        return;
                    }

                    $record->delete() || $action->reportBulkProcessingFailure();
                });
            });
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  Closure(TModel): bool  $isInUse
     */
    protected static function isInUse(Model $record, string $model, Closure $isInUse): bool
    {
        return $record instanceof $model && $isInUse($record);
    }
}
