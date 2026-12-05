<?php

namespace App\Models;

use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasPublicFiles;
use App\Models\Concerns\HasTranslations;
use Database\Factories\DirectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A shipping direction, e.g. "China": a landing page of its own (/directions/china) about shipping between that
 * country and Uzbekistan — the ways to ship, typical transit times, documents and questions people ask.
 *
 * @property int $id
 * @property string $slug
 * @property array<string, string|null> $country
 * @property array<string, string|null> $title
 * @property array<string, string|null>|null $summary
 * @property array<string, string|null>|null $intro
 * @property array<string, string|null>|null $transit_time
 * @property array<string, string|null>|null $overview_heading
 * @property array<string, string|null>|null $overview_body
 * @property list<array{label: array<string, string|null>, value: array<string, string|null>}>|null $facts
 * @property array<string, string|null>|null $options_heading
 * @property array<string, string|null>|null $options_intro
 * @property list<array{icon: string|null, title: array<string, string|null>, text: array<string, string|null>}>|null $options
 * @property list<array{question: array<string, string|null>, answer: array<string, string|null>}>|null $faqs
 * @property array<string, string|null>|null $seo_title
 * @property array<string, string|null>|null $seo_description
 * @property string|null $image
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'slug', 'country', 'title', 'summary', 'intro', 'transit_time', 'overview_heading', 'overview_body', 'facts',
    'options_heading', 'options_intro', 'options', 'faqs', 'seo_title', 'seo_description', 'image', 'sort_order', 'is_active',
])]
class Direction extends Model
{
    /**
     * The texts that make the page: the page is written in a language when they have their own text there.
     *
     * @var list<string>
     */
    public const array MAIN_TEXT = ['title', 'overview_body'];

    /** @use HasFactory<DirectionFactory> */
    use HasContentReview, HasDisplayOrder, HasFactory, HasPublicFiles, HasTranslations;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'country' => 'array',
            'title' => 'array',
            'summary' => 'array',
            'intro' => 'array',
            'transit_time' => 'array',
            'overview_heading' => 'array',
            'overview_body' => 'array',
            'facts' => 'array',
            'options_heading' => 'array',
            'options_intro' => 'array',
            'options' => 'array',
            'faqs' => 'array',
            'seo_title' => 'array',
            'seo_description' => 'array',
            'sort_order' => 'integer',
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
}
