<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            if (!isset($title) || empty($title) || $title === 'Pusat Aggregator') {
                $routeName = request()->route() ? request()->route()->getName() : '';
                $routeTitles = [
                    'dashboard' => 'Dashboard',
                    'employees.index' => 'Data Pegawai',
                    'employees.mutations' => 'Riwayat Mutasi Pegawai',
                    'employees.diplomas' => 'Arsip Ijazah Pegawai',
                    'performance-reports.index' => 'Rapor Kinerja',
                    'performance-reports.show' => 'Detail Rapor Kinerja',
                    'employee-evaluations.index' => 'Evaluasi Pegawai',
                    'attendance-logs.index' => 'Data Kehadiran',
                    'pimpinan.pickets' => 'Jadwal Piket',
                    'attendance-history.index' => 'Riwayat Kehadiran',
                    'attendance-percentage-reports.index' => 'Persentase Kehadiran',
                    'employee-attendance-settings.index' => 'Setting Absensi Pegawai',
                    'leave-approvals.index' => 'Izin Kehadiran',
                    'leave-types.index' => 'Tipe Izin',
                    'bonus-schemas.index' => 'Skema Uang Kehadiran',
                    'bonus-reports.index' => 'Rekap Uang Kehadiran',
                    'working-shifts.index' => 'Shift Kerja',
                    'employee-working-shifts.index' => 'Jadwal Kerja',
                    'picket-schedules.index' => 'Jadwal Piket Unit',
                    'holidays.index' => 'Hari Libur',
                    'cutoff-settings.index' => 'Setting Cut-OFF',
                    'payslips.index' => 'Slip Gaji',
                    'announcements.index' => 'Pengumuman',
                    'layanan-sdm.index' => 'Layanan SDM',
                    'school-units.index' => 'Integrasi API Unit',
                    'settings.index' => 'Setting App',
                    'settings.adms' => 'Sinkronisasi ADMS',
                    'zkteco-devices.index' => 'Mesin Absensi',
                    'raw-attendance-logs.index' => 'Log Absensi',
                    'users.index' => 'Setting User',
                    'system-logs.index' => 'Log System',
                    'online-users.index' => 'Pengguna Online',
                ];
                $title = $routeTitles[$routeName] ?? 'Pusat Aggregator';
            }
        @endphp
        <title>{{ setting('app_name', 'SANS HRD') }} - @yield('title', $title)</title>
        <!-- Favicon -->
        @if(setting('app_favicon'))
            <link rel="icon" type="image/x-icon" href="{{ asset('storage/' . setting('app_favicon')) }}">
        @else
            <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cdefs%3E%3ClinearGradient id='grad' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%23e91d1d'/%3E%3Cstop offset='25%25' stop-color='%23f3e40f'/%3E%3Cstop offset='50%25' stop-color='%2333ee0d'/%3E%3Cstop offset='75%25' stop-color='%23070be2'/%3E%3Cstop offset='100%25' stop-color='%238a18c5'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='32' height='32' rx='8' fill='url(%23grad)'/%3E%3Ctext x='50%25' y='55%25' dominant-baseline='middle' text-anchor='middle' fill='%23ffffff' font-family='sans-serif' font-weight='900' font-size='18'%3E{{ substr(setting('app_name', 'SANS HRD'), 0, 1) }}%3C/text%3E%3C/svg%3E">
        @endif

        <!-- PWA Settings -->
        @php
            $pwaVer = substr(md5((string) setting('app_name', 'SANS HRD') . '|' . (string) (setting('app_favicon') ?: setting('app_logo')) . '|green2'), 0, 10);
        @endphp
        <link rel="manifest" href="{{ url('/pwa-manifest?v=' . $pwaVer) }}">
        <meta name="theme-color" content="#009846">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="{{ setting('app_name', 'SANS HRD') }}">
        <link rel="apple-touch-icon" href="{{ url('/pwa-icon/180?v=' . $pwaVer) }}">

        <!-- Google Fonts: Inter & Plus Jakarta Sans -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://fonts.cdnfonts.com/css/nasalization" rel="stylesheet">

                        <!-- NProgress CDN for Sleek Top Progress Bar -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.css" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.js"></script>
        <style>
            #nprogress .bar {
                background: #4f46e5 !important; /* indigo-600 */
                height: 4px !important; /* Default height */
                z-index: 999999 !important; /* Ensure it is above all headers and sidebars */
            }
            @media (max-width: 767px) {
                #nprogress .bar {
                    height: 5px !important; /* Slightly thicker on mobile screens for better visibility */
                }
            }
            #nprogress .peg {
                box-shadow: 0 0 10px #4f46e5, 0 0 5px #4f46e5 !important;
            }

            /* Global Search Container Hover and Button Styles */
            .search-container button[type="submit"]:hover {
                background-color: #0f172a !important; /* bg-slate-900 */
                color: #ffffff !important; /* text-white */
            }
            .dark .search-container button[type="submit"]:hover {
                background-color: #f8fafc !important; /* bg-slate-100 */
                color: #0f172a !important; /* text-slate-900 */
            }

            /* Global Dark Mode Calendar Picker Icon Styling */
            .dark input[type="date"],
            .dark input[type="month"] {
                color-scheme: dark !important;
            }
            .dark input[type="date"]::-webkit-calendar-picker-indicator,
            .dark input[type="month"]::-webkit-calendar-picker-indicator {
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect width='18' height='18' x='3' y='4' rx='2' ry='2'/%3E%3Cline x1='16' x2='16' y1='2' y2='6'/%3E%3Cline x1='8' x2='8' y1='2' y2='6'/%3E%3Cline x1='3' x2='21' y1='10' y2='10'/%3E%3C/svg%3E") !important;
                filter: none !important;
                -webkit-filter: none !important;
                cursor: pointer;
            }

            html.dark {
                color-scheme: dark;
            }
            /* Crisp dark mode cards, tables, sidebar, borders & dividers */
            html.dark [class*="dark:bg-slate-900"]:not(aside):not(header),
            html.dark [class*="dark:bg-zinc-900"]:not(aside):not(header) {
                background-color: #131924 !important;
            }
            html.dark [class*="dark:border-slate-800"],
            html.dark [class*="dark:border-zinc-800"] {
                border-color: rgba(255, 255, 255, 0.13) !important;
            }
            html.dark [class*="dark:border-slate-700"],
            html.dark [class*="dark:border-zinc-700"] {
                border-color: rgba(255, 255, 255, 0.19) !important;
            }
            html.dark [class*="dark:divide-slate-800"] > :not([hidden]) ~ :not([hidden]),
            html.dark [class*="dark:divide-zinc-800"] > :not([hidden]) ~ :not([hidden]),
            html.dark [class*="dark:divide-slate-700"] > :not([hidden]) ~ :not([hidden]),
            html.dark [class*="dark:divide-zinc-700"] > :not([hidden]) ~ :not([hidden]) {
                border-color: rgba(255, 255, 255, 0.10) !important;
            }
            html.dark main div[class*="rounded-"][class*="border"][class*="dark:bg-slate-900"],
            html.dark main div[class*="rounded-"][class*="border"][class*="dark:bg-zinc-900"],
            html.dark main section[class*="rounded-"][class*="border"] {
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.30), inset 0 1px 0 rgba(255, 255, 255, 0.05);
            }
            html.dark input:not([type="checkbox"]):not([type="radio"]):-webkit-autofill,
            html.dark input:not([type="checkbox"]):not([type="radio"]):-webkit-autofill:hover,
            html.dark input:not([type="checkbox"]):not([type="radio"]):-webkit-autofill:focus,
            html.dark textarea:-webkit-autofill,
            html.dark select:-webkit-autofill {
                -webkit-box-shadow: 0 0 0 1000px #0f172a inset !important;
                -webkit-text-fill-color: #f8fafc !important;
                caret-color: #34d399;
                transition: background-color 5000s ease-in-out 0s;
            }
            html.dark input[type="checkbox"],
            html.dark input[type="radio"] {
                background-color: #1e293b;
                border-color: #475569;
                accent-color: #10b981;
            }
            html.dark input[type="checkbox"]:checked,
            html.dark input[type="radio"]:checked {
                background-color: #059669;
                border-color: #059669;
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
                    if (e.defaultPrevented) return;
                    const link = e.target.closest("a");
                    if (!link || link.hasAttribute("data-no-loader")) return;
                    const href = link.getAttribute("href");
                    const target = link.getAttribute("target");
                    if (!href || href.startsWith("#") || href.startsWith("javascript:") || target === "_blank") return;
                    
                    // Ignore export/download links
                    const isDownload = href.includes("export") || href.includes("download") || href.includes("template") || link.hasAttribute("download");
                    if (isDownload) return;

                    if (typeof NProgress !== "undefined") {
                        NProgress.start();
                    }
                });

                // Start progress on form submissions
                document.addEventListener("submit", (e) => {
                    if (e.defaultPrevented) return;
                    const form = e.target.closest("form");
                    if (!form || form.getAttribute("target") === "_blank" || form.hasAttribute("data-no-loader")) return;
                    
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
        
        <!-- Load Tailwind v4 styling compiled by Vite / CDN Fallback -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            <script src="https://cdn.tailwindcss.com"></script>
            <!-- Alpine.js + Collapse CDN Fallback -->
            <script src="https://unpkg.com/@alpinejs/collapse@3.x.x/dist/cdn.min.js" defer></script>
            <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
        @endif

        <script>
            // Suppress benign cancelled transition promises from Alpine.js rapid toggles
            window.addEventListener('unhandledrejection', (event) => {
                if (event.reason && (event.reason.isFromCancelledTransition || (typeof event.reason === 'object' && event.reason.isFromCancelledTransition))) {
                    event.preventDefault();
                }
            });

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
            /* Responsive Root Typography & UI Density System */
            html {
                font-size: 15px;
                -webkit-text-size-adjust: 100%;
            }
            @media (min-width: 1024px) and (max-width: 1366px) {
                html {
                    font-size: 14.5px;
                }
            }
            @media (min-width: 1367px) and (max-width: 1599px) {
                html {
                    font-size: 15px;
                }
            }
            @media (min-width: 1600px) and (max-width: 1920px) {
                html {
                    font-size: 16px;
                }
            }
            @media (min-width: 1921px) {
                html {
                    font-size: 16.5px;
                }
            }

            body {
                font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
            }
            /* Custom shadcn-like scrollbar */
            ::-webkit-scrollbar {
                width: 6px;
                height: 6px;
            }
            ::-webkit-scrollbar-track {
                background: transparent;
            }
            ::-webkit-scrollbar-thumb {
                background: rgba(100, 116, 139, 0.2);
                border-radius: 99px;
            }
            ::-webkit-scrollbar-thumb:hover {
                background: rgba(100, 116, 139, 0.45);
            }
            /* Ultra-subtle, auto-hiding sidebar scrollbar (minimalist & clean) */
            .custom-sidebar-scroll {
                overflow-y: auto;
                scrollbar-width: thin;
                scrollbar-color: transparent transparent;
                overscroll-behavior: contain;
                transition: scrollbar-color 0.2s ease;
            }
            .custom-sidebar-scroll::-webkit-scrollbar {
                width: 3.5px;
            }
            .custom-sidebar-scroll::-webkit-scrollbar-track {
                background: transparent;
            }
            .custom-sidebar-scroll::-webkit-scrollbar-thumb {
                background-color: transparent;
                border-radius: 9999px;
                transition: background-color 0.2s ease;
            }
            #sidebar:hover .custom-sidebar-scroll {
                scrollbar-color: rgba(148, 163, 184, 0.2) transparent;
            }
            #sidebar:hover .custom-sidebar-scroll::-webkit-scrollbar-thumb {
                background-color: rgba(148, 163, 184, 0.18);
            }
            .custom-sidebar-scroll::-webkit-scrollbar-thumb:hover {
                background-color: rgba(148, 163, 184, 0.35) !important;
            }

            /* Smooth Desktop Sidebar Transitions (Mini-Sidebar / Collapsed view) */
            @media (min-width: 768px) {
                #sidebar {
                    transition: width 0.2s cubic-bezier(0.4, 0, 0.2, 1), padding 0.2s cubic-bezier(0.4, 0, 0.2, 1) !important;
                }
                .sidebar-collapsed #sidebar {
                    width: 4rem !important; /* w-16 */
                    padding-left: 0.5rem !important;
                    padding-right: 0.5rem !important;
                }
                .sidebar-collapsed .menu-text,
                .sidebar-collapsed .school-info,
                .sidebar-collapsed .chevron-icon,
                .sidebar-collapsed .submenu-list,
                .sidebar-collapsed .user-info {
                    display: none !important;
                }
                .sidebar-collapsed .menu-item {
                    justify-content: center !important;
                    padding-left: 0 !important;
                    padding-right: 0 !important;
                }
                .sidebar-collapsed .workspace-selector {
                    justify-content: center !important;
                    padding-left: 0 !important;
                    padding-right: 0 !important;
                }
                .sidebar-collapsed .user-selector {
                    justify-content: center !important;
                    padding-left: 0 !important;
                    padding-right: 0 !important;
                }
                .sidebar-collapsed #sidebar .flex-1 {
                    overflow-y: auto !important;
                }
                .sidebar-collapsed .custom-sidebar-scroll::-webkit-scrollbar {
                    display: none;
                }
                .sidebar-collapsed .custom-sidebar-scroll {
                    scrollbar-width: none;
                    -ms-overflow-style: none;
                }
                .sidebar-collapsed .sidebar-tooltip {
                    display: block;
                }
            }
            /* Hidden by default, shown on hover when collapsed */
            .sidebar-tooltip {
                display: none;
            }
            /* Hide scrollbar for Chrome, Safari and Opera */
            .no-scrollbar::-webkit-scrollbar {
                display: none;
            }
            /* Hide scrollbar for IE, Edge and Firefox */
            .no-scrollbar {
                -ms-overflow-style: none;  /* IE and Edge */
                scrollbar-width: none;  /* Firefox */
            }

            .logo-bg {
                background-color: #9fe870;
            }
            [x-cloak] {
                display: none !important;
            }
        </style>
    </head>
    <body class="h-full bg-slate-50 dark:bg-[#09090b] text-[#09090b] dark:text-slate-50 antialiased overflow-x-hidden transition-colors duration-200">
        <div class="flex h-screen overflow-hidden">

            <!-- SIDEBAR BACKDROP FOR MOBILE -->
            <div id="sidebar-backdrop" class="fixed inset-0 z-[55] bg-slate-900/20 backdrop-blur-xs hidden md:hidden transition-opacity duration-200 opacity-0"></div>

            <!-- SIDEBAR -->
            @include('partials.admin.sidebar')

            <!-- MAIN LAYOUT -->
            <main class="flex-1 flex flex-col overflow-y-auto">
                @if(session()->has('impersonator_id'))
                    <div class="bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 text-slate-950 px-4 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs font-semibold shadow-md z-40 sticky top-0 shrink-0 border-b border-amber-600/30">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-2.5 w-2.5 relative shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-600 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-700"></span>
                            </span>
                            <span class="text-slate-950 font-extrabold uppercase tracking-wide text-[11px] bg-amber-600/40 px-2 py-0.5 rounded">Mode Impersonasi</span>
                            <span class="text-slate-900">
                                Anda sedang masuk sebagai <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }} &bull; Role: <span class="uppercase font-mono font-bold">{{ auth()->user()->role }}</span>)
                            </span>
                        </div>
                        <form method="POST" action="{{ route('impersonate.leave') }}" class="m-0 inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-950 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition-all shadow-sm cursor-pointer hover:scale-[1.02] active:scale-[0.98]">
                                <i data-lucide="log-out" class="w-3.5 h-3.5 text-amber-400"></i>
                                <span>Kembali ke Super Admin</span>
                            </button>
                        </form>
                    </div>
                @endif
                <!-- HEADER -->
                @include('partials.admin.header')

                <!-- MAIN CONTENT CONTAINER -->
                {{ $slot }}
            </main>
        </div>

        <!-- TOAST NOTIFICATION CONTAINER -->
        <div id="toast-notification" class="fixed top-5 right-5 z-[9999] hidden bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-50 px-4 py-3 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 flex items-center gap-3 max-w-sm transition-all duration-200 transform -translate-y-4 opacity-0 pointer-events-auto">
            <div id="toast-icon-bg" class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0">
                <svg id="toast-icon-success" class="w-4 h-4 hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                <svg id="toast-icon-error" class="w-4 h-4 hidden" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
            <div class="text-left flex-1 min-w-0 pr-1">
                <h5 id="toast-title" class="text-xs font-bold leading-tight truncate">Notifikasi</h5>
                <p id="toast-message" class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug break-words"></p>
            </div>
            <button type="button" onclick="hideSessionToast()" class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>

        <!-- Tailwind CSS Safelist helper for dynamic classes in showSessionToast -->
        <div class="hidden bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 bg-rose-100 dark:bg-rose-900/20 text-rose-600 dark:text-rose-400"></div>

        <!-- Lucide Icons CDN -->
        <script src="https://unpkg.com/lucide@latest"></script>
        <script>
            // Initialize Lucide Icons
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            let _hrdToastTimeout = null;

            function hideSessionToast() {
                const toast = document.getElementById('toast-notification');
                if (!toast) return;
                if (_hrdToastTimeout) clearTimeout(_hrdToastTimeout);

                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('-translate-y-4', 'opacity-0');
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-12px)';
                setTimeout(() => {
                    toast.classList.add('hidden');
                    toast.style.display = 'none';
                }, 200);
            }

            // Global Session Toast helper function
            function showSessionToast(title, message, type = 'success') {
                const toast = document.getElementById('toast-notification');
                const titleEl = document.getElementById('toast-title');
                const messageEl = document.getElementById('toast-message');
                const iconBg = document.getElementById('toast-icon-bg');
                const successIcon = document.getElementById('toast-icon-success');
                const errorIcon = document.getElementById('toast-icon-error');
                
                if (!toast || !titleEl || !messageEl || !iconBg) return;

                titleEl.textContent = title || (type === 'error' ? 'Perhatian!' : 'Sukses!');
                messageEl.textContent = message || '';

                if (type === 'success') {
                    iconBg.className = 'w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800/60 flex items-center justify-center shrink-0';
                    if (successIcon) successIcon.classList.remove('hidden');
                    if (errorIcon) errorIcon.classList.add('hidden');
                } else {
                    iconBg.className = 'w-9 h-9 rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200/60 dark:border-rose-800/60 flex items-center justify-center shrink-0';
                    if (errorIcon) errorIcon.classList.remove('hidden');
                    if (successIcon) successIcon.classList.add('hidden');
                }

                if (_hrdToastTimeout) clearTimeout(_hrdToastTimeout);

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

                _hrdToastTimeout = setTimeout(() => {
                    hideSessionToast();
                }, 4000);
            }
        </script>

        <!-- Session Message Trigger Script -->
        @if(session('success'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    showSessionToast('Sukses!', @json(session('success')), 'success');
                });
            </script>
        @endif
        @if(session('error'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    showSessionToast('Perhatian!', @json(session('error')), 'error');
                });
            </script>
        @endif

        <!-- Custom Isolated Dashboard Animations Script -->
        <script src="{{ asset('js/dashboard.js') }}?v={{ time() }}"></script>

        <!-- Global Delete Confirmation Modal Script -->
        <script>
            function showGlobalConfirmModal(message, onConfirm, isDelete = true) {
                const existing = document.getElementById('global-delete-modal');
                if (existing) existing.remove();
                
                const isDark = document.documentElement.classList.contains('dark');
                const panelBg = isDark ? '#09090b' : '#ffffff';
                const panelText = isDark ? '#f8fafc' : '#0f172a';
                const panelBorder = isDark ? '#1e293b' : '#e2e8f0';
                const descText = isDark ? '#94a3b8' : '#64748b';
                
                const cancelBg = isDark ? '#09090b' : '#ffffff';
                const cancelBorder = isDark ? '#1e293b' : '#e2e8f0';
                const cancelText = isDark ? '#cbd5e1' : '#334155';
                
                const iconBg = isDelete 
                    ? (isDark ? 'rgba(225, 29, 72, 0.15)' : '#ffe4e6')
                    : (isDark ? 'rgba(79, 70, 229, 0.15)' : '#e0e7ff');
                const iconColor = isDelete ? '#e11d48' : '#4f46e5';
                const titleText = isDelete ? 'Konfirmasi Hapus' : 'Konfirmasi Tindakan';
                const confirmBg = isDelete ? '#e11d48' : '#4f46e5';
                const confirmHoverBg = isDelete ? '#be123c' : '#4338ca';
                const confirmText = isDelete ? 'Ya, Hapus' : 'Ya, Lanjutkan';
                
                const iconSvg = isDelete 
                    ? `<svg xmlns="http://www.w3.org/2000/svg" style="width: 2rem; height: 2rem; color: ${iconColor};" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`
                    : `<svg xmlns="http://www.w3.org/2000/svg" style="width: 2rem; height: 2rem; color: ${iconColor};" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
                
                const modal = document.createElement('div');
                modal.id = 'global-delete-modal';
                modal.style.cssText = 'position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; z-index: 99999; display: flex; align-items: center; justify-content: center; padding: 1rem; box-sizing: border-box;';
                
                modal.innerHTML = `
                    <div style="position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background-color: rgba(15, 23, 42, 0.6); transition: opacity 0.15s ease; opacity: 0;" id="global-delete-backdrop"></div>
                    <div style="position: relative; background: ${panelBg}; color: ${panelText}; border-radius: 1rem; width: 100%; max-width: 400px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15), 0 10px 10px -5px rgba(0, 0, 0, 0.04); border: 1px solid ${panelBorder}; padding: 1.5rem; z-index: 10; transition: transform 0.15s ease, opacity 0.15s ease; transform: scale(0.96); opacity: 0; box-sizing: border-box;" id="global-delete-panel">
                        <div style="text-align: center; font-family: system-ui, -apple-system, sans-serif;">
                            <div style="width: 4rem; height: 4rem; border-radius: 9999px; background-color: ${iconBg}; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                                ${iconSvg}
                            </div>
                            <h3 style="font-size: 1.125rem; font-weight: 700; margin: 0 0 0.5rem 0; line-height: 1.25;">${titleText}</h3>
                            <p style="font-size: 0.875rem; color: ${descText}; margin: 0 0 1.5rem 0; line-height: 1.5;" id="global-delete-message"></p>
                            <div style="display: flex; gap: 0.75rem; justify-content: center;">
                                <button type="button" id="global-delete-cancel" style="flex: 1; height: 2.5rem; padding: 0 1rem; border: 1px solid ${cancelBorder}; color: ${cancelText}; background: ${cancelBg}; font-weight: 600; border-radius: 0.75rem; cursor: pointer; transition: background 0.15s; outline: none;" class="text-xs">
                                    Batal
                                </button>
                                <button type="button" id="global-delete-confirm" style="flex: 1; height: 2.5rem; padding: 0 1rem; border: none; color: #ffffff; background: ${confirmBg}; font-weight: 600; border-radius: 0.75rem; cursor: pointer; transition: background 0.15s; outline: none;" class="text-xs">
                                    ${confirmText}
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(modal);
                document.getElementById('global-delete-message').textContent = message;
                
                const cancelBtn = document.getElementById('global-delete-cancel');
                const confirmBtn = document.getElementById('global-delete-confirm');
                cancelBtn.onmouseenter = () => cancelBtn.style.background = isDark ? '#1e293b' : '#f8fafc';
                cancelBtn.onmouseleave = () => cancelBtn.style.background = cancelBg;
                confirmBtn.onmouseenter = () => confirmBtn.style.background = confirmHoverBg;
                confirmBtn.onmouseleave = () => confirmBtn.style.background = confirmBg;
                
                setTimeout(() => {
                    const backdrop = document.getElementById('global-delete-backdrop');
                    const panel = document.getElementById('global-delete-panel');
                    if (backdrop) backdrop.style.opacity = '1';
                    if (panel) {
                        panel.style.opacity = '1';
                        panel.style.transform = 'scale(1)';
                    }
                }, 10);
                
                const closeModal = () => {
                    const backdrop = document.getElementById('global-delete-backdrop');
                    const panel = document.getElementById('global-delete-panel');
                    if (backdrop) backdrop.style.opacity = '0';
                    if (panel) {
                        panel.style.opacity = '0';
                        panel.style.transform = 'scale(0.96)';
                    }
                    setTimeout(() => modal.remove(), 150);
                };
                
                document.getElementById('global-delete-cancel').addEventListener('click', closeModal);
                document.getElementById('global-delete-backdrop').addEventListener('click', closeModal);
                document.getElementById('global-delete-confirm').addEventListener('click', function() {
                    onConfirm();
                    closeModal();
                });
            }

            // Override native window.confirm to display our premium custom modal
            window.confirm = function (message) {
                const triggerEl = document.activeElement;
                
                // Determine if this is a delete action
                let isDelete = false;
                if (triggerEl) {
                    const form = triggerEl.closest('form');
                    const methodInput = form ? form.querySelector('input[name="_method"]') : null;
                    const confirmAttr = triggerEl.getAttribute('onclick') || '';
                    const titleAttr = triggerEl.getAttribute('title') || '';
                    isDelete = (methodInput && methodInput.value.toUpperCase() === 'DELETE') || 
                               message.toLowerCase().includes('hapus') || 
                               titleAttr.toLowerCase().includes('hapus') ||
                               confirmAttr.toLowerCase().includes('hapus') ||
                               triggerEl.className.includes('red') || 
                               triggerEl.className.includes('trash');
                } else if (message.toLowerCase().includes('hapus')) {
                    isDelete = true;
                }
                
                showGlobalConfirmModal(message, function () {
                    if (triggerEl) {
                        const form = triggerEl.closest('form');
                        const loader = document.getElementById('global-loading-overlay');
                        if (form) {
                            form.dataset.confirmed = 'true';
                            const originalOnsubmit = form.getAttribute('onsubmit');
                            form.removeAttribute('onsubmit');
                            if (loader) loader.classList.remove('hidden');
                            form.submit();
                            if (originalOnsubmit) {
                                form.setAttribute('onsubmit', originalOnsubmit);
                            }
                        } else if (triggerEl.tagName === 'A') {
                            if (loader) loader.classList.remove('hidden');
                            window.location.href = triggerEl.href;
                        } else {
                            const origOnclick = triggerEl.getAttribute('onclick');
                            triggerEl.removeAttribute('onclick');
                            if (loader) loader.classList.remove('hidden');
                            triggerEl.click();
                            if (origOnclick) triggerEl.setAttribute('onclick', origOnclick);
                        }
                    }
                }, isDelete);
                
                return false; // Always prevent native browser confirm prompt immediately
            };

            // Global Tooltip System
            (function() {
                let tooltipEl = null;
                
                function createTooltip() {
                    tooltipEl = document.createElement('div');
                    tooltipEl.id = 'global-tooltip';
                    tooltipEl.style.cssText = 'position: fixed; display: none; background-color: #0f172a; color: #f8fafc; font-size: 10px; font-weight: 500; padding: 4px 8px; border-radius: 6px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06); pointer-events: none; z-index: 999999; transition: opacity 0.15s ease; opacity: 0; white-space: nowrap; font-family: system-ui, -apple-system, sans-serif;';
                    
                    if (document.documentElement.classList.contains('dark')) {
                        tooltipEl.style.backgroundColor = '#09090b';
                        tooltipEl.style.color = '#f8fafc';
                        tooltipEl.style.border = '1px solid #27272a';
                    } else {
                        tooltipEl.style.backgroundColor = '#0f172a';
                        tooltipEl.style.color = '#f8fafc';
                        tooltipEl.style.border = '1px solid #1e293b';
                    }
                    document.body.appendChild(tooltipEl);
                }
                
                document.addEventListener('mouseover', function(e) {
                    const target = e.target.closest('[data-tooltip], [title]');
                    if (!target) return;
                    
                    // Convert title attribute to data-tooltip to prevent native tooltip
                    if (target.hasAttribute('title')) {
                        const titleText = target.getAttribute('title');
                        if (titleText && titleText.trim() !== '') {
                            target.setAttribute('data-tooltip', titleText);
                            target.removeAttribute('title');
                        } else {
                            return;
                        }
                    }
                    
                    if (!tooltipEl) createTooltip();
                    
                    tooltipEl.textContent = target.getAttribute('data-tooltip');
                    tooltipEl.style.display = 'block';
                    
                    const rect = target.getBoundingClientRect();
                    const tooltipWidth = tooltipEl.offsetWidth;
                    const tooltipHeight = tooltipEl.offsetHeight;
                    
                    let left = rect.left + rect.width / 2 - tooltipWidth / 2;
                    let top = rect.top - tooltipHeight - 6;
                    
                    // Boundary safety: show below if goes off top edge
                    if (top < 4) {
                        top = rect.bottom + 6;
                    }
                    // Boundary safety: horizontally constrained
                    if (left < 4) left = 4;
                    if (left + tooltipWidth > window.innerWidth - 4) {
                        left = window.innerWidth - tooltipWidth - 4;
                    }
                    
                    tooltipEl.style.left = left + 'px';
                    tooltipEl.style.top = top + 'px';
                    
                    requestAnimationFrame(() => {
                        tooltipEl.style.opacity = '1';
                    });
                });
                
                document.addEventListener('mouseout', function(e) {
                    const target = e.target.closest('[data-tooltip]');
                    if (!target) return;
                    
                    if (tooltipEl) {
                        tooltipEl.style.opacity = '0';
                        tooltipEl.style.display = 'none';
                    }
                });
                
                window.addEventListener('scroll', () => {
                    if (tooltipEl) {
                        tooltipEl.style.opacity = '0';
                        tooltipEl.style.display = 'none';
                    }
                }, true);
                
                document.addEventListener('click', () => {
                    if (tooltipEl) {
                        tooltipEl.style.opacity = '0';
                        tooltipEl.style.display = 'none';
                    }
                });
            })();
        </script>

        <!-- GLOBAL LOADING OVERLAY -->
        <div id="global-loading-overlay" class="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/10 backdrop-blur-[2px] hidden">
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xl p-4 flex items-center gap-3">
                <svg class="animate-spin h-5 w-5 text-indigo-600 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span class="text-xs font-semibold text-slate-700 dark:text-slate-350">Memuat data...</span>
            </div>
        </div>

        <script>
            (function () {
                const loader = document.getElementById('global-loading-overlay');
                if (!loader) return;

                // Handle form submit events
                document.addEventListener('submit', function (e) {
                    if (e.defaultPrevented) return;
                    
                    const form = e.target.closest('form');
                    if (!form) return;
                    if (form.getAttribute('target') === '_blank' || form.hasAttribute('data-no-loader')) return;
                    
                    loader.classList.remove('hidden');
                });

                // Handle auto-submit elements (like select and inputs inside form)
                document.addEventListener('change', function (e) {
                    const input = e.target;
                    if (!input.closest('form')) return;
                    
                    // Only trigger loader if the element actually has an onchange handler that submits the form
                    const isAutoSubmit = input.hasAttribute('onchange') && input.getAttribute('onchange').includes('submit');
                    if (isAutoSubmit && input.closest('form').getAttribute('target') !== '_blank') {
                        loader.classList.remove('hidden');
                    }
                });

                // Helper to get cookie
                function getCookie(name) {
                    const value = `; ${document.cookie}`;
                    const parts = value.split(`; ${name}=`);
                    if (parts.length === 2) return parts.pop().split(';').shift();
                    return null;
                }

                // Helper to delete cookie
                function deleteCookie(name) {
                    document.cookie = `${name}=; Max-Age=-99999999; path=/;`;
                }

                // Handle clicking specific interactive links (Reset buttons, sync/pull data operations, and export downloads)
                document.addEventListener('click', function (e) {
                    const link = e.target.closest('a');
                    if (!link || link.hasAttribute('data-no-loader')) return;
                    
                    const href = link.getAttribute('href');
                    const target = link.getAttribute('target');
                    
                    // Skip if empty, hash anchor, javascript link, or opens in new tab
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || target === '_blank') return;
                    
                    // 1. Check if it's an export/download link
                    const isDownload = href.includes('export') || href.includes('download') || link.hasAttribute('download');
                    if (isDownload) {
                        const token = 'dt_' + Date.now();
                        
                        // Trigger a non-intrusive toast notification and let browser download naturally in current tab
                        window.showToast('Menyiapkan file ekspor... Berkas Anda akan terunduh sebentar lagi.', 'info', token);
                        
                        // Append download_token to URL
                        const url = new URL(link.href, window.location.origin);
                        url.searchParams.set('download_token', token);
                        
                        // Prevent default navigate and trigger it manually via URL with token
                        e.preventDefault();
                        window.location.href = url.toString();
                        
                        // Poll for cookie
                        const intervalId = setInterval(function () {
                            const cookieVal = getCookie('download_token');
                            if (cookieVal === token) {
                                // Dismiss the toast notification immediately!
                                window.dispatchEvent(new CustomEvent('toast-dismiss-dispatch', { detail: { token } }));
                                deleteCookie('download_token');
                                clearInterval(intervalId);
                            }
                        }, 150);
                        
                        // Safety timeout (25 seconds)
                        setTimeout(function () {
                            clearInterval(intervalId);
                            window.dispatchEvent(new CustomEvent('toast-dismiss-dispatch', { detail: { token } }));
                        }, 25000);
                        
                        return;
                    }

                    // 2. Check if it's a reset button or sync action
                    const title = (link.getAttribute('title') || '').toLowerCase();
                    const text = (link.textContent || '').toLowerCase();
                    const hrefPath = href.split('?')[0];
                    const currentPath = window.location.pathname;
                    
                    const isReset = link.classList.contains('reset-filter-btn') || 
                                    title.includes('reset') || 
                                    text.includes('reset') ||
                                    (hrefPath === currentPath && !href.includes('?') && window.location.search !== '');
                    const isSyncAction = href.includes('sync') || href.includes('pull');
                    
                    if (isReset || isSyncAction) {
                        loader.classList.remove('hidden');
                    }
                });

                // Hide loader if page is loaded/restored from back-forward cache (bfcache)
                window.addEventListener('pageshow', function (event) {
                    if (event.persisted) {
                        loader.classList.add('hidden');
                    }
                });

                // Global function to trigger toast notification
                window.showToast = function (message, type = 'info', token = null) {
                    window.dispatchEvent(new CustomEvent('toast-dispatch', { detail: { message, type, token } }));
                };
            })();
        </script>

        <!-- GLOBAL TOAST NOTIFICATION CONTAINER -->
        <div x-data="{ 
                toasts: [],
                add(message, type = 'info', token = null) {
                    const id = Date.now();
                    this.toasts.push({ id, message, type, token });
                    setTimeout(() => {
                        this.remove(id);
                    }, 25000); // Safety fallback timeout
                },
                remove(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                },
                removeByToken(token) {
                    this.toasts = this.toasts.filter(t => t.token !== token);
                }
            }"
            @toast-dispatch.window="add($event.detail.message, $event.detail.type, $event.detail.token)"
            @toast-dismiss-dispatch.window="removeByToken($event.detail.token)"
            class="fixed top-4 right-4 z-[9999] flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4">
            
            <template x-for="t in toasts" :key="t.id">
                <div x-transition:enter="transition ease-out duration-150 transform translate-y-2 opacity-0"
                     x-transition:enter-start="translate-y-2 opacity-0"
                     x-transition:enter-end="translate-y-0 opacity-100"
                     x-transition:leave="transition ease-in duration-100 opacity-0"
                     class="pointer-events-auto flex items-center gap-3 p-4 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-xl w-full">
                     
                     <template x-if="t.type === 'info'">
                         <svg class="animate-spin h-4 w-4 text-indigo-600 dark:text-indigo-400 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                             <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                             <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                         </svg>
                     </template>
                     
                     <span class="text-xs font-semibold text-slate-700 dark:text-slate-350" x-text="t.message"></span>
                </div>
            </template>
        </div>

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
        @include('partials.searchable-select')
        @include('partials.photo-popup')
    </body>
</html>
