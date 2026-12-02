<?php

namespace App\Models;

use App\Enums\AdvantageIcon;
use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasPublicFiles;
use App\Models\Concerns\HasTranslations;
use Database\Factories\AdvantageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A "Why EGS" card on the home page.
 *
 * @property int $id
 * @property array<string, string|null> $title
 * @property array<string, string|null>|null $description
 * @property AdvantageIcon|null $icon
 * @property string|null $image
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description', 'icon', 'image', 'sort_order', 'is_active'])]
class Advantage extends Model
{
    /** @use HasFactory<AdvantageFactory> */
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
            'description' => 'array',
            'icon' => AdvantageIcon::class,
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
}
