<?php

namespace App\Support;

use App\Models\Advantage;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\Faq;
use App\Models\Office;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Setting;
use App\Models\ShippingRoute;
use App\Models\Solution;
use App\Models\Statistic;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Vacancy;
use Database\Seeders\Concerns\CapturesSeededContent;
use Database\Seeders\HomePageSeeder;
use Database\Seeders\LegalPagesSeeder;
use Database\Seeders\NewsSeeder;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Compares the texts saved in the admin panel with the original texts of the content seeders, so the team can see on the
 * website which texts were edited: the "compare" mode highlights unchanged texts in green and edited ones in red.
 *
 * The mode is switched on with `?compare=1` (and off with `?compare=0`) and is only shown to signed-in admins.
 */
class ContentComparison
{
    public const string SESSION_KEY = 'content_comparison';

    /**
     * The models whose translatable texts are compared.
     *
     * @var list<class-string<Model>>
     */
    public const array MODELS = [
        Advantage::class, Certificate::class, Department::class, Faq::class, Office::class, Post::class, PostCategory::class,
        ShippingRoute::class, Solution::class, Statistic::class, TeamMember::class, Testimonial::class, Vacancy::class,
    ];

    /**
     * Switch the mode on or off when the request asks for it.
     */
    public static function toggle(Request $request): void
    {
        if (! $request->has('compare')) {
            return;
        }

        $request->boolean('compare')
            ? $request->session()->put(self::SESSION_KEY, true)
            : $request->session()->forget(self::SESSION_KEY);
    }

    public static function isEnabled(): bool
    {
        return auth()->check() && (bool) session(self::SESSION_KEY, false);
    }

    /**
     * Every text of the given language saved in the database, with its original text and whether it was edited.
     * A text without an original at the same place (a new record, a reordered list) counts as unchanged when it matches
     * any original text. `interface` tells that the text is also an interface text of the language files.
     *
     * @return list<array{text: string, original: string|null, changed: bool, interface: bool}>
     */
    public static function entries(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        [$originalSettings, $originalLists] = static::originals();

        $originals = [];

        foreach ($originalSettings as $key => $defaults) {
            $originals += static::texts($defaults, "settings:{$key}", $locale);
        }

        foreach ($originalLists as $model => $list) {
            foreach ($list['rows'] as $row) {
                $originals += static::texts($row, static::recordPath($model, $list['key']((new $model)->forceFill($row))), $locale);
            }
        }

        $knownTexts = array_flip(array_map(static::normalize(...), $originals));

        $current = [];

        foreach (Setting::groups() as $key => $value) {
            if ($key !== HomePageSeeder::SEEDED_CONTENT_KEY) {
                $current += static::texts($value, "settings:{$key}", $locale);
            }
        }

        foreach (self::MODELS as $model) {
            $key = $originalLists[$model]['key'] ?? fn (Model $record): string => (string) $record->getKey();

            foreach ($model::query()->get() as $record) {
                $current += static::texts($record->attributesToArray(), static::recordPath($model, $key($record)), $locale);
            }
        }

        $interfaceTexts = static::interfaceTexts($locale);

        $entries = [];

        foreach ($current as $path => $text) {
            if (blank($text)) {
                continue;
            }

            $original = $originals[$path] ?? null;

            $entries[] = [
                'text' => $text,
                'original' => $original,
                'changed' => $original !== null
                    ? static::normalize($text) !== static::normalize($original)
                    : ! isset($knownTexts[static::normalize($text)]),
                'interface' => isset($interfaceTexts[static::normalize($text)]),
            ];
        }

        return $entries;
    }

    /**
     * The settings groups and lists the content seeders fill the website with.
     *
     * @return array{0: array<string, array<string, mixed>>, 1: array<class-string<Model>, array{rows: list<array<string, mixed>>, key: \Closure(Model): string}>}
     */
    protected static function originals(): array
    {
        $seeders = [
            new class extends HomePageSeeder
            {
                use CapturesSeededContent;
            },
            new class extends SitePagesSeeder
            {
                use CapturesSeededContent;
            },
            new class extends NewsSeeder
            {
                use CapturesSeededContent;
            },
            new class extends LegalPagesSeeder
            {
                use CapturesSeededContent;
            },
        ];

        $settings = [];
        $lists = [];

        foreach ($seeders as $seeder) {
            $seeder->run();

            $settings = [...$settings, ...$seeder->capturedSettings];
            $lists = [...$lists, ...$seeder->capturedLists];
        }

        return [$settings, $lists];
    }

    /**
     * The texts of one language found in a value, keyed by their place, e.g. `settings:hero.title`.
     *
     * @return array<string, string>
     */
    protected static function texts(mixed $value, string $path, string $locale): array
    {
        if (Translation::isTranslationMap($value)) {
            return [$path => (string) ($value[$locale] ?? '')];
        }

        if (! is_array($value)) {
            return [];
        }

        $texts = [];

        foreach ($value as $key => $item) {
            $texts += static::texts($item, "{$path}.{$key}", $locale);
        }

        return $texts;
    }

    /**
     * The interface texts of the language files (menu items, section labels), which a saved text may coincide with.
     *
     * @return array<string, int>
     */
    protected static function interfaceTexts(string $locale): array
    {
        $translations = app('translator')->getLoader()->load($locale, '*', '*');

        return array_flip(array_map(static::normalize(...), [...array_keys($translations), ...array_values($translations)]));
    }

    protected static function recordPath(string $model, string $key): string
    {
        return class_basename($model).":{$key}";
    }

    protected static function normalize(string $text): string
    {
        return trim(str_replace("\r\n", "\n", $text));
    }
}
