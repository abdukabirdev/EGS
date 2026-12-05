<?php

namespace App\Support;

use App\Models\Direction;
use App\Models\Office;
use App\Models\Post;
use App\Models\Setting;
use App\Models\Solution;
use Illuminate\Support\Str;

/**
 * Schema.org data of the website pages (JSON-LD), read by search engines and AI assistants: who the company is, its
 * offices, services, questions and articles. Facts the team can change come from the admin panel.
 */
class StructuredData
{
    /**
     * The facts about the company used when the admin panel leaves them empty.
     *
     * @var array<string, string>
     */
    public const array COMPANY_DEFAULTS = [
        'legal_name' => 'Eastline General Services Group',
        'founding_year' => '2013',
    ];

    /**
     * The countries of the company's shipping directions, served by every service.
     *
     * @var list<string>
     */
    public const array SERVICE_COUNTRIES = ['UZ', 'CN', 'TR', 'RU', 'KZ', 'KR', 'DE', 'LT', 'PL'];

    /**
     * Day names of the opening hours in the admin panel (English) and their schema.org codes.
     *
     * @var array<string, string>
     */
    public const array WEEKDAYS = ['mon' => 'Mo', 'tue' => 'Tu', 'wed' => 'We', 'thu' => 'Th', 'fri' => 'Fr', 'sat' => 'Sa', 'sun' => 'Su'];

    /**
     * The nodes every page has: the company and the website.
     *
     * @return list<array<string, mixed>>
     */
    public static function site(): array
    {
        return [static::organization(), static::website()];
    }

    /**
     * Encode the nodes as one JSON-LD graph, safe to print inside a script tag.
     *
     * @param  list<array<string, mixed>>  $nodes
     */
    public static function toJson(array $nodes): string
    {
        return (string) json_encode(
            ['@context' => 'https://schema.org', '@graph' => array_values($nodes)],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP,
        );
    }

    public static function organizationId(): string
    {
        return url('/').'#organization';
    }

