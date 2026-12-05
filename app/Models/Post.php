<?php

namespace App\Models;

use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasPublicFiles;
use App\Models\Concerns\HasTranslations;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A "News & insights" article.
 *
 * @property int $id
 * @property array<string, string|null> $title
 * @property string $slug
 * @property int|null $post_category_id
 * @property string|null $image
 * @property string|null $video
 * @property array<string, string|null>|null $image_caption
 * @property array<string, string|null>|null $excerpt
 * @property array<string, string|null>|null $content
 * @property array<string, string|null>|null $seo_title
 * @property array<string, string|null>|null $seo_description
 * @property bool $is_published
 * @property bool $is_featured
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PostCategory|null $category
 */
#[Fillable(['title', 'slug', 'post_category_id', 'image', 'video', 'image_caption', 'excerpt', 'content', 'seo_title', 'seo_description', 'is_published', 'is_featured', 'published_at'])]
class Post extends Model
{
    /**
     * The texts that make the page: the page is written in a language when they have their own text there.
     *
     * @var list<string>
     */
    public const array MAIN_TEXT = ['title', 'content'];

    /** @use HasFactory<PostFactory> */
    use HasContentReview, HasFactory, HasPublicFiles, HasTranslations;

    /**
     * Words a visitor reads per minute, for the "6 min read" estimate.
     */
    public const int WORDS_PER_MINUTE = 200;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'image_caption' => 'array',
            'excerpt' => 'array',
            'content' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * A post published without a date gets the moment of publishing, so it is dated and sorted with the others.
     */
    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            if ($post->is_published && $post->published_at === null) {
                $post->published_at = Carbon::now();
            }
        });
    }

    /**
     * @return list<string>
     */
    public function publicFileAttributes(): array
    {
        return ['image', 'video'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<PostCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    /**
     * Published posts whose publication date has arrived, newest first.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->latest('published_at')
            ->latest('id');
    }

    /**
     * Posts of the "Guides" rubric, linked from the service and direction pages.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function guides(Builder $query): Builder
    {
        return $query->whereRelation('category', 'slug', PostCategory::GUIDES);
    }

    /**
     * Whether visitors can open the post.
     */
    public function isVisible(): bool
    {
        return $this->is_published && ($this->published_at === null || $this->published_at->isPast());
    }

    /**
     * Estimated reading time of the article in the current language, in whole minutes. Words are counted in any
     * script (Str::wordCount sees only Latin letters, so a Russian article always took one minute).
     */
    public function readingMinutes(): int
    {
        $words = preg_match_all('/[\p{L}\p{N}]+/u', strip_tags(str_replace('<', ' <', (string) $this->translate('content'))));

        return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }
}
