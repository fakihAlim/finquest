<!DOCTYPE html>
<html lang="id" data-motion="on">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0f5c5c">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="FinQuest Kids">
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
        <script>
            window.__FQ_BASE_PATH__ = @json(rtrim((string) (parse_url(config('app.url'), PHP_URL_PATH) ?: ''), '/'));
            window.__FQ_SW_URL__ = @json(asset('sw.js'));
            try {
                var savedMotion = localStorage.getItem('fq_motion');
                document.documentElement.dataset.motion = savedMotion === 'reduced' ? 'reduced' : 'on';
            } catch (e) {
                document.documentElement.dataset.motion = 'on';
            }
        </script>
        <title inertia>{{ config('app.name', 'FinQuest Kids') }}</title>
        @routes
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @inertiaHead
    </head>
    <body class="antialiased">
        @inertia
    </body>
</html>
