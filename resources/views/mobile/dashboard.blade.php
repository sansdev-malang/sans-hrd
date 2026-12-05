@php
    $unitStats = [];
    foreach ($sdEmployees as $emp) {
        $empId = $emp['id'];
        $unitId = $emp['unit_id'] ?? 0;
        $unitName = $emp['unit_name'] ?? 'Lainnya';
        $key = "{$unitId}_{$empId}";
        if (!isset($unitStats[$unitName])) {
            $unitStats[$unitName] = ['total' => 0, 'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alpa' => 0];
        }
        $unitStats[$unitName]['total']++;
        if (isset($attendanceMap[$key])) {
            $st = $attendanceMap[$key]['status'] ?? '';
            if (in_array($st, ['Present', 'Late'], true)) $unitStats[$unitName]['hadir']++;
            elseif (in_array($st, ['Sick', 'Sakit'], true)) $unitStats[$unitName]['sakit']++;
            elseif (in_array($st, ['Leave', 'Permit'], true)) $unitStats[$unitName]['izin']++;
            else $unitStats[$unitName]['alpa']++;
        } else {
            $unitStats[$unitName]['alpa']++;
        }
    }
    $attendanceRateAll = $employeesCount > 0 ? round(($hadir / $employeesCount) * 100) : 0;
@endphp

