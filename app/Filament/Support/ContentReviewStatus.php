<?php

namespace App\Filament\Support;

use App\Models\ContentReview;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

/**
 * The "checked by the team" status of the website content in the admin panel: everything starts red ("not checked") and
 * turns green once an admin presses "Ready" at the bottom of a page tab or a record form. The sidebar shows, for every
 * page and list, how many parts are still not checked (red) or a green tick when all are ready.
 */
class ContentReviewStatus
{
    public const string READY_COLOR = 'success';

    public const string PENDING_COLOR = 'danger';

    public const string READY_BADGE = '✓';

    /**
     * The sidebar badge: the number of parts still not checked, or a tick when all are ready.
     */
    public static function navigationBadge(int $pending): string
    {
        return $pending > 0 ? (string) $pending : self::READY_BADGE;
    }

    public static function navigationBadgeColor(int $pending): string
    {
        return $pending > 0 ? self::PENDING_COLOR : self::READY_COLOR;
    }

    public static function navigationBadgeTooltip(int $pending, int $total): string
    {
        return $pending > 0 ? "Не проверено: {$pending} из {$total}" : 'Всё проверено';
    }

    /**
     * Add the status badge and the "Ready" button to every tab of a page of texts.
     *
     * @param  list<Tab>  $tabs
     * @return list<Tab>
     */
    public static function tabs(string $page, array $tabs): array
    {
        return array_map(function (Tab $tab) use ($page): Tab {
            $section = static::tabSection($page, (string) $tab->getLabel());

            return $tab
                ->badge(fn (): string => ContentReview::isSectionReady($section) ? self::READY_BADGE : '!')
                ->badgeColor(fn (): string => ContentReview::isSectionReady($section) ? self::READY_COLOR : self::PENDING_COLOR)
                ->schema([
                    ...$tab->getDefaultChildComponents(),
                    Actions::make([static::sectionAction($section, 'вкладку')])->key(static::actionsKey($section))->alignEnd(),
                ]);
        }, $tabs);
    }

    /**
     * The key of the block with the "Ready" button of a tab, e.g. `manage-about-page-zagolovok-review`.
     */
    public static function actionsKey(string $section): string
    {
        return Str::slug($section).'-review';
    }

    /**
     * The review key of a tab of a page of texts, e.g. `manage-about-page.zagolovok`.
     */
    public static function tabSection(string $page, string $label): string
    {
        return $page.'.'.Str::slug(Str::transliterate($label));
    }

    /**
     * The button that saves a page of texts and marks a tab (or the whole page) as ready, or puts it back in work.
     */
    public static function sectionAction(string $section, string $subject = 'страницу'): Action
    {
        return Action::make('review_'.Str::of($section)->replace(['.', '-'], '_'))
            ->label(fn (): string => ContentReview::isSectionReady($section) ? 'Вернуть в работу' : "Сохранить и отметить {$subject} готовой")
            ->icon(fn (): Heroicon => ContentReview::isSectionReady($section) ? Heroicon::OutlinedArrowUturnLeft : Heroicon::OutlinedCheckCircle)
            ->color(fn (): string => ContentReview::isSectionReady($section) ? 'gray' : self::READY_COLOR)
            ->action(function (Component $livewire) use ($section): void {
                $isReady = ! ContentReview::isSectionReady($section);

                if ($isReady && method_exists($livewire, 'save')) {
                    $livewire->save(shouldSendSavedNotification: false);
                }

                ContentReview::markSection($section, $isReady, static::user());

                static::notifyChanged($livewire, $isReady);
            });
    }

    /**
     * The button at the bottom of a record form that saves the record and marks it as ready, or puts it back in work.
     */
    public static function recordAction(): Action
    {
        return Action::make('toggleContentReview')
            ->label(fn (EditRecord $livewire): string => static::isRecordReady($livewire->getRecord()) ? 'Вернуть в работу' : 'Сохранить и отметить готовым')
            ->icon(fn (EditRecord $livewire): Heroicon => static::isRecordReady($livewire->getRecord()) ? Heroicon::OutlinedArrowUturnLeft : Heroicon::OutlinedCheckCircle)
            ->color(fn (EditRecord $livewire): string => static::isRecordReady($livewire->getRecord()) ? 'gray' : self::READY_COLOR)
            ->action(function (EditRecord $livewire): void {
                $record = $livewire->getRecord();
                $isReady = ! static::isRecordReady($record);

                if ($isReady) {
                    $livewire->save(shouldRedirect: false, shouldSendSavedNotification: false);
                }

                /** @phpstan-ignore method.notFound (the models of the reviewed lists use HasContentReview) */
                $record->markReviewed($isReady, static::user());

                static::notifyChanged($livewire, $isReady);
            });
    }

    /**
     * The "Checked" column of a list: a green tick or a red cross.
     */
    public static function column(): IconColumn
    {
        return IconColumn::make('content_review_exists')
            ->label('Проверено')
            ->exists('contentReview')
            ->boolean()
            ->trueColor(self::READY_COLOR)
            ->falseColor(self::PENDING_COLOR);
    }

    public static function filter(): TernaryFilter
    {
        return TernaryFilter::make('content_review')
            ->label('Проверено')
            ->trueLabel('Готовые')
            ->falseLabel('Не проверенные')
            ->queries(
                true: fn (Builder $query): Builder => $query->has('contentReview'),
                false: fn (Builder $query): Builder => $query->doesntHave('contentReview'),
            );
    }

    protected static function isRecordReady(Model $record): bool
    {
        return method_exists($record, 'isReviewed') && $record->isReviewed();
    }

    protected static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected static function notifyChanged(Component $livewire, bool $isReady): void
    {
        $livewire->dispatch('refresh-sidebar');

        Notification::make()
            ->success()
            ->title($isReady ? 'Сохранено и отмечено как готовое' : 'Возвращено в работу')
            ->send();
    }
}
