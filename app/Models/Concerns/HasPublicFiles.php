<?php

namespace App\Models\Concerns;

use App\Models\Advantage;
use App\Models\Brand;
use App\Models\Certificate;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

/**
 * For models that keep uploaded file paths (relative to the public disk) in their attributes.
 *
 * A file is deleted from the disk once its record is deleted or the upload is replaced or removed, unless another
 * record or a settings group still uses the same path (e.g. a bundled design image seeded into several records).
 */
trait HasPublicFiles
{
    /**
     * The attributes that hold the paths of uploaded files.
     *
     * @return list<string>
     */
    abstract public function publicFileAttributes(): array;

    public static function bootHasPublicFiles(): void
    {
        static::updated(function (self $record): void {
            foreach ($record->publicFileAttributes() as $attribute) {
                if ($record->wasChanged($attribute)) {
                    $record->deletePublicFileWhenUnused($record->getOriginal($attribute));
                }
            }
        });

        static::deleted(function (self $record): void {
            foreach ($record->publicFileAttributes() as $attribute) {
                $record->deletePublicFileWhenUnused($record->getAttribute($attribute));
            }
        });
    }

    /**
     * Get the public URL of a file stored in the given attribute.
     */
    public function fileUrl(string $attribute): ?string
    {
        $path = $this->getAttribute($attribute);

        return filled($path) ? Storage::disk('public')->url($path) : null;
    }

    /**
     * Whether any record or settings group refers to the file.
     */
    public static function isPublicFileInUse(string $path): bool
    {
        foreach (self::modelsWithPublicFiles() as $model) {
            $isUsedByRecord = $model::query()
                ->where(function (Builder $query) use ($model, $path): void {
                    foreach ((new $model)->publicFileAttributes() as $attribute) {
                        $query->orWhere($attribute, $path);
                    }
                })
                ->exists();

            if ($isUsedByRecord) {
                return true;
            }
        }

        return Setting::query()
            ->pluck('value')
            ->contains(fn (mixed $group): bool => in_array($path, Arr::flatten((array) $group), strict: true));
    }

    /**
     * Delete a file that was in use by this record, once the database change is committed.
     */
    protected function deletePublicFileWhenUnused(mixed $path): void
    {
        if (! is_string($path) || blank($path)) {
            return;
        }

        $this->getConnection()->afterCommit(function () use ($path): void {
            if (! self::isPublicFileInUse($path)) {
                Storage::disk('public')->delete($path);
            }
        });
    }

    /**
     * Every model that keeps uploaded files: a model starting to use this trait is added here, so that a file
     * shared with its records is never deleted.
     *
     * @return list<class-string<Advantage|Brand|Certificate|Post|Solution|TeamMember|Testimonial>>
     */
    public static function modelsWithPublicFiles(): array
    {
        return [Advantage::class, Brand::class, Certificate::class, Post::class, Solution::class, TeamMember::class, Testimonial::class];
    }
}