<x-mobile-layout :title="setting('app_name', 'SAANS HRD')" :subtitle="'Ringkasan • ' . \Carbon\Carbon::parse($date)->translatedFormat('d M Y')">
    <div class="p-4 space-y-4">

        <!-- HERO ATTENDANCE SUMMARY CARD -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-5 shadow-lg shadow-[#009846]/20">
            <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-white/10"></div>
            <div class="flex items-start justify-between gap-3 relative">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Kehadiran Seluruh Unit</span>
                    <div class="flex items-baseline gap-2 mt-1">
                        <span class="text-3xl font-extrabold">{{ $attendanceRateAll }}%</span>
                        <span class="text-xs font-semibold text-emerald-100">{{ $hadir }} / {{ $employeesCount }} Pegawai</span>
                    </div>
                </div>
                <form method="GET" action="{{ route('dashboard') }}" class="shrink-0">
                    <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()"
                           class="h-9 px-2.5 rounded-xl bg-white/15 border border-white/25 text-white text-xs font-bold backdrop-blur-xs">
                </form>
            </div>

            <div class="relative w-full h-2 rounded-full bg-white/20 mt-3 overflow-hidden">
                <div class="h-full rounded-full bg-[#9fe870] transition-all duration-500" style="width: {{ $attendanceRateAll }}%"></div>
            </div>

            <div class="relative grid grid-cols-4 gap-2 mt-4 pt-3 border-t border-white/15 text-center">
                <div>
                    <span class="block text-[10px] text-emerald-100">Hadir</span>
                    <span class="text-sm font-extrabold font-mono">{{ $hadir }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Sakit</span>
                    <span class="text-sm font-extrabold font-mono">{{ $sakit }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Izin</span>
                    <span class="text-sm font-extrabold font-mono">{{ $izin }}</span>
                </div>
                <div>
                    <span class="block text-[10px] text-emerald-100">Alpa</span>
                    <span class="text-sm font-extrabold font-mono">{{ $alpa }}</span>
                </div>
            </div>
        </section>

        <!-- PLAY STORE QUICK LAUNCHER GRID (4x2) -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Layanan Cepat</h2>
                <a href="{{ route('mobile.menu') }}" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Lihat Semua</a>
            </div>
            <div class="grid grid-cols-4 gap-y-4 gap-x-2 text-center">
                <a href="{{ route('employees.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="w-11 h-11 rounded-2xl bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Pegawai</span>
                </a>
                <a href="{{ route('employees.index', ['tab' => 'mutations']) }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="w-11 h-11 rounded-2xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                        <i data-lucide="arrow-left-right" class="w-5 h-5"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Mutasi</span>
                </a>
                <a href="{{ route('leave-approvals.index') }}" class="relative flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="relative w-11 h-11 rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <i data-lucide="file-check-2" class="w-5 h-5"></i>
                        @if(($pendingLeavesCount ?? 0) > 0)
                            <span class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center">
                                {{ $pendingLeavesCount > 9 ? '9+' : $pendingLeavesCount }}
                            </span>
                        @endif
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Izin Cuti</span>
                </a>
                <a href="{{ route('attendance-logs.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="w-11 h-11 rounded-2xl bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                        <i data-lucide="scan-face" class="w-5 h-5"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Kehadiran</span>
                </a>
                <a href="{{ route('bonus-reports.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-400 flex items-center justify-center">
                        <i data-lucide="wallet" class="w-5 h-5"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Uang Hadir</span>
                </a>
                <a href="{{ route('employees.diplomas') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="w-11 h-11 rounded-2xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                        <i data-lucide="file-badge" class="w-5 h-5"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Ijazah PDF</span>
                </a>
                <a href="{{ route('employee-working-shifts.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                        <i data-lucide="calendar-clock" class="w-5 h-5"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Jadwal Shift</span>
                </a>
                <a href="{{ route('payslips.index') }}" class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                    <span class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 flex items-center justify-center">
                        <i data-lucide="receipt" class="w-5 h-5"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Slip Gaji</span>
                </a>
            </div>
        </section>

        <!-- HORIZONTAL CAROUSEL: STATISTIK PER UNIT -->
        <section class="space-y-2">
            <h2 class="px-1 text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Kehadiran Per Unit</h2>
            <div class="flex gap-3 overflow-x-auto no-scrollbar snap-x pb-1">
                @foreach($unitStats as $unitName => $st)
                    @php $rate = $st['total'] > 0 ? round(($st['hadir'] / $st['total']) * 100) : 0; @endphp
                    <div class="snap-start shrink-0 w-52 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 shadow-2xs space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold text-slate-900 dark:text-white uppercase">{{ $unitName }}</span>
                            <span class="text-xs font-extrabold text-[#009846] dark:text-emerald-400">{{ $rate }}%</span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                            <div class="h-full rounded-full bg-[#009846]" style="width: {{ $rate }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 dark:text-zinc-400">
                            <span>Hadir: <strong class="text-slate-900 dark:text-white">{{ $st['hadir'] }}</strong></span>
                            <span>Izin: <strong class="text-amber-600">{{ $st['izin'] + $st['sakit'] }}</strong></span>
                            <span>Alpa: <strong class="text-rose-600">{{ $st['alpa'] }}</strong></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- PENGAJUAN IZIN TERBARU -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Izin / Cuti Terbaru</h2>
                <a href="{{ route('leave-approvals.index') }}" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Kelola</a>
            </div>
            <div class="space-y-2.5">
                @forelse($recentLeaves as $leave)
                    <a href="{{ route('leave-approvals.index') }}" class="block p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 active:scale-[0.98] transition-transform">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $leave->employee_name ?? 'Pegawai' }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                    {{ $leave->schoolUnit->name ?? '-' }} • {{ $leave->type }} ({{ \Carbon\Carbon::parse($leave->start_date)->format('d M') }})
                                </p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $leave->status === 'Pending' ? 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' : ($leave->status === 'Approved' ? 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-rose-100 text-rose-600') }}">
                                {{ $leave->status }}
                            </span>
                        </div>
                    </a>
                @empty
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada pengajuan izin terbaru.</p>
                @endforelse
            </div>
        </section>

        <!-- PENGUMUMAN TERBARU -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pengumuman</h2>
                <a href="{{ route('announcements.index') }}" class="text-[11px] font-bold text-[#009846] dark:text-emerald-400">Semua</a>
            </div>
            <div class="space-y-2.5">
                @forelse($latestAnnouncements as $ann)
                    <a href="{{ route('announcements.show', $ann) }}" class="block p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 active:scale-[0.98] transition-transform">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $ann->title }}</span>
                            <span class="text-[9px] font-extrabold uppercase px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 shrink-0">{{ $ann->category }}</span>
                        </div>
                        <p class="text-[10px] text-slate-400 mt-1">{{ $ann->publish_date ? $ann->publish_date->format('d M Y') : $ann->created_at->format('d M Y') }}</p>
                    </a>
                @empty
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada pengumuman.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-mobile-layout>
