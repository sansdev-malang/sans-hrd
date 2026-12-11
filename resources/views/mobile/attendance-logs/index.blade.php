@php
    \Carbon\Carbon::setLocale('id');
    $cutoffDateVal = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
    $nowCarbon = \Carbon\Carbon::now('Asia/Jakarta');
    $maxMonth = $nowCarbon->day > $cutoffDateVal
        ? $nowCarbon->copy()->startOfMonth()->addMonth()->format('Y-m')
        : $nowCarbon->format('Y-m');
    $monthStr = $month ?? $maxMonth;
    $selectedMonth = \Carbon\Carbon::parse($monthStr . '-01');
    $start = \Carbon\Carbon::parse($startDateReq);
    $end = \Carbon\Carbon::parse($endDateReq);
    $headerSubtitle = $start->translatedFormat('d M') . ' – ' . $end->translatedFormat('d M Y');
    $prevMonthStr = $selectedMonth->copy()->subMonthNoOverflow()->format('Y-m');
    $nextMonthStr = $selectedMonth->copy()->addMonthNoOverflow()->format('Y-m');
    $todayStr = $nowCarbon->format('Y-m-d');
@endphp

<x-mobile-layout :title="'Presensi'" :subtitle="$headerSubtitle" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4"
         x-data="{
             detailReport: null,
             todayStr: @js($todayStr),
             currentMonth: @js($monthStr),
             currentPage: {{ (int) $paginatedReports->currentPage() }},
             maxMonth: @js($maxMonth),
             cutoffDateVal: @js($cutoffDateVal),
             selectedUnitId: @js((string) request('unit_id', '')),
             searchQuery: @js((string) request('search', '')),
             selectedPosition: @js((string) request('position', '')),
             showPositionPicker: false,
             posSearch: '',
             positionsList: @js(array_values(($positions ?? collect())->toArray())),
             get filteredPositions() {
                 const q = this.posSearch.trim().toLowerCase();
                 if (!q) return this.positionsList;
                 return this.positionsList.filter(p => String(p).toLowerCase().includes(q));
             },
             selectUnit(uId) {
                 const val = String(uId || '');
                 if (this.selectedUnitId === val) return;
                 this.selectedUnitId = val;
                 this.selectedPosition = '';
                 this.loadAdminFilter(this.currentMonth, false, 1);
             },
             selectPosition(pos) {
                 this.selectedPosition = pos;
                 this.showPositionPicker = false;
                 this.posSearch = '';
                 this.loadAdminFilter(this.currentMonth, false, 1);
             },
             loadingList: false,
             syncing: false,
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
             formatCutoffRangeIndo(ym, withPrefix = false) {
                 const [y, m] = String(ym).split('-').map(Number);
                 const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                 const startD = new Date(y, m - 2, this.cutoffDateVal + 1);
                 const endD = new Date(y, m - 1, this.cutoffDateVal);
                 const range = `${String(startD.getDate()).padStart(2, '0')} ${shortMonths[startD.getMonth()]} – ${String(endD.getDate()).padStart(2, '0')} ${shortMonths[endD.getMonth()]} ${endD.getFullYear()}`;
                 return withPrefix ? `Cut-off ${range}` : range;
             },
             get prevMonthStr() { return this.shiftMonthStr(this.currentMonth, -1); },
             get nextMonthStr() { return this.shiftMonthStr(this.currentMonth, 1); },
             get isAtMaxMonth() { return this.currentMonth >= this.maxMonth; },
             buildFilterUrl(targetMonth, refresh = false, page = 1) {
                 const url = new URL(@js(route('attendance-logs.index')), window.location.origin);
                 url.searchParams.set('month', targetMonth);
                 if (this.selectedUnitId !== '') url.searchParams.set('unit_id', this.selectedUnitId);
                 if (this.searchQuery.trim() !== '') url.searchParams.set('search', this.searchQuery.trim());
                 if (this.selectedPosition !== '') url.searchParams.set('position', this.selectedPosition);
                 if (page > 1) url.searchParams.set('page', String(page));
                 if (refresh) url.searchParams.set('refresh', '1');
                 return url.toString();
             },
             async loadAdminFilter(targetMonth, refresh = false, page = 1) {
                 if (targetMonth > this.maxMonth && !refresh) return;
                 if (this.fetchController) {
                     this.fetchController.abort();
                 }
                 this.fetchController = new AbortController();
                 const myToken = ++this.requestToken;

                 this.currentMonth = targetMonth;
                 this.currentPage = page;
                 this.detailReport = null;
                 this.loadingList = true;
                 this.syncing = !!refresh;

                 const periodEl = document.getElementById('hrd-att-period-label');
                 const cutoffEl = document.getElementById('hrd-att-cutoff-range');
                 const headerSubEl = document.getElementById('mobile-header-subtitle');
                 if (periodEl) periodEl.textContent = this.formatMonthYearIndo(targetMonth);
                 if (cutoffEl) cutoffEl.textContent = this.formatCutoffRangeIndo(targetMonth, true);
                 if (headerSubEl) {
                     const sub = this.formatCutoffRangeIndo(targetMonth, false);
                     headerSubEl.textContent = sub;
                     headerSubEl.dataset.origSubtitle = sub;
                 }

                 const cleanUrl = this.buildFilterUrl(targetMonth, false, page);
                 window.history.replaceState({}, '', cleanUrl);
                 const fetchUrl = this.buildFilterUrl(targetMonth, refresh, page);

                 try {
                     const res = await fetch(fetchUrl, {
                         signal: this.fetchController.signal,
                         headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                     });
                     if (!res.ok) throw new Error('HTTP ' + res.status);
                     const html = await res.text();
                     if (myToken !== this.requestToken) return;
                     const doc = new DOMParser().parseFromString(html, 'text/html');
                     ['hrd-att-list-region', 'hrd-att-count', 'hrd-att-period-label', 'hrd-att-cutoff-range'].forEach((id) => {
                         const nextEl = doc.getElementById(id);
                         const curEl = document.getElementById(id);
                         if (nextEl && curEl) curEl.innerHTML = nextEl.innerHTML;
                     });
                     const nextPosScript = doc.getElementById('hrd-att-positions-json');
                     if (nextPosScript) {
                         try {
                             this.positionsList = JSON.parse(nextPosScript.textContent || '[]') || [];
                         } catch (e) {}
                     }
                     if (typeof lucide !== 'undefined') lucide.createIcons();
                 } catch (e) {
                     if (e && e.name === 'AbortError') return;
                     window.location.href = fetchUrl;
                     return;
                 } finally {
                     if (myToken === this.requestToken) {
                         this.loadingList = false;
                         this.syncing = false;
                     }
                 }
             },
             sortedDailyEntries(report) {
                 const raw = report?.daily_details || {};
                 return Object.entries(raw)
                     .filter(([dKey]) => dKey <= this.todayStr)
                     .sort(([a], [b]) => b.localeCompare(a));
             },
             formatIndoDate(dKey) {
                 const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(dKey || ''));
                 if (!m) return dKey;
                 const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
                 const days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
                 const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                 return `${days[d.getDay()]}, ${m[3]} ${months[Number(m[2]) - 1]} ${m[1]}`;
             },
             inColorClass(det) {
                 const c = det?.check_in_color;
                 if (c === 'rose' || det?.is_red_late) return 'text-rose-600 dark:text-rose-400 font-extrabold';
                 if (c === 'orange' || det?.is_late) return 'text-amber-600 dark:text-amber-400 font-extrabold';
                 if (c === 'emerald' || /^\d{2}:\d{2}/.test(String(det?.check_in || ''))) return 'text-emerald-600 dark:text-emerald-400 font-extrabold';
                 return 'text-slate-400 dark:text-zinc-500 font-semibold';
             },
             outColorClass(det) {
                 const c = det?.check_out_color;
                 if (c === 'rose' || det?.is_early_checkout) return 'text-rose-600 dark:text-rose-400 font-extrabold';
                 if (/^\d{2}:\d{2}/.test(String(det?.check_out || ''))) return 'text-sky-600 dark:text-sky-400 font-extrabold';
                 return 'text-slate-400 dark:text-zinc-500 font-semibold';
             },
             statusLabel(det) {
                 const s = String(det?.status || '-').trim();
                 return s.toLowerCase() === 'alpha' ? 'Alpa' : s;
             },
             statusBadgeClass(det) {
                 const s = String(det?.status || '').trim().toLowerCase();
                 if (['hadir', 'present', 'reward libur'].includes(s)) return 'bg-emerald-100 text-[#009846] dark:bg-emerald-950/60 dark:text-emerald-400';
                 if (['cuti/izin', 'izin', 'sakit', 'cuti'].includes(s)) return 'bg-sky-100 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300';
                 if (['alpa', 'alfa', 'alpha', 'absent'].includes(s)) return 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300';
                 if (s === 'terlambat') return 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';
                 if (['off', 'libur', 'libur nasional', 'hari libur', 'weekend'].includes(s)) return 'bg-slate-200/80 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300';
                 return 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300';
             }
         }">

        <!-- ACTION & FILTER BAR -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Filter Kehadiran</h2>
                    <p id="hrd-att-count" class="text-[11px] font-medium text-slate-500 dark:text-zinc-400 mt-0.5">{{ $paginatedReports->total() }} pegawai ditampilkan</p>
                </div>
                <a href="{{ route('attendance-logs.index', array_merge(request()->query(), ['month' => $monthStr, 'refresh' => 1])) }}"
                   data-no-loader
                   @click.prevent="loadAdminFilter(currentMonth, true, currentPage)"
                   :class="loadingList ? 'opacity-75 pointer-events-none' : ''"
                   class="h-9 px-3.5 rounded-xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-xs font-extrabold flex items-center gap-1.5 shrink-0 transition-opacity">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5" :class="{ 'animate-spin': syncing }"></i>
                    <span x-text="syncing ? 'Sinkron...' : 'Sinkron'">Sinkron</span>
                </a>
            </div>

            <!-- Clean Period Switcher -->
            <div class="bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-1.5 flex items-center justify-between gap-2">
                <a href="{{ route('attendance-logs.index', array_merge(request()->query(), ['month' => $prevMonthStr])) }}"
                   data-no-loader
                   :href="buildFilterUrl(prevMonthStr)"
                   @click.prevent="loadAdminFilter(prevMonthStr, false, 1)"
                   class="w-9 h-9 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-transform shrink-0 shadow-3xs"
                   aria-label="Periode Sebelumnya">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>

                <div class="flex-1 min-w-0 text-center px-2 select-none">
                    <div id="hrd-att-period-label" class="text-xs font-extrabold text-slate-900 dark:text-white leading-tight">{{ $selectedMonth->translatedFormat('F Y') }}</div>
                    <div id="hrd-att-cutoff-range" class="text-[10.5px] font-medium text-slate-500 dark:text-zinc-400 mt-0.5 truncate">Cut-off {{ $headerSubtitle }}</div>
                </div>

                <a href="{{ route('attendance-logs.index', array_merge(request()->query(), ['month' => $nextMonthStr])) }}"
                   data-no-loader
                   :href="buildFilterUrl(nextMonthStr)"
                   @click.prevent="if (!isAtMaxMonth) loadAdminFilter(nextMonthStr, false, 1)"
                   x-show="!isAtMaxMonth"
                   @if($monthStr >= $maxMonth) style="display: none;" @endif
                   class="w-9 h-9 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200/70 dark:border-zinc-800 flex items-center justify-center text-slate-600 dark:text-slate-300 active:scale-95 transition-transform shrink-0 shadow-3xs"
                   aria-label="Periode Berikutnya">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
                <span x-show="isAtMaxMonth"
                      @if($monthStr < $maxMonth) style="display: none;" @endif
                      class="w-9 h-9 rounded-xl bg-slate-100/80 dark:bg-zinc-900/50 border border-slate-200/50 dark:border-zinc-800/60 flex items-center justify-center text-slate-300 dark:text-zinc-600 cursor-not-allowed shrink-0">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </span>
            </div>

            <!-- Unit Horizontal Chips -->
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                <button type="button" @click="selectUnit('')"
                        :class="selectedUnitId === '' ? 'bg-[#009846] text-white' : 'bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'"
                        class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap shrink-0 transition-colors">
                    Semua Unit
                </button>
                @foreach($schoolUnits as $su)
                    <button type="button" @click="selectUnit('{{ $su->id }}')"
                            :class="selectedUnitId === '{{ $su->id }}' ? 'bg-[#009846] text-white' : 'bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'"
                            class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap shrink-0 transition-colors">
                        {{ $su->name }}
                    </button>
                @endforeach
            </div>

            <!-- Search & Jabatan Filter -->
            <form method="GET" action="{{ route('attendance-logs.index') }}" data-no-loader
                  @submit.prevent="loadAdminFilter(currentMonth, false, 1)" class="space-y-2">
                <input type="hidden" name="month" :value="currentMonth">
                <input type="hidden" name="unit_id" :value="selectedUnitId">
                <div class="flex items-center gap-2">
                    <div class="relative flex-1 min-w-0">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="search" name="search" x-model="searchQuery"
                               placeholder="Cari nama atau NIY..."
                               class="w-full h-10 pl-9 pr-8 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-[#009846] focus:ring-0">
                        <button type="button" x-show="searchQuery !== ''" x-cloak
                                @click="searchQuery = ''; loadAdminFilter(currentMonth, false, 1)"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5"
                                aria-label="Hapus pencarian">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                    <button type="submit"
                            class="h-10 px-4 rounded-xl bg-[#009846] hover:bg-[#00823b] text-white text-xs font-extrabold shrink-0 shadow-xs transition-colors">
                        Cari
                    </button>
                </div>

                <!-- Trigger Bottom Sheet Filter Jabatan -->
                <button type="button"
                        @click="posSearch = ''; showPositionPicker = true"
                        class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 hover:border-[#009846]/50 flex items-center justify-between gap-2 text-left transition-colors">
                    <span class="flex items-center gap-2 min-w-0">
                        <i data-lucide="briefcase" class="w-4 h-4 shrink-0" :class="selectedPosition ? 'text-[#009846] dark:text-emerald-400' : 'text-slate-400'"></i>
                        <span class="text-xs font-bold truncate"
                              :class="selectedPosition ? 'text-slate-900 dark:text-white' : 'text-slate-600 dark:text-zinc-300'"
                              x-text="selectedPosition || 'Semua Jabatan'">Semua Jabatan</span>
                    </span>
                    <span class="flex items-center gap-1 shrink-0">
                        <span x-show="selectedPosition !== ''" x-cloak
                              @click.stop="selectPosition('')"
                              class="w-5 h-5 rounded-full bg-slate-200/80 dark:bg-zinc-800 text-slate-500 flex items-center justify-center">
                            <i data-lucide="x" class="w-3 h-3"></i>
                        </span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
                    </span>
                </button>
            </form>
        </section>

        <!-- LIST-ONLY SKELETON -->
        <div id="hrd-att-skeleton" x-show="loadingList" x-cloak class="space-y-3">
            @for($sk = 0; $sk < 4; $sk++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 animate-pulse">
                    <div class="flex items-start justify-between gap-2">
                        <div class="space-y-2 flex-1">
                            <div class="h-4 w-40 rounded bg-slate-200 dark:bg-zinc-800"></div>
                            <div class="h-3 w-28 rounded bg-slate-100 dark:bg-zinc-800/70"></div>
                        </div>
                        <div class="h-6 w-20 rounded-full bg-slate-200 dark:bg-zinc-800"></div>
                    </div>
                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800">
                        <div class="h-12 rounded-2xl bg-slate-100 dark:bg-zinc-800/70"></div>
                        <div class="h-12 rounded-2xl bg-slate-100 dark:bg-zinc-800/70"></div>
                        <div class="h-12 rounded-2xl bg-slate-100 dark:bg-zinc-800/70"></div>
                    </div>
                </div>
            @endfor
        </div>

        <!-- EMPLOYEE CARDS -->
        <div id="hrd-att-list-region" x-show="!loadingList" class="space-y-3">
            <script type="application/json" id="hrd-att-positions-json">@json(array_values(($positions ?? collect())->toArray()))</script>

            @forelse($paginatedReports as $report)
                @php
                    $emp = $report['employee'] ?? [];
                    $empName = $emp['name'] ?? 'Pegawai';
                    $unitName = $emp['unit']['name'] ?? ($emp['unit_name'] ?? '-');
                    $posLabel = $emp['position'] ?? ($emp['subject_position'] ?? '-');
                    $detailsCol = collect($report['daily_details'] ?? [])->filter(fn ($d, $dKey) => (string) $dKey <= $todayStr);
                    $presentCnt = $detailsCol->filter(fn ($d) => in_array(strtolower(trim((string) ($d['status'] ?? ''))), ['hadir', 'present', 'reward libur'], true))->count();
                    $lateCnt = $detailsCol->where('is_late', true)->count();
                    $leaveCnt = $detailsCol->filter(fn ($d) => in_array(strtolower(trim((string) ($d['status'] ?? ''))), ['cuti/izin', 'izin', 'sakit', 'cuti'], true))->count();
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3 active:scale-[0.99] transition-transform cursor-pointer"
                     @click='detailReport = @json($report)'>
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 mb-0.5">
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-[9.5px] font-extrabold uppercase text-slate-600 dark:text-zinc-300">
                                    {{ $unitName }}
                                </span>
                                @if(!empty($emp['niy']))
                                    <span class="text-[10px] font-mono text-slate-400">NIY {{ $emp['niy'] }}</span>
                                @endif
                            </div>
                            <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $empName }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $posLabel }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold font-mono shrink-0">
                            Rp {{ number_format($report['total_bonus_nominal'] ?? 0, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800 text-center text-xs">
                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-zinc-950">
                            <span class="block text-[10px] text-slate-400">Hadir</span>
                            <strong class="text-[#009846]">{{ $presentCnt }}</strong>
                        </div>
                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-zinc-950">
                            <span class="block text-[10px] text-slate-400">Telat</span>
                            <strong class="text-amber-600">{{ $lateCnt }}</strong>
                        </div>
                        <div class="p-2 rounded-2xl bg-slate-50 dark:bg-zinc-950">
                            <span class="block text-[10px] text-slate-400">Izin/Cuti</span>
                            <strong class="text-sky-600">{{ $leaveCnt }}</strong>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-8 text-center text-slate-400 text-xs font-bold">
                    Belum ada data kehadiran periode ini.
                </div>
            @endforelse

            @if($paginatedReports->hasPages())
                <div class="flex items-center justify-between pt-1">
                    <button type="button"
                            @click="loadAdminFilter(currentMonth, false, {{ max(1, $paginatedReports->currentPage() - 1) }})"
                            @if($paginatedReports->onFirstPage()) disabled @endif
                            class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center disabled:opacity-40">
                        Sebelumnya
                    </button>
                    <span class="text-[11px] font-bold text-slate-500">{{ $paginatedReports->currentPage() }} / {{ $paginatedReports->lastPage() }}</span>
                    <button type="button"
                            @click="loadAdminFilter(currentMonth, false, {{ min($paginatedReports->lastPage(), $paginatedReports->currentPage() + 1) }})"
                            @if(!$paginatedReports->hasMorePages()) disabled @endif
                            class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center disabled:opacity-40">
                        Berikutnya
                    </button>
                </div>
            @endif
        </div>

        <!-- BOTTOM SHEET JABATAN PICKER -->
        <div x-show="showPositionPicker" x-cloak class="fixed inset-0 z-[85] flex items-end justify-center">
            <div @click="showPositionPicker = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 max-h-[75vh] flex flex-col overflow-hidden shadow-2xl">
                <div class="shrink-0 px-5 pt-3 pb-3 border-b border-slate-100 dark:border-zinc-800 space-y-2.5">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Filter Jabatan</h3>
                        <button type="button" @click="showPositionPicker = false"
                                class="h-8 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-600 dark:text-zinc-300">
                            Tutup
                        </button>
                    </div>
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="search" x-model="posSearch" placeholder="Cari jabatan..."
                               class="w-full h-9 pl-9 pr-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-[#009846] focus:ring-0">
                    </div>
                </div>
                <div class="flex-1 overflow-y-auto px-4 py-3 pb-7 space-y-1.5">
                    <button type="button" @click="selectPosition('')"
                            class="w-full px-3.5 py-2.5 rounded-2xl text-left text-xs font-bold flex items-center justify-between gap-2 transition-colors"
                            :class="selectedPosition === '' ? 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400 border border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 text-slate-700 dark:text-zinc-200 border border-slate-100 dark:border-zinc-800'">
                        <span>Semua Jabatan</span>
                        <span x-show="selectedPosition === ''" class="text-[10px] font-extrabold">Aktif</span>
                    </button>
                    <template x-for="pos in filteredPositions" :key="pos">
                        <button type="button" @click="selectPosition(pos)"
                                class="w-full px-3.5 py-2.5 rounded-2xl text-left text-xs font-bold flex items-center justify-between gap-2 transition-colors"
                                :class="selectedPosition === pos ? 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400 border border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 text-slate-700 dark:text-zinc-200 border border-slate-100 dark:border-zinc-800'">
                            <span class="leading-snug" x-text="pos"></span>
                            <span x-show="selectedPosition === pos" class="text-[10px] font-extrabold shrink-0">Aktif</span>
                        </button>
                    </template>
                    <div x-show="filteredPositions.length === 0" class="py-6 text-center text-xs text-slate-400 font-semibold">
                        Jabatan tidak ditemukan.
                    </div>
                </div>
            </div>
        </div>

        <!-- DETAIL DAILY SHEET (STICKY HEADER) -->
        <div x-show="detailReport !== null" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center">
            <div @click="detailReport = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 max-h-[85vh] flex flex-col overflow-hidden shadow-2xl">
                <!-- Sticky Header -->
                <div class="shrink-0 px-5 pt-3 pb-3.5 border-b border-slate-100 dark:border-zinc-800 bg-white dark:bg-zinc-900 space-y-2.5">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate" x-text="detailReport?.employee?.name || 'Detail Kehadiran'"></h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate" x-text="((detailReport?.employee?.unit?.name || detailReport?.employee?.unit_name || '-') + ' • ' + (detailReport?.employee?.position || detailReport?.employee?.subject_position || 'Riwayat Harian'))"></p>
                        </div>
                        <button type="button" @click="detailReport = null"
                                class="shrink-0 h-8 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-xs font-bold text-slate-600 dark:text-zinc-300 transition-colors">
                            Tutup
                        </button>
                    </div>
                </div>

                <!-- Scrollable Daily List -->
                <div class="flex-1 overflow-y-auto px-5 py-3 pb-7 space-y-2">
                    <template x-for="[dKey, det] in sortedDailyEntries(detailReport)" :key="dKey">
                        <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 text-xs">
                            <div class="min-w-0">
                                <span class="font-extrabold text-slate-800 dark:text-white block" x-text="formatIndoDate(dKey)"></span>
                                <div class="text-[11px] text-slate-500 dark:text-zinc-400 font-mono mt-0.5 flex items-center gap-1.5 flex-wrap">
                                    <span>Masuk: <span :class="inColorClass(det)" x-text="det.check_in || '-'"></span></span>
                                    <span class="text-slate-300 dark:text-zinc-700">&bull;</span>
                                    <span>Pulang: <span :class="outColorClass(det)" x-text="det.check_out || '-'"></span></span>
                                </div>
                            </div>
                            <div class="shrink-0 text-right space-y-1">
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                                      :class="statusBadgeClass(det)"
                                      x-text="statusLabel(det)"></span>
                                <template x-if="det.is_late && Number(det.late_minutes || 0) > 0">
                                    <span class="block text-[9.5px] font-bold"
                                          :class="det.is_red_late ? 'text-rose-500' : 'text-amber-600 dark:text-amber-400'"
                                          x-text="'Terlambat ' + det.late_minutes + ' mnt'"></span>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
