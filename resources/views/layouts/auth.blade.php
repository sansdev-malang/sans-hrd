<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistem Informasi Manajemen Kepegawaian & SDM Terpadu SANS HRD">
    <title>{{ setting('app_name', 'SANS HRD') }}</title>
    @if(setting('app_favicon'))
        <link rel="icon" type="image/x-icon" href="{{ asset('storage/' . setting('app_favicon')) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='g' x1='0%' y1='0%' x2='100%' y2='100%'><stop offset='0%' stop-color='%236366f1'/><stop offset='100%' stop-color='%23a855f7'/></linearGradient></defs><rect width='100' height='100' rx='25' fill='url(%23g)'/><text x='50' y='75' font-family='Arial, sans-serif' font-size='65' font-weight='bold' fill='white' text-anchor='middle'>{{ substr(setting('app_name', 'SANS HRD'), 0, 1) }}</text></svg>">
    @endif

    <!-- PWA Settings -->
    @php
        $pwaVer = substr(md5((string) setting('app_name', 'SANS HRD') . '|' . (string) (setting('app_favicon') ?: setting('app_logo'))), 0, 10);
    @endphp
    <link rel="manifest" href="{{ url('/pwa-manifest?v=' . $pwaVer) }}">
    <meta name="theme-color" content="#4f46e5">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ setting('app_name', 'SANS HRD') }}">
    <link rel="apple-touch-icon" href="{{ url('/pwa-icon/180?v=' . $pwaVer) }}">

    <!-- DNS Prefetch & Google Fonts: Inter, Plus Jakarta Sans -->
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <link href="https://fonts.cdnfonts.com/css/nasalization" rel="stylesheet">

    <!-- NProgress CDN for Sleek Top Progress Bar -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.js"></script>
    <style>
        #nprogress .bar {
            background: #4f46e5 !important; /* indigo-600 */
            height: 4px !important; /* Default height */
            z-index: 999999 !important; /* Ensure it is above all elements */
        }
        @media (max-width: 767px) {
            #nprogress .bar {
                height: 5px !important; /* Slightly thicker on mobile screens for better visibility */
            }
        }
        #nprogress .peg {
            box-shadow: 0 0 10px #4f46e5, 0 0 5px #4f46e5 !important;
        }
    </style>
    <script>
        (function() {
            // Configure NProgress when window loads
            window.addEventListener('load', () => {
                if (typeof NProgress !== 'undefined') {
                    NProgress.configure({ 
                        showSpinner: false, 
                        ease: 'ease-out', 
                        speed: 200,
                        minimum: 0.35,      // Instantly start at 35% for high visibility
                        trickleSpeed: 200   // Auto-advance slowly every 200ms to stay active
                    });
                } else {
                    console.error("NProgress failed to load from CDN.");
                }
            });

            // Start progress on standard link navigation clicks instantly
            document.addEventListener("click", (e) => {
                const link = e.target.closest("a");
                if (!link) return;
                const href = link.getAttribute("href");
                const target = link.getAttribute("target");
                if (!href || href.startsWith("#") || href.startsWith("javascript:") || target === "_blank") return;
                
                // Ignore export/download links
                const isDownload = href.includes("export") || href.includes("download") || link.hasAttribute("download");
                if (isDownload) return;

                if (typeof NProgress !== "undefined") {
                    NProgress.start();
                }
            });

            // Start progress on form submissions
            document.addEventListener("submit", (e) => {
                const form = e.target.closest("form");
                if (!form || form.getAttribute("target") === "_blank") return;
                
                if (typeof NProgress !== "undefined") {
                    NProgress.start();
                }
            });

            // End progress if page is restored from cache (back/forward navigation)
            window.addEventListener("pageshow", (event) => {
                if (event.persisted && typeof NProgress !== "undefined") {
                    NProgress.done();
                }
            });
        })();
    </script>

    <!-- Load Tailwind styling compiled by Vite / CDN Fallback -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <script>
        // Support tailwind CDN dark mode class configuration
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                darkMode: 'class'
            }
        }
        // Apply saved theme or default to dark
        if (localStorage.getItem('color-theme') === 'light' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: light)').matches)) {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    </script>

    <style>
        body {
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
        }

        /* Animated gradient logo background */
        .logo-bg {
            background-color: #9fe870
        }
    </style>
</head>

