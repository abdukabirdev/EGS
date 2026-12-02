<?php

namespace App\Models;

use App\Enums\TransportMode;
use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasTranslations;
use Database\Factories\ShippingRouteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A regular route in the "Routes we run every week" block of the solutions page, e.g. China → Uzbekistan.
 *
 * @property int $id
 * @property array<string, string|null> $origin
 * @property array<string, string|null> $destination
 * @property Collection<int, TransportMode>|null $transport_modes
 * @property array<string, string|null>|null $transit_time
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['origin', 'destination', 'transport_modes', 'transit_time', 'sort_order', 'is_active'])]
class ShippingRoute extends Model
{
    /** @use HasFactory<ShippingRouteFactory> */
    use HasContentReview, HasDisplayOrder, HasFactory, HasTranslations;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origin' => 'array',
            'destination' => 'array',
            'transport_modes' => AsEnumCollection::of(TransportMode::class),
            'transit_time' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
