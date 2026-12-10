<x-mobile-layout :title="'Slip Gaji'" :subtitle="\Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y')" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{
        activeEmp: null,
        showNotesSheet: false,
        currentMonth: @js($month),
        currentUnitId: @js($unitId ? (string) $unitId : ''),
        searchQuery: @js(request('search', '')),
        loadingList: false,
        fetchCtrl: null,
        reqToken: 0,
        slipFileName: '',
        slipFileSize: '',
        attFileName: '',
        attFileSize: '',
        formatBytes(bytes) {
            if (!bytes) return '';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        },
        openEmp(emp) {
            this.activeEmp = emp;
            this.slipFileName = '';
            this.slipFileSize = '';
            this.attFileName = '';
            this.attFileSize = '';
            if (this.$refs.slipPdfInput) this.$refs.slipPdfInput.value = '';
            if (this.$refs.slipAttInput) this.$refs.slipAttInput.value = '';
        },
        formatMonthId(ym) {
            const months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
            const [y, m] = String(ym || '').split('-').map(Number);
            if (!y || !m || m < 1 || m > 12) return ym;
            return months[m - 1] + ' ' + y;
        },
        shiftMonth(ym, delta) {
            const [y, m] = String(ym || '').split('-').map(Number);
            if (!y || !m) return ym;
            const d = new Date(y, m - 1 + delta, 1);
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
        },
        buildUrl(targetMonth = this.currentMonth, targetUnit = this.currentUnitId, targetSearch = this.searchQuery) {
            const u = new URL(@js(route('payslips.index')), window.location.origin);
            if (targetMonth) u.searchParams.set('month', targetMonth);
            if (targetUnit) u.searchParams.set('unit_id', targetUnit);
            if (String(targetSearch || '').trim() !== '') u.searchParams.set('search', String(targetSearch).trim());
            return u.toString();
        },
        async loadPayslips(targetUrl, nextMonth = null, nextUnit = undefined) {
            if (!targetUrl) return;
            if (this.fetchCtrl) this.fetchCtrl.abort();
            this.fetchCtrl = new AbortController();
            const myToken = ++this.reqToken;

            if (nextMonth) this.currentMonth = nextMonth;
            if (nextUnit !== undefined) this.currentUnitId = String(nextUnit || '');
            this.loadingList = true;

            const sub = document.getElementById('mobile-header-subtitle');
            const label = this.formatMonthId(this.currentMonth);
            if (sub) { sub.textContent = label; sub.dataset.origSubtitle = label; }

            window.history.replaceState({}, '', targetUrl);

            try {
                const res = await fetch(targetUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: this.fetchCtrl.signal
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const html = await res.text();
                if (myToken !== this.reqToken) return;
                const doc = new DOMParser().parseFromString(html, 'text/html');
                for (const id of ['hrd-payslip-hero-meta', 'hrd-payslip-list-region']) {
                    const nextEl = doc.getElementById(id);
                    const curEl = document.getElementById(id);
                    if (nextEl && curEl) curEl.innerHTML = nextEl.innerHTML;
                }
                const nextPeriodNote = doc.querySelector('#hrd-payslip-notes-form textarea[name=period_note]');
                const curPeriodNote = document.querySelector('#hrd-payslip-notes-form textarea[name=period_note]');
                if (nextPeriodNote && curPeriodNote) curPeriodNote.value = nextPeriodNote.value;
                const nextGlobalNote = doc.querySelector('#hrd-payslip-notes-form textarea[name=global_note]');
                const curGlobalNote = document.querySelector('#hrd-payslip-notes-form textarea[name=global_note]');
                if (nextGlobalNote && curGlobalNote) curGlobalNote.value = nextGlobalNote.value;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            } catch (e) {
                if (e && e.name === 'AbortError') return;
                window.location.href = targetUrl;
                return;
            } finally {
                if (myToken === this.reqToken) {
                    this.loadingList = false;
                }
            }
        }
    }">

        <!-- PERIOD HERO CARD -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] to-emerald-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Periode Slip Gaji</span>
                <div class="text-base font-extrabold mt-0.5 truncate" x-text="formatMonthId(currentMonth)">{{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}</div>
                <div id="hrd-payslip-hero-meta" class="text-[11px] text-emerald-100/90 mt-0.5">{{ $paginatedEmployees->total() }} Pegawai</div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" @click="showNotesSheet = true" class="h-9 px-3 rounded-xl bg-white/15 text-white text-[11px] font-extrabold flex items-center gap-1">
                    <i data-lucide="sticky-note" class="w-3.5 h-3.5"></i> Catatan
                </button>
            </div>
        </section>

        <!-- MONTH STEPPER + SEARCH -->
        <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-1.5 shadow-sm flex items-center justify-between gap-2">
            <a :href="buildUrl(shiftMonth(currentMonth, -1), currentUnitId, searchQuery)" data-no-loader
               @click.prevent="loadPayslips(buildUrl(shiftMonth(currentMonth, -1), currentUnitId, searchQuery), shiftMonth(currentMonth, -1))"
               class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
               aria-label="Periode Sebelumnya">
                <i data-lucide="chevron-left" class="w-4 h-4"></i>
            </a>
            <div class="flex-1 min-w-0 text-center px-2 select-none">
                <div class="text-xs font-extrabold text-slate-900 dark:text-white leading-tight truncate" x-text="formatMonthId(currentMonth)">{{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}</div>
                <div class="text-[10.5px] font-medium text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="'Periode ' + currentMonth">Periode {{ $month }}</div>
            </div>
            <a :href="buildUrl(shiftMonth(currentMonth, 1), currentUnitId, searchQuery)" data-no-loader
               @click.prevent="loadPayslips(buildUrl(shiftMonth(currentMonth, 1), currentUnitId, searchQuery), shiftMonth(currentMonth, 1))"
               class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200/70 dark:hover:bg-zinc-700 flex items-center justify-center text-slate-700 dark:text-zinc-200 active:scale-95 transition shrink-0"
               aria-label="Periode Berikutnya">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </a>
        </div>

        <form method="GET" action="{{ route('payslips.index') }}" data-no-loader
              @submit.prevent="loadPayslips(buildUrl(currentMonth, currentUnitId, searchQuery))"
              class="flex items-center gap-2">
            <input type="hidden" name="month" :value="currentMonth">
            <input type="hidden" name="unit_id" :value="currentUnitId" :disabled="!currentUnitId">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" name="search" x-model="searchQuery" placeholder="Cari nama pegawai..."
                       class="w-full h-11 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shrink-0">Cari</button>
        </form>

        <!-- UNIT HORIZONTAL CHIPS -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a :href="buildUrl(currentMonth, '', searchQuery)" data-no-loader
               @click.prevent="loadPayslips(buildUrl(currentMonth, '', searchQuery), null, '')"
               :class="!currentUnitId ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap">
                Semua Unit
            </a>
            @foreach($units as $u)
                <a :href="buildUrl(currentMonth, '{{ $u->id }}', searchQuery)" data-no-loader
                   @click.prevent="loadPayslips(buildUrl(currentMonth, '{{ $u->id }}', searchQuery), null, '{{ $u->id }}')"
                   :class="currentUnitId === '{{ $u->id }}' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap">
                    {{ $u->name }}
                </a>
            @endforeach
        </div>

        <!-- SKELETON FOR LIST ONLY -->
        <div x-show="loadingList" x-cloak class="space-y-2.5">
            @for($skHrd = 0; $skHrd < 4; $skHrd++)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 flex items-center justify-between gap-3 animate-pulse">
                    <div class="space-y-2 flex-1">
                        <div class="h-3.5 w-36 rounded bg-slate-200 dark:bg-zinc-800"></div>
                        <div class="h-3 w-24 rounded bg-slate-100 dark:bg-zinc-800/70"></div>
                    </div>
                    <div class="h-5 w-16 rounded-full bg-slate-100 dark:bg-zinc-800"></div>
                </div>
            @endfor
        </div>

        <!-- PAYSLIP CARDS -->
        <div id="hrd-payslip-list-region" x-show="!loadingList" class="space-y-3"
             @click="const a = $event.target.closest('[data-payslip-page] a[href]'); if (a && a.getAttribute('href') !== '#') { $event.preventDefault(); loadPayslips(a.href); }">
        <div class="space-y-2.5">
            @forelse($paginatedEmployees as $emp)
                @php
                    $ps = $emp['payslip'] ?? null;
                    $hasSlip = $ps && !empty($ps->file_path);
                    $hasAtt = $ps && !empty($ps->attachment_path);
                    $payload = [
                        'id' => $emp['id'],
                        'unit_id' => $emp['unit_id'],
                        'name' => $emp['name'] ?? 'Pegawai',
                        'unit_name' => $emp['unit_name'] ?? '-',
                        'position' => $emp['position'] ?? '-',
                        'payslip_id' => $ps?->id,
                        'file_url' => $hasSlip ? Storage::url($ps->file_path) : null,
                        'file_name' => $ps?->original_filename ?? ($hasSlip ? basename($ps->file_path) : null),
                        'att_url' => $hasAtt ? Storage::url($ps->attachment_path) : null,
                        'att_name' => $ps?->original_attachment_name ?? ($hasAtt ? basename($ps->attachment_path) : null),
                    ];
                @endphp
                <button type="button" @click='openEmp(@js($payload))'
                        class="w-full text-left bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 flex items-center justify-between gap-3 active:scale-[0.98] transition-transform shadow-2xs">
                    <div class="min-w-0">
                        <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $payload['name'] }}</h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate mt-0.5">{{ $payload['unit_name'] }} • {{ $payload['position'] }}</p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        @if($hasAtt)
                            <span class="px-2 py-0.5 rounded-full bg-sky-50 dark:bg-sky-950/50 text-sky-600 text-[9px] font-extrabold">Lampiran</span>
                        @endif
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $hasSlip ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-slate-100 dark:bg-zinc-800 text-slate-400' }}">
                            {{ $hasSlip ? 'PDF Ada' : 'Kosong' }}
                        </span>
                    </div>
                </button>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Tidak ada pegawai ditemukan.
                </div>
            @endforelse
        </div>

        @if($paginatedEmployees instanceof \Illuminate\Pagination\LengthAwarePaginator && $paginatedEmployees->hasPages())
            <div data-payslip-page class="flex items-center justify-between pt-1">
                <a href="{{ $paginatedEmployees->appends(request()->query())->previousPageUrl() ?: '#' }}" data-no-loader class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $paginatedEmployees->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                <span class="text-[11px] font-bold text-slate-500">{{ $paginatedEmployees->currentPage() }} / {{ $paginatedEmployees->lastPage() }}</span>
                <a href="{{ $paginatedEmployees->appends(request()->query())->nextPageUrl() ?: '#' }}" data-no-loader class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$paginatedEmployees->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
            </div>
        @endif
        </div>

        <!-- BOTTOM SHEET KELOLA SLIP PEGAWAI -->
        <div x-show="activeEmp" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="activeEmp = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[88vh] overflow-y-auto space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase text-[#009846]" x-text="activeEmp?.unit_name"></span>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="activeEmp?.name"></h3>
                        <p class="text-xs text-slate-500" x-text="activeEmp?.position"></p>
                    </div>
                    <button type="button" @click="activeEmp = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <!-- EXISTING SLIP -->
                <template x-if="activeEmp?.file_url">
                    <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-900 flex items-center justify-between gap-2">
                        <a :href="activeEmp.file_url" target="_blank" class="text-xs font-extrabold text-[#009846] truncate flex-1" x-text="'📄 ' + activeEmp.file_name"></a>
                        <form method="POST" :action="'/payslips/' + activeEmp.payslip_id" onsubmit="return confirm('Hapus slip gaji ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-100 text-rose-600 text-[11px] font-bold">Hapus</button>
                        </form>
                    </div>
                </template>

                <!-- EXISTING ATTACHMENT -->
                <template x-if="activeEmp?.att_url">
                    <div class="p-3 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200/70 dark:border-sky-900 flex items-center justify-between gap-2">
                        <a :href="activeEmp.att_url" target="_blank" class="text-xs font-extrabold text-sky-700 dark:text-sky-300 truncate flex-1" x-text="'📎 ' + activeEmp.att_name"></a>
                        <form method="POST" :action="'/payslips/' + activeEmp.payslip_id + '/attachment'" onsubmit="return confirm('Hapus lampiran ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-2.5 py-1 rounded-xl bg-rose-100 text-rose-600 text-[11px] font-bold">Hapus</button>
                        </form>
                    </div>
                </template>

                <!-- UPLOAD FORM -->
                <form method="POST" action="{{ route('payslips.store') }}" enctype="multipart/form-data" class="space-y-3 pt-2 border-t border-slate-100 dark:border-zinc-800">
                    @csrf
                    <input type="hidden" name="employee_id" :value="activeEmp?.id">
                    <input type="hidden" name="school_unit_id" :value="activeEmp?.unit_id">
                    <input type="hidden" name="period" :value="currentMonth">
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Unggah / Ganti Slip Gaji (PDF)</label>
                        <label for="hrdSlipPdfFile"
                               :class="slipFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                               class="flex items-center gap-3 p-3 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                  :class="slipFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="slipFileName || 'Ketuk untuk pilih PDF slip gaji'"></p>
                                <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="slipFileSize ? ('Ukuran: ' + slipFileSize) : 'Hanya PDF (.pdf)'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="slipFileName ? 'Ganti' : 'Pilih'"></span>
                        </label>
                        <input id="hrdSlipPdfFile" x-ref="slipPdfInput" type="file" name="file" accept="application/pdf,.pdf"
                               @change="const f = $event.target.files?.[0]; slipFileName = f ? f.name : ''; slipFileSize = f ? formatBytes(f.size) : '';"
                               class="sr-only">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Lampiran Pendukung (Opsional)</label>
                        <label for="hrdSlipAttFile"
                               :class="attFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                               class="flex items-center gap-3 p-3 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                            <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                  :class="attFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                <i data-lucide="paperclip" class="w-4 h-4"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="attFileName || 'Ketuk untuk lampirkan PDF / gambar'"></p>
                                <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="attFileSize ? ('Ukuran: ' + attFileSize) : 'Format PDF, JPG, atau PNG'"></p>
                            </div>
                            <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="attFileName ? 'Ganti' : 'Pilih'"></span>
                        </label>
                        <input id="hrdSlipAttFile" x-ref="slipAttInput" type="file" name="attachment" accept=".pdf,image/*"
                               @change="const f = $event.target.files?.[0]; attFileName = f ? f.name : ''; attFileSize = f ? formatBytes(f.size) : '';"
                               class="sr-only">
                    </div>
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm">Simpan Berkas</button>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET CATATAN SLIP -->
        <div x-show="showNotesSheet" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="showNotesSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Catatan Slip Gaji</h3>
                <form id="hrd-payslip-notes-form" method="POST" action="{{ route('payslips.notes.update') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="period" :value="currentMonth">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1" x-text="'Catatan Khusus (' + currentMonth + ')'">Catatan Khusus ({{ $month }})</label>
                        <textarea name="period_note" rows="3" class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">{{ $periodNote }}</textarea>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Catatan Global Semua Periode</label>
                        <textarea name="global_note" rows="3" class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">{{ $globalNote }}</textarea>
                    </div>
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm">Simpan Catatan</button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
