<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * For models that keep uploaded file paths (relative to the public disk) in their attributes.
 */
trait HasPublicFiles
{
    /**
     * Get the public URL of a file stored in the given attribute.
     */
    public function fileUrl(string $attribute): ?string
    {
        $path = $this->getAttribute($attribute);

        return filled($path) ? Storage::disk('public')->url($path) : null;
    }
}
