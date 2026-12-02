<?php

namespace App\Models;

use App\Models\Concerns\HasContentReview;
use App\Models\Concerns\HasDisplayOrder;
use App\Models\Concerns\HasPublicFiles;
use App\Models\Concerns\HasTranslations;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A licence, membership or certificate on the certificates page.
 *
 * @property int $id
 * @property array<string, string|null> $title
 * @property array<string, string|null>|null $description
 * @property string|null $issuer
 * @property string $image
 * @property string|null $file
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'description', 'issuer', 'image', 'file', 'sort_order', 'is_active'])]
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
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
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function publicFileAttributes(): array
    {
        return ['image', 'file'];
    }

    /**
     * The document a visitor downloads from the enlarged view: the uploaded original (e.g. a PDF) or the image itself.
     */
    public function downloadUrl(): ?string
    {
        return $this->fileUrl('file') ?? $this->fileUrl('image');
    }
}
