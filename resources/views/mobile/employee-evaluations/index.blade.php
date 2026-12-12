@php
    $todayStr = now()->format('Y-m-d');
    $evalJsPayload = [];
    foreach ($employees as $e) {
        $empKey = (string) ($e['effective_unit_id'] . '-' . $e['effective_employee_id']);
        $evalJsPayload[$empKey] = [
            'emp_key' => $empKey,
            'name' => $e['name'] ?? '',
            'niy' => $e['niy'] ?? '-',
            'email' => $e['email'] ?? '',
            'unit_name' => $e['unit_name'] ?? '-',
            'position' => $e['position'] ?? ($e['subject_position'] ?? ($e['employee_type']['name'] ?? '-')),
            'photo_url' => $e['photo_url_resolved'] ?? '',
            'effective_unit_id' => $e['effective_unit_id'],
            'effective_employee_id' => $e['effective_employee_id'],
            'central_employee_id' => ! empty($e['is_central_canonical']) ? $e['effective_employee_id'] : null,
            'pdf_url' => route('employee-evaluations.pdf', [$e['effective_unit_id'], $e['effective_employee_id']]),
            'evaluations' => collect($e['evaluations'] ?? [])->map(function ($ev) {
                return [
                    'id' => $ev->id,
                    'evaluation_date' => $ev->evaluation_date ? $ev->evaluation_date->format('Y-m-d') : '',
                    'evaluation_date_label' => $ev->evaluation_date ? $ev->evaluation_date->translatedFormat('d M Y') : '-',
                    'case_title' => $ev->case_title,
                    'evaluation_result' => $ev->evaluation_result,
                    'follow_up' => $ev->follow_up,
                    'status' => $ev->status,
                    'status_label' => \App\Models\EmployeeEvaluation::STATUSES[$ev->status] ?? $ev->status,
                    'requires_acknowledgement' => (bool) ($ev->requires_acknowledgement ?? true),
                    'is_acknowledged' => ! is_null($ev->acknowledged_at),
                    'acknowledged_at_label' => $ev->acknowledged_at ? $ev->acknowledged_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') : null,
                    'creator_name' => $ev->creator->name ?? 'HRD',
                    'update_url' => route('employee-evaluations.update', $ev->id),
                    'archive_url' => route('employee-evaluations.archive', $ev->id),
                    'delete_url' => route('employee-evaluations.destroy', $ev->id),
                ];
            })->values()->all(),
        ];
    }
@endphp

