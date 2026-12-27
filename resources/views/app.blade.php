<!doctype html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/mark.svg" type="image/svg+xml">
        @if (request()->routeIs('home'))
            <link rel="preload" href="/images/lake.webp" as="image">
        @endif
        @vite('resources/js/app.ts')
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
