@php
    \Carbon\Carbon::setLocale('id');
    $dailyDetails = $report['daily_details'] ?? [];
    $todayDateStr = \Carbon\Carbon::now('Asia/Jakarta')->format('Y-m-d');
    $nowCarbon = \Carbon\Carbon::now('Asia/Jakarta');
    $cutoffDateVal = (int) ($cutoffDate ?? \App\Models\Setting::get('payroll_cutoff_date', 25));
    $maxMonth = $nowCarbon->day > $cutoffDateVal
        ? $nowCarbon->copy()->startOfMonth()->addMonth()->format('Y-m')
        : $nowCarbon->format('Y-m');
    $monthStr = $month ?? $maxMonth;
    $monthCarbon = \Carbon\Carbon::parse($monthStr . '-01');
    $effectiveEnd = min($endDate->format('Y-m-d'), $todayDateStr);

    $prevMonthStr = $monthCarbon->copy()->subMonthNoOverflow()->format('Y-m');
    $nextMonthStr = $monthCarbon->copy()->addMonthNoOverflow()->format('Y-m');
    $baseQuery = array_filter(['unit_id' => request('unit_id')], fn($v) => $v !== null && $v !== '');
    $prevMonthUrl = route('pimpinan.history', array_merge($baseQuery, ['month' => $prevMonthStr]));
    $nextMonthUrl = route('pimpinan.history', array_merge($baseQuery, ['month' => $nextMonthStr]));

    $visibleDetails = collect($dailyDetails)
        ->filter(fn($det, $dateStr) => $dateStr >= $startDate->format('Y-m-d') && $dateStr <= $effectiveEnd)
        ->sortKeysDesc();

    $hadirCount = $visibleDetails->filter(function ($det) {
        $st = strtolower(trim((string) ($det['status'] ?? '')));
        return in_array($st, ['hadir', 'present', 'reward libur'], true) || !empty($det['is_reward']);
    })->count();
    $lateCount = $visibleDetails->filter(fn($det) => !empty($det['is_late']))->count();
    $izinCount = $visibleDetails->filter(function ($det) {
        $st = strtolower(trim((string) ($det['status'] ?? '')));
        return in_array($st, ['cuti/izin', 'izin', 'sakit', 'cuti'], true);
    })->count();
    $alfaCount = $visibleDetails->filter(function ($det) {
        $st = strtolower(trim((string) ($det['status'] ?? '')));
        return in_array($st, ['alpa', 'alfa', 'alpha', 'absent'], true);
    })->count();

    $empName = $context['employee']->name ?? ($report['employee']['name'] ?? auth()->user()->name);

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

