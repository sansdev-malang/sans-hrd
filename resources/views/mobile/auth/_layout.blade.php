@php
    $ssrTheme = in_array($_COOKIE['saans_theme'] ?? '', ['dark', 'light'], true) ? $_COOKIE['saans_theme'] : null;
    $authAppName = setting('app_name', 'SANS HRD');
    $authUnitName = setting('unit_name', 'Yayasan Pendidikan Anak Saleh');
    $pwaVer = substr(md5((string) $authAppName . '|' . (string) (setting('app_favicon') ?: setting('app_logo')) . '|darkbar3'), 0, 10) . ($ssrTheme ? '-' . $ssrTheme : '');
    $embossRawPath = setting('app_favicon') ?: setting('app_logo');
    $embossIconUrl = file_exists(app_path('Http/Controllers/PwaController.php'))
        ? url('/pwa-icon/512?v=' . $pwaVer)
        : ($embossRawPath ? '/storage/' . ltrim((string) $embossRawPath, '/') . '?v=' . $pwaVer : null);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full{{ $ssrTheme === 'dark' ? ' dark' : '' }}"{!! $ssrTheme === 'dark' ? ' style="color-scheme: dark; background-color: #090d0b;"' : ($ssrTheme === 'light' ? ' style="color-scheme: light; background-color: #e7ebe8;"' : '') !!}>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @if($ssrTheme === 'dark')
        <meta name="theme-color" content="#064e3b">
    @elseif($ssrTheme === 'light')
        <meta name="theme-color" content="#009846">
    @else
        <meta name="theme-color" media="(prefers-color-scheme: light)" content="#009846">
        <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#064e3b">
    @endif
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $authAppName }}">
    <link id="saans-pwa-manifest" rel="manifest" href="{{ url('/pwa-manifest?v=' . $pwaVer . ($ssrTheme ? '&theme=' . $ssrTheme : '')) }}">
    <link rel="apple-touch-icon" href="{{ url('/pwa-icon/180?v=' . $pwaVer) }}">
    <script>
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('color-theme'); } catch (e) {}
            var isDark = saved === 'dark' || (saved !== 'light' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', isDark);
            window.syncAuthThemeMeta = function () {
                var dark = document.documentElement.classList.contains('dark');
                var themeName = dark ? 'dark' : 'light';
                document.documentElement.style.colorScheme = themeName;
                document.documentElement.style.backgroundColor = dark ? '#090d0b' : '#e7ebe8';
                try { document.cookie = 'saans_theme=' + themeName + '; path=/; max-age=31536000; SameSite=Lax'; } catch (e) {}
                document.querySelectorAll('meta[name="theme-color"]').forEach(function (el) { el.remove(); });
                var meta = document.createElement('meta');
                meta.name = 'theme-color';
                meta.content = dark ? '#064e3b' : '#009846';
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
            window.syncAuthThemeMeta();
            window.addEventListener('pageshow', function () { window.syncAuthThemeMeta && window.syncAuthThemeMeta(); });
        })();
    </script>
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
        <script>tailwind.config = { darkMode: 'class' };</script>
    @endif
    <style>
        html { background-color: #e7ebe8; }
        html.dark { color-scheme: dark; background-color: #090d0b; }
        * { -webkit-tap-highlight-color: transparent; }
        html, body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            overscroll-behavior-y: none;
            height: 100%;
            margin: 0;
            overflow: hidden;
        }
        .saans-auth-shell {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background-color: #e7ebe8;
        }
        .dark .saans-auth-shell {
            background-color: #090d0b;
        }
        .saans-auth-hero {
            position: relative;
            z-index: 2;
            flex-shrink: 0;
            padding-top: max(0.85rem, env(safe-area-inset-top));
            padding-bottom: 1.85rem;
        }
        .dark .saans-auth-hero {
            background: linear-gradient(135deg, #064e3b 0%, #065f46 55%, #115e59 100%) !important;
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
            padding-bottom: max(1rem, calc(env(safe-area-inset-bottom, 0px) + 0.75rem));
        }
        @media all and (display-mode: standalone) {
            .saans-auth-body {
                padding-bottom: max(1.35rem, calc(env(safe-area-inset-bottom, 0px) + 0.9rem));
            }
        }
        .saans-footer-emboss {
            display: inline-block;
            font-family: 'Nasalization Rg', 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: 0.95rem;
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: rgba(15, 23, 42, 0.22);
            text-shadow:
                0 1px 0 rgba(255, 255, 255, 0.95),
                0 -1px 1px rgba(15, 23, 42, 0.12);
        }
        .dark .saans-footer-emboss {
            color: rgba(226, 232, 240, 0.36);
            text-shadow:
                0 1px 0 rgba(255, 255, 255, 0.16),
                0 -1px 2px rgba(0, 0, 0, 0.95);
        }
        .saans-bg-watermark {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            height: 44vh;
            height: 44dvh;
            z-index: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            pointer-events: none;
            user-select: none;
        }
        .saans-logo-emboss {
            width: 100%;
            max-width: 480px;
            height: 100%;
            object-fit: cover;
            object-position: center;
            filter: grayscale(100%) contrast(1.18) drop-shadow(0 1px 0 rgba(255, 255, 255, 0.95));
            opacity: 0.11;
            mix-blend-mode: multiply;
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, #000 20%, #000 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, #000 20%, #000 100%);
        }
        .dark .saans-logo-emboss {
            filter: grayscale(100%) contrast(1.2) brightness(1.65) drop-shadow(0 1px 0 rgba(0, 0, 0, 0.95));
            opacity: 0.20;
            mix-blend-mode: screen;
        }
        .saans-auth-card {
            background: linear-gradient(180deg, #ffffff 0%, #ffffff 55%, #f1f9f4 100%);
        }
        .dark .saans-auth-card {
            background: linear-gradient(180deg, #161b18 0%, #161b18 68%, #101714 100%);
            border-color: rgba(255, 255, 255, 0.14);
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.55), inset 0 1px 0 rgba(255, 255, 255, 0.07);
        }
        .saans-title-gradient {
            background: linear-gradient(120deg, #0f172a 0%, #009846 80%, #0d9488 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: #0f172a;
        }
        .dark .saans-title-gradient {
            background: linear-gradient(120deg, #f8fafc 0%, #6ee7b7 80%, #5eead4 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: #f8fafc;
        }
        .saans-title-underline {
            height: 2.5px;
            margin-top: 3px;
            border-radius: 9999px;
            background: linear-gradient(90deg, #009846 0%, #0d9488 55%, rgba(13, 148, 136, 0) 100%);
        }
        .dark .saans-title-underline {
            background: linear-gradient(90deg, #10b981 0%, #2dd4bf 55%, rgba(45, 212, 191, 0) 100%);
        }
        .saans-float-group {
            position: relative;
        }
        .saans-float-icon {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            color: #94a3b8;
            pointer-events: none;
            transition: color 0.18s ease;
            z-index: 2;
        }
        .dark .saans-float-icon {
            color: #7c8b84;
        }
        .saans-float-input {
            width: 100%;
            height: 3rem;
            padding-left: 2.6rem;
            padding-right: 1rem;
            border-radius: 0.95rem;
            background-color: #ffffff;
            border: 1.5px solid #cbd5e1;
            color: #0f172a;
            outline: none;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .dark .saans-float-input {
            background-color: #161b18;
            border-color: #2f3b35;
            color: #f8fafc;
        }
        .saans-float-input:-webkit-autofill,
        .saans-float-input:-webkit-autofill:hover,
        .saans-float-input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            -webkit-text-fill-color: #0f172a !important;
            caret-color: #0f172a;
            transition: background-color 5000s ease-in-out 0s;
        }
        .saans-float-input:focus:not([readonly]):-webkit-autofill {
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset, 0 0 0 1px #009846 !important;
        }
        .dark .saans-float-input:-webkit-autofill,
        .dark .saans-float-input:-webkit-autofill:hover,
        .dark .saans-float-input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #161b18 inset !important;
            -webkit-text-fill-color: #f8fafc !important;
            caret-color: #34d399;
        }
        .dark .saans-float-input:focus:not([readonly]):-webkit-autofill {
            -webkit-box-shadow: 0 0 0 1000px #161b18 inset, 0 0 0 1px #10b981 !important;
        }
        .saans-float-input[readonly] {
            background-color: #f8fafc;
            color: #64748b;
            cursor: not-allowed;
        }
        .dark .saans-float-input[readonly] {
            background-color: #121614;
            border-color: #252e29;
            color: #94a3b8;
        }
        .saans-float-input.has-error {
            border-color: #f43f5e;
        }
        .saans-float-input:focus:not([readonly]) {
            border-color: #009846;
            box-shadow: 0 0 0 1px #009846;
        }
        .dark .saans-float-input:focus:not([readonly]) {
            border-color: #10b981;
            box-shadow: 0 0 0 1px #10b981;
        }
        .saans-float-label {
            position: absolute;
            left: 2.5rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.875rem;
            font-weight: 500;
            color: #94a3b8;
            pointer-events: none;
            background-color: transparent;
            padding: 0 0.2rem;
            line-height: 1;
            transition: top 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        left 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        transform 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        font-size 0.18s cubic-bezier(0.4, 0, 0.2, 1),
                        color 0.18s ease;
            z-index: 3;
        }
        .dark .saans-float-label {
            color: #7c8b84;
        }
        .saans-float-input:focus ~ .saans-float-label,
        .saans-float-input:not(:placeholder-shown) ~ .saans-float-label,
        .saans-float-input:-webkit-autofill ~ .saans-float-label {
            top: 0;
            left: 0.85rem;
            transform: translateY(-50%);
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0 0.35rem;
            background-color: #ffffff;
            color: #64748b;
        }
        .saans-float-input[readonly]:not(:placeholder-shown) ~ .saans-float-label,
        .saans-float-input[readonly]:-webkit-autofill ~ .saans-float-label {
            background: linear-gradient(180deg, #ffffff 52%, #f8fafc 52%);
        }
        .dark .saans-float-input:focus ~ .saans-float-label,
        .dark .saans-float-input:not(:placeholder-shown) ~ .saans-float-label,
        .dark .saans-float-input:-webkit-autofill ~ .saans-float-label {
            background-color: #161b18;
            color: #9caea6;
        }
        .dark .saans-float-input[readonly]:not(:placeholder-shown) ~ .saans-float-label,
        .dark .saans-float-input[readonly]:-webkit-autofill ~ .saans-float-label {
            background: linear-gradient(180deg, #161b18 52%, #121614 52%);
        }
        .saans-float-input:focus:not([readonly]) ~ .saans-float-label {
            color: #009846;
        }
        .dark .saans-float-input:focus:not([readonly]) ~ .saans-float-label {
            color: #34d399;
        }
        .saans-float-group:focus-within .saans-float-icon {
            color: #009846;
        }
        .dark .saans-float-group:focus-within .saans-float-icon {
            color: #34d399;
        }
        .saans-auth-card input[type="checkbox"] {
            accent-color: #009846;
        }
        .dark .saans-auth-card input[type="checkbox"] {
            accent-color: #10b981;
            background-color: #1c2420;
            border-color: #38463f;
        }
        .dark .saans-auth-card input[type="checkbox"]:checked {
            background-color: #059669;
            border-color: #059669;
        }
        .dark .saans-auth-card button[type="submit"] {
            background: linear-gradient(135deg, #059669 0%, #047857 55%, #0f766e 100%) !important;
            box-shadow: 0 8px 22px rgba(5, 150, 105, 0.24);
        }
        input { font-size: 16px !important; }
    </style>
</head>
<body class="saans-auth-shell dark:bg-[#09090b] text-slate-900 dark:text-slate-50 overflow-x-hidden">
    <!-- EMERALD HERO HEADER -->
    <div class="saans-auth-hero bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 px-5 text-white overflow-hidden">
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

    @if(!empty($embossIconUrl))
        <div aria-hidden="true" class="saans-bg-watermark">
            <img src="{{ $embossIconUrl }}"
                 alt=""
                 onerror="this.style.display='none';"
                 class="saans-logo-emboss">
        </div>
    @endif

    <!-- CONTENT CARD + BOTTOM EMBOSS -->
    <div class="saans-auth-body relative z-10 px-4">
        <div class="relative z-10 w-full max-w-md mx-auto space-y-3">
            <div class="saans-auth-card w-full bg-white dark:bg-zinc-900 rounded-3xl shadow-xl border border-slate-200/70 dark:border-zinc-800 p-4 sm:p-5 space-y-2.5">
                @yield('content')
            </div>
            @yield('after_card')
        </div>

        <!-- Emboss Nama Aplikasi -->
        <div aria-hidden="true" class="relative z-10 pt-2 pb-0.5 shrink-0 flex flex-col items-center justify-center text-center select-none pointer-events-none">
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
