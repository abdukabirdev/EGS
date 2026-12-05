@use('App\Support\ContentComparison')
@use('App\Support\Localization')
@use('App\Support\StructuredData')

@php
    $pageTitle = \Illuminate\Support\Str::squish($title ?? config('app.name'));
    $pageDescription = filled($description ?? null)
        ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($description))), 300)
        : __('EGS Group — international cargo transportation by road, air, sea and rail across Asia, Europe and the Middle East.');
    // Livewire's script runs after the page is parsed, so it doesn't hold back the first paint of the public pages.
    \Livewire\Livewire::useScriptTagAttributes(['defer' => true]);
    $canonicalUrl = $canonical ?? Localization::switchUrl(app()->getLocale(), withQuery: false);
    // The page in every language it is written in: a page may limit the languages (a record not translated yet) or
    // give the addresses itself (a page of a list keeps its page number).
    $alternateUrls = $alternates ?? collect($alternateLocales ?? Localization::locales())
        ->mapWithKeys(fn (string $locale): array => [$locale => Localization::switchUrl($locale, withQuery: false)])
        ->all();
@endphp

<!DOCTYPE html>
<html lang="{{ Localization::htmlLang() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $pageDescription }}">
        @if ($noindex ?? false)
            <meta name="robots" content="noindex, follow">
        @endif

        @unless ($noindex ?? false)
            <link rel="canonical" href="{{ $canonicalUrl }}">
        @endunless
        @if (! ($noindex ?? false) && count($alternateUrls) > 1)
            @foreach ($alternateUrls as $locale => $alternateUrl)
                <link rel="alternate" hreflang="{{ $locale }}" href="{{ $alternateUrl }}">
            @endforeach
            <link rel="alternate" hreflang="x-default" href="{{ $alternateUrls[Localization::defaultLocale()] ?? reset($alternateUrls) }}">
        @endif

        <meta property="og:type" content="{{ $ogType ?? 'website' }}">
        <meta property="og:site_name" content="EGS Group">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $pageDescription }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $image ?? asset('images/hero-earth.jpg') }}">
        <meta property="og:locale" content="{{ Localization::openGraphLocale() }}">
        @foreach (array_keys($alternateUrls) as $locale)
            @if ($locale !== app()->getLocale())
                <meta property="og:locale:alternate" content="{{ Localization::openGraphLocale($locale) }}">
            @endif
        @endforeach
        <meta name="twitter:card" content="summary_large_image">

        <x-site.analytics />

        <script type="application/ld+json">{!! StructuredData::toJson([...StructuredData::site(), ...($structuredData ?? [])]) !!}</script>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <x-site.header :dark="$darkHeader ?? false" />

        <main>
            {{ $slot }}
        </main>

        <x-site.footer />

        @if (ContentComparison::isEnabled())
            <x-site.content-comparison />
        @endif
    </body>
</html>
