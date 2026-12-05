<?php

namespace App\Support;

use Locale;

/**
 * Countries offered in the quote forms, named in the current website language (via the intl extension).
 */
class Countries
{
    /**
     * The main markets of EGS, listed first.
     *
     * @var list<string>
     */
    public const array POPULAR = ['UZ', 'CN', 'TR', 'AE', 'KZ', 'RU'];

    /**
     * The other countries EGS ships from and to, sorted by name.
     *
     * @var list<string>
     */
    public const array OTHERS = [
        'AF', 'AM', 'AT', 'AZ', 'BE', 'BG', 'BY', 'CH', 'CZ', 'DE', 'DK', 'EE', 'EG', 'ES', 'FI', 'FR', 'GB', 'GE', 'GR', 'HU',
        'IN', 'IR', 'IT', 'JP', 'KG', 'KR', 'LT', 'LV', 'MN', 'NL', 'NO', 'OM', 'PK', 'PL', 'QA', 'RO', 'SA', 'SE', 'SK', 'TJ',
        'TM', 'UA', 'US', 'VN',
    ];

    /**
     * Country names keyed by ISO code: the main markets first, then the others alphabetically.
     *
     * @return array<string, string>
     */
    public static function options(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $others = collect(self::OTHERS)
            ->mapWithKeys(fn (string $code): array => [$code => self::name($code, $locale)])
            ->sort(fn (string $a, string $b): int => strcoll($a, $b) ?: strcmp($a, $b));

        return collect(self::POPULAR)
            ->mapWithKeys(fn (string $code): array => [$code => self::name($code, $locale)])
            ->union($others)
            ->all();
    }

    /**
     * Short names people use besides the official ones.
     *
     * @var array<string, string>
     */
    public const array ALIASES = ['turkey' => 'TR', 'uae' => 'AE', 'оаэ' => 'AE', 'baa' => 'AE', 'usa' => 'US', 'uk' => 'GB', 'republic of korea' => 'KR'];

    /**
     * The ISO code of a country named in any of the website languages (or by a common short name), e.g. "Turkey" → "TR".
     */
    public static function code(?string $name): ?string
    {
        $name = mb_strtolower(trim((string) $name));

        if ($name === '') {
            return null;
        }

        if (isset(self::ALIASES[$name])) {
            return self::ALIASES[$name];
        }

        foreach (Localization::locales() as $locale) {
            $code = array_search($name, array_map('mb_strtolower', self::options($locale)), true);

            if ($code !== false) {
                return $code;
            }
        }

        return null;
    }

    /**
     * The name of a country in the given language, e.g. "Uzbekistan", "Узбекистан", "Oʻzbekiston".
     */
    public static function name(string $code, ?string $locale = null): string
    {
        return Locale::getDisplayRegion("und_{$code}", $locale ?? app()->getLocale()) ?: $code;
    }
}
