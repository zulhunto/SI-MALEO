<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Favicon -->
        @php
            $globalPengaturan = \App\Models\Pengaturan::first();
            $faviconUrl = ($globalPengaturan && $globalPengaturan->logo_sidebar) 
                ? asset('storage/' . $globalPengaturan->logo_sidebar) 
                : '/logo%20aplikasi/SIDEBAR_LOGO_CROPPED.png';
        @endphp
        <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
        <link rel="shortcut icon" href="{{ $faviconUrl }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800&display=swap" rel="stylesheet">

        <!-- Dark Mode Early Initialization (Strictly for Authenticated Users, Never Pre-login) -->
        <script>
            (function() {
                try {
                    @auth
                    var theme = localStorage.getItem('maleo_theme');
                    if (theme === 'dark') {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                    @else
                    // Pre-login views (Welcome.vue, Login, Register, etc.) must NEVER apply dark mode
                    document.documentElement.classList.remove('dark');
                    @endauth
                } catch (e) {
                    document.documentElement.classList.remove('dark');
                }
            })();
        </script>

        <!-- PWA Manifest & Mobile Meta Tags -->
        <link rel="manifest" href="/manifest.json">
        <meta name="theme-color" content="#499a13">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="SI MALEO">
        <meta name="application-name" content="SI MALEO">
        <meta name="msapplication-TileColor" content="#499a13">
        <meta name="msapplication-TileImage" content="/icons/icon-144x144.png">
        <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
        <link rel="apple-touch-icon" sizes="152x152" href="/icons/icon-152x152.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/icons/apple-touch-icon.png">
        <link rel="apple-touch-icon" sizes="192x192" href="/icons/icon-192x192.png">

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia

        <!-- PWA Service Worker Registration -->
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function() {
                    navigator.serviceWorker.register('/sw.js')
                        .then(function(reg) {
                            console.log('SI MALEO PWA ServiceWorker Registered: ', reg.scope);
                        })
                        .catch(function(err) {
                            console.warn('SI MALEO PWA ServiceWorker Registration Failed: ', err);
                        });
                });
            }
        </script>
    </body>
</html>
