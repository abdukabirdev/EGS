{{-- The layout of the framework's error pages (403, 419, 429, 500, 503…). It doesn't touch the database, so it still renders when the error comes from it. --}}
@php
    $code = trim($__env->yieldContent('code'));
    $details = match ($code) {
        '419' => __('The page has expired. Please refresh it and try again.'),
        '429' => __('Too many requests. Please try again in a few minutes.'),
        '503' => __('We are updating the website. Please come back in a few minutes.'),
        '500' => __('Something went wrong on our side. Please try again later.'),
        default => null,
    };
@endphp

<!DOCTYPE html>
<html lang="{{ \App\Support\Localization::htmlLang() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">

        <title>@yield('title') — EGS Group</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @fonts

        @vite(['resources/css/app.css'])
    </head>
    <body>
        <main class="container-page flex min-h-svh flex-col items-start justify-center gap-6 py-24">
            <a href="{{ localized_route('home') }}" class="text-heading" aria-label="EGS Group">
                <x-icons.logo class="h-auto w-[140px]" />
            </a>
            <p class="font-mono text-xs leading-none text-muted uppercase">{{ $code }}</p>
            <h1 class="text-5xl leading-[1.05] font-medium tracking-[-0.04em] text-ink md:text-7xl">@yield('message')</h1>
            @if ($details)
                <p class="max-w-[560px] text-base leading-[1.5] tracking-[-0.02em] text-muted md:text-xl md:leading-8">{{ $details }}</p>
            @endif
            <x-site.button :href="localized_route('home')" icon="arrow-right-small" class="mt-4">{{ __('Go to the home page') }}</x-site.button>
        </main>
    </body>
</html>
