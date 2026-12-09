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
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                        {{ str_replace('_', ' ', auth()->user()->role) }}
                    </span>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="h-9 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center shrink-0">
                Profil
            </a>
        </section>

        @if(!auth()->user()->isLeadership())
            @php
                $groups = [
                    'Manajemen Pegawai' => [
                        ['route' => 'employees.index', 'icon' => 'users-2', 'label' => 'Data Pegawai', 'color' => 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'],
                        ['route' => 'employees.index', 'params' => ['tab' => 'mutations'], 'icon' => 'arrow-left-right', 'label' => 'Mutasi Unit', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'],
                        ['route' => 'employees.documents.index', 'icon' => 'folder-open', 'label' => 'Dokumen Pegawai', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600'],
                        ['route' => 'performance-reports.index', 'icon' => 'bar-chart-2', 'label' => 'Rapor Kinerja', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600'],
                    ],
                    'Presensi & Jadwal' => [
                        ['route' => 'attendance-logs.index', 'icon' => 'scan-face', 'label' => 'Data Hadir', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600'],
                        ['route' => 'attendance-history.index', 'icon' => 'history', 'label' => 'Riwayat', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                        ['route' => 'attendance-percentage-reports.index', 'icon' => 'pie-chart', 'label' => 'Persentase', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700'],
                        ['route' => 'leave-approvals.index', 'icon' => 'clipboard-check', 'label' => 'Izin & Cuti', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'],
                        ['route' => 'leave-types.index', 'icon' => 'tags', 'label' => 'Tipe Izin', 'color' => 'bg-orange-50 dark:bg-orange-950/50 text-orange-600'],
                        ['route' => 'working-shifts.index', 'icon' => 'clock', 'label' => 'Shift Kerja', 'color' => 'bg-cyan-50 dark:bg-cyan-950/50 text-cyan-600'],
                        ['route' => 'employee-working-shifts.index', 'icon' => 'calendar-clock', 'label' => 'Jadwal', 'color' => 'bg-blue-50 dark:bg-blue-950/50 text-blue-600'],
                        ['route' => 'picket-schedules.index', 'icon' => 'zap', 'label' => 'Piket Unit', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'],
                        ['route' => 'holidays.index', 'icon' => 'calendar-heart', 'label' => 'Hari Libur', 'color' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-600'],
                    ],
                    'Penggajian & Layanan' => [
                        ['route' => 'bonus-reports.index', 'icon' => 'award', 'label' => 'Uang Hadir', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846]'],
                        ['route' => 'bonus-schemas.index', 'icon' => 'sliders', 'label' => 'Skema Bonus', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600'],
                        ['route' => 'payslips.index', 'icon' => 'wallet', 'label' => 'Slip Gaji', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600'],
                        ['route' => 'cutoff-settings.index', 'icon' => 'scissors', 'label' => 'Cut-OFF', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-200'],
                        ['route' => 'announcements.index', 'icon' => 'megaphone', 'label' => 'Pengumuman', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600'],
                        ['route' => 'layanan-sdm.index', 'icon' => 'help-circle', 'label' => 'Layanan SDM', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600'],
                    ],
                ];
                if (auth()->user()->hasRole('super_admin')) {
                    $groups['Pengaturan Sistem'] = [
                        ['route' => 'school-units.index', 'icon' => 'building-2', 'label' => 'API Unit', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                        ['route' => 'zkteco-devices.index', 'icon' => 'cpu', 'label' => 'Mesin Absen', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                        ['route' => 'settings.adms', 'icon' => 'network', 'label' => 'ADMS', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                        ['route' => 'raw-attendance-logs.index', 'icon' => 'database', 'label' => 'Log Absensi', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                        ['route' => 'users.index', 'icon' => 'user-cog', 'label' => 'Users', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                        ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Setting App', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                        ['route' => 'system-logs.index', 'icon' => 'terminal', 'label' => 'Log Sistem', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                    ];
                }
            @endphp

            @foreach($groups as $groupTitle => $items)
                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                    <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-zinc-500">{{ $groupTitle }}</h3>
                    <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
                        @foreach($items as $item)
                            <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                               class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                                <span class="w-11 h-11 rounded-2xl flex items-center justify-center {{ $item['color'] }}">
                                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                                </span>
                                <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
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
                    <i data-lucide="monitor" class="w-4 h-4 text-[#009846]"></i>
                    <span>Buka Tampilan Desktop Penuh</span>
                </span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 active:bg-rose-50/40">
                    <span class="flex items-center gap-3">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Keluar Aplikasi</span>
                    </span>
                </button>
            </form>
        </section>
    </div>
</x-mobile-layout>
