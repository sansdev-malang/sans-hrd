<x-mobile-layout :title="'Semua Menu'" :subtitle="auth()->user()->name">
    <div class="p-4 space-y-4">

        <!-- ACCOUNT SUMMARY CARD -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-[#009846] to-teal-600 text-white font-extrabold text-base flex items-center justify-center shrink-0">
                    {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</h2>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ auth()->user()->email }}</p>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                        {{ str_replace('_', ' ', auth()->user()->role) }}
                    </span>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="h-9 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center shrink-0">
                Profil
            </a>
        </section>

        @if(!auth()->user()->isLeadership())
            @include('mobile.partials.all-menus-groups')
        @endif

        <!-- SYSTEM SWITCH & LOGOUT -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <button type="button" data-pwa-install-trigger onclick="window.saansShowInstallSheet?.()"
                    class="hidden w-full flex items-center justify-between px-4 py-3.5 text-xs font-bold text-[#009846] dark:text-emerald-400 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3">
                    <i data-lucide="smartphone" class="w-4 h-4"></i>
                    <span>Pasang Aplikasi di HP</span>
                </span>
                <i data-lucide="chevron-right" class="w-4 h-4 opacity-70"></i>
            </button>
            <a href="{{ route('ui-mode.switch', 'desktop') }}"
               class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3">
                    <i data-lucide="monitor" class="w-4 h-4 text-[#009846] dark:text-emerald-400"></i>
                    <span>Buka Tampilan Desktop Penuh</span>
                </span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 dark:text-rose-400 active:bg-rose-50/40 dark:active:bg-rose-950/30">
                    <span class="flex items-center gap-3">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Keluar Aplikasi</span>
                    </span>
                </button>
            </form>
        </section>
    </div>
</x-mobile-layout>
