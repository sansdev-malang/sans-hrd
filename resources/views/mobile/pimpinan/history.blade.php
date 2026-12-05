@php
    $dailyDetails = $report['daily_details'] ?? [];
    $todayDateStr = date('Y-m-d');
@endphp

<x-mobile-layout :title="'Riwayat & Uang Hadir'" :subtitle="$startDate->format('d M') . ' – ' . $endDate->format('d M Y')">
    <div class="p-4 space-y-4" x-data="{ selectedDay: null }">

        @include('mobile.pimpinan.partials.unit-switcher')

        <!-- MONTH PICKER CARD -->
        <form method="GET" action="{{ route('pimpinan.history') }}"
              class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex items-center justify-between gap-3 shadow-2xs">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="calendar" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Periode Cut-Off</span>
                    <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $startDate->format('d M') }} – {{ $endDate->format('d M Y') }}</span>
                </div>
            </div>
            <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                   class="h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-white">
        </form>

        @if(!$report)
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Data kehadiran belum tersedia karena akun belum ditautkan ke pegawai.
            </div>
        @else
            <!-- HERO BONUS CARD -->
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
                        <div class="text-sm font-extrabold">{{ $report['total_late_minutes'] ?? 0 }} Mnt</div>
                    </div>
                    <div>
                        <div class="text-[10px] text-emerald-100">Alpa</div>
                        <div class="text-sm font-extrabold">{{ $report['total_absent'] ?? 0 }} Hr</div>
                    </div>
                </div>
            </section>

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
                        $payload = [
                            'date_label' => $c->translatedFormat('l, d F Y'),
                            'status' => $isFuture && empty($detail['check_in']) ? 'Belum Terlaksana' : ($detail['status'] ?? '-'),
                            'shift' => $detail['shift_name'] ?? 'Reguler',
                            'jadwal' => (!empty($detail['shift_start']) && !empty($detail['shift_end'])) ? $detail['shift_start'] . ' – ' . $detail['shift_end'] : '-',
                            'check_in' => $detail['check_in'] ?? '-',
                            'check_out' => $detail['check_out'] ?? '-',
                            'late_minutes' => (int) ($detail['late_minutes'] ?? 0),
                            'is_picket' => !empty($detail['is_picket']),
                            'picket_area' => $detail['picket_area'] ?? '',
                            'bonus' => (int) ($detail['bonus_nominal'] ?? 0),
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
                                    Masuk {{ $detail['check_in'] ?? '-' }} • Pulang {{ $detail['check_out'] ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ ($detail['status'] ?? '') === 'Hadir' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400' : (($detail['status'] ?? '') === 'Alfa' ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-600' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300') }}">
                                {{ $isFuture && empty($detail['check_in']) ? 'Terjadwal' : ($detail['status'] ?? '-') }}
                            </span>
                            @if(!empty($detail['bonus_nominal']))
                                <div class="text-[11px] font-extrabold font-mono text-[#009846] dark:text-emerald-400 mt-1">
                                    +Rp {{ number_format($detail['bonus_nominal'], 0, ',', '.') }}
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
                        <span class="text-base font-extrabold font-mono text-slate-900 dark:text-white mt-1 block" x-text="selectedDay?.check_in"></span>
                    </div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 text-center">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Jam Pulang</span>
                        <span class="text-base font-extrabold font-mono text-slate-900 dark:text-white mt-1 block" x-text="selectedDay?.check_out"></span>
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