<x-mobile-layout :title="'Evaluasi Pegawai'" :subtitle="'Pembinaan Mandiri Pegawai'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5"
         data-ajax-scope
         x-data="mobileEmployeeEvaluationApp()"
         @open-mob-eval-detail.window="openDetail($event.detail.empKey)"
         @open-mob-eval-form.window="openForm($event.detail.empKey, $event.detail.evalItem || $event.detail.evalId || null)">

        <!-- COMPACT KPI BAR -->
        <div class="grid grid-cols-3 gap-2">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl px-3 py-2.5 text-center shadow-2xs">
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Pegawai</span>
                <span class="block text-base font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $stats['total_employees'] }}</span>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl px-3 py-2.5 text-center shadow-2xs">
                <span class="block text-[10px] font-bold text-[#009846] dark:text-emerald-400 uppercase">Dibina</span>
                <span class="block text-base font-extrabold text-[#009846] dark:text-emerald-400 mt-0.5">{{ $stats['evaluated_employees'] }}</span>
            </div>
            <a href="{{ route('employee-evaluations.index', array_filter(['unit' => request('unit'), 'position' => $position ?? null, 'eval_status' => request('eval_status') === 'unacknowledged' ? null : 'unacknowledged'])) }}"
               data-ajax-link
               title="Menunggu konfirmasi pegawai"
               class="bg-white dark:bg-zinc-900 border {{ request('eval_status') === 'unacknowledged' ? 'border-rose-400 ring-2 ring-rose-500/15' : 'border-slate-200/80 dark:border-zinc-800' }} rounded-2xl px-3 py-2.5 text-center shadow-2xs active:scale-[0.98] transition">
                <span class="block text-[10px] font-bold text-rose-600 dark:text-rose-400 uppercase">Pending</span>
                <span class="block text-base font-extrabold text-rose-600 dark:text-rose-400 mt-0.5">{{ $stats['unacknowledged_notes'] }}</span>
            </a>
        </div>

        <!-- SEARCH -->
        <form x-data="{ mobSearch: @js((string) request('search', '')) }" method="GET" action="{{ route('employee-evaluations.index') }}" class="flex items-center gap-2">
            <span data-ajax-sync="search-hidden">
                @if(request('unit')) <input type="hidden" name="unit" value="{{ request('unit') }}"> @endif
                @if($position ?? request('position')) <input type="hidden" name="position" value="{{ $position ?? request('position') }}"> @endif
                @if(request('eval_status')) <input type="hidden" name="eval_status" value="{{ request('eval_status') }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" name="search" x-model="mobSearch" placeholder="Cari nama, NIY, atau kasus..."
                       class="w-full h-11 pl-10 pr-9 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                <button type="button" x-show="mobSearch.trim() !== ''" x-cloak
                        @click="mobSearch = ''; $nextTick(() => $el.closest('form').requestSubmit ? $el.closest('form').requestSubmit() : $el.closest('form').submit())"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 flex items-center justify-center text-xs font-bold"
                        aria-label="Hapus pencarian">&times;</button>
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <!-- UNIT HORIZONTAL CHIPS -->
        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a href="{{ route('employee-evaluations.index', array_filter(['search' => request('search'), 'eval_status' => request('eval_status')])) }}"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap shrink-0 {{ !request('unit') ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">Semua Unit</a>
            @foreach($schoolUnits as $unit)
                <a href="{{ route('employee-evaluations.index', array_filter(['unit' => $unit->id, 'search' => request('search'), 'eval_status' => request('eval_status')])) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap shrink-0 {{ (string) request('unit') === (string) $unit->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">{{ $unit->name }}</a>
            @endforeach
        </div>

        <!-- POSITION & STATUS FILTER ROW -->
        <form data-ajax-sync="position-filter" method="GET" action="{{ route('employee-evaluations.index') }}" class="flex items-center gap-2">
            @if(request('unit')) <input type="hidden" name="unit" value="{{ request('unit') }}"> @endif
            @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
            @if(request('eval_status')) <input type="hidden" name="eval_status" value="{{ request('eval_status') }}"> @endif
            <select name="position" onchange="this.form.submit()"
                    class="w-full h-9 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-[11px] font-bold text-slate-700 dark:text-zinc-200 focus:outline-none">
                <option value="">Semua Jabatan</option>
                @foreach($positions ?? [] as $pos)
                    <option value="{{ $pos }}" {{ ($position ?? request('position')) == $pos ? 'selected' : '' }}>{{ $pos }}</option>
                @endforeach
            </select>
        </form>

        <!-- STATUS CHIPS -->
        <div data-ajax-links data-ajax-sync="status-chips" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            @php
                $statusPills = [
                    '' => 'Semua Status',
                    'unacknowledged' => 'Pending',
                    'acknowledged' => 'Terkonfirmasi',
                    'monitoring' => 'Dalam Pemantauan',
                    'resolved' => 'Pembinaan Selesai',
                    'has_notes' => 'Sudah Ada Pembinaan',
                    'none' => 'Belum Ada Catatan',
                ];
            @endphp
            @foreach($statusPills as $sKey => $sLabel)
                <a href="{{ route('employee-evaluations.index', array_filter(['unit' => request('unit'), 'position' => $position ?? null, 'search' => request('search'), 'eval_status' => $sKey ?: null])) }}"
                   title="{{ $sKey === 'unacknowledged' ? 'Menunggu konfirmasi pegawai' : $sLabel }}"
                   class="px-3 h-7 rounded-full flex items-center text-[10px] font-extrabold whitespace-nowrap shrink-0 {{ (string) request('eval_status', '') === $sKey ? 'bg-slate-900 dark:bg-emerald-600 text-white' : 'bg-slate-200/60 dark:bg-zinc-800/80 text-slate-600 dark:text-zinc-300' }}">
                    {{ $sLabel }}
                </a>
            @endforeach
        </div>

        <!-- EMPLOYEE CARDS LIST (COMFORTABLE NATIVE LIST, TAP CARD TO OPEN TIMELINE SHEET) -->
        <div data-ajax-results class="space-y-3">
            <script type="application/json" id="mob-eval-page-data">@json($evalJsPayload)</script>

            <div class="space-y-2.5">
                @forelse($employees as $idx => $emp)
                    @php
                        $empKey = (string) ($emp['effective_unit_id'] . '-' . $emp['effective_employee_id']);
                        $latest = $emp['display_evaluation'] ?? $emp['latest_evaluation'];
                        $evalCount = $emp['evaluation_count'];
                        $unackCount = $emp['unacknowledged_count'] ?? 0;
                        $photoUrl = $emp['photo_url_resolved'] ?? '';
                        $cleanInitName = trim((string) explode(',', (string) ($emp['raw_name'] ?? $emp['name'] ?? ''))[0]);
                        $initWords = preg_split('/\s+/u', $cleanInitName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                        $empInitials = count($initWords) >= 2
                            ? strtoupper(mb_substr($initWords[0], 0, 1) . mb_substr($initWords[1], 0, 1))
                            : strtoupper(mb_substr($cleanInitName !== '' ? $cleanInitName : 'PG', 0, 2));
                    @endphp
                    <div @click="window.dispatchEvent(new CustomEvent('{{ $latest ? 'open-mob-eval-detail' : 'open-mob-eval-form' }}', { detail: { empKey: @js($empKey) } }))"
                         class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5 active:scale-[0.99] transition cursor-pointer">
                        <div class="flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                @if(!empty($photoUrl))
                                    <img src="{{ $photoUrl }}"
                                         alt="Foto {{ $emp['name'] }}"
                                         data-photo-popup
                                         @click.stop="window.openSaansPhotoPopup?.(@js($photoUrl), @js($emp['name'] ?? 'Pegawai'), @js(strtoupper($emp['unit_name'] ?? '-') . ' • ' . ($emp['position'] ?? '-')))"
                                         class="w-11 h-11 rounded-2xl object-cover shrink-0 border border-slate-200 dark:border-zinc-700 cursor-zoom-in">
                                @else
                                    <div class="w-11 h-11 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ $empInitials }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                                            {{ $emp['unit_name'] }}
                                        </span>
                                        @if($evalCount > 0)
                                            <span class="text-[10px] font-bold text-slate-400">{{ $evalCount }} riwayat</span>
                                        @endif
                                    </div>
                                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-0.5 truncate">{{ $emp['name'] }}</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                        {{ !empty($emp['niy']) ? 'NIY: ' . $emp['niy'] . ' • ' : '' }}{{ $emp['position'] ?? ($emp['employee_type']['name'] ?? '-') }}
                                    </p>
                                </div>
                            </div>
                            <button type="button"
                                    @click.stop
                                    onclick="window.dispatchEvent(new CustomEvent('open-mob-eval-form', { detail: { empKey: @js($empKey) } }))"
                                    class="h-8 px-3 rounded-xl {{ $evalCount > 0 ? 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200' : 'bg-[#009846] text-white' }} text-[11px] font-extrabold shrink-0 active:scale-95 transition">
                                {{ $evalCount > 0 ? '+ Tambah' : '+ Catat' }}
                            </button>
                        </div>

                        @if($latest)
                            @php
                                $latestIsUnackMob = ($latest->requires_acknowledgement ?? true) && is_null($latest->acknowledged_at);
                                $otherUnackMob = max(0, $unackCount - ($latestIsUnackMob ? 1 : 0));
                            @endphp
                            <div class="pt-2.5 border-t border-slate-100 dark:border-zinc-800 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        @if(!($latest->requires_acknowledgement ?? true))
                                            <span class="inline-flex items-center gap-1 text-[10.5px] font-medium text-slate-500 dark:text-zinc-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                                Arsip (Tanpa Popup)
                                            </span>
                                        @elseif($latest->acknowledged_at)
                                            <span class="inline-flex items-center gap-1 text-[10.5px] font-semibold text-[#009846] dark:text-emerald-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#009846] shrink-0"></span>
                                                Terkonfirmasi
                                            </span>
                                        @else
                                            <span title="Menunggu konfirmasi pegawai" class="inline-flex items-center gap-1 text-[10.5px] font-semibold text-rose-600 dark:text-rose-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                                Pending
                                            </span>
                                        @endif
                                    </div>
                                    <span class="text-[10px] font-semibold text-slate-400 shrink-0">
                                        {{ $latest->evaluation_date?->translatedFormat('d M Y') ?? '-' }}
                                    </span>
                                </div>

                                @if($otherUnackMob > 0)
                                    <p class="text-[10px] font-semibold text-rose-600 dark:text-rose-400">
                                        + {{ $otherUnackMob }} catatan lama pending
                                    </p>
                                @endif

                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-slate-800 dark:text-zinc-100 truncate">{{ $latest->case_title }}</p>
                                    <span class="text-[10px] font-bold shrink-0 {{ $latest->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED ? 'text-[#009846]' : 'text-amber-600' }}">
                                        {{ \App\Models\EmployeeEvaluation::STATUSES[$latest->status] ?? $latest->status }}
                                    </span>
                                </div>
                            </div>
                        @else
                            <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between text-[11px] text-slate-400">
                                <span>Belum ada catatan pembinaan</span>
                                <span class="font-bold text-[#009846]">Isi catatan &rarr;</span>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                        Tidak ada pegawai yang sesuai filter.
                    </div>
                @endforelse
            </div>

            @if($employees->hasPages())
                <div class="flex items-center justify-between pt-1">
                    <a href="{{ $employees->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $employees->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                    <span class="text-[11px] font-bold text-slate-500">{{ $employees->currentPage() }} / {{ $employees->lastPage() }}</span>
                    <a href="{{ $employees->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$employees->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
                </div>
            @endif
        </div>

        <!-- BOTTOM SHEET 1: TIMELINE PEMBINAAN (PROFILE HEADER WITH PHOTO) -->
        <template x-teleport="body">
            <div x-show="showDetailSheet" x-cloak style="z-index: 9998;" class="fixed inset-0 z-[70] flex items-end justify-center">
                <div @click="showDetailSheet = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[90vh] flex flex-col overflow-hidden">
                    <!-- CLEAN PROFILE HEADER WITH PHOTO -->
                    <div class="shrink-0 px-5 pt-3 pb-4 bg-white dark:bg-zinc-900 border-b border-slate-100 dark:border-zinc-800 space-y-3">
                        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="selectedEmp.photo_url">
                                    <button type="button"
                                            @click.stop="window.openSaansPhotoPopup?.(selectedEmp.photo_url, selectedEmp.name || 'Pegawai', (selectedEmp.unit_name || '-') + ' • ' + (selectedEmp.position || '-'))"
                                            class="shrink-0 rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-700">
                                        <img :src="selectedEmp.photo_url" :alt="'Foto ' + (selectedEmp.name || '')" class="w-12 h-12 object-cover">
                                    </button>
                                </template>
                                <template x-if="!selectedEmp.photo_url">
                                    <div class="w-12 h-12 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-sm flex items-center justify-center shrink-0"
                                         x-text="getInitials(selectedEmp.name)"></div>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9.5px] font-extrabold uppercase"
                                              x-text="selectedEmp.unit_name || '-'"></span>
                                        <span class="text-[10px] font-bold text-slate-400">Timeline Pembinaan</span>
                                    </div>
                                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate mt-0.5" x-text="selectedEmp.name || '-'"></h3>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate"
                                       x-text="(selectedEmp.niy && selectedEmp.niy !== '-' ? ('NIY: ' + selectedEmp.niy + ' • ') : '') + (selectedEmp.position || '-')"></p>
                                </div>
                            </div>
                            <button type="button" @click="showDetailSheet = false"
                                    class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500 dark:text-zinc-300 shrink-0"
                                    aria-label="Tutup">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>

                        <div class="flex items-center gap-2 pt-0.5">
                            <template x-if="(selectedEmp.evaluations || []).length > 0">
                                <a :href="selectedEmp.pdf_url" target="_blank"
                                   class="flex-1 h-9 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-800/70 text-slate-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center gap-1.5">
                                    <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                    <span>Cetak PDF</span>
                                </a>
                            </template>
                            <button type="button" @click="switchDetailToForm()"
                                    class="flex-1 h-9 rounded-xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5 active:scale-95 transition">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                <span>Tambah Pembinaan</span>
                            </button>
                        </div>
                    </div>

                    <!-- SCROLLABLE VERTICAL TIMELINE -->
                    <div class="flex-1 overflow-y-auto px-5 py-4 pb-8">
                        <template x-if="(selectedEmp.evaluations || []).length === 0">
                            <p class="text-xs text-slate-400 text-center py-8">Belum ada catatan pembinaan untuk pegawai ini.</p>
                        </template>
                        <div class="relative space-y-5" x-show="(selectedEmp.evaluations || []).length > 0">
                            <div class="absolute left-[10px] top-1.5 bottom-1.5 w-0.5 bg-slate-200 dark:bg-zinc-800 pointer-events-none"></div>

                            <template x-for="(ev, idx) in (selectedEmp.evaluations || [])" :key="ev.id">
                                <article class="relative pl-8">
                                    <div class="absolute left-0 top-0.5 w-5 h-5 rounded-full flex items-center justify-center ring-4 ring-white dark:ring-zinc-900 shadow-xs"
                                         :class="!ev.requires_acknowledgement ? 'bg-slate-400 text-white' : (ev.is_acknowledged ? 'bg-[#009846] text-white' : 'bg-rose-500 text-white')">
                                        <template x-if="ev.is_acknowledged">
                                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                        </template>
                                        <template x-if="ev.requires_acknowledgement && !ev.is_acknowledged">
                                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
                                        </template>
                                        <template x-if="!ev.requires_acknowledgement">
                                            <svg class="w-2.5 h-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/></svg>
                                        </template>
                                    </div>

                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="text-xs font-extrabold text-slate-900 dark:text-white" x-text="ev.evaluation_date_label"></span>
                                                <span class="text-[10px] font-mono text-slate-400" x-text="'#' + ((selectedEmp.evaluations || []).length - idx)"></span>
                                                <span class="text-[10px] font-bold" :class="ev.status === 'resolved' ? 'text-[#009846]' : 'text-amber-600'" x-text="'• ' + ev.status_label"></span>
                                            </div>
                                            <p class="text-[10.5px] font-semibold"
                                               :title="!ev.requires_acknowledgement ? 'Arsip historis tanpa popup konfirmasi' : (ev.is_acknowledged ? ('Terkonfirmasi pada ' + (ev.acknowledged_at_label || '')) : 'Menunggu konfirmasi pegawai')"
                                               :class="!ev.requires_acknowledgement ? 'text-slate-500 dark:text-zinc-400' : (ev.is_acknowledged ? 'text-[#009846] dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400')"
                                               x-text="!ev.requires_acknowledgement ? 'Arsip (Tanpa Popup)' : (ev.is_acknowledged ? ('Terkonfirmasi • ' + (ev.acknowledged_at_label || '')) : 'Pending')"></p>
                                        </div>
                                        <div class="flex items-center gap-1">
                                            <template x-if="ev.requires_acknowledgement && !ev.is_acknowledged">
                                                <form method="POST" :action="ev.archive_url" onsubmit="return confirm('Ubah ke Arsip tanpa popup?')" class="inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold text-slate-600 dark:text-zinc-300">Arsipkan</button>
                                                </form>
                                            </template>
                                            <button type="button" @click="switchDetailToForm(ev)" class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-700 dark:text-zinc-200">Edit</button>
                                            <form method="POST" :action="ev.delete_url" onsubmit="return confirm('Hapus catatan pembinaan ini?')" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 text-[10px] font-bold">Hapus</button>
                                            </form>
                                        </div>
                                    </div>

                                    <div class="mt-2 pb-4 border-b border-slate-100 dark:border-zinc-800 space-y-1.5 text-xs">
                                        <p class="font-bold text-slate-900 dark:text-zinc-100" x-text="ev.case_title"></p>
                                        <p class="text-[11px] text-slate-600 dark:text-zinc-300 whitespace-pre-line leading-relaxed" x-text="ev.evaluation_result"></p>
                                        <p class="border-l-2 border-slate-300 dark:border-zinc-700 pl-2.5 text-[11px] text-slate-600 dark:text-zinc-300 whitespace-pre-line leading-relaxed" x-text="'Tindak Lanjut: ' + ev.follow_up"></p>
                                        <p class="text-[10px] text-slate-400" x-text="'Oleh ' + ev.creator_name"></p>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- BOTTOM SHEET 2: FORM TAMBAH / EDIT PEMBINAAN (PROFILE HEADER WITH PHOTO) -->
        <template x-teleport="body">
            <div x-show="showFormSheet" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[75] flex items-end justify-center">
                <div @click="showFormSheet = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[92vh] flex flex-col overflow-hidden">
                    <!-- CLEAN PROFILE HEADER WITH PHOTO -->
                    <div class="shrink-0 px-5 pt-3 pb-3.5 bg-white dark:bg-zinc-900 border-b border-slate-100 dark:border-zinc-800 space-y-2.5">
                        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="selectedEmp.photo_url">
                                    <button type="button"
                                            @click.stop="window.openSaansPhotoPopup?.(selectedEmp.photo_url, selectedEmp.name || 'Pegawai', (selectedEmp.unit_name || '-') + ' • ' + (selectedEmp.position || '-'))"
                                            class="shrink-0 rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-700">
                                        <img :src="selectedEmp.photo_url" :alt="'Foto ' + (selectedEmp.name || '')" class="w-12 h-12 object-cover">
                                    </button>
                                </template>
                                <template x-if="!selectedEmp.photo_url">
                                    <div class="w-12 h-12 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-sm flex items-center justify-center shrink-0"
                                         x-text="getInitials(selectedEmp.name)"></div>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9.5px] font-extrabold uppercase"
                                              x-text="editingId ? 'Edit Pembinaan' : 'Input Pembinaan'"></span>
                                        <span class="text-[10px] font-bold uppercase text-slate-400" x-text="selectedEmp.unit_name || '-'"></span>
                                    </div>
                                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate mt-0.5" x-text="selectedEmp.name || '-'"></h3>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate"
                                       x-text="(selectedEmp.niy && selectedEmp.niy !== '-' ? ('NIY: ' + selectedEmp.niy + ' • ') : '') + (selectedEmp.position || '-')"></p>
                                </div>
                            </div>
                            <button type="button" @click="showFormSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500 shrink-0" aria-label="Tutup">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    <form method="POST"
                          :action="editingId ? editingActionUrl : '{{ route('employee-evaluations.store') }}'"
                          @submit="submitting = true"
                          class="flex-1 overflow-y-auto p-5 pb-8 space-y-3.5 text-xs">
                        @csrf
                        <template x-if="editingId">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="school_unit_id" :value="selectedEmp.effective_unit_id || ''">
                        <input type="hidden" name="employee_id" :value="selectedEmp.effective_employee_id || ''">
                        <input type="hidden" name="central_employee_id" :value="selectedEmp.central_employee_id || ''">
                        <input type="hidden" name="employee_name" :value="selectedEmp.name || ''">
                        <input type="hidden" name="employee_niy" :value="selectedEmp.niy !== '-' ? (selectedEmp.niy || '') : ''">
                        <input type="hidden" name="employee_email" :value="selectedEmp.email || ''">

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tanggal Pembinaan *</label>
                            <input type="date" name="evaluation_date" x-model="formDate" required
                                   @change="if (!editingId && $event.target.value) { formRequiresAck = ($event.target.value >= @js($todayStr)); }"
                                   class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status Tindak Lanjut *</label>
                            <input type="hidden" name="status" :value="formStatus">
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="formStatus = 'monitoring'"
                                        :class="formStatus === 'monitoring' ? 'bg-amber-500 text-white border-amber-500' : 'bg-slate-50 dark:bg-zinc-950 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800'"
                                        class="h-10 rounded-xl border text-[11px] font-extrabold">Dalam Pemantauan</button>
                                <button type="button" @click="formStatus = 'resolved'"
                                        :class="formStatus === 'resolved' ? 'bg-[#009846] text-white border-[#009846]' : 'bg-slate-50 dark:bg-zinc-950 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-800'"
                                        class="h-10 rounded-xl border text-[11px] font-extrabold">Selesai</button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Kasus *</label>
                            <textarea name="case_title" rows="2" x-model="formCase" required placeholder="Pokok kasus / permasalahan..."
                                      class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800"></textarea>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Hasil Evaluasi / Pembinaan *</label>
                            <textarea name="evaluation_result" rows="3" x-model="formResult" required placeholder="Ketik hasil pembinaan mandiri..."
                                      class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800"></textarea>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tindak Lanjut *</label>
                            <textarea name="follow_up" rows="2" x-model="formFollowUp" required placeholder="Rencana tindak lanjut..."
                                      class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800"></textarea>
                        </div>

                        <div class="pt-3 border-t border-slate-100 dark:border-zinc-800 space-y-2.5">
                            <template x-if="!(editingId && editingIsAcknowledged)">
                                <div class="space-y-2">
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="requires_acknowledgement" value="1" x-model="formRequiresAck"
                                               class="mt-0.5 rounded border-slate-300 dark:border-zinc-700 dark:bg-zinc-900 text-[#009846]">
                                        <span class="text-[11px] text-slate-700 dark:text-zinc-200 leading-snug">
                                            <strong>Kirim popup konfirmasi ke unit</strong>
                                            <span class="block text-[10px] text-slate-500 mt-0.5">Hapus centang untuk arsip pembinaan tanggal lampau agar tidak memunculkan popup.</span>
                                        </span>
                                    </label>
                                    <template x-if="formDate && formDate < @js($todayStr) && !formRequiresAck">
                                        <p class="border-l-2 border-slate-400 bg-slate-50 dark:bg-zinc-800/50 px-2.5 py-1.5 text-[10.5px] text-slate-600 dark:text-zinc-300">
                                            Tanggal lampau: otomatis disimpan sebagai Arsip (Tanpa Popup). Centang kotak di atas jika tetap butuh konfirmasi pegawai.
                                        </p>
                                    </template>
                                    <template x-if="formDate && formDate < @js($todayStr) && formRequiresAck">
                                        <p class="border-l-2 border-amber-500 bg-amber-50/70 dark:bg-amber-950/30 px-2.5 py-1.5 text-[10.5px] text-amber-800 dark:text-amber-300">
                                            Tanggal lampau terdeteksi — hapus centang di atas jika hanya menginput arsip lama.
                                        </p>
                                    </template>
                                </div>
                            </template>

                            <template x-if="editingId && editingIsAcknowledged">
                                <div class="space-y-2.5">
                                    <input type="hidden" name="requires_acknowledgement" value="1">
                                    <p class="border-l-2 border-[#009846] bg-emerald-50/70 dark:bg-emerald-950/30 px-2.5 py-1.5 text-[10.5px] text-emerald-800 dark:text-emerald-300 leading-relaxed">
                                        Catatan ini sudah <strong>Terkonfirmasi Pegawai</strong>. Mengubah status ke <strong>Selesai</strong> atau menyimpan perubahan tidak akan memunculkan popup lagi.
                                    </p>
                                    <label class="flex items-start gap-2.5 cursor-pointer pt-0.5">
                                        <input type="checkbox" name="reset_acknowledgement" value="1" x-model="formResetAck"
                                               class="mt-0.5 rounded border-slate-300 dark:border-zinc-700 dark:bg-zinc-900 text-[#009846]">
                                        <span class="text-[11px] text-amber-700 dark:text-amber-300 leading-snug">
                                            <strong>Kirim ulang popup konfirmasi ke pegawai</strong> — centang hanya bila perlu konfirmasi ulang.
                                        </span>
                                    </label>
                                </div>
                            </template>
                        </div>

                        <div class="grid grid-cols-3 gap-2 pt-2">
                            <button type="button" @click="showFormSheet = false"
                                    class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs text-slate-700 dark:text-zinc-200">Batal</button>
                            <button type="submit" :disabled="submitting"
                                    class="col-span-2 h-11 rounded-2xl bg-[#009846] text-white font-extrabold text-xs flex items-center justify-center disabled:opacity-60">
                                <span x-text="submitting ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan' : 'Simpan Pembinaan')"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>

    <script>
        function readMobEvalPayload() {
            const el = document.getElementById('mob-eval-page-data');
            if (!el) return {};
            try {
                return JSON.parse(el.textContent || '{}') || {};
            } catch (e) {
                return {};
            }
        }

        window.mobileEmployeeEvaluationApp = function () {
            return {
                getInitials(name) {
                    const clean = String(name || '').split(',')[0].trim();
                    const parts = clean.split(/\s+/).filter(Boolean);
                    if (parts.length >= 2) {
                        return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
                    }
                    return (clean.substring(0, 2) || 'PG').toUpperCase();
                },
                showDetailSheet: false,
                showFormSheet: false,
                submitting: false,
                selectedEmp: {},
                editingId: null,
                editingActionUrl: '',
                editingIsAcknowledged: false,
                formDate: @js($todayStr),
                formStatus: 'monitoring',
                formCase: '',
                formResult: '',
                formFollowUp: '',
                formRequiresAck: true,
                formResetAck: false,
                resetForm() {
                    this.editingId = null;
                    this.editingActionUrl = '';
                    this.editingIsAcknowledged = false;
                    this.submitting = false;
                    this.formDate = @js($todayStr);
                    this.formStatus = 'monitoring';
                    this.formCase = '';
                    this.formResult = '';
                    this.formFollowUp = '';
                    this.formRequiresAck = true;
                    this.formResetAck = false;
                },
                openDetail(empKey) {
                    const map = readMobEvalPayload();
                    const emp = map[empKey];
                    if (!emp) return;
                    this.selectedEmp = emp;
                    this.showFormSheet = false;
                    this.showDetailSheet = true;
                },
                openForm(empKey, evOrId = null) {
                    const map = readMobEvalPayload();
                    const emp = map[empKey];
                    if (!emp) return;
                    let ev = null;
                    if (evOrId && typeof evOrId === 'object') {
                        ev = evOrId;
                    } else if (evOrId) {
                        ev = (emp.evaluations || []).find((item) => Number(item.id) === Number(evOrId)) || null;
                    }
                    this.selectedEmp = emp;
                    this.showDetailSheet = false;
                    if (ev) {
                        this.editingId = ev.id;
                        this.editingActionUrl = ev.update_url;
                        this.editingIsAcknowledged = !!ev.is_acknowledged;
                        this.formDate = ev.evaluation_date || @js($todayStr);
                        this.formStatus = ev.status || 'monitoring';
                        this.formCase = ev.case_title || '';
                        this.formResult = ev.evaluation_result || '';
                        this.formFollowUp = ev.follow_up || '';
                        this.formRequiresAck = ev.requires_acknowledgement !== false;
                        this.formResetAck = false;
                        this.submitting = false;
                    } else {
                        this.resetForm();
                    }
                    this.showFormSheet = true;
                },
                switchDetailToForm(ev = null) {
                    const empKey = this.selectedEmp && this.selectedEmp.emp_key;
                    if (!empKey) return;
                    this.openForm(empKey, ev);
                }
            };
        };
    </script>
</x-mobile-layout>
