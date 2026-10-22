<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ?? config('app.name') }}</title>
        <meta name="description" content="{{ __('EGS Group — international cargo transportation by road, air, sea and rail across Asia, Europe and the Middle East.') }}">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        <x-site.header />

        <main>
            {{ $slot }}
        </main>

        <x-site.footer />

        <livewire:quote-request-form />
    </body>
</html>
