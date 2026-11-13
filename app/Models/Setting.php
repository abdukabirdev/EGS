<?php

namespace App\Models;

use App\Support\Translation;
use Database\Factories\SettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * A group of site-wide content values (e.g. the hero block or contact details), edited on the admin "Site content" page.
 *
 * @property int $id
 * @property string $key
 * @property array<string, mixed>|null $value
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /** @use HasFactory<SettingFactory> */
    use HasFactory;

    public const string CACHE_KEY = 'settings';

    /**
     * The careers site of the company, used while no other address is set in the admin panel.
     */
    public const string DEFAULT_VACANCIES_URL = 'https://candidate.websol.uz/';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * The cache is cleared once the change is committed: clearing it inside the transaction would let a page
     * requested meanwhile put the old values back into the cache.
     */
    protected static function booted(): void
    {
        static::saved(fn () => DB::afterCommit(fn () => Cache::memo()->forget(self::CACHE_KEY)));
        static::deleted(fn () => DB::afterCommit(fn () => Cache::memo()->forget(self::CACHE_KEY)));
    }

    /**
     * Get every settings group keyed by its key. They are read from the cache once per request.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function groups(): array
    {
        return Cache::memo()->rememberForever(
            self::CACHE_KEY,
            fn (): array => static::query()->pluck('value', 'key')->map(fn ($value) => (array) $value)->all(),
        );
    }

    /**
     * Get a single settings group, e.g. `Setting::group('hero')`.
     *
     * @return array<string, mixed>
     */
    public static function group(string $key): array
    {
        return static::groups()[$key] ?? [];
    }

    /**
     * Get a settings group with its translatable values resolved to the current website language.
     *
     * @return array<string, mixed>
     */
    public static function localizedGroup(string $key): array
    {
        return Translation::resolveAll(static::group($key));
    }

    /**
     * Get the address of the external careers site, linked as "Vacancies" in the menu, the footer and on the vacancies page.
     */
    public static function vacanciesUrl(): string
    {
        $url = static::group('contacts')['vacancies_url'] ?? null;

        return filled($url) ? $url : self::DEFAULT_VACANCIES_URL;
    }
}
