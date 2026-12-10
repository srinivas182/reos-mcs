<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark']) @if($theme ?? null) data-theme="{{ $theme }}" @endif data-text-size="{{ $textSize ?? 'standard' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script nonce="{{ Vite::cspNonce() }}">
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Page background before CSS loads, per theme (values from packages/tokens) --}}
        <style nonce="{{ Vite::cspNonce() }}">
            html { background-color: #F6F7F9; }
            html.dark { background-color: #0B1120; }
            html[data-theme='contrast'] { background-color: #FFFFFF; }
        </style>

        <link rel="icon" href="/favicon.ico?v=2" sizes="any">
        <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">


        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title inertia>{{ $meta['title'] ?? config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
        @include('partials.site-meta')
    </head>
    <body class="font-sans antialiased">
        @isset($meta['sections'])
            @include('partials.site-text')
        @endisset
        <x-inertia::app />
    </body>
</html>
