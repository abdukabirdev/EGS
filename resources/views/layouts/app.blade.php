@use('App\Support\ContentComparison')
@use('App\Support\Localization')
@use('App\Support\StructuredData')

@php
    $pageTitle = \Illuminate\Support\Str::squish($title ?? config('app.name'));
    $pageDescription = filled($description ?? null)
        ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($description))), 300)
        : __('EGS Group — international cargo transportation by road, air, sea and rail across Asia, Europe and the Middle East.');
    $canonicalUrl = $canonical ?? Localization::switchUrl(app()->getLocale(), withQuery: false);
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

        <link rel="canonical" href="{{ $canonicalUrl }}">
        @foreach (Localization::locales() as $locale)
            <link rel="alternate" hreflang="{{ $locale }}" href="{{ Localization::switchUrl($locale, withQuery: false) }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ Localization::switchUrl(Localization::defaultLocale(), withQuery: false) }}">

        <meta property="og:type" content="{{ $ogType ?? 'website' }}">
        <meta property="og:site_name" content="EGS Group">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $pageDescription }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $image ?? asset('images/hero-earth.jpg') }}">
        <meta property="og:locale" content="{{ Localization::openGraphLocale() }}">
        @foreach (Localization::locales() as $locale)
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