<x-mobile-layout :title="'Presensi'" :subtitle="$empName">
    <div class="p-4 space-y-4"
         x-data="{
             selectedDay: null,
             currentMonth: @js($monthStr),
             maxMonth: @js($maxMonth),
             cutoffDateVal: @js($cutoffDateVal),
             unitId: @js(request('unit_id', '')),
             loadingList: false,
             fetchController: null,
             requestToken: 0,
             shiftMonthStr(ym, delta) {
                 const [y, m] = String(ym).split('-').map(Number);
                 const d = new Date(y, (m - 1) + delta, 1);
                 return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
             },
             formatMonthYearIndo(ym) {
                 const [y, m] = String(ym).split('-').map(Number);
                 const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                 return `${months[(m - 1)] || ''} ${y}`;
             },
             formatCutoffRangeIndo(ym) {
                 const [y, m] = String(ym).split('-').map(Number);
                 const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                 const startD = new Date(y, m - 2, this.cutoffDateVal + 1);
                 const endD = new Date(y, m - 1, this.cutoffDateVal);
                 return `Cut-off ${String(startD.getDate()).padStart(2, '0')} ${shortMonths[startD.getMonth()]} – ${String(endD.getDate()).padStart(2, '0')} ${shortMonths[endD.getMonth()]} ${endD.getFullYear()}`;
             },
             get prevMonthStr() { return this.shiftMonthStr(this.currentMonth, -1); },
             get nextMonthStr() { return this.shiftMonthStr(this.currentMonth, 1); },
             get isAtMaxMonth() { return this.currentMonth >= this.maxMonth; },
             buildMonthUrl(targetMonth) {
                 const url = new URL(@js(route('pimpinan.history')), window.location.origin);
                 if (this.unitId) url.searchParams.set('unit_id', String(this.unitId));
                 url.searchParams.set('month', targetMonth);
                 return url.toString();
             },
             async switchMonth(targetMonth) {
                 if (!targetMonth || targetMonth === this.currentMonth || targetMonth > this.maxMonth) return;
                 if (this.fetchController) {
                     this.fetchController.abort();
                 }
                 this.fetchController = new AbortController();
                 const myToken = ++this.requestToken;

                 this.currentMonth = targetMonth;
                 this.selectedDay = null;
                 this.loadingList = true;

                 const periodEl = document.getElementById('pimpinan-period-label');
                 const cutoffEl = document.getElementById('pimpinan-cutoff-range');
                 if (periodEl) periodEl.textContent = this.formatMonthYearIndo(targetMonth);
                 if (cutoffEl) cutoffEl.textContent = this.formatCutoffRangeIndo(targetMonth);

                 const targetUrl = this.buildMonthUrl(targetMonth);
                 window.history.replaceState({}, '', targetUrl);
                 try {
                     const res = await fetch(targetUrl, {
                         signal: this.fetchController.signal,
                         headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const html = await res.text();
                     if (myToken !== this.requestToken) return;
                     const doc = new DOMParser().parseFromString(html, 'text/html');
                     ['pimpinan-history-region', 'pimpinan-hero-bonus', 'pimpinan-hero-stats', 'pimpinan-period-label', 'pimpinan-cutoff-range'].forEach((id) => {
                         const nextEl = doc.getElementById(id);
                         const curEl = document.getElementById(id);
                         if (nextEl && curEl) curEl.innerHTML = nextEl.innerHTML;
                     });
                     if (typeof lucide !== 'undefined') lucide.createIcons();
                 } catch (e) {
                     if (e && e.name === 'AbortError') return;
                     window.location.href = targetUrl;
                     return;
                 } finally {
                     if (myToken === this.requestToken) {
                         this.loadingList = false;
                     }
                 }
             }
         }">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if(!$report)
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Data kehadiran belum tersedia karena akun belum ditautkan ke pegawai.
            </div>
        @else
            <!-- HERO BONUS CARD (ESTIMASI DI ATAS) -->
            <section class="rounded-3xl bg-gradient-to-br from-[#009846] to-emerald-700 text-white p-5 shadow-lg shadow-[#009846]/20">
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-100">Estimasi Uang Kehadiran</span>
                <div id="pimpinan-hero-bonus" class="text-2xl font-extrabold font-mono mt-1">Rp {{ number_format($report['bonus_nominal'] ?? 0, 0, ',', '.') }}</div>
                <div id="pimpinan-hero-stats" class="grid grid-cols-4 gap-2 mt-4 pt-3 border-t border-white/15 text-center">
                    <div>
                        <div class="text-[10px] text-emerald-100">Hadir</div>
                        <div class="text-sm font-extrabold">{{ $hadirCount }} Hr</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-100">Terlambat</div>
                        <div class="text-sm font-extrabold">{{ $lateCount }} Kali</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-100">Izin</div>
                        <div class="text-sm font-extrabold">{{ $izinCount }} Hr</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-100">Alpa</div>
                        <div class="text-sm font-extrabold">{{ $alfaCount }} Hr</div>
                    </div>
                </div>
            </section>
        @endif

        <!-- CLEAN PERIOD SWITCHER (TANPA DROPDOWN) -->
        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-2 flex items-center justify-between gap-2 shadow-2xs">
            <a href="{{ $prevMonthUrl }}" data-no-loader
               :href="buildMonthUrl(prevMonthStr)"
               @click.prevent="switchMonth(prevMonthStr)"
               class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-all shrink-0"
               aria-label="Periode Sebelumnya">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <div class="flex-1 min-w-0 text-center px-2 select-none">
                <div id="pimpinan-period-label" class="text-sm font-extrabold text-slate-900 dark:text-white leading-tight">{{ $monthCarbon->translatedFormat('F Y') }}</div>
                <div id="pimpinan-cutoff-range" class="text-[11px] font-medium text-slate-500 dark:text-zinc-400 mt-0.5 truncate">Cut-off {{ $startDate->translatedFormat('d M') }} – {{ $endDate->translatedFormat('d M Y') }}</div>
            </div>
            <a href="{{ $nextMonthUrl }}" data-no-loader
               :href="buildMonthUrl(nextMonthStr)"
               @click.prevent="if (!isAtMaxMonth) switchMonth(nextMonthStr)"
               x-show="!isAtMaxMonth"
               @if($monthStr >= $maxMonth) style="display: none;" @endif
               class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-all shrink-0"
               aria-label="Periode Berikutnya">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
            <span x-show="isAtMaxMonth"
                  @if($monthStr < $maxMonth) style="display: none;" @endif
                  class="w-10 h-10 rounded-xl bg-slate-50 dark:bg-zinc-900/50 border border-slate-100 dark:border-zinc-800/80 flex items-center justify-center text-slate-300 dark:text-zinc-600 cursor-not-allowed shrink-0">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </span>
        </div>

        @if($report)
            <!-- DAILY FEED LIST (HARI INI DI ATAS, TANPA TANGGAL BELUM TERLAKSANA) -->
            <section class="space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Rincian Harian</h3>
                    <span class="text-[11px] text-slate-400">Tap tanggal untuk detail</span>
                </div>

                <!-- LIST-ONLY SKELETON -->
                <div id="pimpinan-history-skeleton" x-show="loadingList" x-cloak class="space-y-2.5">
                    @for($sk = 0; $sk < 4; $sk++)
                        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 flex items-center justify-between gap-3 animate-pulse">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-11 h-11 rounded-2xl bg-slate-200 dark:bg-zinc-800 shrink-0"></div>
                                <div class="space-y-2 flex-1 min-w-0">
                                    <div class="h-3.5 w-28 rounded bg-slate-200 dark:bg-zinc-800"></div>
                                    <div class="h-3 w-40 rounded bg-slate-100 dark:bg-zinc-800/70"></div>
                                </div>
                            </div>
                            <div class="space-y-2 text-right shrink-0">
                                <div class="h-4 w-14 rounded-full bg-slate-200 dark:bg-zinc-800 ml-auto"></div>
                                <div class="h-3 w-16 rounded bg-slate-100 dark:bg-zinc-800/70 ml-auto"></div>
                            </div>
                        </div>
                    @endfor
                </div>

                <div id="pimpinan-history-region" x-show="!loadingList" class="space-y-2.5">
                    @forelse($visibleDetails as $dateStr => $detail)
                        @php
                            $c = \Carbon\Carbon::parse($dateStr);
                            $isToday = $dateStr === $todayDateStr;
                            $isPicket = !empty($detail['is_picket']);
                            $dailyBonus = (int) ($detail['bonus_nominal'] ?? 0);
                            $inColorKey = $detail['check_in_color'] ?? (!empty($detail['is_red_late']) ? 'rose' : (!empty($detail['is_late']) ? 'orange' : ((!empty($detail['check_in']) && preg_match('/^\d{2}:\d{2}/', (string)$detail['check_in'])) ? 'emerald' : 'slate')));
                            $outColorKey = $detail['check_out_color'] ?? (!empty($detail['is_early_checkout']) ? 'rose' : 'slate');
                            $inClass = $inColorMap[$inColorKey] ?? $inColorMap['slate'];
                            $outClass = $outColorMap[$outColorKey] ?? $outColorMap['slate'];
                            $rawSt = (string) ($detail['status'] ?? '-');
                            $stLower = strtolower(trim($rawSt));
                            $statusLabel = $stLower === 'alpha' ? 'Alpa' : $rawSt;
                            $isOffDay = in_array($stLower, ['off', 'libur', 'libur nasional', 'hari libur', 'weekend'], true)
                                && empty($detail['check_in'])
                                && empty($detail['check_out'])
                                && $dailyBonus <= 0;
                            $showDailyNominal = $dailyBonus > 0 || (!$isOffDay && !in_array($stLower, ['pending', 'terjadwal'], true));
                            $holidayTitle = trim((string) ($detail['holiday_name'] ?? ''));
                            $offTitle = $holidayTitle !== ''
                                ? $holidayTitle
                                : ($c->isSunday() ? 'Hari Libur Mingguan (OFF)' : 'Jadwal Libur / OFF');
                            $offDescription = $holidayTitle !== ''
                                ? 'Hari libur nasional / bersama. Tidak ada aktivitas presensi yang dijadwalkan.'
                                : ($c->isSunday()
                                    ? 'Hari istirahat rutin mingguan sesuai kalender kerja. Tidak ada jadwal presensi pada tanggal ini.'
                                    : 'Anda tidak memiliki jadwal shift aktif pada tanggal ini (OFF).');

                            $payload = [
                                'date_label' => $c->translatedFormat('l, d F Y'),
                                'status' => $statusLabel,
                                'is_off' => $isOffDay,
                                'off_title' => $offTitle,
                                'off_description' => $offDescription,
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
                                class="w-full text-left bg-white dark:bg-zinc-900 border {{ $isPicket ? 'border-amber-400 dark:border-amber-500/70' : ($isToday ? 'border-emerald-300 dark:border-emerald-800' : 'border-slate-200/80 dark:border-zinc-800') }} rounded-2xl p-3.5 flex items-center justify-between gap-3 active:scale-[0.98] transition-all shadow-2xs">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-2xl flex flex-col items-center justify-center shrink-0 {{ $c->isSunday() ? 'bg-rose-50 dark:bg-rose-950/30 text-rose-600' : 'bg-slate-100 dark:bg-zinc-800 text-slate-800 dark:text-white' }}">
                                    <span class="text-[9px] font-bold uppercase leading-none">{{ $c->translatedFormat('D') }}</span>
                                    <span class="text-sm font-extrabold leading-tight mt-0.5">{{ $c->format('d') }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $c->translatedFormat('d M Y') }}</span>
                                        @if($isToday)
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold">Hari Ini</span>
                                        @endif
                                        @if($isPicket)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-[9px] font-extrabold">Piket</span>
                                        @endif
                                    </div>
                                    @if($isOffDay)
                                        <div class="text-[11px] text-slate-400 dark:text-zinc-500 mt-0.5 truncate">{{ $offTitle }}</div>
                                    @else
                                        <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5 font-mono">
                                            Masuk <span class="{{ $inClass }}">{{ $detail['check_in'] ?? '-' }}</span>
                                            • Pulang <span class="{{ $outClass }}">{{ $detail['check_out'] ?? '-' }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ in_array($stLower, ['hadir', 'present', 'reward libur'], true) ? 'bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400' : (in_array($stLower, ['cuti/izin', 'izin', 'sakit', 'cuti'], true) ? 'bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300' : (in_array($stLower, ['alpa', 'alfa', 'alpha', 'absent'], true) ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300')) }}">
                                    {{ $statusLabel }}
                                </span>
                                @if($showDailyNominal)
                                    <div class="text-[11px] font-extrabold font-mono mt-1 {{ $dailyBonus > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-400 dark:text-zinc-500' }}">
                                        {{ $dailyBonus > 0 ? '+Rp ' . number_format($dailyBonus, 0, ',', '.') : 'Rp 0' }}
                                    </div>
                                @endif
                            </div>
                        </button>
                    @empty
                        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                            Belum ada catatan kehadiran hingga hari ini pada periode ini.
                        </div>
                    @endforelse
                </div>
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

                <div x-show="selectedDay?.is_off" class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 p-4 flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/60 dark:border-emerald-900/50 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="calendar-off" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0 space-y-1">
                        <p class="text-xs font-extrabold text-slate-900 dark:text-white" x-text="selectedDay?.off_title"></p>
                        <p class="text-[11px] leading-relaxed text-slate-500 dark:text-zinc-400" x-text="selectedDay?.off_description"></p>
                    </div>
                </div>

                <div x-show="!selectedDay?.is_off" class="space-y-4">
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
    </div>
</x-mobile-layout>
