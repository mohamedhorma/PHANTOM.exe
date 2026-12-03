@php
    $theme = app(\App\Services\Theme::class);
    $locale = app()->getLocale();
    $fontUrl = $theme->fontUrl();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ config('engine.locales.'.$locale.'.dir', 'ltr') }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Apply dark mode before first paint so the page never flashes light. --}}
        <script>
            (function () {
                var a = localStorage.getItem('appearance') || 'system';
                var dark = a === 'dark' || (a === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>

        @if (app(\App\Services\Modes::class)->enabled('offline'))
            <link rel="manifest" href="/manifest.webmanifest">
            <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
            <meta name="mobile-web-app-capable" content="yes">
        @endif
        <meta name="theme-color" content="#1f6aaf">

        <title inertia>{{ $theme->identity($locale)['name'] }}</title>

        @if ($fontUrl)
            <link rel="preconnect" href="https://fonts.bunny.net">
            <link href="{{ $fontUrl }}" rel="stylesheet" />
        @endif

        {{-- Active theme (preset + settings). Values are validated colours only, see App\Services\Theme. --}}
        <style id="engine-theme">{!! $theme->css() !!}</style>

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
