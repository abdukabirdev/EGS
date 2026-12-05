<?php

namespace App\Console\Commands;

use App\Support\ResponsiveImage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

#[Signature('images:optimize {--fresh : Delete the existing copies first}')]
#[Description('Make the smaller WebP copies of every uploaded and bundled photo (run after a deploy; pages also make missing ones on first view)')]
class OptimizeImages extends Command
{
    public function handle(): int
    {
        $disk = Storage::disk('public');

        if ($this->option('fresh')) {
            $disk->deleteDirectory(ResponsiveImage::DIRECTORY);
        }

        $files = collect($disk->allFiles())
            ->reject(fn (string $path): bool => str_starts_with($path, ResponsiveImage::DIRECTORY.'/'))
            ->map(fn (string $path): string => $disk->path($path))
            ->concat(collect(File::files(public_path('images')))->map(fn ($file): string => $file->getPathname()))
            ->filter(fn (string $file): bool => (bool) preg_match('/\.(jpe?g|png|webp)$/i', $file));

        $made = 0;

        $this->withProgressBar($files, function (string $file) use (&$made): void {
            $made += count(ResponsiveImage::variants($file)) > 0 ? 1 : 0;
        });

        $this->newLine();
        $this->components->info("WebP copies are ready for {$made} of {$files->count()} images.");

        return self::SUCCESS;
    }
}
