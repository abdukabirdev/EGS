<?php

namespace App\Models;

use App\Enums\FeatureIcon;
use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasPublicFiles;
use App\Models\Concerns\HasTranslations;
use Database\Factories\SolutionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A transport service, e.g. "Road Freight": a slide on the home page and a page of its own in the solutions catalog.
 *
 * `is_active` publishes the service in the catalog (the solutions page and the service page), `show_on_home`
 * shows it in the home page slider; the two are independent.
 *
 * @property int $id
 * @property array<string, string|null> $title
 * @property string $slug
 * @property FeatureIcon|null $icon
 * @property array<string, string|null>|null $description
 * @property array<string, string|null>|null $summary
 * @property array<string, string|null>|null $intro
 * @property array<string, string|null>|null $transit_time
 * @property array<string, string|null>|null $best_for
 * @property array<string, string|null>|null $overview_heading
 * @property array<string, string|null>|null $overview_body
 * @property list<array{label: array<string, string|null>, value: array<string, string|null>}>|null $facts
 * @property array<string, string|null>|null $advantages_heading
 * @property array<string, string|null>|null $advantages_intro
 * @property list<array{icon: string|null, title: array<string, string|null>, text: array<string, string|null>}>|null $advantages
 * @property array<string, string|null>|null $quote_heading
 * @property list<array{question: array<string, string|null>, answer: array<string, string|null>}>|null $faqs
 * @property array<string, string|null>|null $seo_title
 * @property array<string, string|null>|null $seo_description
 * @property string|null $image
 * @property int $sort_order
 * @property bool $show_on_home
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'title', 'slug', 'icon', 'description', 'summary', 'intro', 'transit_time', 'best_for', 'overview_heading', 'overview_body',
    'facts', 'advantages_heading', 'advantages_intro', 'advantages', 'quote_heading', 'faqs', 'seo_title', 'seo_description', 'image', 'sort_order', 'show_on_home', 'is_active',
])]
class Solution extends Model
{
    /**
     * The texts that make the page: the page is written in a language when they have their own text there.
     *
     * @var list<string>
     */
    public const array MAIN_TEXT = ['title', 'overview_body'];

    /** @use HasFactory<SolutionFactory> */
    use HasContentReview, HasDisplayOrder, HasFactory, HasPublicFiles, HasTranslations;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'icon' => FeatureIcon::class,
            'description' => 'array',
            'summary' => 'array',
            'intro' => 'array',
            'transit_time' => 'array',
            'best_for' => 'array',
            'overview_heading' => 'array',
            'overview_body' => 'array',
            'facts' => 'array',
            'advantages_heading' => 'array',
            'advantages_intro' => 'array',
            'advantages' => 'array',
            'quote_heading' => 'array',
            'faqs' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'sort_order' => 'integer',
            'show_on_home' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function publicFileAttributes(): array
    {
        return ['image'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Services of the home page slider, in the order chosen in the admin panel.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    #[Scope]
    protected function onHomePage(Builder $query): Builder
    {
        return $query->where('show_on_home', true)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<QuoteRequest, $this>
     */
    public function quoteRequests(): HasMany
    {
        return $this->hasMany(QuoteRequest::class);
    }
}
