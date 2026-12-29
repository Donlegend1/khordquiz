@php
    $seo = $page['props']['seo'] ?? null;
    $routeName = request()->route()?->getName();
    $structuredData = $seo ? App\Support\Seo\StructuredData::forPage($routeName) : null;
    $pageText = $seo ? App\Support\Seo\PublicContent::markdown($routeName) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ $seo['title'] ?? config('app.name', 'Laravel') }}</title>
        @if ($seo)
            @foreach ($seo['tags'] as $tag)
                <{{ $tag['element'] }}@foreach ($tag['attributes'] as $name => $value) {{ $name }}="{{ $value }}"@endforeach inertia="{{ $tag['key'] }}">
            @endforeach
            <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
        @else
            <meta name="robots" content="noindex, nofollow">
        @endif

        <!-- Icons -->
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" href="/favicon.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|source-serif-4:600,700|playfair-display:500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
        @if ($pageText)
            {{-- The pages are drawn by JavaScript; this is the same content for crawlers and visitors without it. --}}
            <noscript><main>{!! Str::markdown($pageText) !!}</main></noscript>
        @endif
    </body>
</html>
