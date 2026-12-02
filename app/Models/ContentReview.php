<?php

namespace App\Models;

use Database\Factories\ContentReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Once;

/**
 * A mark that the team has checked a piece of the website content and it is ready: a record of a list (`reviewable`)
 * or a tab of a page of texts (`section`, e.g. `about-page.zagolovok`). Content without a mark is not checked yet.
 *
 * @property int $id
 * @property string|null $reviewable_type
 * @property int|null $reviewable_id
 * @property string|null $section
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['reviewable_type', 'reviewable_id', 'section', 'user_id'])]
class ContentReview extends Model
{
    /** @use HasFactory<ContentReviewFactory> */
    use HasFactory;

    /**
     * @return MorphTo<Model, $this>
     */
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The admin who marked the content as ready.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the sections of the pages of texts that are marked as ready.
     *
     * @return list<string>
     */
    public static function readySections(): array
    {
        return once(fn (): array => static::query()->whereNotNull('section')->pluck('section')->all());
    }

    public static function isSectionReady(string $section): bool
    {
        return in_array($section, static::readySections(), true);
    }

    /**
     * Mark a tab of a page of texts as ready, or back as not checked.
     */
    public static function markSection(string $section, bool $isReady, ?User $user = null): void
    {
        $isReady
            ? static::query()->firstOrCreate(['section' => $section], ['user_id' => $user?->getKey()])
            : static::query()->where('section', $section)->delete();

        Once::flush();
    }
}
