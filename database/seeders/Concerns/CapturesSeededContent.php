<?php

namespace Database\Seeders\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * Turns a content seeder into a read-only source of the original texts: running it records what it would seed
 * instead of writing to the database, so the admin edits can be compared with the content of the approved design.
 */
trait CapturesSeededContent
{
    /**
     * @var array<string, array<string, mixed>>
     */
    public array $capturedSettings = [];

    /**
     * @var array<class-string<Model>, array{rows: list<array<string, mixed>>, key: Closure(Model): string}>
     */
    public array $capturedLists = [];

    /**
     * @param  array<string, array<string, mixed>>  $groups
     */
    protected function seedSettings(array $groups): void
    {
        $this->capturedSettings = [...$this->capturedSettings, ...$groups];
    }

    /**
     * @param  class-string<Model>  $model
     * @param  list<array<string, mixed>>  $rows
     */
    protected function seedList(string $model, array $rows, Closure $key): void
    {
        $this->capturedLists[$model] = ['rows' => $rows, 'key' => $key];
    }

    protected function storeImage(string $fileName, string $directory): string
    {
        return "{$directory}/{$fileName}";
    }
}
