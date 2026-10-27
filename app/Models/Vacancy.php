<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasTranslations;
use Database\Factories\VacancyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An open position on the vacancies page; candidates apply through the external link (hh.uz).
 *
 * @property int $id
 * @property int|null $department_id
 * @property array<string, string|null> $title
 * @property array<string, string|null>|null $description
 * @property array<string, string|null>|null $location
 * @property array<string, string|null>|null $employment_type
 * @property string|null $apply_url
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Department|null $department
 */
#[Fillable(['department_id', 'title', 'description', 'location', 'employment_type', 'apply_url', 'sort_order', 'is_active'])]
class Vacancy extends Model
{
    /** @use HasFactory<VacancyFactory> */
    use HasDisplayOrder, HasFactory, HasTranslations;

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
            'location' => 'array',
            'employment_type' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
