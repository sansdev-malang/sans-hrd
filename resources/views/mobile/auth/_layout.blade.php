@php
    $authAppName = setting('app_name', 'SANS HRD');
    $authUnitName = setting('unit_name', 'Yayasan Pendidikan Anak Saleh');
    $pwaVer = substr(md5((string) $authAppName . '|' . (string) (setting('app_favicon') ?: setting('app_logo')) . '|green2'), 0, 10);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#009846">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ url('/pwa-manifest?v=' . $pwaVer) }}">
    <link rel="apple-touch-icon" href="{{ url('/pwa-icon/180?v=' . $pwaVer) }}">
    @if(setting('app_favicon'))
        <link rel="icon" type="image/x-icon" href="/storage/{{ ltrim(setting('app_favicon'), '/') }}?v={{ $pwaVer }}">
    @endif
    <title>{{ $authAppName }} &mdash; {{ $pageTitle ?? 'Masuk' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.cdnfonts.com/css/nasalization" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <script>
        if (localStorage.getItem('color-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <style>
        * { -webkit-tap-highlight-color: transparent; }
        html, body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            overscroll-behavior-y: none;
            height: 100%;
            overflow: hidden;
        }
        .saans-auth-shell {
            height: 100vh;
            height: 100dvh;
            max-height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .saans-auth-hero {
            flex-shrink: 0;
            padding-top: max(0.85rem, env(safe-area-inset-top));
            padding-bottom: 1.85rem;
        }
        .saans-auth-body {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow-y: auto;
            overscroll-behavior-y: contain;
            margin-top: -1.15rem;
            padding-bottom: max(0.75rem, env(safe-area-inset-bottom));
        }
        .saans-footer-emboss {
            font-family: 'Nasalization Rg', 'Plus Jakarta Sans', system-ui, sans-serif;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: rgba(15, 23, 42, 0.16);
            text-shadow:
                0 1px 0 rgba(255, 255, 255, 0.95),
                0 -1px 1px rgba(15, 23, 42, 0.10);
        }
        .dark .saans-footer-emboss {
            color: rgba(255, 255, 255, 0.08);
            text-shadow:
                0 1px 0 rgba(255, 255, 255, 0.06),
                0 -1px 1px rgba(0, 0, 0, 0.85);
        }
        input { font-size: 16px !important; }
    </style>
</head>
<body class="saans-auth-shell bg-[#f3f6f4] dark:bg-[#09090b] text-slate-900 dark:text-slate-50 overflow-x-hidden">
    <!-- EMERALD HERO HEADER -->
    <div class="saans-auth-hero relative bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 px-5 text-white overflow-hidden">
        <div class="absolute -right-12 -top-12 w-44 h-44 rounded-full bg-white/10 blur-xl"></div>
        <div class="absolute -left-10 bottom-0 w-32 h-32 rounded-full bg-black/10 blur-xl"></div>

        <div class="relative max-w-md mx-auto flex flex-col items-center text-center">
            <div class="w-12 h-12 rounded-2xl bg-white shadow-lg p-1.5 flex items-center justify-center mb-1.5">
                @if(setting('app_logo'))
                    <img src="/storage/{{ ltrim(setting('app_logo'), '/') }}" alt="Logo {{ $authAppName }}" class="w-full h-full object-contain">
                @else
                    <div class="w-full h-full rounded-xl bg-[#009846] text-white font-black text-lg flex items-center justify-center">
                        {{ substr($authAppName, 0, 1) }}
                    </div>
                @endif
            </div>
            <h1 class="text-base sm:text-lg font-extrabold tracking-tight leading-tight">{{ $authAppName }}</h1>
            <p class="text-[11px] text-emerald-100/90 mt-0.5 font-medium">{{ $authUnitName }}</p>
        </div>
    </div>

    <!-- CONTENT CARD + BOTTOM EMBOSS -->
    <div class="saans-auth-body relative z-10 px-4">
        <div class="w-full max-w-md mx-auto space-y-3">
            <div class="w-full bg-white dark:bg-zinc-900 rounded-3xl shadow-xl border border-slate-200/70 dark:border-zinc-800 p-4 sm:p-5 space-y-2.5">
                @yield('content')
            </div>
            @yield('after_card')
        </div>

        <!-- Emboss Nama Aplikasi -->
        <div aria-hidden="true" class="pt-2 pb-0.5 shrink-0 flex flex-col items-center justify-center text-center select-none pointer-events-none">
            <span class="saans-footer-emboss text-sm sm:text-base font-black leading-none">{{ strtoupper($authAppName) }}</span>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
    @stack('scripts')
    @include('partials.mobile-pwa-install', ['pwaFallbackName' => 'SANS HRD'])
</body>
</html>