    /**
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $contacts = Setting::group('contacts');
        $company = Setting::localizedGroup('company');
        $seo = static::companyFacts();
        $offices = Office::query()->visible()->get();
        $headOffice = $offices->firstWhere('is_head_office', true) ?? $offices->first();

        return static::filled([
            '@type' => 'Organization',
            '@id' => static::organizationId(),
            'name' => 'EGS Group',
            'legalName' => $seo['legal_name'],
            'alternateName' => array_values(array_unique(array_filter(['EGS', 'EGS Group', $seo['legal_name'], ...static::lines($seo['alternate_names'] ?? null)]))),
            'url' => Localization::route('home', locale: Localization::defaultLocale()),
            'logo' => asset('apple-touch-icon.png'),
            'image' => asset('images/hero-earth.jpg'),
            'description' => filled($company['tagline'] ?? null) ? $company['tagline'] : __('EGS Group — international cargo transportation by road, air, sea and rail across Asia, Europe and the Middle East.'),
            'foundingDate' => $seo['founding_year'],
            'taxID' => $seo['tax_id'] ?? null,
            'email' => $contacts['email'] ?? null,
            'telephone' => $contacts['phone'] ?? null,
            'address' => $headOffice ? static::address($headOffice) : null,
            'contactPoint' => static::filled([
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => $contacts['phone'] ?? null,
                'email' => $contacts['email'] ?? null,
                'availableLanguage' => ['Russian', 'Uzbek', 'English'],
            ]),
            'sameAs' => static::profileUrls(),
            'department' => $offices->map(fn (Office $office): array => static::office($office))->all(),
            'knowsAbout' => Solution::query()->visible()->get()->map(fn (Solution $solution): string => $solution->translate('title'))->all(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'name' => 'EGS Group',
            'url' => localized_route('home'),
            'inLanguage' => Localization::htmlLang(),
            'publisher' => ['@id' => static::organizationId()],
        ];
    }

    /**
     * An office of the company as a local business, with its address and place on the map.
     *
     * @return array<string, mixed>
     */
    public static function office(Office $office): array
    {
        return static::filled([
            '@type' => 'LocalBusiness',
            '@id' => url('/')."#office-{$office->getKey()}",
            'name' => 'EGS Group — '.$office->translate('city'),
            'url' => localized_route('contacts'),
            'parentOrganization' => ['@id' => static::organizationId()],
            'address' => static::address($office),
            'telephone' => $office->phone,
            'email' => $office->email,
            'image' => asset('images/hero-earth.jpg'),
            'openingHours' => static::openingHours($office->translate('working_hours', 'en')),
            'geo' => filled($office->latitude) && filled($office->longitude)
                ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $office->latitude, 'longitude' => (float) $office->longitude]
                : null,
        ]);
    }

    /**
     * The trail of pages above the current one, starting from the home page.
     *
     * @param  array<string, string>  $items  page names keyed by their URL
     * @return array<string, mixed>
     */
    public static function breadcrumbs(array $items): array
    {
        $trail = [localized_route('home') => __('Home'), ...$items];

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_map(fn (string $url, string $name, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $name,
                'item' => $url,
            ], array_keys($trail), $trail, array_keys(array_keys($trail)))),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function service(Solution $solution, string $url): array
    {
        return static::filled([
            '@type' => 'Service',
            'name' => $solution->translate('title'),
            'serviceType' => $solution->translate('title'),
            'description' => $solution->translate('intro') ?: $solution->translate('summary'),
            'url' => $url,
            'image' => $solution->fileUrl('image'),
            'provider' => ['@id' => static::organizationId()],
            'areaServed' => array_map(fn (string $code): array => ['@type' => 'Country', 'name' => Countries::name($code)], self::SERVICE_COUNTRIES),
        ]);
    }

    /**
     * A shipping direction as a freight service between the country and Uzbekistan.
     *
     * @return array<string, mixed>
     */
    public static function direction(Direction $direction, string $url): array
    {
        return static::filled([
            '@type' => 'Service',
            'name' => $direction->translate('title'),
            'serviceType' => __('International freight'),
            'description' => $direction->translate('intro') ?: $direction->translate('summary'),
            'url' => $url,
            'image' => $direction->fileUrl('image'),
            'provider' => ['@id' => static::organizationId()],
            'areaServed' => array_values(array_unique([$direction->translate('country'), __('Uzbekistan')])),
        ]);
    }

    /**
     * @param  list<array{question: string, answer: string}>  $items
     * @return array<string, mixed>
     */
    public static function faqPage(array $items): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => static::plainText($item['answer'])],
            ], array_values($items)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function article(Post $post, string $url): array
    {
        return static::filled([
            '@type' => 'NewsArticle',
            'headline' => Str::limit($post->translate('title'), 110),
            'description' => $post->translate('excerpt'),
            'image' => $post->fileUrl('image'),
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => ($post->updated_at ?? $post->published_at)?->toAtomString(),
            'inLanguage' => Localization::htmlLang(),
            'mainEntityOfPage' => $url,
            'author' => ['@id' => static::organizationId()],
            'publisher' => ['@id' => static::organizationId()],
        ]);
    }

    /**
     * The facts about the company from the admin panel, with the defaults for the empty ones.
     *
     * @return array<string, string|null>
     */
    public static function companyFacts(): array
    {
        $seo = array_filter(Setting::group('seo'), fn (mixed $value): bool => is_string($value) && filled($value));

        return [...self::COMPANY_DEFAULTS, ...$seo];
    }

    /**
     * The company's pages elsewhere: the social networks from the contacts and the profiles listed in the SEO facts
     * (Google, Yandex Maps, 2GIS, catalogs).
     *
     * @return list<string>
     */
    public static function profileUrls(): array
    {
        $contacts = Setting::group('contacts');

        $urls = array_filter([
            $contacts['linkedin'] ?? null, $contacts['instagram'] ?? null, $contacts['facebook'] ?? null,
            $contacts['telegram_channel'] ?? null, $contacts['twitter'] ?? null, ...static::lines(static::companyFacts()['same_as'] ?? null),
        ], fn (mixed $url): bool => is_string($url) && Str::startsWith($url, ['http://', 'https://']));

        // A link copied from the app's "share" menu ends with an empty query ("…/egsgroup.uz?").
        return array_values(array_unique(array_map(fn (string $url): string => rtrim($url, '?'), $urls)));
    }

    /**
     * @return array<string, mixed>
     */
    protected static function address(Office $office): array
    {
        $englishAddress = $office->translate('address', 'en');
        $parts = array_map('trim', explode(',', $englishAddress));

        return static::filled([
            '@type' => 'PostalAddress',
            'streetAddress' => $office->translate('address'),
            'addressLocality' => $office->translate('city'),
            'postalCode' => preg_match('/\b(?:[A-Z]{2}-)?\d{5,6}\b/', $englishAddress, $match) ? $match[0] : null,
            'addressCountry' => Countries::code(end($parts) ?: null),
        ]);
    }

    /**
     * The opening hours of an office in the schema.org form, e.g. "Mon–Sat, 09:00–18:00" → "Mo-Sa 09:00-18:00".
     */
    protected static function openingHours(?string $hours): ?string
    {
        $pattern = '/^(mon|tue|wed|thu|fri|sat|sun)\w*\s*[–-]\s*(mon|tue|wed|thu|fri|sat|sun)\w*,?\s*(\d{1,2}:\d{2})\s*[–-]\s*(\d{1,2}:\d{2})$/iu';

        if (! preg_match($pattern, trim((string) $hours), $match)) {
            return null;
        }

        return self::WEEKDAYS[strtolower($match[1])].'-'.self::WEEKDAYS[strtolower($match[2])]." {$match[3]}-{$match[4]}";
    }

    /**
     * @return list<string>
     */
    protected static function lines(?string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $text) ?: [])));
    }

    protected static function plainText(?string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $html)));
    }

    /**
     * Drop the empty values, so the data has no blank properties.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    protected static function filled(array $node): array
    {
        return array_filter($node, fn (mixed $value): bool => ! ($value === null || $value === '' || $value === []));
    }
}
