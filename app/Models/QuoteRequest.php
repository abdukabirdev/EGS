<?php

namespace App\Models;

use App\Enums\QuoteRequestStatus;
use Database\Factories\QuoteRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A "Request a quote" submission from the website.
 *
 * @property int $id
 * @property string $name
 * @property string|null $company
 * @property string $email
 * @property string $phone
 * @property string $origin
 * @property string $destination
 * @property int|null $solution_id
 * @property string|null $cargo_details
 * @property QuoteRequestStatus $status
 * @property string|null $admin_notes
 * @property string|null $locale
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Solution|null $solution
 */
#[Fillable(['name', 'company', 'email', 'phone', 'origin', 'destination', 'solution_id', 'cargo_details', 'status', 'admin_notes', 'locale', 'ip_address'])]
class QuoteRequest extends Model
{
    /** @use HasFactory<QuoteRequestFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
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
}
