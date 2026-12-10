@php
    $start = \Carbon\Carbon::parse($startDateReq);
    $end = \Carbon\Carbon::parse($endDateReq);
    $cycleDateData = [];
    $cursor = $start->copy();
    while ($cursor <= $end) {
        $cycleDateData[] = [
            'dateStr' => $cursor->format('Y-m-d'),
            'day' => (int) $cursor->format('d'),
            'dayOfWeek' => (int) $cursor->format('N'),
        ];
        $cursor->addDay();
    }
@endphp

<x-mobile-layout :title="'Data Kehadiran'" :subtitle="\Carbon\Carbon::parse($startDateReq)->format('d M') . ' – ' . \Carbon\Carbon::parse($endDateReq)->format('d M Y')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="mobileAttendanceViewer()">

        <!-- SEGMENTED SWITCH: DATA KEHADIRAN | UANG KEHADIRAN -->
        <div class="grid grid-cols-2 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold">
            <span class="h-9 rounded-xl flex items-center justify-center bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs">Data Kehadiran</span>
            <a href="{{ route('bonus-reports.index', request()->query()) }}" class="h-9 rounded-xl flex items-center justify-center text-slate-600 dark:text-zinc-300">Uang Kehadiran</a>
        </div>

        <!-- MONTH STEPPER + SEARCH -->
        @php
            \Carbon\Carbon::setLocale('id');
            $attLogDate = \Carbon\Carbon::parse($month . '-01');
            $attLogPrev = $attLogDate->copy()->subMonthNoOverflow()->format('Y-m');
            $attLogNext = $attLogDate->copy()->addMonthNoOverflow()->format('Y-m');
            $attLogQuery = array_filter(['unit_id' => request('unit_id'), 'search' => request('search')], fn ($v) => $v !== null && $v !== '');
        @endphp
        <div data-ajax-sync="stepper">
        @include('mobile.partials.period-stepper', [
            'label' => $attLogDate->translatedFormat('F Y'),
            'subtitle' => 'Siklus ' . $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y'),
            'prevUrl' => route('attendance-logs.index', array_merge($attLogQuery, ['month' => $attLogPrev])),
            'nextUrl' => route('attendance-logs.index', array_merge($attLogQuery, ['month' => $attLogNext])),
        ])
        </div>

        <form method="GET" action="{{ route('attendance-logs.index') }}" class="flex items-center gap-2">
            <span data-ajax-sync="search-hidden">
                <input type="hidden" name="month" value="{{ $month }}">
                @if(request('unit_id')) <input type="hidden" name="unit_id" value="{{ request('unit_id') }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <!-- UNIT HORIZONTAL CHIPS -->
        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a href="{{ route('attendance-logs.index', ['month' => $month, 'search' => request('search')]) }}"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ !request('unit_id') ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                Semua Unit
            </a>
            @foreach($schoolUnits as $su)
                <a href="{{ route('attendance-logs.index', ['month' => $month, 'unit_id' => $su->id, 'search' => request('search')]) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ (string) request('unit_id') === (string) $su->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    {{ $su->name }}
                </a>
            @endforeach
        </div>

        <!-- SUMMARY CARDS FEED -->
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($paginatedReports as $report)
                @php
                    $emp = $report['employee'] ?? [];
                    $empName = $emp['name'] ?? 'Pegawai';
                    $unitName = $emp['unit']['name'] ?? ($emp['unit_name'] ?? '-');
                    $todayDetail = $report['daily_details'][date('Y-m-d')] ?? null;
                @endphp
                <button type="button" @click='openCalendar(@json($report))'
                        class="w-full text-left bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs active:scale-[0.98] transition-transform space-y-2.5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-xs flex items-center justify-center shrink-0">
                                {{ strtoupper(substr($empName, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $empName }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $unitName }} • {{ $emp['position'] ?? '-' }}</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-extrabold font-mono text-[#009846] dark:text-emerald-400 shrink-0">
                            Rp {{ number_format($report['total_bonus_nominal'] ?? 0, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-zinc-800 text-[10px] font-bold">
                        <div class="flex items-center gap-2 text-slate-500">
                            <span>Hadir: <strong class="text-slate-800 dark:text-white">{{ $report['total_present'] ?? 0 }}</strong></span>
                            <span>Telat: <strong class="text-amber-600">{{ $report['total_late'] ?? 0 }}</strong></span>
                            <span>Alpa: <strong class="text-rose-600">{{ $report['total_absent'] ?? 0 }}</strong></span>
                        </div>
                        <span class="text-[#009846] dark:text-emerald-400">Tap kalender ›</span>
                    </div>
                </button>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Tidak ada data kehadiran pada filter ini.
                </div>
            @endforelse
        </div>

        @if($paginatedReports->hasPages())
            <div class="flex items-center justify-between pt-1">
                <a href="{{ $paginatedReports->appends(request()->query())->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $paginatedReports->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                <span class="text-[11px] font-bold text-slate-500">{{ $paginatedReports->currentPage() }} / {{ $paginatedReports->lastPage() }}</span>
                <a href="{{ $paginatedReports->appends(request()->query())->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$paginatedReports->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
            </div>
        @endif
        </div>

        <!-- BOTTOM SHEET KALENDER BULANAN PEGAWAI -->
        <div x-show="selectedReport" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="selectedReport = null; selectedDay = null" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-4 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[90vh] overflow-y-auto space-y-3.5">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="selectedReport?.employee?.name"></h3>
                        <p class="text-[11px] text-slate-500" x-text="'Periode ' + startStr + ' – ' + endStr + ' • Tap tanggal untuk detail'"></p>
                    </div>
                    <button type="button" @click="selectedReport = null; selectedDay = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-extrabold text-slate-400 uppercase">
                    <div>Sn</div><div>Sl</div><div>Rb</div><div>Km</div><div>Jm</div><div class="text-rose-400">Sb</div><div class="text-rose-500">Mg</div>
                </div>

                <div class="grid grid-cols-7 gap-1">
                    <template x-for="day in calendarDays" :key="day.dateStr">
                        <button type="button"
                                @click="if(day.isCurrentMonth) selectDay(day)"
                                :class="[
                                    day.isCurrentMonth ? 'bg-slate-50 dark:bg-zinc-950' : 'opacity-30 pointer-events-none',
                                    (selectedReport?.daily_details?.[day.dateStr]?.is_picket && day.dateStr <= todayDateStr) ? 'border-amber-400 ring-1 ring-amber-400/50' : 'border-slate-200/70 dark:border-zinc-800',
                                    selectedDay?.dateStr === day.dateStr ? 'ring-2 ring-[#009846]' : ''
                                ]"
                                class="aspect-square rounded-xl border p-1 flex flex-col items-center justify-between text-center active:scale-95 transition-transform">
                            <span class="text-[10px] font-extrabold text-slate-700 dark:text-zinc-200" x-text="day.day"></span>
                            <template x-if="selectedReport?.daily_details?.[day.dateStr]">
                                <span class="text-[9px] font-mono font-bold truncate max-w-full"
                                      :class="selectedReport.daily_details[day.dateStr].status === 'Hadir' ? (!selectedReport.daily_details[day.dateStr].check_in || selectedReport.daily_details[day.dateStr].is_late ? 'text-amber-600' : 'text-[#009846]') : (['Alpa', 'Alfa', 'Alpha'].includes(selectedReport.daily_details[day.dateStr].status) ? 'text-rose-500' : 'text-slate-400')"
                                      x-text="selectedReport.daily_details[day.dateStr].status === 'Hadir' ? (selectedReport.daily_details[day.dateStr].check_in || (selectedReport.daily_details[day.dateStr].check_out ? 'Pulang' : 'OK')) : selectedReport.daily_details[day.dateStr].status.substring(0,4)"></span>
                            </template>
                        </button>
                    </template>
                </div>

                <!-- SELECTED DAY DETAIL PANEL -->
                <template x-if="selectedDay">
                    <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3.5 space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-slate-900 dark:text-white" x-text="selectedDay.dateLabel"></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#009846]/12 text-[#009846]" x-text="selectedDay.status"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center pt-1">
                            <div class="p-2 rounded-xl bg-white dark:bg-zinc-900"><span class="block text-[9px] text-slate-400">Masuk</span><strong class="font-mono" x-text="selectedDay.check_in"></strong></div>
                            <div class="p-2 rounded-xl bg-white dark:bg-zinc-900"><span class="block text-[9px] text-slate-400">Pulang</span><strong class="font-mono" x-text="selectedDay.check_out"></strong></div>
                            <div class="p-2 rounded-xl bg-white dark:bg-zinc-900"><span class="block text-[9px] text-slate-400">Bonus</span><strong class="font-mono text-[#009846]" x-text="'Rp ' + Number(selectedDay.bonus || 0).toLocaleString('id-ID')"></strong></div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('mobileAttendanceViewer', () => ({
                selectedReport: null,
                selectedDay: null,
                todayDateStr: '{{ date('Y-m-d') }}',
                startStr: '{{ $start->format('d M Y') }}',
                endStr: '{{ $end->format('d M Y') }}',
                cycleDates: @json($cycleDateData),
                calendarDays: [],
                openCalendar(report) {
                    this.selectedReport = report;
                    this.selectedDay = null;
                    const firstDow = this.cycleDates.length ? this.cycleDates[0].dayOfWeek : 1;
                    const days = [];
                    for (let i = 1; i < firstDow; i++) days.push({ dateStr: 'pad_' + i, day: '', isCurrentMonth: false });
                    this.cycleDates.forEach(d => days.push({ dateStr: d.dateStr, day: d.day, isCurrentMonth: true }));
                    this.calendarDays = days;
                },
                selectDay(day) {
                    const detail = this.selectedReport?.daily_details?.[day.dateStr] || null;
                    const isFuture = day.dateStr > this.todayDateStr;
                    this.selectedDay = {
                        dateStr: day.dateStr,
                        dateLabel: new Date(day.dateStr).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),
                        status: !detail ? 'Jadwal Libur' : (isFuture && !detail.check_in ? 'Belum Terlaksana' : (detail.status === 'Hadir' && !detail.check_in ? 'Tidak Tap Masuk' : (detail.status || '-'))),
                        check_in: detail?.check_in || '-',
                        check_out: detail?.check_out || '-',
                        bonus: detail?.bonus_nominal || 0,
                    };
                }
            }));
        });
    </script>
</x-mobile-layout>
