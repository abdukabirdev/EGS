<?php

namespace App\Models;

use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasPublicFiles;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A client / partner logo in the "Trusted brands" strip.
 *
 * @property int $id
 * @property string $name
 * @property string $logo
 * @property string|null $url
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'logo', 'url', 'sort_order', 'is_active'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
    use HasContentReview, HasDisplayOrder, HasFactory, HasPublicFiles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function publicFileAttributes(): array
    {
        return ['logo'];
    }
}
