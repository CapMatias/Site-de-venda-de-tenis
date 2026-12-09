<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f766e">

        <title inertia>{{ config('brand.name') }}</title>

        {{-- Fonts are bundled locally via @fontsource (no third-party request, no consent needed). --}}
        {{-- Preloaded so text paints once in the final font: late swaps caused layout shift and a late LCP. --}}
        @foreach (['inter/files/inter-latin-400-normal', 'inter/files/inter-latin-600-normal', 'sora/files/sora-latin-700-normal'] as $font)
            <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset("node_modules/@fontsource/{$font}.woff2") }}">
        @endforeach
        @routes(nonce: Vite::cspNonce())
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
