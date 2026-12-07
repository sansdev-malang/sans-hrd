@php
    \Carbon\Carbon::setLocale('id');
    $dailyDetails = $report['daily_details'] ?? [];
    $todayDateStr = date('Y-m-d');
    $monthCarbon = \Carbon\Carbon::parse(($month ?? date('Y-m')) . '-01');
    $prevMonthUrl = route('pimpinan.history', array_merge(request()->query(), ['month' => $monthCarbon->copy()->subMonthNoOverflow()->format('Y-m')]));
    $nextMonthUrl = route('pimpinan.history', array_merge(request()->query(), ['month' => $monthCarbon->copy()->addMonthNoOverflow()->format('Y-m')]));

    $inColorMap = [
        'rose' => 'text-rose-600 dark:text-rose-400 font-extrabold',
        'orange' => 'text-orange-600 dark:text-amber-400 font-extrabold',
        'emerald' => 'text-emerald-600 dark:text-emerald-400 font-extrabold',
        'slate' => 'text-slate-500 dark:text-zinc-400',
    ];
    $outColorMap = [
        'rose' => 'text-rose-600 dark:text-rose-400 font-extrabold',
        'slate' => 'text-slate-500 dark:text-zinc-400',
    ];
@endphp

<x-mobile-layout :title="'Presensi'" :subtitle="$startDate->translatedFormat('d M') . ' – ' . $endDate->translatedFormat('d M Y')">
    <div class="p-4 space-y-4" x-data="{ selectedDay: null }">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if(!$report)
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Data kehadiran belum tersedia karena akun belum ditautkan ke pegawai.
            </div>
        @else
            <!-- HERO BONUS CARD (ESTIMASI DI ATAS) -->
            <section class="rounded-3xl bg-gradient-to-br from-[#009846] to-emerald-700 text-white p-5 shadow-lg shadow-[#009846]/20">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-100">Estimasi Uang Kehadiran</span>
                <div class="text-2xl font-extrabold font-mono mt-1">Rp {{ number_format($report['bonus_nominal'] ?? 0, 0, ',', '.') }}</div>
                <div class="grid grid-cols-3 gap-2 mt-4 pt-3 border-t border-white/15 text-center">
                    <div>
                        <div class="text-[10px] text-emerald-100">Hadir</div>
                        <div class="text-sm font-extrabold">{{ $report['total_present'] ?? 0 }} Hr</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-100">Terlambat</div>
                        <div class="text-sm font-extrabold">{{ $report['total_late_count'] ?? 0 }} Kali</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-100">Alpa</div>
                        <div class="text-sm font-extrabold">{{ $report['total_absent'] ?? 0 }} Hr</div>
                    </div>
                </div>
            </section>
        @endif

        <!-- MONTH PICKER CARD (DI BAWAH ESTIMASI) -->
        <form method="GET" action="{{ route('pimpinan.history') }}"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 space-y-2.5 shadow-2xs">
            @if(request()->filled('unit_id'))
                <input type="hidden" name="unit_id" value="{{ request('unit_id') }}">
            @endif
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Periode Cut-Off</span>
                </div>
                <span class="text-xs font-extrabold text-slate-800 dark:text-slate-100 text-right">{{ $startDate->translatedFormat('d M') }} – {{ $endDate->translatedFormat('d M Y') }}</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ $prevMonthUrl }}" data-nav-title="Presensi"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-transform shrink-0"
                   aria-label="Periode Sebelumnya">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
                <input type="month" name="month" value="{{ $month }}" data-loading-title="Presensi"
                       onchange="window.showMobilePageSkeleton?.('Presensi'); this.form.submit()"
                       class="flex-1 min-w-0 h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white text-center">
                <a href="{{ $nextMonthUrl }}" data-nav-title="Presensi"
                   class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-transform shrink-0"
                   aria-label="Periode Berikutnya">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            </div>
        </form>

        @if($report)
            <!-- DAILY FEED LIST (TAP FOR BOTTOM SHEET DETAIL) -->
            <section class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Rincian Harian</h3>
                    <span class="text-[11px] text-slate-400">Tap tanggal untuk detail</span>
                </div>

                @foreach($dailyDetails as $dateStr => $detail)
                    @php
                        $c = \Carbon\Carbon::parse($dateStr);
                        $isFuture = $dateStr > $todayDateStr;
                        $isPicket = !empty($detail['is_picket']) && !$isFuture;
                        $dailyBonus = (int) ($detail['bonus_nominal'] ?? 0);
                        $inColorKey = $detail['check_in_color'] ?? (!empty($detail['is_red_late']) ? 'rose' : (!empty($detail['is_late']) ? 'orange' : ((!empty($detail['check_in']) && preg_match('/^\d{2}:\d{2}/', (string)$detail['check_in'])) ? 'emerald' : 'slate')));
                        $outColorKey = $detail['check_out_color'] ?? (!empty($detail['is_early_checkout']) ? 'rose' : 'slate');
                        $inClass = $inColorMap[$inColorKey] ?? $inColorMap['slate'];
                        $outClass = $outColorMap[$outColorKey] ?? $outColorMap['slate'];
                        $statusLabel = $isFuture && empty($detail['check_in']) ? 'Terjadwal' : ($detail['status'] ?? '-');
                        $showDailyNominal = $dailyBonus > 0 || (!$isFuture && !in_array($statusLabel, ['Off', 'Libur', 'Pending', 'Terjadwal'], true));
                        $payload = [
                            'date_label' => $c->translatedFormat('l, d F Y'),
                            'status' => $isFuture && empty($detail['check_in']) ? 'Belum Terlaksana' : ($detail['status'] ?? '-'),
                            'shift' => $detail['shift_name'] ?? 'Reguler',
                            'jadwal' => (!empty($detail['shift_start']) && !empty($detail['shift_end'])) ? $detail['shift_start'] . ' – ' . $detail['shift_end'] : '-',
                            'check_in' => $detail['check_in'] ?? '-',
                            'check_out' => $detail['check_out'] ?? '-',
                            'check_in_color' => $inColorKey,
                            'check_out_color' => $outColorKey,
                            'is_late' => !empty($detail['is_late']),
                            'is_red_late' => !empty($detail['is_red_late']),
                            'late_minutes' => (int) ($detail['late_minutes'] ?? 0),
                            'is_early_checkout' => !empty($detail['is_early_checkout']),
                            'early_checkout_minutes' => (int) ($detail['early_checkout_minutes'] ?? 0),
                            'is_picket' => !empty($detail['is_picket']),
                            'picket_area' => $detail['picket_area'] ?? '',
                            'bonus' => $dailyBonus,
                        ];
                    @endphp
                    <button type="button" @click="selectedDay = @js($payload)"
                            class="w-full text-left bg-white dark:bg-zinc-900 border {{ $isPicket ? 'border-amber-400 dark:border-amber-500/70' : 'border-slate-200/80 dark:border-zinc-800' }} rounded-2xl p-3.5 flex items-center justify-between gap-3 active:scale-[0.98] transition-all shadow-2xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-11 h-11 rounded-2xl flex flex-col items-center justify-center shrink-0 {{ $c->isSunday() ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-600' : 'bg-slate-100 dark:bg-zinc-800 text-slate-800 dark:text-white' }}">
                                <span class="text-[9px] font-bold uppercase leading-none">{{ $c->translatedFormat('D') }}</span>
                                <span class="text-sm font-extrabold leading-tight mt-0.5">{{ $c->format('d') }}</span>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $c->translatedFormat('d M Y') }}</span>
                                    @if($isPicket)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-[9px] font-extrabold">Piket</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 font-mono">
                                    Masuk <span class="{{ $inClass }}">{{ $detail['check_in'] ?? '-' }}</span>
                                    • Pulang <span class="{{ $outClass }}">{{ $detail['check_out'] ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ in_array($statusLabel, ['Hadir', 'Present', 'Reward Libur'], true) ? 'bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400' : (in_array($statusLabel, ['Alfa', 'Absent'], true) ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300') }}">
                                {{ $statusLabel }}
                            </span>
                            @if($showDailyNominal)
                                <div class="text-[11px] font-extrabold font-mono mt-1 {{ $dailyBonus > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-zinc-500' }}">
                                    {{ $dailyBonus > 0 ? '+Rp ' . number_format($dailyBonus, 0, ',', '.') : 'Rp 0' }}
                                </div>
                            @endif
                        </div>
                    </button>
                @endforeach
            </section>
        @endif

        <!-- BOTTOM SHEET DETAIL -->
        <div x-show="selectedDay" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="selectedDay = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-[#009846] dark:text-emerald-400" x-text="selectedDay?.status"></span>
                        <h4 class="text-base font-extrabold text-slate-900 dark:text-white mt-0.5" x-text="selectedDay?.date_label"></h4>
                    </div>
                    <button type="button" @click="selectedDay = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3 flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700 dark:text-zinc-200" x-text="selectedDay?.shift"></span>
                    <span class="font-mono text-slate-500 dark:text-zinc-400" x-text="selectedDay?.jadwal"></span>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 text-center">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Jam Masuk</span>
                        <span class="text-base font-extrabold font-mono mt-1 block"
                              :class="{
                                  'text-rose-600 dark:text-rose-400': selectedDay?.check_in_color === 'rose',
                                  'text-orange-600 dark:text-amber-400': selectedDay?.check_in_color === 'orange',
                                  'text-emerald-600 dark:text-emerald-400': selectedDay?.check_in_color === 'emerald',
                                  'text-slate-900 dark:text-white': !selectedDay?.check_in_color || selectedDay?.check_in_color === 'slate'
                              }"
                              x-text="selectedDay?.check_in"></span>
                        <template x-if="selectedDay?.is_late && selectedDay?.late_minutes > 0">
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold"
                                  :class="selectedDay?.is_red_late ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'"
                                  x-text="'Terlambat ' + selectedDay.late_minutes + ' mnt'"></span>
                        </template>
                        <template x-if="!selectedDay?.is_late && selectedDay?.check_in_color === 'emerald'">
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">Tepat Waktu</span>
                        </template>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 text-center">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Jam Pulang</span>
                        <span class="text-base font-extrabold font-mono mt-1 block"
                              :class="selectedDay?.check_out_color === 'rose' ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-white'"
                              x-text="selectedDay?.check_out"></span>
                        <template x-if="selectedDay?.is_early_checkout && selectedDay?.early_checkout_minutes > 0">
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300"
                                  x-text="'Pulang awal ' + selectedDay.early_checkout_minutes + ' mnt'"></span>
                        </template>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#009846]/10 dark:bg-emerald-950/40 border border-[#009846]/25 p-3.5 flex items-center justify-between">
                    <span class="text-xs font-bold text-[#007a38] dark:text-emerald-300">Uang Kehadiran Hari Ini</span>
                    <span class="text-sm font-extrabold font-mono text-[#009846] dark:text-emerald-400" x-text="'Rp ' + Number(selectedDay?.bonus || 0).toLocaleString('id-ID')"></span>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
