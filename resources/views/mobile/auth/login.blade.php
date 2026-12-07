<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#009846">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ url('/pwa-manifest?v=009846') }}">
    <link rel="apple-touch-icon" href="{{ url('/pwa-icon/180?v=009846') }}">
    <title>Masuk — {{ setting('app_name', 'SAANS') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        input { font-size: 16px !important; }
    </style>
</head>
<body class="min-h-screen bg-[#f3f6f4] dark:bg-[#09090b] text-slate-900 dark:text-slate-50 flex flex-col">

    <!-- EMERALD HERO HEADER -->
    <div class="relative bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 pt-10 pb-16 px-6 text-white overflow-hidden">
        <div class="absolute -right-12 -top-12 w-48 h-48 rounded-full bg-white/10 blur-xl"></div>
        <div class="absolute -left-10 bottom-0 w-36 h-36 rounded-full bg-black/10 blur-xl"></div>

        <div class="relative max-w-md mx-auto flex flex-col items-center text-center">
            <div class="w-20 h-20 rounded-3xl bg-white shadow-xl p-2 flex items-center justify-center mb-4">
                @if(setting('app_logo'))
                    <img src="{{ asset('storage/' . setting('app_logo')) }}" alt="Logo SAANS" class="w-full h-full object-contain">
                @else
                    <div class="w-full h-full rounded-2xl bg-[#009846] text-white font-black text-2xl flex items-center justify-center">S</div>
                @endif
            </div>
            <h1 class="text-xl font-extrabold tracking-tight">{{ setting('app_name', 'SAANS HRD') }}</h1>
            <p class="text-xs text-emerald-100/90 mt-1 font-medium">{{ setting('unit_name', 'Yayasan Pendidikan Anak Saleh') }}</p>
        </div>
    </div>

    <!-- LOGIN CARD -->
    <div class="relative z-10 -mt-8 flex-1 px-4 pb-8">
        <div class="max-w-md mx-auto bg-white dark:bg-zinc-900 rounded-3xl shadow-xl border border-slate-200/70 dark:border-zinc-800 p-6 space-y-5">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Masuk ke Aplikasi</h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-0.5">Gunakan akun HRD atau Pimpinan Anda.</p>
            </div>

            @if (session('status'))
                <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4" onsubmit="handleMobileLogin(this)">
                @csrf

                <div class="space-y-1.5">
                    <label for="mobile_email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Email</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                            <i data-lucide="mail" class="w-4 h-4"></i>
                        </span>
                        <input id="mobile_email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                               placeholder="email@sekolahanaksaleh.sch.id"
                               class="w-full h-12 pl-10 pr-4 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15 outline-none text-slate-900 dark:text-white @error('email') border-rose-500 @enderror">
                    </div>
                    @error('email')
                        <p class="text-[11px] font-bold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="mobile_password" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Password</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="text-xs font-bold text-[#009846] dark:text-emerald-400">Lupa?</a>
                        @endif
                    </div>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </span>
                        <input id="mobile_password" type="password" name="password" required autocomplete="current-password"
                               placeholder="Masukkan password"
                               class="w-full h-12 pl-10 pr-12 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15 outline-none text-slate-900 dark:text-white @error('password') border-rose-500 @enderror">
                        <button type="button" onclick="toggleMobilePass()" class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400">
                            <i id="m-eye-open" data-lucide="eye" class="w-4 h-4"></i>
                            <i id="m-eye-closed" data-lucide="eye-off" class="w-4 h-4 hidden"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="text-[11px] font-bold text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2.5 py-1 cursor-pointer select-none">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 text-[#009846] focus:ring-[#009846]">
                    <span class="text-xs font-medium text-slate-600 dark:text-zinc-400">Tetap masuk di perangkat ini</span>
                </label>

                <button type="submit" id="m-login-btn"
                        class="w-full h-12 rounded-2xl bg-[#009846] hover:bg-[#007d3a] active:scale-[0.98] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25 transition-all flex items-center justify-center gap-2">
                    <span id="m-login-spin" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                    <span id="m-login-label">Masuk Sekarang</span>
                </button>
            </form>

            <div class="pt-3 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-[11px] text-slate-400">
                <span>SAANS Mobile HRIS</span>
                <div class="flex items-center gap-3">
                    <button type="button" data-pwa-install-trigger onclick="window.saansShowInstallSheet?.()" class="hidden font-bold text-[#009846] dark:text-emerald-400 underline">
                        Pasang di HP
                    </button>
                    <a href="{{ route('ui-mode.switch', 'desktop') }}" class="font-bold text-slate-600 dark:text-zinc-300 underline">
                        Mode Desktop
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
        function toggleMobilePass() {
            const i = document.getElementById('mobile_password');
            const o = document.getElementById('m-eye-open');
            const c = document.getElementById('m-eye-closed');
            const show = i.type === 'password';
            i.type = show ? 'text' : 'password';
            o.classList.toggle('hidden', show);
            c.classList.toggle('hidden', !show);
        }
        function handleMobileLogin(form) {
            const btn = document.getElementById('m-login-btn');
            document.getElementById('m-login-spin')?.classList.remove('hidden');
            document.getElementById('m-login-label').textContent = 'Memproses...';
            btn.disabled = true;
            btn.classList.add('opacity-80');
        }
    </script>
    @include('partials.mobile-pwa-install', ['pwaFallbackName' => 'SANS HRD'])
</body>
</html>
