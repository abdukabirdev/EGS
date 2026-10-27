<?php

namespace App\Filament\Support;

use Filament\Forms\Components\FileUpload;

/**
 * An image upload stored on the public disk.
 */
class ImageUpload
{
    /**
     * Raster formats only: uploads are served from the site's own domain, and an SVG may carry scripts.
     *
     * @var list<string>
     */
    public const array ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public static function make(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->acceptedFileTypes(self::ACCEPTED_TYPES)
            ->disk('public')
            ->directory($directory);
    }

    /**
     * A round photo cropped to a square.
     */
    public static function avatar(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->avatar()
            ->acceptedFileTypes(self::ACCEPTED_TYPES)
            ->disk('public')
            ->directory($directory);
    }
}
