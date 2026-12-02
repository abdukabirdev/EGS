<?php

namespace App\Models;

use App\Enums\StatisticIcon;
use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasTranslations;
use Database\Factories\StatisticFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A company figure, e.g. "Clients Served — 640+", shown on the home page (with an illustration)
 * and in the "EGS Group in numbers" block of the about page (with a caption).
 *
 * @property int $id
 * @property array<string, string|null> $label
 * @property string $value
 * @property array<string, string|null>|null $caption
 * @property StatisticIcon|null $icon
 * @property int $sort_order
 * @property bool $show_on_home
 * @property bool $show_on_about
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['label', 'value', 'caption', 'icon', 'sort_order', 'show_on_home', 'show_on_about', 'is_active'])]
class Statistic extends Model
{
    /** @use HasFactory<StatisticFactory> */
    use HasContentReview, HasDisplayOrder, HasFactory, HasTranslations;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'label' => 'array',
            'caption' => 'array',
            'icon' => StatisticIcon::class,
            'sort_order' => 'integer',
            'show_on_home' => 'boolean',
            'show_on_about' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
