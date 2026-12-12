<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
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

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f7f6f4;
            }

            html.dark {
                background-color: #0d0d0d;
            }
        </style>

        <meta name="theme-color" content="#0d0d0d">
        <meta property="og:site_name" content="JFitness Gym">
        <meta property="og:image" content="{{ asset('brand/logo-original.png') }}">
        <meta property="og:image:alt" content="Official JFitness Gym logo">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" href="/brand/favicon.png" type="image/png" sizes="64x64">
        <link rel="apple-touch-icon" href="/brand/app-icon-192.png">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
        <div class="app-loading pointer-events-none fixed inset-0 grid place-items-center bg-[#0d0d0d]" role="status">
            <img src="/brand/logo.webp" alt="" width="182" height="174" class="h-auto w-24">
            <span class="sr-only">Loading JFitness Gym</span>
        </div>
    </body>
</html>
