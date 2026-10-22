<?php

namespace App\Models;

use App\Enums\StatisticIcon;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasTranslations;
use Database\Factories\StatisticFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A company figure on the home page, e.g. "Clients Served — 640+".
 *
 * @property int $id
 * @property array<string, string|null> $label
 * @property string $value
 * @property StatisticIcon|null $icon
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['label', 'value', 'icon', 'sort_order', 'is_active'])]
class Statistic extends Model
{
    /** @use HasFactory<StatisticFactory> */
    use HasDisplayOrder, HasFactory, HasTranslations;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'label' => 'array',
            'icon' => StatisticIcon::class,
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
