<?php

namespace Database\Seeders\Concerns;

use App\Models\Setting;
use App\Support\Translation;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Helpers for seeders that fill the website with the content of the approved design and stay safe to run again.
 *
 * What was seeded is remembered in the `seeded_content` settings group, so a later run only adds content that is new
 * in the seeders (a key or a field added since) and never brings back what an admin deleted or cleared.
 */
trait SeedsSiteContent
{
    public const string SEEDED_CONTENT_KEY = 'seeded_content';

    /**
     * Save settings groups, adding only the values that were never seeded before.
     *
     * @param  array<string, array<string, mixed>>  $groups
     */
    protected function seedSettings(array $groups): void
    {
        $seeded = $this->seededContent();

        foreach ($groups as $key => $defaults) {
            $setting = Setting::query()->firstOrNew(['key' => $key]);
            $seededPaths = $seeded['settings'][$key] ?? [];

            $setting->value = $this->withDefaults($setting->value ?? [], $defaults, $seededPaths);
            $setting->save();

            $seeded['settings'][$key] = array_values(array_unique([...$seededPaths, ...$this->settingPaths($defaults)]));
        }

        $this->rememberSeededContent($seeded);

        Cache::memo()->forget(Setting::CACHE_KEY);
    }

    /**
     * Add the default values a saved group is missing — missing keys and the missing languages of a text — unless
     * they were seeded before (`seededPaths`, e.g. `title.ru`): then an empty value was cleared on purpose.
     * Lists (e.g. the milestones) are kept as they were saved, so deleted items do not come back.
     *
     * @param  array<string, mixed>  $saved
     * @param  array<string, mixed>  $defaults
     * @param  list<string>  $seededPaths
     * @return array<string, mixed>
     */
    protected function withDefaults(array $saved, array $defaults, array $seededPaths = []): array
    {
        foreach ($defaults as $key => $default) {
            $value = $saved[$key] ?? null;

            if (Translation::isTranslationMap($default) && ($value === null || $value === [] || Translation::isTranslationMap($value))) {
                foreach ($default as $locale => $text) {
                    if (! in_array("{$key}.{$locale}", $seededPaths, true) && blank($value[$locale] ?? null)) {
                        $value[$locale] = $text;
                    }
                }

                $saved[$key] = $value;
            } elseif ($value === null && ! in_array($key, $seededPaths, true)) {
                $saved[$key] = $default;
            }
        }

        return $saved;
    }

    /**
     * The paths a settings group's defaults consist of: `key.locale` for each language of a text, `key` otherwise.
     *
     * @param  array<string, mixed>  $defaults
     * @return list<string>
     */
    protected function settingPaths(array $defaults): array
    {
        $paths = [];

        foreach ($defaults as $key => $default) {
            if (Translation::isTranslationMap($default)) {
                foreach (array_keys($default) as $locale) {
                    $paths[] = "{$key}.{$locale}";
                }
            } else {
                $paths[] = $key;
            }
        }

        return $paths;
    }

    /**
     * Seed the demo records of a list, matched by a key such as the slug.
     *
     * While the table holds nothing but demo records, demo records that were never seeded are created and the
     * fields added to the seeder since the last run are filled in. Demo records an admin deleted are not created
     * again, and fields an admin cleared stay empty. Once the table contains a record created in the admin panel,
     * the list is left alone.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  list<array<string, mixed>>  $rows
     * @param  Closure(TModel): string  $key
     */
    protected function seedList(string $model, array $rows, Closure $key): void
    {
        $existing = $model::query()->get()->keyBy(fn (Model $record): string => $key($record));
        $rows = collect($rows)->keyBy(fn (array $row): string => $key((new $model)->forceFill($row)));

        if ($existing->keys()->diff($rows->keys())->isNotEmpty()) {
            return;
        }

        $seeded = $this->seededContent();
        $attributes = $rows->flatMap(fn (array $row): array => array_keys($row))->unique()->values()->all();

        $seededKeys = $seeded['lists'][$model]['keys'] ?? [];
        $seededAttributes = $seeded['lists'][$model]['attributes'] ?? [];

        foreach ($rows as $rowKey => $row) {
            $record = $existing->get($rowKey);

            if ($record === null) {
                if (in_array($rowKey, $seededKeys, true)) {
                    continue;
                }

                $record = (new $model)->forceFill($row);
                $record->save();

                continue;
            }

            foreach ($row as $attribute => $value) {
                if (! in_array($attribute, $seededAttributes, true) && blank($record->getAttribute($attribute))) {
                    $record->setAttribute($attribute, $value);
                }
            }

            $record->save();
        }

        $seeded['lists'][$model] = [
            'keys' => array_values(array_unique([...$seededKeys, ...$rows->keys()->all()])),
            'attributes' => array_values(array_unique([...$seededAttributes, ...$attributes])),
        ];

        $this->rememberSeededContent($seeded);
    }

    /**
     * Number the rows in the order they are listed.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    protected function ordered(array $rows): array
    {
        return array_map(fn (array $row, int $index): array => $row + ['sort_order' => $index], $rows, array_keys($rows));
    }

    /**
     * Copy a bundled design image to the public disk (unless it is already there) and return its path.
     */
    protected function storeImage(string $fileName, string $directory): string
    {
        $path = "{$directory}/{$fileName}";

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->put($path, File::get(database_path("seeders/images/{$fileName}")));
        }

        return $path;
    }

    /**
     * What the seeders have added so far: the keys of each settings group, and the records and fields of each list.
     *
     * @return array{settings: array<string, list<string>>, lists: array<string, array{keys: list<string>, attributes: list<string>}>}
     */
    protected function seededContent(): array
    {
        /** @var array{settings?: array<string, list<string>>, lists?: array<string, array{keys: list<string>, attributes: list<string>}>} $seeded */
        $seeded = Setting::query()->where('key', self::SEEDED_CONTENT_KEY)->first()->value ?? [];

        return ['settings' => $seeded['settings'] ?? [], 'lists' => $seeded['lists'] ?? []];
    }

    /**
     * @param  array{settings: array<string, list<string>>, lists: array<string, array{keys: list<string>, attributes: list<string>}>}  $seeded
     */
    protected function rememberSeededContent(array $seeded): void
    {
        Setting::query()->updateOrCreate(['key' => self::SEEDED_CONTENT_KEY], ['value' => $seeded]);
    }
}
