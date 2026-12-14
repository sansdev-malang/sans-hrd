@php
    $ssrTheme = in_array($_COOKIE['saans_theme'] ?? '', ['dark', 'light'], true) ? $_COOKIE['saans_theme'] : null;
    $mobAppName = setting('app_name', 'SAANS');
    $pwaVer = substr(md5((string) setting('app_name', 'SANS HRD') . '|' . (string) (setting('app_favicon') ?: setting('app_logo')) . '|darkbar3'), 0, 10) . ($ssrTheme ? '-' . $ssrTheme : '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full{{ $ssrTheme === 'dark' ? ' dark' : '' }}"{!! $ssrTheme === 'dark' ? ' style="color-scheme: dark; background-color: #0c0e12;"' : ($ssrTheme === 'light' ? ' style="color-scheme: light; background-color: #f3f6f4;"' : '') !!}>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @if($ssrTheme === 'dark')
            <meta name="theme-color" content="#0c0e12">
        @elseif($ssrTheme === 'light')
            <meta name="theme-color" content="#009846">
        @else
            <meta name="theme-color" media="(prefers-color-scheme: light)" content="#009846">
            <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0c0e12">
        @endif
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="{{ setting('app_name', 'SANS HRD') }}">
        <link id="saans-pwa-manifest" rel="manifest" href="{{ url('/pwa-manifest?v=' . $pwaVer . ($ssrTheme ? '&theme=' . $ssrTheme : '')) }}">
        <link rel="apple-touch-icon" href="{{ url('/pwa-icon/180?v=' . $pwaVer) }}">
        <script>
            (function () {
                var saved = null;
                try { saved = localStorage.getItem('color-theme'); } catch (e) {}
                var isDark = saved === 'dark' || (saved !== 'light' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
                window.syncMobileThemeMeta = function () {
                    var dark = document.documentElement.classList.contains('dark');
                    var themeName = dark ? 'dark' : 'light';
                    document.documentElement.style.colorScheme = themeName;
                    document.documentElement.style.backgroundColor = dark ? '#0c0e12' : '#f3f6f4';
                    try { document.cookie = 'saans_theme=' + themeName + '; path=/; max-age=31536000; SameSite=Lax'; } catch (e) {}
                    document.querySelectorAll('meta[name="theme-color"]').forEach(function (el) { el.remove(); });
                    var meta = document.createElement('meta');
                    meta.name = 'theme-color';
                    meta.content = dark ? '#0c0e12' : '#009846';
                    document.head.appendChild(meta);
                    var manifestEl = document.getElementById('saans-pwa-manifest');
                    if (manifestEl && manifestEl.href) {
                        try {
                            var u = new URL(manifestEl.href, window.location.origin);
                            u.searchParams.set('theme', themeName);
                            if (manifestEl.href !== u.toString()) manifestEl.href = u.toString();
                        } catch (e) {}
                    }
                };
                window.syncMobileThemeMeta();
                window.addEventListener('pageshow', function () { window.syncMobileThemeMeta && window.syncMobileThemeMeta(); });
            })();
        </script>

        @if(setting('app_favicon'))
            <link rel="icon" type="image/x-icon" href="{{ asset('storage/' . setting('app_favicon')) }}">
        @endif

        <title>{{ ($title && $title !== $mobAppName) ? ($mobAppName . ' — ' . $title) : $mobAppName }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.css" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.js"></script>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <script src="https://cdn.tailwindcss.com"></script>
            <script src="https://unpkg.com/@alpinejs/collapse@3.x.x/dist/cdn.min.js" defer></script>
            <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
        @endif

        <script>
            if (typeof tailwind !== 'undefined') {
                tailwind.config = { darkMode: 'class' };
            }
        </script>

        <style>
            :root {
                --saans-brand: #009846;
                --saans-brand-deep: #007a38;
                --saans-brand-soft: #ecfdf5;
            }
            * {
                -webkit-tap-highlight-color: transparent;
            }
            html, body {
                font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
                overscroll-behavior-y: contain;
            }
            input, select, textarea {
                font-size: 16px !important;
            }
            input::placeholder, textarea::placeholder {
                font-size: 0.75rem !important;
                font-weight: 500;
            }
            @media (min-width: 768px) {
                input, select, textarea {
                    font-size: 14px !important;
                }
            }
            [x-cloak] {
                display: none !important;
            }
            .no-scrollbar::-webkit-scrollbar {
                display: none;
            }
            .no-scrollbar {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }
            #nprogress .bar {
                background: #009846 !important;
                height: 3.5px !important;
                z-index: 999999 !important;
            }
            #nprogress .peg {
                box-shadow: 0 0 10px #009846, 0 0 5px #009846 !important;
            }
            .safe-pb-nav {
                padding-bottom: max(0.5rem, env(safe-area-inset-bottom));
            }
            @keyframes saansShimmer {
                0% { background-position: 200% 0; }
                100% { background-position: -200% 0; }
            }
            @keyframes saansSlideUp {
                0% { opacity: 0; transform: translateY(8px); }
                100% { opacity: 1; transform: translateY(0); }
            }
            .saans-skeleton-box {
                background: linear-gradient(90deg, rgba(226,232,240,0.75) 25%, rgba(241,245,249,0.95) 50%, rgba(226,232,240,0.75) 75%);
                background-size: 200% 100%;
                animation: saansShimmer 1.35s infinite linear;
            }
            .dark .saans-skeleton-box {
                background: linear-gradient(90deg, rgba(39,39,42,0.8) 25%, rgba(63,63,70,0.9) 50%, rgba(39,39,42,0.8) 75%);
                background-size: 200% 100%;
                animation: saansShimmer 1.35s infinite linear;
            }
            .saans-page-enter {
                animation: saansSlideUp 180ms cubic-bezier(0.22, 1, 0.36, 1);
            }
            html {
                background-color: #f3f6f4;
            }
            html.dark {
                color-scheme: dark;
                background-color: #0c0e12;
            }
            html.dark body[data-mobile-ui="1"] {
                background-color: #090d0b;
            }
            /* Crisp dark mode cards, surfaces, borders & dividers */
            html.dark [class*="dark:bg-zinc-900"]:not(header):not(nav),
            html.dark [class*="dark:bg-slate-900"]:not(header):not(nav) {
                background-color: #161c19 !important;
            }
            html.dark [class*="dark:bg-zinc-950"],
            html.dark [class*="dark:bg-slate-950"] {
                background-color: #0d1210 !important;
            }
            html.dark [class*="dark:border-zinc-800"],
            html.dark [class*="dark:border-slate-800"] {
                border-color: rgba(255, 255, 255, 0.14) !important;
            }
            html.dark nav.saans-bottom-nav {
                background-color: #0c0e12 !important;
                border-bottom: 0 !important;
                bottom: -1px;
                padding-bottom: calc(max(0.5rem, env(safe-area-inset-bottom, 0px)) + 1px);
            }
            html.dark [class*="dark:border-zinc-700"],
            html.dark [class*="dark:border-slate-700"] {
                border-color: rgba(255, 255, 255, 0.20) !important;
            }
            html.dark #mobile-page-content [class~="border-slate-100"]:not([class*="dark:border-"]),
            html.dark #mobile-page-content [class~="border-slate-200"]:not([class*="dark:border-"]),
            html.dark #mobile-page-content [class~="border-slate-300"]:not([class*="dark:border-"]) {
                border-color: rgba(255, 255, 255, 0.14) !important;
            }
            html.dark [class*="dark:divide-zinc-800"] > :not([hidden]) ~ :not([hidden]),
            html.dark [class*="dark:divide-slate-800"] > :not([hidden]) ~ :not([hidden]),
            html.dark [class*="dark:divide-zinc-700"] > :not([hidden]) ~ :not([hidden]),
            html.dark [class*="dark:divide-slate-700"] > :not([hidden]) ~ :not([hidden]) {
                border-color: rgba(255, 255, 255, 0.11) !important;
            }
            html.dark main section[class*="rounded-"][class*="border"],
            html.dark main div[class*="rounded-3xl"][class*="border"],
            html.dark main div[class*="rounded-2xl"][class*="border"][class*="dark:bg-"] {
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.34), inset 0 1px 0 rgba(255, 255, 255, 0.06);
            }
            html.dark main [class*="from-[#009846]"][class*="bg-gradient-to-br"] {
                background-image: linear-gradient(135deg, #064e3b 0%, #065f46 55%, #115e59 100%) !important;
                box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
            }
            html.dark main [class*="from-[#009846]"][class*="bg-gradient-to-r"] {
                background-image: linear-gradient(90deg, #064e3b 0%, #065f46 55%, #115e59 100%) !important;
            }
            html.dark main [class*="from-[#009846]"] .bg-white.text-\[\#009846\] {
                background-color: rgba(6, 78, 59, 0.72) !important;
                color: #a7f3d0 !important;
                border: 1px solid rgba(52, 211, 153, 0.32);
            }
            html.dark input:not([type="checkbox"]):not([type="radio"]):-webkit-autofill,
            html.dark input:not([type="checkbox"]):not([type="radio"]):-webkit-autofill:hover,
            html.dark input:not([type="checkbox"]):not([type="radio"]):-webkit-autofill:focus,
            html.dark textarea:-webkit-autofill,
            html.dark select:-webkit-autofill {
                -webkit-box-shadow: 0 0 0 1000px #0f1411 inset !important;
                -webkit-text-fill-color: #f8fafc !important;
                caret-color: #34d399;
                transition: background-color 5000s ease-in-out 0s;
            }
            html.dark input[type="checkbox"],
            html.dark input[type="radio"] {
                background-color: #18181b;
                border-color: #3f3f46;
                accent-color: #10b981;
            }
            html.dark input[type="checkbox"]:checked,
            html.dark input[type="radio"]:checked {
                background-color: #059669;
                border-color: #059669;
            }
            html.dark input[type="date"]::-webkit-calendar-picker-indicator,
            html.dark input[type="month"]::-webkit-calendar-picker-indicator,
            html.dark input[type="time"]::-webkit-calendar-picker-indicator,
            html.dark input[type="datetime-local"]::-webkit-calendar-picker-indicator {
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='20' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect width='18' height='18' x='3' y='4' rx='2' ry='2'/%3E%3Cline x1='16' x2='16' y1='2' y2='6'/%3E%3Cline x1='8' x2='8' y1='2' y2='6'/%3E%3Cline x1='3' x2='21' y1='10' y2='10'/%3E%3C/svg%3E");
                filter: none !important;
                cursor: pointer;
            }
            html.dark #mobile-page-content [class~="bg-slate-100"]:not([class*="dark:bg-"]) {
                background-color: rgba(39, 39, 42, 0.9);
                color: #d4d4d8;
            }
            html.dark #mobile-page-content [class~="bg-emerald-50"]:not([class*="dark:bg-"]),
            html.dark #mobile-page-content [class~="bg-emerald-100"]:not([class*="dark:bg-"]) {
                background-color: rgba(6, 78, 59, 0.45);
                color: #34d399;
            }
            html.dark #mobile-page-content [class~="bg-rose-50"]:not([class*="dark:bg-"]),
            html.dark #mobile-page-content [class~="bg-rose-100"]:not([class*="dark:bg-"]) {
                background-color: rgba(76, 5, 25, 0.45);
                color: #fda4af;
            }
            html.dark #mobile-page-content [class~="bg-amber-50"]:not([class*="dark:bg-"]),
            html.dark #mobile-page-content [class~="bg-amber-100"]:not([class*="dark:bg-"]) {
                background-color: rgba(69, 26, 3, 0.45);
                color: #fcd34d;
            }
            html.dark #mobile-page-content [class~="bg-indigo-50"]:not([class*="dark:bg-"]),
            html.dark #mobile-page-content [class~="bg-indigo-100"]:not([class*="dark:bg-"]) {
                background-color: rgba(30, 27, 75, 0.5);
                color: #a5b4fc;
            }
            html.dark #mobile-page-content [class~="bg-sky-50"]:not([class*="dark:bg-"]),
            html.dark #mobile-page-content [class~="bg-sky-100"]:not([class*="dark:bg-"]) {
                background-color: rgba(8, 47, 73, 0.5);
                color: #7dd3fc;
            }
            html.dark #mobile-page-content [class~="text-[#009846]"]:not([class*="bg-white"]):not([class*="dark:text-"]) {
                color: #34d399;
            }
            html.dark #mobile-page-content [class~="text-sky-600"]:not([class*="dark:text-"]) { color: #38bdf8; }
            html.dark #mobile-page-content [class~="text-purple-600"]:not([class*="dark:text-"]) { color: #c084fc; }
            html.dark #mobile-page-content [class~="text-indigo-600"]:not([class*="dark:text-"]),
            html.dark #mobile-page-content [class~="text-indigo-700"]:not([class*="dark:text-"]) { color: #818cf8; }
            html.dark #mobile-page-content [class~="text-teal-600"]:not([class*="dark:text-"]) { color: #2dd4bf; }
            html.dark #mobile-page-content [class~="text-amber-600"]:not([class*="dark:text-"]),
            html.dark #mobile-page-content [class~="text-amber-700"]:not([class*="dark:text-"]) { color: #fbbf24; }
            html.dark #mobile-page-content [class~="text-orange-600"]:not([class*="dark:text-"]) { color: #fb923c; }
            html.dark #mobile-page-content [class~="text-cyan-600"]:not([class*="dark:text-"]) { color: #22d3ee; }
            html.dark #mobile-page-content [class~="text-blue-600"]:not([class*="dark:text-"]) { color: #60a5fa; }
            html.dark #mobile-page-content [class~="text-rose-600"]:not([class*="dark:text-"]),
            html.dark #mobile-page-content [class~="text-rose-700"]:not([class*="dark:text-"]) { color: #fb7185; }
            html.dark #mobile-page-content [class~="text-emerald-600"]:not([class*="dark:text-"]),
            html.dark #mobile-page-content [class~="text-emerald-700"]:not([class*="dark:text-"]) { color: #34d399; }
        </style>
    </head>
    <body data-mobile-ui="1" class="min-h-full bg-[#f3f6f4] dark:bg-[#09090b] text-slate-900 dark:text-slate-50 antialiased selection:bg-[#009846]/20"
          x-data="{ showNotifSheet: false }">

        @if(session()->has('impersonator_id'))
            <div class="sticky top-0 z-50 bg-amber-500 text-slate-950 px-3.5 py-2 flex items-center justify-between gap-2 text-[11px] font-bold shadow-sm">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-rose-600 animate-ping shrink-0"></span>
                    <span class="truncate">Impersonasi: {{ auth()->user()->name }}</span>
                </div>
                <form method="POST" action="{{ route('impersonate.leave') }}" class="m-0 shrink-0">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded-full bg-slate-950 text-white text-[10px] font-bold">
                        Keluar
                    </button>
                </form>
            </div>
        @endif

        <!-- NATIVE TOP APP BAR -->
        <header class="sticky top-0 z-40 bg-white/95 dark:bg-[#0c0e12]/95 backdrop-blur-md border-b border-slate-200/70 dark:border-zinc-800/80 px-4 h-14 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if($backUrl)
                    <a href="{{ $backUrl }}"
                       class="w-9 h-9 -ml-1 rounded-full flex items-center justify-center text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-zinc-800 active:scale-90 transition-all shrink-0">
                        <i data-lucide="arrow-left" class="w-5 h-5"></i>
                    </a>
                @else
                    <a href="{{ auth()->user()->isLeadership() ? route('pimpinan.dashboard') : route('dashboard') }}"
                       class="flex items-center justify-center shrink-0">
                        @if(setting('app_logo'))
                            <img src="{{ asset('storage/' . setting('app_logo')) }}" alt="SAANS" class="h-8 w-auto max-w-9 object-contain shrink-0">
                        @else
                            <span class="text-[#009846] dark:text-emerald-400 font-black text-xl leading-none shrink-0" style="font-family: 'Nasalization Rg', sans-serif;">S</span>
                        @endif
                    </a>
                @endif

                <div class="min-w-0 leading-tight">
                    <h1 id="mobile-header-title" data-orig-title="{{ $title }}" class="text-[15.5px] font-extrabold tracking-tight bg-gradient-to-r from-[#007a38] via-[#009846] to-teal-600 dark:from-emerald-300 dark:via-emerald-400 dark:to-teal-300 bg-clip-text text-transparent truncate">{{ $title }}</h1>
                    <p id="mobile-header-subtitle" data-orig-subtitle="{{ $subtitle ?? (auth()->user()->isLeadership() ? 'Portal Pimpinan SAANS' : (setting('app_name', 'SAANS') . ' • Pusat SDM')) }}" class="text-[11px] font-medium text-slate-500 dark:text-zinc-400 truncate">
                        {{ $subtitle ?? (auth()->user()->isLeadership() ? 'Portal Pimpinan SAANS' : (setting('app_name', 'SAANS') . ' • Pusat SDM')) }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <a href="{{ route('ui-mode.switch', 'desktop') }}"
                   data-nav-title="Tampilan Desktop"
                   class="w-9 h-9 rounded-full bg-slate-100/80 dark:bg-zinc-900 text-slate-700 dark:text-slate-200 flex items-center justify-center active:scale-90 transition-transform"
                   title="Buka Tampilan Desktop"
                   aria-label="Buka Tampilan Desktop">
                    <i data-lucide="monitor" class="w-[18px] h-[18px]"></i>
                </a>

                @if(in_array(auth()->user()->role, ['super_admin', 'hrd'], true))
                    <button type="button" @click="showNotifSheet = true"
                            class="relative w-9 h-9 rounded-full bg-slate-100/80 dark:bg-zinc-900 text-slate-700 dark:text-slate-200 flex items-center justify-center active:scale-90 transition-transform"
                            aria-label="Notifikasi">
                        <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
                        @if(($pendingLeavesCount ?? 0) > 0)
                            <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center ring-2 ring-white dark:ring-[#0c0e12]">
                                {{ $pendingLeavesCount > 9 ? '9+' : $pendingLeavesCount }}
                            </span>
                        @endif
                    </button>
                @elseif(auth()->user()->isLeadership())
                    <button type="button" @click="showNotifSheet = true"
                            class="relative w-9 h-9 rounded-full bg-slate-100/80 dark:bg-zinc-900 text-slate-700 dark:text-slate-200 flex items-center justify-center active:scale-90 transition-transform"
                            aria-label="Notifikasi">
                        <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
                        @if(($leadNotifCount ?? 0) > 0)
                            <span class="absolute top-1.5 right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center ring-2 ring-white dark:ring-[#0c0e12]">
                                {{ $leadNotifCount > 9 ? '9+' : $leadNotifCount }}
                            </span>
                        @endif
                    </button>
                @endif

                <button type="button" id="mobile-theme-toggle"
                        class="w-9 h-9 rounded-full bg-slate-100/80 dark:bg-zinc-900 text-slate-700 dark:text-slate-200 flex items-center justify-center active:scale-90 transition-transform"
                        aria-label="Ubah Tema">
                    <i data-lucide="sun" class="w-[18px] h-[18px] hidden dark:block text-amber-400"></i>
                    <i data-lucide="moon" class="w-[18px] h-[18px] block dark:hidden text-slate-600"></i>
                </button>
            </div>
        </header>

        <!-- MAIN MOBILE APP VIEWPORT -->
        <main class="w-full max-w-xl mx-auto {{ $hideBottomNav ? 'pb-8' : 'pb-24' }}">
            <div id="mobile-page-content" class="saans-page-enter">
                {{ $slot }}
            </div>

            <!-- INSTANT PLAY-STORE STYLE SKELETON SHELL -->
            <div id="mobile-page-skeleton" class="hidden p-4 space-y-4 saans-page-enter" aria-hidden="true">
                <!-- Search / Top Action Bar Skeleton -->
                <div class="flex items-center gap-2">
                    <div class="h-11 flex-1 rounded-2xl saans-skeleton-box"></div>
                    <div class="h-11 w-11 rounded-2xl saans-skeleton-box shrink-0"></div>
                </div>

                <!-- Summary Metric Cards Skeleton -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5">
                        <div class="h-3 w-16 rounded-full saans-skeleton-box"></div>
                        <div class="h-7 w-24 rounded-xl saans-skeleton-box"></div>
                        <div class="h-2.5 w-20 rounded-full saans-skeleton-box"></div>
                    </div>
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5">
                        <div class="h-3 w-20 rounded-full saans-skeleton-box"></div>
                        <div class="h-7 w-16 rounded-xl saans-skeleton-box"></div>
                        <div class="h-2.5 w-24 rounded-full saans-skeleton-box"></div>
                    </div>
                </div>

                <!-- Filter Chips Skeleton -->
                <div class="flex items-center gap-2 overflow-hidden">
                    <div class="h-8 w-20 rounded-full saans-skeleton-box shrink-0"></div>
                    <div class="h-8 w-24 rounded-full saans-skeleton-box shrink-0"></div>
                    <div class="h-8 w-16 rounded-full saans-skeleton-box shrink-0"></div>
                    <div class="h-8 w-24 rounded-full saans-skeleton-box shrink-0"></div>
                </div>

                <!-- Feed / Card List Skeletons -->
                <div class="space-y-2.5">
                    @for($sk = 0; $sk < 4; $sk++)
                        <div class="bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 rounded-2xl p-4 flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl saans-skeleton-box shrink-0"></div>
                            <div class="flex-1 min-w-0 space-y-2">
                                <div class="h-3.5 w-3/4 rounded-full saans-skeleton-box"></div>
                                <div class="h-2.5 w-1/2 rounded-full saans-skeleton-box"></div>
                            </div>
                            <div class="h-6 w-14 rounded-full saans-skeleton-box shrink-0"></div>
                        </div>
                    @endfor
                </div>
            </div>
        </main>

        <!-- BOTTOM NAVIGATION BAR (NATIVE ANDROID MATERIAL YOU STYLE) -->
        @if(!$hideBottomNav)
            <nav class="saans-bottom-nav fixed bottom-0 inset-x-0 z-40 bg-white/95 dark:bg-[#0c0e12] backdrop-blur-lg border-t border-slate-200/80 dark:border-zinc-800/80 safe-pb-nav shadow-[0_-4px_20px_rgba(0,0,0,0.04)] dark:shadow-none">
                <div class="max-w-xl mx-auto px-2 pt-1.5 pb-1 grid grid-cols-5 gap-1">
                    @if(auth()->user()->isLeadership())
                        @php
                            $pNavs = [
                                ['route' => 'pimpinan.dashboard', 'active' => Request::routeIs('pimpinan.dashboard', 'dashboard'), 'icon' => 'home', 'label' => 'Beranda'],
                                ['route' => 'pimpinan.history', 'active' => Request::routeIs('pimpinan.history'), 'icon' => 'calendar-days', 'label' => 'Presensi'],
                                ['route' => 'pimpinan.payslips', 'active' => Request::routeIs('pimpinan.payslips*'), 'icon' => 'wallet', 'label' => 'Slip Gaji'],
                                ['route' => 'pimpinan.leaves', 'active' => Request::routeIs('pimpinan.leaves*'), 'icon' => 'file-check-2', 'label' => 'Izin/Cuti'],
                                ['route' => 'pimpinan.profile', 'active' => Request::routeIs('pimpinan.profile*'), 'icon' => 'user-round', 'label' => 'Profil'],
                            ];
                        @endphp
                        @foreach($pNavs as $item)
                            <a href="{{ route($item['route']) }}"
                               data-mobile-nav-link
                               data-nav-title="{{ $item['label'] }}"
                               class="flex flex-col items-center justify-center py-1 rounded-2xl transition-all active:scale-95">
                                <span data-nav-pill data-was-active="{{ $item['active'] ? '1' : '0' }}" class="w-12 h-7 rounded-full flex items-center justify-center transition-colors {{ $item['active'] ? 'bg-[#009846]/15 dark:bg-emerald-500/20 text-[#009846] dark:text-emerald-400' : 'text-slate-500 dark:text-zinc-400' }}">
                                    <i data-lucide="{{ $item['icon'] }}" class="w-[19px] h-[19px] {{ $item['active'] ? 'stroke-[2.4]' : 'stroke-[1.9]' }}"></i>
                                </span>
                                <span data-nav-label class="text-[10px] mt-0.5 leading-none {{ $item['active'] ? 'font-extrabold text-[#009846] dark:text-emerald-400' : 'font-semibold text-slate-500 dark:text-zinc-400' }}">
                                    {{ $item['label'] }}
                                </span>
                            </a>
                        @endforeach
                    @else
                        @php
                            $isAttTab = Request::routeIs('attendance-logs.*', 'bonus-reports.*', 'attendance-history.*', 'attendance-percentage-reports.*');
                            $isEmpTab = Request::routeIs('employees.*');
                            $isLeaveTab = Request::routeIs('leave-approvals.*');
                            $isProfileTab = Request::routeIs('profile.*');
                            $isDashTab = Request::routeIs('dashboard', 'mobile.menu') || (!$isAttTab && !$isEmpTab && !$isLeaveTab && !$isProfileTab);
                            $hNavs = [
                                ['route' => 'dashboard', 'active' => $isDashTab, 'icon' => 'home', 'label' => 'Beranda', 'badge' => 0],
                                ['route' => 'attendance-logs.index', 'active' => $isAttTab, 'icon' => 'calendar-days', 'label' => 'Presensi', 'badge' => 0],
                                ['route' => 'leave-approvals.index', 'active' => $isLeaveTab, 'icon' => 'file-check-2', 'label' => 'Izin', 'badge' => (int) ($pendingLeavesCount ?? 0)],
                                ['route' => 'employees.index', 'active' => $isEmpTab, 'icon' => 'users', 'label' => 'Pegawai', 'badge' => 0],
                                ['route' => 'profile.edit', 'active' => $isProfileTab, 'icon' => 'user-round', 'label' => 'Profil', 'badge' => 0],
                            ];
                        @endphp
                        @foreach($hNavs as $item)
                            <a href="{{ route($item['route']) }}"
                               data-mobile-nav-link
                               data-nav-title="{{ $item['label'] }}"
                               class="relative flex flex-col items-center justify-center py-1 rounded-2xl transition-all active:scale-95">
                                <span data-nav-pill data-was-active="{{ $item['active'] ? '1' : '0' }}" class="relative w-12 h-7 rounded-full flex items-center justify-center transition-colors {{ $item['active'] ? 'bg-[#009846]/15 dark:bg-emerald-500/20 text-[#009846] dark:text-emerald-400' : 'text-slate-500 dark:text-zinc-400' }}">
                                    <i data-lucide="{{ $item['icon'] }}" class="w-[19px] h-[19px] {{ $item['active'] ? 'stroke-[2.4]' : 'stroke-[1.9]' }}"></i>
                                    @if($item['badge'] > 0)
                                        <span class="absolute -top-0.5 right-1 min-w-[15px] h-[15px] px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center ring-2 ring-white dark:ring-[#0c0e12]">
                                            {{ $item['badge'] > 9 ? '9+' : $item['badge'] }}
                                        </span>
                                    @endif
                                </span>
                                <span data-nav-label class="text-[10px] mt-0.5 leading-none {{ $item['active'] ? 'font-extrabold text-[#009846] dark:text-emerald-400' : 'font-semibold text-slate-500 dark:text-zinc-400' }}">
                                    {{ $item['label'] }}
                                </span>
                            </a>
                        @endforeach
                    @endif
                </div>
            </nav>
        @endif

        <!-- NOTIFICATION BOTTOM SHEET -->
        @if(in_array(auth()->user()->role, ['super_admin', 'hrd'], true))
            <div x-show="showNotifSheet" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
                <div @click="showNotifSheet = false"
                     x-show="showNotifSheet"
                     x-transition.opacity.duration.150ms
                     class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs"></div>

                <div x-show="showNotifSheet"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="translate-y-full"
                     x-transition:enter-end="translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="translate-y-0"
                     x-transition:leave-end="translate-y-full"
                     class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl shadow-2xl border-t border-slate-200 dark:border-zinc-800 max-h-[82vh] flex flex-col overflow-hidden">
                    <div class="pt-3 pb-2 flex justify-center">
                        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700"></div>
                    </div>
                    <div class="px-5 pb-3 border-b border-slate-100 dark:border-zinc-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Notifikasi Pengajuan</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">Permintaan izin terbaru dari seluruh unit</p>
                        </div>
                        <a href="{{ route('leave-approvals.index') }}" class="text-xs font-bold text-[#009846] dark:text-emerald-400">Semua</a>
                    </div>
                    <div class="overflow-y-auto divide-y divide-slate-100 dark:divide-zinc-800/70">
                        @forelse($pendingLeaves ?? [] as $item)
                            <a href="{{ route('leave-approvals.index', ['read_id' => $item->id]) }}"
                               class="flex items-start gap-3 px-5 py-3.5 active:bg-slate-50 dark:active:bg-zinc-800/50">
                                <div class="w-10 h-10 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                    <i data-lucide="file-signature" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $item->employee_name ?? 'Pegawai' }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                        Mengajukan <strong>{{ $item->type }}</strong> ({{ $item->start_date->format('d M Y') }})
                                    </p>
                                </div>
                                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0 mt-1"></i>
                            </a>
                        @empty
                            <div class="py-12 px-5 text-center text-slate-400 dark:text-zinc-500">
                                <i data-lucide="bell-off" class="w-8 h-8 mx-auto mb-2 opacity-60"></i>
                                <p class="text-xs font-medium">Tidak ada notifikasi izin baru.</p>
                            </div>
                        @endforelse
                    </div>
                    <div class="p-4 border-t border-slate-100 dark:border-zinc-800 safe-pb-nav">
                        <button type="button" @click="showNotifSheet = false"
                                class="w-full h-11 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-slate-200 font-bold text-xs">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        @elseif(auth()->user()->isLeadership())
            <div x-show="showNotifSheet" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
                <div @click="showNotifSheet = false"
                     x-show="showNotifSheet"
                     x-transition.opacity.duration.150ms
                     class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs"></div>

                <div x-show="showNotifSheet"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="translate-y-full"
                     x-transition:enter-end="translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="translate-y-0"
                     x-transition:leave-end="translate-y-full"
                     class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl shadow-2xl border-t border-slate-200 dark:border-zinc-800 max-h-[82vh] flex flex-col overflow-hidden">
                    <div class="pt-3 pb-2 flex justify-center">
                        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700"></div>
                    </div>
                    <div class="px-5 pb-3 border-b border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Notifikasi</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">{{ $leadNotifCount ?? 0 }} pemberitahuan terbaru</p>
                        </div>
                        @if(($leadNotifCount ?? 0) > 0)
                            <form method="POST" action="{{ route('pimpinan.notifications.mark-all-read') }}" class="m-0">
                                @csrf
                                <button type="submit" class="text-xs font-bold text-[#009846] dark:text-emerald-400">Tandai Dibaca</button>
                            </form>
                        @endif
                    </div>
                    <div class="overflow-y-auto divide-y divide-slate-100 dark:divide-zinc-800/70">
                        @foreach($leadAnnouncements ?? [] as $ann)
                            <a href="{{ route('announcements.show', $ann) }}" class="flex items-start gap-3 px-5 py-3.5 active:bg-slate-50 dark:active:bg-zinc-800/50">
                                <div class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                                    <i data-lucide="megaphone" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $ann->title }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                        Pengumuman {{ ucfirst((string) ($ann->category ?? 'Umum')) }} &bull; {{ ($ann->publish_date ?? $ann->created_at)?->translatedFormat('d M Y') }}
                                    </p>
                                </div>
                                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0 mt-1"></i>
                            </a>
                        @endforeach
                        @foreach($myNotifications ?? [] as $item)
                            @php
                                $itemStatusId = match ((string) ($item->status ?? 'Pending')) {
                                    'Approved' => 'Disetujui',
                                    'Rejected' => 'Ditolak',
                                    default => 'Menunggu',
                                };
                            @endphp
                            <a href="{{ route('pimpinan.leaves') }}" class="flex items-start gap-3 px-5 py-3.5 active:bg-slate-50 dark:active:bg-zinc-800/50">
                                <div class="w-10 h-10 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                                    <i data-lucide="calendar-check" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate">Status Izin {{ $item->type_name ?? $item->type }}: {{ $itemStatusId }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">{{ \Carbon\Carbon::parse($item->start_date)->translatedFormat('d M Y') }}</p>
                                </div>
                                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0 mt-1"></i>
                            </a>
                        @endforeach
                        @if(($leadNotifCount ?? 0) === 0)
                            <div class="py-12 px-5 text-center text-slate-400 dark:text-zinc-500">
                                <i data-lucide="bell-off" class="w-8 h-8 mx-auto mb-2 opacity-60"></i>
                                <p class="text-xs font-medium">Tidak ada notifikasi baru.</p>
                            </div>
                        @endif
                    </div>
                    <div class="p-4 border-t border-slate-100 dark:border-zinc-800 safe-pb-nav">
                        <button type="button" @click="showNotifSheet = false"
                                class="w-full h-11 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-slate-200 font-bold text-xs">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- ANDROID SNACKBAR / TOAST -->
        <div id="mobile-toast" class="fixed top-16 inset-x-4 max-w-md mx-auto z-[9999] hidden bg-slate-900 dark:bg-zinc-800 text-white px-4 py-3 rounded-2xl shadow-2xl border border-white/10 flex items-center gap-3 transition-all duration-200 -translate-y-4 opacity-0">
            <div id="mobile-toast-icon" class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0"></div>
            <div class="min-w-0 flex-1">
                <p id="mobile-toast-title" class="text-xs font-extrabold leading-tight"></p>
                <p id="mobile-toast-message" class="text-[11px] text-slate-300 mt-0.5 leading-snug"></p>
            </div>
        </div>

        <!-- GLOBAL LOADING OVERLAY -->
        <div id="global-loading-overlay" class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-950/20 backdrop-blur-xs hidden">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl shadow-2xl px-5 py-3.5 flex items-center gap-3">
                <span class="w-5 h-5 border-2 border-[#009846] border-t-transparent rounded-full animate-spin"></span>
                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Memproses...</span>
            </div>
        </div>

        <script src="https://unpkg.com/lucide@latest"></script>
        <script>
            if (typeof lucide !== 'undefined') lucide.createIcons();

            document.getElementById('mobile-theme-toggle')?.addEventListener('click', () => {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
                window.syncMobileThemeMeta?.();
            });

            let _mobileToastTimer = null;
            window.showMobileToast = function(title, message, type = 'success') {
                const toast = document.getElementById('mobile-toast');
                const icon = document.getElementById('mobile-toast-icon');
                const titleEl = document.getElementById('mobile-toast-title');
                const msgEl = document.getElementById('mobile-toast-message');
                if (!toast || !icon) return;

                titleEl.textContent = title || (type === 'error' ? 'Gagal' : 'Berhasil');
                msgEl.textContent = message || '';
                icon.className = 'w-8 h-8 rounded-xl flex items-center justify-center shrink-0 ' + (
                    type === 'error' ? 'bg-rose-500/20 text-rose-400' : 'bg-[#009846]/25 text-emerald-400'
                );
                icon.innerHTML = type === 'error'
                    ? '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>'
                    : '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 6 9 17l-5-5"/></svg>';

                clearTimeout(_mobileToastTimer);
                toast.classList.remove('hidden');
                toast.style.display = 'flex';
                toast.style.zIndex = '99999';
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-12px)';
                requestAnimationFrame(() => {
                    toast.classList.remove('-translate-y-4', 'opacity-0');
                    toast.classList.add('translate-y-0', 'opacity-100');
                    toast.style.opacity = '1';
                    toast.style.transform = 'translateY(0)';
                });
                _mobileToastTimer = setTimeout(() => {
                    toast.classList.remove('translate-y-0', 'opacity-100');
                    toast.classList.add('-translate-y-4', 'opacity-0');
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(-12px)';
                    setTimeout(() => { toast.classList.add('hidden'); toast.style.display = 'none'; }, 200);
                }, 4000);
            };
            window.showToast = (msg, type = 'info') => window.showMobileToast(type === 'error' ? 'Perhatian' : 'Info', msg, type);

            (function() {
                window.addEventListener('load', () => {
                    if (typeof NProgress !== 'undefined') {
                        NProgress.configure({ showSpinner: false, minimum: 0.35, speed: 200 });
                    }
                });

                function activateBottomNavOptimistic(navLink) {
                    if (!navLink) return;
                    const navLinks = document.querySelectorAll('[data-mobile-nav-link]');
                    navLinks.forEach((el) => {
                        const pill = el.querySelector('[data-nav-pill]');
                        const label = el.querySelector('[data-nav-label]');
                        const isTarget = el === navLink;
                        if (pill) {
                            pill.classList.remove('bg-[#009846]/15', 'dark:bg-emerald-500/20', 'text-[#009846]', 'dark:text-emerald-400', 'text-slate-500', 'dark:text-zinc-400');
                            if (isTarget) {
                                pill.classList.add('bg-[#009846]/15', 'dark:bg-emerald-500/20', 'text-[#009846]', 'dark:text-emerald-400');
                            } else {
                                pill.classList.add('text-slate-500', 'dark:text-zinc-400');
                            }
                        }
                        if (label) {
                            label.classList.remove('font-extrabold', 'text-[#009846]', 'dark:text-emerald-400', 'font-semibold', 'text-slate-500', 'dark:text-zinc-400');
                            if (isTarget) {
                                label.classList.add('font-extrabold', 'text-[#009846]', 'dark:text-emerald-400');
                            } else {
                                label.classList.add('font-semibold', 'text-slate-500', 'dark:text-zinc-400');
                            }
                        }
                    });
                }

                window.showMobilePageSkeleton = function(targetTitle = null) {
                    const content = document.getElementById('mobile-page-content');
                    const skeleton = document.getElementById('mobile-page-skeleton');
                    const titleEl = document.getElementById('mobile-header-title');
                    const subtitleEl = document.getElementById('mobile-header-subtitle');

                    if (titleEl && targetTitle && targetTitle.trim().length > 0 && targetTitle.trim().length <= 36) {
                        titleEl.textContent = targetTitle.trim();
                    }
                    if (subtitleEl) {
                        subtitleEl.textContent = 'Memuat halaman...';
                    }
                    if (content && skeleton) {
                        content.classList.add('hidden');
                        skeleton.classList.remove('hidden');
                        window.scrollTo(0, 0);
                    }
                    if (typeof NProgress !== 'undefined') {
                        NProgress.start();
                    }
                };

                window.resetMobilePageSkeleton = function() {
                    const content = document.getElementById('mobile-page-content');
                    const skeleton = document.getElementById('mobile-page-skeleton');
                    const titleEl = document.getElementById('mobile-header-title');
                    const subtitleEl = document.getElementById('mobile-header-subtitle');

                    if (titleEl && titleEl.dataset.origTitle) titleEl.textContent = titleEl.dataset.origTitle;
                    if (subtitleEl && subtitleEl.dataset.origSubtitle) subtitleEl.textContent = subtitleEl.dataset.origSubtitle;
                    if (content) content.classList.remove('hidden');
                    if (skeleton) skeleton.classList.add('hidden');
                    document.getElementById('global-loading-overlay')?.classList.add('hidden');
                    if (typeof NProgress !== 'undefined') NProgress.done();

                    document.querySelectorAll('[data-mobile-nav-link]').forEach((el) => {
                        const pill = el.querySelector('[data-nav-pill]');
                        const label = el.querySelector('[data-nav-label]');
                        const wasActive = pill?.dataset.wasActive === '1';
                        if (pill) {
                            pill.classList.remove('bg-[#009846]/15', 'dark:bg-emerald-500/20', 'text-[#009846]', 'dark:text-emerald-400', 'text-slate-500', 'dark:text-zinc-400');
                            pill.classList.add(...(wasActive ? ['bg-[#009846]/15', 'dark:bg-emerald-500/20', 'text-[#009846]', 'dark:text-emerald-400'] : ['text-slate-500', 'dark:text-zinc-400']));
                        }
                        if (label) {
                            label.classList.remove('font-extrabold', 'text-[#009846]', 'dark:text-emerald-400', 'font-semibold', 'text-slate-500', 'dark:text-zinc-400');
                            label.classList.add(...(wasActive ? ['font-extrabold', 'text-[#009846]', 'dark:text-emerald-400'] : ['font-semibold', 'text-slate-500', 'dark:text-zinc-400']));
                        }
                    });
                };

                document.addEventListener('click', (e) => {
                    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                    const link = e.target.closest('a[href]');
                    if (!link) return;
                    if (link.hasAttribute('data-no-loader') || link.hasAttribute('download') || link.target === '_blank') return;

                    const rawHref = (link.getAttribute('href') || '').trim();
                    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) return;

                    let targetUrl;
                    try {
                        targetUrl = new URL(link.href, window.location.origin);
                    } catch (_) {
                        return;
                    }
                    if (targetUrl.origin !== window.location.origin) return;

                    const pathLower = targetUrl.pathname.toLowerCase();
                    if (pathLower.includes('/export') || pathLower.includes('/download') || pathLower.endsWith('.pdf') || pathLower.endsWith('.xlsx')) {
                        return;
                    }

                    const ajaxScope = link.closest('[data-ajax-scope]');
                    const isAjaxLink = ajaxScope && !link.hasAttribute('data-ajax-ignore') && (
                        link.hasAttribute('data-ajax-link') ||
                        link.closest('[data-ajax-links], nav[role="navigation"], .pagination')
                    );
                    if (isAjaxLink) {
                        e.preventDefault();
                        window.saansAjaxNavigate(targetUrl.toString(), ajaxScope);
                        return;
                    }

                    const navMatch = link.closest('[data-mobile-nav-link]');
                    if (navMatch) activateBottomNavOptimistic(navMatch);

                    const rawLabel = link.getAttribute('data-nav-title')
                        || link.querySelector('[data-nav-label]')?.textContent
                        || link.textContent;
                    const cleanLabel = (rawLabel || '').replace(/\s+/g, ' ').trim();

                    showMobilePageSkeleton(cleanLabel && cleanLabel !== 'Semua' ? cleanLabel : null);
                });

                document.addEventListener('submit', (e) => {
                    const form = e.target.closest('form');
                    if (e.defaultPrevented || !form || form.target === '_blank') return;
                    const method = (form.getAttribute('method') || 'GET').toUpperCase();
                    const ajaxScope = form.closest('[data-ajax-scope]');
                    if (method === 'GET' && ajaxScope && !form.hasAttribute('data-ajax-ignore')) {
                        e.preventDefault();
                        const targetUrl = new URL(form.getAttribute('action') || window.location.href, window.location.origin);
                        const fd = e.submitter ? new FormData(form, e.submitter) : new FormData(form);
                        targetUrl.search = new URLSearchParams(fd).toString();
                        window.saansAjaxNavigate(targetUrl.toString(), ajaxScope);
                        return;
                    }
                    if (form.hasAttribute('data-no-loader')) return;

                    if (method === 'GET') {
                        showMobilePageSkeleton();
                    } else {
                        document.getElementById('global-loading-overlay')?.classList.remove('hidden');
                        if (typeof NProgress !== 'undefined') NProgress.start();
                    }
                });

                document.addEventListener('change', (e) => {
                    const el = e.target;
                    if (!el || (el.tagName !== 'SELECT' && el.tagName !== 'INPUT')) return;
                    const scope = el.closest('[data-ajax-scope]');
                    if (scope && el.dataset.ajaxAutoSubmit === '1') {
                        const form = el.closest('form');
                        if (form && !form.hasAttribute('data-ajax-ignore')) {
                            form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                        }
                        return;
                    }
                    const inlineHandler = el.getAttribute('onchange') || '';
                    if (!inlineHandler.includes('submit')) return;
                    const form = el.closest('form');
                    if (!form || form.hasAttribute('data-no-loader')) return;
                    const method = (form.getAttribute('method') || 'GET').toUpperCase();
                    if (scope && method === 'GET' && !form.hasAttribute('data-ajax-ignore')) return;
                    if (method === 'GET') {
                        showMobilePageSkeleton(el.getAttribute('data-loading-title') || null);
                    } else {
                        document.getElementById('global-loading-overlay')?.classList.remove('hidden');
                        if (typeof NProgress !== 'undefined') NProgress.start();
                    }
                }, true);

                window.addEventListener('pageshow', () => {
                    resetMobilePageSkeleton();
                });

                function prepareAjaxScopeNodes(root = document) {
                    root.querySelectorAll?.('[data-ajax-scope] [onchange*="submit"]').forEach((el) => {
                        if (el.dataset.ajaxAutoSubmit === '1') return;
                        const form = el.closest('form');
                        if (!form || (form.getAttribute('method') || 'GET').toUpperCase() !== 'GET' || form.hasAttribute('data-ajax-ignore')) return;
                        el.dataset.ajaxAutoSubmit = '1';
                        el.removeAttribute('onchange');
                        el.onchange = null;
                    });
                }

                function createAutoSkeletonNode() {
                    const sk = document.createElement('div');
                    sk.className = 'saans-ajax-auto-skeleton space-y-2.5';
                    for (let i = 0; i < 4; i++) {
                        sk.innerHTML += '<div class="bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 animate-pulse"><div class="flex items-start justify-between gap-2"><div class="space-y-2 flex-1"><div class="h-3.5 w-3/5 rounded bg-slate-200 dark:bg-zinc-800"></div><div class="h-3 w-2/5 rounded bg-slate-100 dark:bg-zinc-800/70"></div></div><div class="h-5 w-14 rounded-full bg-slate-100 dark:bg-zinc-800"></div></div><div class="h-8 w-full rounded-2xl bg-slate-100 dark:bg-zinc-800/60"></div></div>';
                    }
                    return sk;
                }

                window.saansAjaxNavigate = async function(targetUrl, scopeEl) {
                    const scope = scopeEl || document.querySelector('[data-ajax-scope]');
                    if (!scope) { window.location.href = targetUrl; return; }
                    if (scope.__ajaxCtrl) scope.__ajaxCtrl.abort();
                    scope.__ajaxCtrl = new AbortController();
                    const reqId = (scope.__ajaxReqId = (scope.__ajaxReqId || 0) + 1);

                    const resultsEl = scope.querySelector('[data-ajax-results]');
                    let skelEl = scope.querySelector('[data-ajax-skeleton]');
                    let tempSkel = null;
                    if (resultsEl) {
                        resultsEl.classList.add('hidden');
                        if (skelEl) {
                            skelEl.classList.remove('hidden');
                        } else {
                            tempSkel = createAutoSkeletonNode();
                            resultsEl.parentNode.insertBefore(tempSkel, resultsEl);
                        }
                    }

                    window.history.replaceState({}, '', targetUrl);
                    try {
                        const res = await fetch(targetUrl, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: scope.__ajaxCtrl.signal
                        });
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        const html = await res.text();
                        if (reqId !== scope.__ajaxReqId) return;
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const nextResults = doc.querySelector('[data-ajax-results]');
                        if (!nextResults || !resultsEl) { window.location.href = targetUrl; return; }

                        resultsEl.innerHTML = nextResults.innerHTML;
                        scope.querySelectorAll('[data-ajax-sync]').forEach((curSync) => {
                            const key = curSync.getAttribute('data-ajax-sync');
                            if (!key) return;
                            const nextSync = doc.querySelector(`[data-ajax-sync="${key}"]`);
                            if (nextSync) curSync.innerHTML = nextSync.innerHTML;
                        });
                        if (doc.title) document.title = doc.title;
                        const nextTitle = doc.getElementById('mobile-header-title');
                        const curTitle = document.getElementById('mobile-header-title');
                        if (nextTitle && curTitle) {
                            curTitle.textContent = nextTitle.textContent;
                            curTitle.dataset.origTitle = nextTitle.textContent;
                        }
                        const nextSub = doc.getElementById('mobile-header-subtitle');
                        const curSub = document.getElementById('mobile-header-subtitle');
                        if (nextSub && curSub) {
                            curSub.textContent = nextSub.textContent;
                            curSub.dataset.origSubtitle = nextSub.textContent;
                        }
                        prepareAjaxScopeNodes(scope);
                        if (typeof lucide !== 'undefined') lucide.createIcons();
                        window.scanSearchableSelects?.(scope);
                    } catch (err) {
                        if (err && err.name === 'AbortError') return;
                        window.location.href = targetUrl;
                        return;
                    } finally {
                        if (reqId === scope.__ajaxReqId) {
                            if (tempSkel) tempSkel.remove();
                            if (skelEl) skelEl.classList.add('hidden');
                            if (resultsEl) resultsEl.classList.remove('hidden');
                        }
                    }
                };

                if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => prepareAjaxScopeNodes(document));
                else prepareAjaxScopeNodes(document);
                new MutationObserver(() => prepareAjaxScopeNodes(document)).observe(document.body, { childList: true, subtree: true });
            })();

            // Override native confirm into Android-style bottom sheet confirmation
            window.confirm = function(message) {
                const triggerEl = document.activeElement;
                document.getElementById('mobile-confirm-sheet')?.remove();

                const wrap = document.createElement('div');
                wrap.id = 'mobile-confirm-sheet';
                wrap.className = 'fixed inset-0 z-[99999] flex items-end justify-center';
                wrap.innerHTML = `
                    <div class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs" data-cancel></div>
                    <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                        <div class="space-y-1">
                            <h4 class="text-base font-extrabold text-slate-900 dark:text-white">Konfirmasi Tindakan</h4>
                            <p class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed"></p>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 pt-1">
                            <button type="button" data-cancel class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs text-slate-700 dark:text-slate-200">Batal</button>
                            <button type="button" data-ok class="h-11 rounded-2xl bg-rose-600 text-white font-bold text-xs shadow-sm">Ya, Lanjutkan</button>
                        </div>
                    </div>
                `;
                wrap.querySelector('p').textContent = message;
                document.body.appendChild(wrap);

                const close = () => wrap.remove();
                wrap.querySelectorAll('[data-cancel]').forEach(b => b.addEventListener('click', close));
                wrap.querySelector('[data-ok]').addEventListener('click', () => {
                    close();
                    if (!triggerEl) return;
                    const form = triggerEl.closest('form');
                    if (form) {
                        const orig = form.getAttribute('onsubmit');
                        form.removeAttribute('onsubmit');
                        document.getElementById('global-loading-overlay')?.classList.remove('hidden');
                        form.submit();
                        if (orig) form.setAttribute('onsubmit', orig);
                    } else if (triggerEl.tagName === 'A') {
                        window.location.href = triggerEl.href;
                    }
                });
                return false;
            };

            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
                });
            }
        </script>

        @if(session('success'))
            <script>document.addEventListener('DOMContentLoaded', () => showMobileToast('Berhasil!', @json(session('success')), 'success'));</script>
        @endif
        @if(session('error'))
            <script>document.addEventListener('DOMContentLoaded', () => showMobileToast('Perhatian', @json(session('error')), 'error'));</script>
        @endif
        @include('partials.searchable-select')
        @include('partials.photo-popup')
        @include('partials.mobile-pwa-install', ['pwaFallbackName' => 'SANS HRD'])
    </body>
</html>
