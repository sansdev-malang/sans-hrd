@php
    $user = auth()->user();
    $groups = [];

    if ($user && !$user->isLeadership()) {
        $groups['Manajemen Pegawai'] = [
            ['route' => 'employees.index', 'icon' => 'users-2', 'label' => 'Data Pegawai', 'color' => 'bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400'],
            ['route' => 'employees.index', 'params' => ['tab' => 'mutations'], 'icon' => 'arrow-left-right', 'label' => 'Mutasi Unit', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'],
            ['route' => 'employees.documents.index', 'icon' => 'folder-open', 'label' => 'Dokumen Pegawai', 'color' => 'bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400'],
            ['route' => 'performance-reports.index', 'icon' => 'bar-chart-2', 'label' => 'Rapor Kinerja', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'],
            ['route' => 'employee-evaluations.index', 'icon' => 'clipboard-list', 'label' => 'Evaluasi Pegawai', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400'],
        ];

        $groups['Presensi & Jadwal'] = [
            ['route' => 'attendance-logs.index', 'icon' => 'calendar-days', 'label' => 'Presensi', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'],
            ['route' => 'attendance-history.index', 'icon' => 'history', 'label' => 'Riwayat', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ['route' => 'attendance-percentage-reports.index', 'icon' => 'pie-chart', 'label' => 'Persentase', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400'],
            ['route' => 'leave-approvals.index', 'icon' => 'clipboard-check', 'label' => 'Izin & Cuti', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'],
            ['route' => 'leave-types.index', 'icon' => 'tags', 'label' => 'Tipe Izin', 'color' => 'bg-orange-50 dark:bg-orange-950/50 text-orange-600 dark:text-orange-400'],
            ['route' => 'working-shifts.index', 'icon' => 'clock', 'label' => 'Shift Kerja', 'color' => 'bg-cyan-50 dark:bg-cyan-950/50 text-cyan-600 dark:text-cyan-400'],
            ['route' => 'employee-working-shifts.index', 'icon' => 'calendar-clock', 'label' => 'Jadwal', 'color' => 'bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400'],
            ['route' => 'picket-schedules.index', 'icon' => 'zap', 'label' => 'Piket Unit', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'],
            ['route' => 'holidays.index', 'icon' => 'calendar-heart', 'label' => 'Hari Libur', 'color' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400'],
        ];

        $groups['Penggajian & Layanan'] = [
            ['route' => 'bonus-reports.index', 'icon' => 'award', 'label' => 'Uang Hadir', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400'],
            ['route' => 'bonus-schemas.index', 'icon' => 'sliders', 'label' => 'Skema Bonus', 'color' => 'bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400'],
            ['route' => 'payslips.index', 'icon' => 'wallet', 'label' => 'Slip Gaji', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'],
            ['route' => 'cutoff-settings.index', 'icon' => 'scissors', 'label' => 'Cut-OFF', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-200'],
            ['route' => 'announcements.index', 'icon' => 'megaphone', 'label' => 'Pengumuman', 'color' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400'],
            ['route' => 'layanan-sdm.index', 'icon' => 'help-circle', 'label' => 'Layanan SDM', 'color' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400'],
        ];

        if ($user->hasRole('super_admin')) {
            $groups['Pengaturan Sistem'] = [
                ['route' => 'school-units.index', 'icon' => 'building-2', 'label' => 'API Unit', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                ['route' => 'zkteco-devices.index', 'icon' => 'cpu', 'label' => 'Mesin Absen', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                ['route' => 'settings.adms', 'icon' => 'network', 'label' => 'ADMS', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                ['route' => 'raw-attendance-logs.index', 'icon' => 'database', 'label' => 'Log Absensi', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                ['route' => 'users.index', 'icon' => 'user-cog', 'label' => 'Users', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                ['route' => 'settings.index', 'icon' => 'settings', 'label' => 'Setting App', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
                ['route' => 'employee-attendance-settings.index', 'icon' => 'smartphone', 'label' => 'Absen App', 'color' => 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400'],
                ['route' => 'online-users.index', 'icon' => 'activity', 'label' => 'User Online', 'color' => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400'],
                ['route' => 'system-logs.index', 'icon' => 'terminal', 'label' => 'Log Sistem', 'color' => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200'],
            ];
        }
    }

    $isCollapsible = !empty($collapsible);
@endphp

<div class="space-y-3">
    @foreach($groups as $groupTitle => $items)
        @if(!empty($items))
            @php
                $hasMore = $isCollapsible && count($items) > 4;
            @endphp
            <section @if($hasMore) x-data="{ expanded: false }" @endif
                     class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400 dark:text-zinc-400">{{ $groupTitle }}</h3>
                    @if($hasMore)
                        <button type="button"
                                @click="expanded = !expanded"
                                :aria-expanded="expanded.toString()"
                                class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#009846] dark:text-emerald-400 active:opacity-75 shrink-0">
                            <span x-text="expanded ? 'Tutup' : 'Lihat Semua'">Lihat Semua</span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" :class="expanded ? 'rotate-180' : ''"></i>
                        </button>
                    @endif
                </div>
                <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
                    @foreach($items as $item)
                        <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                           @if($hasMore && $loop->index >= 4) x-show="expanded" x-cloak @endif
                           class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <span class="w-11 h-11 rounded-2xl flex items-center justify-center {{ $item['color'] }}">
                                <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</div>
