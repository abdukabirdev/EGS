<?php

namespace App\Models;

use App\Enums\CargoType;
use App\Enums\QuoteRequestSource;
use App\Enums\QuoteRequestStatus;
use Database\Factories\QuoteRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A "Request a quote" submission from the website: the full form of the quote page or the quick form of a service page.
 *
 * @property int $id
 * @property QuoteRequestSource $source
 * @property string|null $name
 * @property string|null $company
 * @property string|null $email
 * @property string $phone
 * @property string|null $origin_country
 * @property string|null $origin_city
 * @property string|null $destination_country
 * @property string|null $destination_city
 * @property int|null $solution_id
 * @property CargoType|null $cargo_type
 * @property string|null $cargo_name
 * @property string|null $weight
 * @property int|null $places
 * @property string|null $comment
 * @property QuoteRequestStatus $status
 * @property string|null $admin_notes
 * @property string|null $locale
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Solution|null $solution
 */
#[Fillable([
    'source', 'name', 'company', 'email', 'phone', 'origin_country', 'origin_city', 'destination_country', 'destination_city',
    'solution_id', 'cargo_type', 'cargo_name', 'weight', 'places', 'comment', 'status', 'admin_notes', 'locale', 'ip_address',
])]
class QuoteRequest extends Model
{
    /** @use HasFactory<QuoteRequestFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'source' => 'quote_page',
        'status' => 'new',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => QuoteRequestSource::class,
            'cargo_type' => CargoType::class,
            'weight' => 'decimal:2',
            'places' => 'integer',
            'status' => QuoteRequestStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Solution, $this>
     */
    public function solution(): BelongsTo
    {
        return $this->belongsTo(Solution::class);
    }

    /**
     * The request number shown to the visitor and used in the admin panel, e.g. "EGS-2026-0142".
     */
    public function number(): string
    {
        return sprintf('EGS-%s-%s', ($this->created_at ?? now())->year, Str::padLeft((string) $this->id, 4, '0'));
    }

    /**
     * Where the cargo goes from, e.g. "Guangzhou, China".
     */
    public function origin(): string
    {
        return collect([$this->origin_city, $this->origin_country])->filter()->implode(', ');
    }

    /**
     * Where the cargo goes to, e.g. "Tashkent, Uzbekistan".
     */
    public function destination(): string
    {
        return collect([$this->destination_city, $this->destination_country])->filter()->implode(', ');
    }
}