<body
    class="min-h-screen bg-white dark:bg-[#09090b] text-[#0f172a] dark:text-slate-50 transition-colors duration-200 antialiased flex flex-col justify-between">

    <div class="grid min-h-screen lg:grid-cols-2">
        <!-- FORM COLUMN -->
        <div class="relative flex flex-col justify-between p-8 lg:p-12 overflow-hidden">
            <!-- Aesthetic "SANS DEV" watermark background -->
            <div aria-hidden="true" style="
                position: absolute;
                bottom: 60px;
                left: 90px;
                font-family: 'Nasalization Rg', sans-serif;
                font-size: clamp(64px, 22vw, 160px);
                font-weight: 600;
                line-height: 1;
                white-space: nowrap;
                pointer-events: none;
                user-select: none;
                transform: rotate(-8deg);
                transform-origin: bottom right;
                background: linear-gradient(135deg, #9fe870 0%, #c5edab 40%, transparent 90%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                opacity: 0.3;
                z-index: 0;
            ">SANS DEV</div>
            <!-- Header section (Logo and Theme Toggle) -->
            <div class="flex items-center justify-between">
                <a href="/" class="flex items-center gap-2.5">
                    @if (setting('app_logo'))
                        <img src="{{ asset('storage/' . setting('app_logo')) }}" alt="Logo" class="h-9 w-auto object-contain shrink-0" style="height: 36px; width: auto; object-fit: contain;">
                    @else
                        <div class="w-8 h-8 rounded-lg logo-bg flex items-center justify-center shrink-0 shadow-sm">
                            <span class="text-white text-lg font-bold" style="font-family: 'Nasalization Rg', sans-serif; font-weight: 400;">{{ substr(setting('app_name', 'SANS HRD'), 0, 1) }}</span>
                        </div>
                    @endif
                    <span class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50" style="font-family: 'Nasalization Rg', sans-serif; font-weight: 400;">{{ setting('app_name', 'SANS HRD') }}</span>
                </a>

                <div class="flex items-center gap-3 sm:gap-4">
                    <!-- Light / Dark Switch Button -->
                    <button id="theme-toggle"
                        class="p-1.5 text-slate-500 hover:text-slate-900 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-md cursor-pointer transition-colors"
                        title="Toggle Tema"
                        aria-label="Toggle Tema">
                        <i data-lucide="sun" class="w-4 h-4 hidden dark:block"></i>
                        <i data-lucide="moon" class="w-4 h-4 block dark:hidden"></i>
                    </button>
    
                    <!-- Back to Home link (Pure Link: Icon on mobile, Icon + Text on desktop) -->
                    <a href="https://sans.sch.id" 
                        class="flex items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-50 transition-colors"
                        title="Kembali ke Portal Utama SANS"
                        aria-label="Back to Portal">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span class="hidden sm:inline">Back to Portal</span>
                    </a>
                </div>
            </div>

            {{ $slot }}

            <!-- Footer links -->
            <div class="text-center lg:text-left text-[10px] font-semibold text-slate-400">
                {{ setting('app_copyright', '© 2026 SANS Dev. All rights reserved.') }}
            </div>
        </div>

        <!-- HERO COVER COLUMN (Visible on large screens) -->
        <div class="hidden lg:block relative overflow-hidden bg-slate-900 dark:bg-slate-900">
            <!-- Modern abstract gradient mesh background inside the cover -->
            <div class="absolute inset-0 bg-cover bg-center"
                style="background-image: url('https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&q=80&w=1200'); opacity: 0.65; mix-blend-mode: overlay;">
            </div>

            <!-- Sleek dark overlay gradient -->
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-slate-900/50 to-slate-900"></div>

            <!-- Graphic layout content overlay -->
            <div class="absolute inset-0 flex flex-col justify-between p-12 text-white">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-widest text-slate-400">SANS Dev</span>
                </div>

                <div class="space-y-4 max-w-md">
                    <blockquote class="text-2xl font-medium leading-relaxed tracking-tight">
                        "Teknologi mempermudah sistem belajar, mempertemukan efisiensi administrasi, dan kenyamanan
                        kolaborasi di sekolah."
                    </blockquote>
                    <div>
                        <cite class="text-sm font-bold not-italic text-slate-200">SANS Dev</cite>
                        <p class="text-xs text-slate-400 mt-1">Platform Informasi Sekolah Terintegrasi</p>
                    </div>
                </div>

                <div class="text-[10px] text-slate-400">
                    Sistem Manajemen Akademik &amp; Administrasi Digital
                </div>
            </div>
        </div>
    </div>

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        // Initialize Lucide Icons
        lucide.createIcons();

        // Interactive Theme Toggle Script
        const themeToggleBtn = document.getElementById('theme-toggle');
        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', () => {
                if (document.documentElement.classList.contains('dark')) {
                    document.documentElement.classList.remove('dark');
                    localStorage.setItem('color-theme', 'light');
                } else {
                    document.documentElement.classList.add('dark');
                    localStorage.setItem('color-theme', 'dark');
                }
            });
        }
    </script>
    <!-- PWA Service Worker Registration -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('{{ asset('sw.js') }}')
                    .then((reg) => {
                        // Service Worker Registered
                    })
                    .catch((err) => {
                        console.error('Service Worker registration failed:', err);
                    });
            });
        }
    </script>
</body>

</html>