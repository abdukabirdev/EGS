<?php

namespace App\Models;

use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasTranslations;
use Database\Factories\OfficeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An EGS office shown on the map and in the office list of the contacts page.
 *
 * @property int $id
 * @property array<string, string|null> $city
 * @property array<string, string|null>|null $address
 * @property string|null $phone
 * @property string|null $email
 * @property array<string, string|null>|null $working_hours
 * @property string|null $latitude
 * @property string|null $longitude
 * @property bool $is_head_office
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['city', 'address', 'phone', 'email', 'working_hours', 'latitude', 'longitude', 'is_head_office', 'sort_order', 'is_active'])]
class Office extends Model
{
    /** @use HasFactory<OfficeFactory> */
    use HasContentReview, HasDisplayOrder, HasFactory, HasTranslations;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'city' => 'array',
            'address' => 'array',
            'working_hours' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_head_office' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The office location on an embeddable Google map, or null when no coordinates were entered.
     */
    public function mapEmbedUrl(): ?string
    {
        if (blank($this->latitude) || blank($this->longitude)) {
            return null;
        }

        return 'https://maps.google.com/maps?'.http_build_query([
            'q' => "{$this->latitude},{$this->longitude}",
            'z' => 15,
            'hl' => app()->getLocale(),
            'output' => 'embed',
        ]);
    }
}
