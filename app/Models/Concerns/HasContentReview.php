<?php

namespace App\Models\Concerns;

use App\Models\ContentReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * For the website content the team checks in the admin panel: a record is "not checked" until an admin marks it as ready.
 */
trait HasContentReview
{
    public static function bootHasContentReview(): void
    {
        static::deleted(fn (self $record) => $record->contentReview()->delete());
    }

    /**
     * The mark that the record is checked and ready, if any.
     *
     * @return MorphOne<ContentReview, $this>
     */
    public function contentReview(): MorphOne
    {
        return $this->morphOne(ContentReview::class, 'reviewable');
    }

    public function isReviewed(): bool
    {
        return $this->contentReview()->exists();
    }

    /**
     * Mark the record as checked and ready, or back as not checked.
     */
    public function markReviewed(bool $isReady = true, ?User $user = null): void
    {
        $isReady
            ? $this->contentReview()->firstOrCreate([], ['user_id' => $user?->getKey()])
            : $this->contentReview()->delete();

        $this->unsetRelation('contentReview');
    }

    /**
     * Only the records nobody has marked as ready yet.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function unreviewed(Builder $query): Builder
    {
        return $query->whereDoesntHave('contentReview');
    }
}
