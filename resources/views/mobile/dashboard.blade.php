@php
    $authUser = auth()->user();
    $hrdSubtitle = $authUser?->centralEmployee?->position
        ?: match ($authUser?->role) {
            'super_admin', 'superadmin' => 'Super Admin',
            'hrd' => 'HRD',
            default => ucwords(str_replace('_', ' ', (string) ($authUser?->role ?? 'Admin'))),
        };
    $unitStats = $unitStats ?? [];
    $attendanceRateAll = $employeesCount > 0 ? round(($hadir / $employeesCount) * 100) : 0;
@endphp

<x-mobile-layout :title="'Beranda'" :subtitle="$hrdSubtitle">
    <div class="p-4 space-y-4" data-ajax-scope>

        <!-- HERO ATTENDANCE SUMMARY CARD -->
        <section data-ajax-sync="hero"
                 x-data="{
                     clock: '{{ now('Asia/Jakarta')->format('H:i:s') }}',
                     init() {
                         setInterval(() => {
                             const now = new Date();
                             this.clock = now.toLocaleTimeString('id-ID', { hour12: false, timeZone: 'Asia/Jakarta' }).replace(/\./g, ':');
                         }, 1000);
                     }
                 }"
                 class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-5 shadow-lg shadow-[#009846]/20">
            <div class="absolute -right-8 -top-8 w-36 h-36 rounded-full bg-white/10"></div>

            <div class="flex items-center justify-between gap-2 relative">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100 leading-tight">Kehadiran Seluruh Unit</span>
                <div class="shrink-0">
                    @include('mobile.partials.date-stepper', [
                        'action' => route('dashboard'),
                        'name' => 'date',
                        'value' => $date,
                        'variant' => 'hero',
                    ])
                </div>
            </div>

            <div class="flex items-end justify-between gap-3 relative mt-2.5">
                <div class="min-w-0">
                    <div class="text-3xl font-extrabold leading-none tracking-tight">{{ $attendanceRateAll }}%</div>
                    <div class="text-xs font-semibold text-emerald-100 mt-1.5 whitespace-nowrap">{{ $hadir }} / {{ $employeesCount }} Pegawai</div>
                </div>
                <div class="text-right shrink-0">
                    <div class="text-xl font-extrabold font-mono tracking-tight leading-none" x-text="clock"></div>
                    <div class="text-[10px] text-emerald-100 font-semibold mt-1">WIB &bull; {{ now('Asia/Jakarta')->translatedFormat('d M') }}</div>
                </div>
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

        @include('partials.mobile-pwa-card', ['pwaFallbackName' => 'SANS HRD'])

        <!-- QUICK SHORTCUTS (MAX 4, TANPA LIHAT SEMUA) -->
        <section class="space-y-2.5">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Layanan Cepat</h2>
            </div>
            <div class="grid grid-cols-4 gap-2">
                <a href="{{ route('employees.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center">
                        <i data-lucide="users" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Pegawai</span>
                </a>
                <a href="{{ route('leave-approvals.index') }}" class="relative bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="relative w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <i data-lucide="file-check-2" class="w-4 h-4"></i>
                        @if(($pendingLeavesCount ?? 0) > 0)
                            <span class="absolute -top-1.5 -right-1.5 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-extrabold flex items-center justify-center">
                                {{ $pendingLeavesCount > 9 ? '9+' : $pendingLeavesCount }}
                            </span>
                        @endif
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Izin Cuti</span>
                </a>
                <a href="{{ route('attendance-logs.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-teal-50 dark:bg-teal-950/50 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                        <i data-lucide="calendar-days" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Presensi</span>
                </a>
                <a href="{{ route('payslips.index') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                        <i data-lucide="wallet" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Slip Gaji</span>
                </a>
            </div>
        </section>

        <!-- PER-CATEGORY MENUS (MAX 4 PER KATEGORI + LIHAT SEMUA JIKA > 4) -->
        @include('mobile.partials.all-menus-groups', ['collapsible' => true])

        <!-- STATISTIK PER UNIT (GRID 2 KOLOM) -->
        <section data-ajax-results class="space-y-2">
            <h2 class="px-1 text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Kehadiran Per Unit</h2>
            <div class="grid grid-cols-2 gap-2.5">
                @foreach($unitStats as $unitName => $st)
                    @php $rate = $st['total'] > 0 ? round(($st['hadir'] / $st['total']) * 100) : 0; @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 shadow-2xs space-y-2">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-xs font-extrabold text-slate-900 dark:text-white uppercase truncate">{{ $unitName }}</span>
                            <span class="text-xs font-extrabold text-[#009846] dark:text-emerald-400 shrink-0">{{ $rate }}%</span>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                            <div class="h-full rounded-full bg-[#009846]" style="width: {{ $rate }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[10px] font-bold text-slate-500 dark:text-zinc-400">
                            <span>H:<strong class="text-slate-900 dark:text-white">{{ $st['hadir'] }}</strong></span>
                            <span>I:<strong class="text-amber-600 dark:text-amber-400">{{ $st['izin'] + $st['sakit'] }}</strong></span>
                            <span>A:<strong class="text-rose-600 dark:text-rose-400">{{ $st['alpa'] }}</strong></span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- PENGAJUAN IZIN TERBARU -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Izin / Cuti Terbaru</h2>
                <a href="{{ route('leave-approvals.index') }}" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                    <span>Kelola</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
            <div class="space-y-2">
                @forelse($recentLeaves as $leave)
                    @php
                        $lvStatus = (string) ($leave->status ?? 'Pending');
                        $lvMeta = match ($lvStatus) {
                            'Approved' => [
                                'label' => 'Disetujui',
                                'icon' => 'check-circle-2',
                                'iconWrap' => 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400',
                                'pill' => 'bg-emerald-100/80 text-[#007a38] dark:bg-emerald-950/70 dark:text-emerald-300',
                            ],
                            'Rejected' => [
                                'label' => 'Ditolak',
                                'icon' => 'x-circle',
                                'iconWrap' => 'bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400',
                                'pill' => 'bg-rose-100/90 text-rose-700 dark:bg-rose-950/70 dark:text-rose-300',
                            ],
                            default => [
                                'label' => 'Menunggu',
                                'icon' => 'clock',
                                'iconWrap' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400',
                                'pill' => 'bg-amber-100/90 text-amber-700 dark:bg-amber-950/70 dark:text-amber-300',
                            ],
                        };
                        $lvDate = \Carbon\Carbon::parse($leave->start_date)->translatedFormat('d M');
                    @endphp
                    <a href="{{ route('leave-approvals.index') }}" class="flex items-center gap-3 p-3 rounded-2xl bg-slate-50/90 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800/90 active:scale-[0.99] transition-transform">
                        <span class="w-9 h-9 rounded-xl {{ $lvMeta['iconWrap'] }} flex items-center justify-center shrink-0">
                            <i data-lucide="{{ $lvMeta['icon'] }}" class="w-4 h-4"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $leave->employee_name ?? 'Pegawai' }}</p>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase tracking-wide shrink-0 {{ $lvMeta['pill'] }}">
                                    {{ $lvMeta['label'] }}
                                </span>
                            </div>
                            <div class="flex items-center gap-1.5 mt-1 text-[10.5px] text-slate-500 dark:text-zinc-400 min-w-0">
                                <span class="px-1.5 py-0.5 rounded-md bg-slate-200/70 dark:bg-zinc-800 text-[9.5px] font-extrabold text-slate-700 dark:text-zinc-300 uppercase shrink-0">{{ $leave->schoolUnit->name ?? '-' }}</span>
                                <span class="truncate">{{ $leave->type }}</span>
                                <span class="shrink-0 text-slate-300 dark:text-zinc-600">&bull;</span>
                                <span class="font-semibold text-slate-500 dark:text-zinc-400 shrink-0">{{ $lvDate }}</span>
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="py-5 text-center space-y-1.5">
                        <span class="w-10 h-10 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                            <i data-lucide="file-check-2" class="w-4 h-4"></i>
                        </span>
                        <p class="text-xs text-slate-400 dark:text-zinc-500">Belum ada pengajuan izin terbaru.</p>
                    </div>
                @endforelse
            </div>
        </section>

        <!-- PENGUMUMAN TERBARU -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pengumuman</h2>
                <a href="{{ route('announcements.index') }}" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                    <span>Semua</span>
                    <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>
            <div class="space-y-2.5">
                @forelse($latestAnnouncements as $ann)
                    @include('mobile.partials.announcement-card', ['ann' => $ann, 'compact' => true])
                @empty
                    <div class="py-5 text-center space-y-1.5">
                        <span class="w-10 h-10 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                            <i data-lucide="megaphone" class="w-4 h-4"></i>
                        </span>
                        <p class="text-xs text-slate-400 dark:text-zinc-500">Belum ada pengumuman terbaru.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</x-mobile-layout>
