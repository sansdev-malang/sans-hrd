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
                    'creator_name' => $ev->creator->name ?? 'HRD',
                    'update_url' => route('employee-evaluations.update', $ev->id),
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
         @open-mob-eval-form.window="openForm($event.detail.empKey, $event.detail.evalItem || null)">

        <!-- KPI COMPACT STRIP -->
        <div class="grid grid-cols-3 gap-2">
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 text-center shadow-2xs">
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Pegawai</span>
                <span class="block text-base font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $stats['total_employees'] }}</span>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 text-center shadow-2xs">
                <span class="block text-[10px] font-bold text-emerald-600 uppercase">Dibina</span>
                <span class="block text-base font-extrabold text-[#009846] mt-0.5">{{ $stats['evaluated_employees'] }}</span>
            </div>
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 text-center shadow-2xs">
                <span class="block text-[10px] font-bold text-amber-600 uppercase">Dipantau</span>
                <span class="block text-base font-extrabold text-amber-600 mt-0.5">{{ $stats['monitoring_employees'] }}</span>
            </div>
        </div>

        <!-- SEARCH -->
        <form method="GET" action="{{ route('employee-evaluations.index') }}" class="flex items-center gap-2">
            <span data-ajax-sync="search-hidden">
                @if(request('unit')) <input type="hidden" name="unit" value="{{ request('unit') }}"> @endif
                @if(request('eval_status')) <input type="hidden" name="eval_status" value="{{ request('eval_status') }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIY, atau kasus..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <!-- UNIT CHIPS -->
        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a href="{{ route('employee-evaluations.index', array_filter(['search' => request('search'), 'eval_status' => request('eval_status')])) }}"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap shrink-0 {{ !request('unit') ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">Semua Unit</a>
            @foreach($schoolUnits as $unit)
                <a href="{{ route('employee-evaluations.index', array_filter(['unit' => $unit->id, 'search' => request('search'), 'eval_status' => request('eval_status')])) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap shrink-0 {{ (string) request('unit') === (string) $unit->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">{{ $unit->name }}</a>
            @endforeach
        </div>

        <!-- STATUS CHIPS -->
        <div data-ajax-links data-ajax-sync="status-chips" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
            @php
                $statusPills = [
                    '' => 'Semua Status',
                    'has_notes' => 'Sudah Dibina',
                    'monitoring' => 'Dalam Pemantauan',
                    'resolved' => 'Selesai',
                    'none' => 'Belum Ada Catatan',
                ];
            @endphp
            @foreach($statusPills as $sKey => $sLabel)
                <a href="{{ route('employee-evaluations.index', array_filter(['unit' => request('unit'), 'search' => request('search'), 'eval_status' => $sKey ?: null])) }}"
                   class="px-3 h-7 rounded-full flex items-center text-[10px] font-extrabold whitespace-nowrap shrink-0 {{ (string) request('eval_status', '') === $sKey ? 'bg-slate-900 dark:bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    {{ $sLabel }}
                </a>
            @endforeach
        </div>

        <!-- EMPLOYEE CARDS LIST (AJAX RESULTS) -->
        <div data-ajax-results class="space-y-3">
            <script type="application/json" id="mob-eval-page-data">@json($evalJsPayload)</script>

            <div class="space-y-2.5">
                @forelse($employees as $idx => $emp)
                    @php
                        $empKey = (string) ($emp['effective_unit_id'] . '-' . $emp['effective_employee_id']);
                        $latest = $emp['latest_evaluation'];
                        $evalCount = $emp['evaluation_count'];
                        $photoUrl = $emp['photo_url_resolved'] ?? '';
                    @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                @if(!empty($photoUrl))
                                    <img src="{{ $photoUrl }}"
                                         alt="Foto {{ $emp['name'] }}"
                                         data-photo-popup
                                         onclick="event.stopPropagation(); window.openSaansPhotoPopup?.(@js($photoUrl), @js($emp['name'] ?? 'Pegawai'), @js(strtoupper($emp['unit_name'] ?? '-') . ' • ' . ($emp['position'] ?? '-')))"
                                         class="w-10 h-10 rounded-full object-cover shrink-0 border border-slate-200 dark:border-zinc-700 cursor-zoom-in">
                                @else
                                    <div class="w-10 h-10 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($emp['raw_name'] ?? $emp['name'], 0, 2)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                                        {{ $emp['unit_name'] }}
                                    </span>
                                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-0.5 truncate">{{ $emp['name'] }}</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                        {{ !empty($emp['niy']) ? 'NIY: ' . $emp['niy'] . ' • ' : '' }}{{ $emp['position'] ?? ($emp['employee_type']['name'] ?? '-') }}
                                    </p>
                                </div>
                            </div>
                            <button type="button"
                                    onclick="window.dispatchEvent(new CustomEvent('open-mob-eval-form', { detail: { empKey: @js($empKey) } }))"
                                    class="px-2.5 py-1.5 rounded-xl bg-[#009846] text-white text-[10px] font-extrabold shrink-0 active:scale-95 transition">
                                {{ $evalCount > 0 ? '+ Tambah' : '+ Catat' }}
                            </button>
                        </div>

                        @if($latest)
                            <button type="button"
                                    onclick="window.dispatchEvent(new CustomEvent('open-mob-eval-detail', { detail: { empKey: @js($empKey) } }))"
                                    class="w-full text-left rounded-xl p-3 bg-slate-50 dark:bg-zinc-950/70 border border-slate-100 dark:border-zinc-800 active:scale-[0.99] transition">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[10px] font-extrabold {{ $latest->status === 'resolved' ? 'text-emerald-600' : 'text-amber-600' }}">
                                            {{ \App\Models\EmployeeEvaluation::STATUSES[$latest->status] ?? $latest->status }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded-full bg-slate-200/70 dark:bg-zinc-800 text-[9px] font-extrabold text-slate-600 dark:text-zinc-300">
                                            {{ $evalCount }} catatan
                                        </span>
                                    </div>
                                    <span class="text-[10px] font-bold text-slate-400">
                                        {{ $latest->evaluation_date?->translatedFormat('d M Y') ?? '-' }}
                                    </span>
                                </div>
                                <p class="text-xs font-bold text-slate-800 dark:text-zinc-100 line-clamp-1">Kasus: {{ $latest->case_title }}</p>
                                <p class="text-[11px] text-slate-600 dark:text-zinc-400 line-clamp-2 mt-0.5">{{ $latest->evaluation_result }}</p>
                                <p class="text-[10px] text-[#009846] dark:text-emerald-400 font-bold mt-1.5">Ketuk untuk lihat detail catatan &amp; hasil evaluasi →</p>
                            </button>
                        @else
                            <button type="button"
                                    onclick="window.dispatchEvent(new CustomEvent('open-mob-eval-form', { detail: { empKey: @js($empKey) } }))"
                                    class="w-full rounded-xl p-2.5 border border-dashed border-slate-200 dark:border-zinc-800 text-center text-[11px] font-semibold text-slate-400 active:scale-[0.99] transition">
                                Belum ada hasil evaluasi — ketuk untuk mencatat pembinaan
                            </button>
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

        <!-- BOTTOM SHEET 1: POPUP INFORMASI CATATAN & HASIL EVALUASI -->
        <template x-teleport="body">
            <div x-show="showDetailSheet" x-cloak style="z-index: 9998;" class="fixed inset-0 z-[70] flex items-end justify-center">
                <div @click="showDetailSheet = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[88vh] overflow-y-auto space-y-4">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>

                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3 min-w-0">
                            <template x-if="selectedEmp.photo_url">
                                <img :src="selectedEmp.photo_url" :alt="'Foto ' + (selectedEmp.name || '')"
                                     @click.stop="window.openSaansPhotoPopup?.(selectedEmp.photo_url, selectedEmp.name || 'Pegawai', (selectedEmp.unit_name || '-') + ' • ' + (selectedEmp.position || '-'))"
                                     class="w-10 h-10 rounded-full object-cover border border-slate-200 dark:border-zinc-700 shrink-0 cursor-zoom-in">
                            </template>
                            <div class="min-w-0">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#009846]">Info Hasil Evaluasi</span>
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate" x-text="selectedEmp.name || '-'"></h3>
                                <p class="text-[11px] text-slate-500 truncate" x-text="(selectedEmp.unit_name || '-') + ' • ' + (selectedEmp.position || '-')"></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <template x-if="(selectedEmp.evaluations || []).length > 0">
                                <a :href="selectedEmp.pdf_url" target="_blank" class="h-8 px-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 text-[11px] font-extrabold flex items-center">PDF</a>
                            </template>
                            <button type="button" @click="switchDetailToForm()" class="h-8 px-2.5 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold flex items-center">+ Tambah</button>
                            <button type="button" @click="showDetailSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300" aria-label="Tutup">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <template x-if="(selectedEmp.evaluations || []).length === 0">
                            <p class="text-xs text-slate-400 text-center py-6">Belum ada catatan pembinaan untuk pegawai ini.</p>
                        </template>
                        <template x-for="ev in (selectedEmp.evaluations || [])" :key="ev.id">
                            <div class="rounded-2xl border border-slate-200 dark:border-zinc-800 p-3.5 space-y-2.5 bg-slate-50/70 dark:bg-zinc-950/50">
                                <div class="flex items-center justify-between gap-2 border-b border-slate-200/70 dark:border-zinc-800 pb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-extrabold text-slate-900 dark:text-white" x-text="ev.evaluation_date_label"></span>
                                        <span :class="ev.status === 'resolved' ? 'bg-emerald-50 text-[#009846]' : 'bg-amber-50 text-amber-700'"
                                              class="px-2 py-0.5 rounded-full text-[9px] font-extrabold"
                                              x-text="ev.status_label"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" @click="switchDetailToForm(ev)" class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-700 dark:text-zinc-200">Edit</button>
                                        <form method="POST" :action="ev.delete_url" onsubmit="return confirm('Hapus catatan pembinaan ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 text-[10px] font-bold">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="text-xs space-y-2">
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 p-2.5 border border-slate-100 dark:border-zinc-800">
                                        <span class="block text-[9px] font-extrabold uppercase text-slate-400 mb-0.5">Kasus</span>
                                        <p class="font-bold text-slate-800 dark:text-zinc-100 whitespace-pre-line" x-text="ev.case_title"></p>
                                    </div>
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 p-2.5 border border-slate-100 dark:border-zinc-800">
                                        <span class="block text-[9px] font-extrabold uppercase text-indigo-500 mb-0.5">Hasil Evaluasi / Pembinaan</span>
                                        <p class="text-slate-700 dark:text-zinc-300 whitespace-pre-line" x-text="ev.evaluation_result"></p>
                                    </div>
                                    <div class="rounded-xl bg-white dark:bg-zinc-900 p-2.5 border border-slate-100 dark:border-zinc-800">
                                        <span class="block text-[9px] font-extrabold uppercase text-[#009846] mb-0.5">Tindak Lanjut</span>
                                        <p class="text-slate-600 dark:text-zinc-300 whitespace-pre-line" x-text="ev.follow_up"></p>
                                    </div>
                                    <p class="text-[10px] text-slate-400 text-right" x-text="'Dicatat oleh ' + ev.creator_name"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>

        <!-- BOTTOM SHEET 2: FORM TAMBAH / EDIT PEMBINAAN -->
        <template x-teleport="body">
            <div x-show="showFormSheet" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[75] flex items-end justify-center">
                <div @click="showFormSheet = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[88vh] overflow-y-auto space-y-4">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>

                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="editingId ? 'Edit Catatan Pembinaan' : 'Tambah Hasil Pembinaan Mandiri'"></h3>
                            <p class="text-[11px] text-slate-500 truncate" x-text="(selectedEmp.name || '-') + ' • ' + (selectedEmp.unit_name || '-')"></p>
                        </div>
                        <button type="button" @click="showFormSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300 shrink-0" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST"
                          :action="editingId ? editingActionUrl : '{{ route('employee-evaluations.store') }}'"
                          @submit="submitting = true"
                          class="space-y-3 text-xs">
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

                        <div class="grid grid-cols-3 gap-2 pt-1">
                            <button type="button" @click="showFormSheet = false"
                                    class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs text-slate-700 dark:text-zinc-200">Batal</button>
                            <button type="submit" :disabled="submitting"
                                    class="col-span-2 h-11 rounded-2xl bg-[#009846] text-white font-extrabold text-xs flex items-center justify-center disabled:opacity-60">
                                <span x-text="submitting ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan' : 'Simpan Hasil Pembinaan')"></span>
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
                showDetailSheet: false,
                showFormSheet: false,
                submitting: false,
                selectedEmp: {},
                editingId: null,
                editingActionUrl: '',
                formDate: @js($todayStr),
                formStatus: 'monitoring',
                formCase: '',
                formResult: '',
                formFollowUp: '',
                resetForm() {
                    this.editingId = null;
                    this.editingActionUrl = '';
                    this.submitting = false;
                    this.formDate = @js($todayStr);
                    this.formStatus = 'monitoring';
                    this.formCase = '';
                    this.formResult = '';
                    this.formFollowUp = '';
                },
                openDetail(empKey) {
                    const map = readMobEvalPayload();
                    const emp = map[empKey];
                    if (!emp) return;
                    this.selectedEmp = emp;
                    this.showFormSheet = false;
                    this.showDetailSheet = true;
                },
                openForm(empKey, ev = null) {
                    const map = readMobEvalPayload();
                    const emp = map[empKey];
                    if (!emp) return;
                    this.selectedEmp = emp;
                    this.showDetailSheet = false;
                    if (ev) {
                        this.editingId = ev.id;
                        this.editingActionUrl = ev.update_url;
                        this.formDate = ev.evaluation_date || @js($todayStr);
                        this.formStatus = ev.status || 'monitoring';
                        this.formCase = ev.case_title || '';
                        this.formResult = ev.evaluation_result || '';
                        this.formFollowUp = ev.follow_up || '';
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
