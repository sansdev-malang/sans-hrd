@php
    $evalJsPayload = [];
    $todayStr = now()->format('Y-m-d');
    foreach ($employees as $idx => $e) {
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
                    'acknowledged_by_name' => $ev->acknowledged_by_name,
                    'creator_name' => $ev->creator->name ?? 'HRD',
                    'updated_at_label' => $ev->updated_at ? $ev->updated_at->format('d/m/Y H:i') : '-',
                    'update_url' => route('employee-evaluations.update', $ev->id),
                    'archive_url' => route('employee-evaluations.archive', $ev->id),
                    'delete_url' => route('employee-evaluations.destroy', $ev->id),
                ];
            })->values()->all(),
        ];
    }
@endphp

<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4 sm:space-y-5 text-left"
         x-data="employeeEvaluationApp()"
         @open-eval-detail.window="openDetail($event.detail.empKey)"
         @open-eval-form.window="openForm($event.detail.empKey, $event.detail.evalItem || $event.detail.evalId || null)">

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs font-medium space-y-1">
                @foreach($errors->all() as $err)
                    <div class="flex items-center gap-2"><i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i><span>{{ $err }}</span></div>
                @endforeach
            </div>
        @endif

        <div id="eval-table-container" class="w-full space-y-4 sm:space-y-5">
            <script type="application/json" id="eval-page-data">@json($evalJsPayload)</script>

            <!-- HEADER -->
            <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2 sm:gap-3 w-full text-left">
                <div class="flex flex-col gap-0.5">
                    <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Evaluasi &amp; Pembinaan Pegawai</h2>
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">Kelola catatan pembinaan mandiri pegawai lintas unit dan pantau status konfirmasi dari portal unit.</p>
                </div>
                <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 shadow-2xs shrink-0">
                    <i data-lucide="users-2" class="w-3.5 h-3.5"></i>
                    <span>Data Pegawai</span>
                </a>
            </section>

            <!-- KPI SUMMARY STRIP -->
            <section class="flex flex-wrap items-center gap-2 sm:gap-2.5 w-full text-xs">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 shadow-2xs">
                    <i data-lucide="users" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-500 dark:text-slate-400">Total Pegawai:</span>
                    <span class="font-bold text-xs font-mono text-slate-900 dark:text-slate-100">{{ $stats['total_employees'] }}</span>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/60 dark:border-emerald-900/40 text-emerald-800 dark:text-emerald-300 shadow-2xs">
                    <i data-lucide="clipboard-check" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Sudah Dibina:</span>
                    <span class="font-bold text-xs font-mono text-emerald-700 dark:text-emerald-300">{{ $stats['evaluated_employees'] }}</span>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-rose-50/70 dark:bg-rose-950/30 border border-rose-200/60 dark:border-rose-900/40 text-rose-800 dark:text-rose-300 shadow-2xs cursor-help"
                     @mouseenter="showTip($el, 'Menunggu konfirmasi pegawai', 'Jumlah catatan pembinaan yang popup wajibnya belum disetujui di portal unit.')"
                     @mouseleave="hideTip()"
                     title="Menunggu konfirmasi pegawai">
                    <i data-lucide="shield-alert" class="w-3.5 h-3.5 text-rose-600 dark:text-rose-400 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Pending:</span>
                    <span class="font-bold text-xs font-mono text-rose-700 dark:text-rose-300">{{ $stats['unacknowledged_notes'] }}</span>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/60 dark:border-amber-900/40 text-amber-800 dark:text-amber-300 shadow-2xs">
                    <i data-lucide="clock-3" class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Dalam Pemantauan:</span>
                    <span class="font-bold text-xs font-mono text-amber-700 dark:text-amber-300">{{ $stats['monitoring_employees'] }}</span>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/60 dark:border-indigo-900/40 text-indigo-800 dark:text-indigo-300 shadow-2xs">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Total Catatan:</span>
                    <span class="font-bold text-xs font-mono text-indigo-700 dark:text-indigo-300">{{ $stats['total_notes'] }}</span>
                </div>
            </section>

            <!-- FILTERS & SEARCH (ALIGNED WITH DATA PEGAWAI) -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm w-full text-left">
                <form id="eval-filter-form" data-no-loader="true" method="GET" action="{{ route('employee-evaluations.index') }}" class="flex flex-col md:flex-row gap-4 items-stretch md:items-center justify-between">
                    <!-- Left Side: Search & Filters -->
                    <div class="flex flex-wrap items-center gap-2 flex-1">
                        <div x-data="{ searchVal: @js((string) request('search', '')) }" class="flex items-center flex-1 min-w-[200px] md:max-w-[280px] search-container bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden shadow-inner focus-within:ring-0 focus-within:border-slate-300 dark:focus-within:border-slate-700">
                            <input type="text" name="search" x-model="searchVal" placeholder="Cari pegawai, NIY, atau kasus..."
                                   style="border: none !important; outline: none !important; box-shadow: none !important;"
                                   class="w-full h-9 px-3 text-xs bg-transparent text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-0">
                            <button type="button" x-show="searchVal.trim() !== ''" @click="searchVal = ''; $nextTick(() => triggerEvalFilter($el));"
                                    class="h-9 px-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors cursor-pointer bg-transparent border-0 flex items-center justify-center" title="Bersihkan pencarian">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="submit"
                                    :class="searchVal.trim() !== '' ? 'bg-indigo-600 text-white dark:bg-indigo-500 dark:text-white' : 'bg-slate-50 dark:bg-slate-800/50 text-slate-700 dark:text-slate-300'"
                                    class="h-9 px-4 font-bold text-xs transition-all duration-150 cursor-pointer whitespace-nowrap flex items-center justify-center border-l border-slate-200 dark:border-slate-800">
                                Cari
                            </button>
                        </div>

                        <!-- Unit -->
                        <select name="unit" onchange="const pos = this.form.querySelector('select[name=position]'); if(pos) pos.value = ''; triggerEvalFilter(this)"
                                class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-44 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                            <option value="">Semua Unit</option>
                            @foreach($schoolUnits as $unit)
                                <option value="{{ $unit->id }}" {{ (string) request('unit') === (string) $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                            @endforeach
                        </select>

                        <!-- Jabatan -->
                        <select name="position" onchange="triggerEvalFilter(this)"
                                class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-44 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                            <option value="">Semua Jabatan</option>
                            @foreach($positions ?? [] as $pos)
                                <option value="{{ $pos }}" {{ ($position ?? request('position')) == $pos ? 'selected' : '' }}>{{ $pos }}</option>
                            @endforeach
                        </select>

                        <!-- Status -->
                        <select name="eval_status" onchange="triggerEvalFilter(this)"
                                class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-44 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                            <option value="">Semua Status</option>
                            <option value="unacknowledged" {{ ($evalStatus ?? request('eval_status')) === 'unacknowledged' ? 'selected' : '' }}>Pending</option>
                            <option value="acknowledged" {{ ($evalStatus ?? request('eval_status')) === 'acknowledged' ? 'selected' : '' }}>Terkonfirmasi</option>
                            <option value="monitoring" {{ ($evalStatus ?? request('eval_status')) === 'monitoring' ? 'selected' : '' }}>Dalam Pemantauan</option>
                            <option value="resolved" {{ ($evalStatus ?? request('eval_status')) === 'resolved' ? 'selected' : '' }}>Pembinaan Selesai</option>
                            <option value="has_notes" {{ ($evalStatus ?? request('eval_status')) === 'has_notes' ? 'selected' : '' }}>Sudah Ada Pembinaan</option>
                            <option value="none" {{ ($evalStatus ?? request('eval_status')) === 'none' ? 'selected' : '' }}>Belum Ada Catatan</option>
                        </select>

                        @if(request()->anyFilled(['search', 'unit', 'position', 'eval_status']) || (request()->filled('per_page') && request('per_page') != 50))
                            <a href="{{ route('employee-evaluations.index') }}" data-no-loader="true"
                               class="h-9 px-3 flex items-center justify-center bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 rounded-lg transition-colors reset-filter-btn" title="Reset Filter">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>

                    <!-- Right Side: Per Page Options -->
                    <div class="flex items-center gap-2 w-full md:w-auto shrink-0 self-end md:self-auto justify-end">
                        <select name="per_page" onchange="triggerEvalFilter(this)"
                                class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-24 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                            @foreach([10, 25, 50, 100, 500] as $pp)
                                <option value="{{ $pp }}" {{ (int) request('per_page', 50) === $pp ? 'selected' : '' }}>{{ $pp }} baris</option>
                            @endforeach
                            <option value="all" {{ request('per_page') === 'all' ? 'selected' : '' }}>Semua</option>
                        </select>
                    </div>
                </form>
            </section>

            <!-- EMPLOYEE EVALUATION TABLE -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden w-full text-left">
                <div class="overflow-x-auto">
                    <table class="w-full lg:table-fixed text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] font-bold">
                                <th class="px-2 py-3 lg:w-11 text-center">No</th>
                                <th class="px-2.5 py-3 lg:w-[22%]">Pegawai</th>
                                <th class="px-2.5 py-3 lg:w-[10.5%] whitespace-nowrap">Tanggal</th>
                                <th class="px-2.5 py-3">Hasil Evaluasi</th>
                                <th class="px-2.5 py-3 lg:w-[17%]">Tindak Lanjut</th>
                                <th class="px-2.5 py-3 lg:w-[13.5%]">Status</th>
                                <th class="px-2.5 py-3 text-right lg:w-[162px]">Aksi</th>
                            </tr>
                        </thead>
                        @php
                            $colors = ['#6366f1', '#ec4899', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#14b8a6', '#f43f5e', '#0ea5e9', '#d946ef'];
                        @endphp
                        @forelse($employees as $idx => $emp)
                            @php
                                $empKey = (string) ($emp['effective_unit_id'] . '-' . $emp['effective_employee_id']);
                                $evals = collect($emp['evaluations'] ?? [])->values();
                                $latest = $emp['display_evaluation'] ?? $emp['latest_evaluation'];
                                $evalCount = $evals->count();
                                $unackCount = $emp['unacknowledged_count'] ?? 0;
                                $rowNum = ($employees->firstItem() ?? 1) + $idx;
                                $photoUrl = $emp['photo_url_resolved'] ?? '';
                                $unitLower = strtolower((string) ($emp['unit_name'] ?? ''));
                                $avatarColor = $colors[$idx % count($colors)];
                                $cleanInitName = trim((string) explode(',', (string) ($emp['raw_name'] ?? $emp['name'] ?? ''))[0]);
                                $initWords = preg_split('/\s+/u', $cleanInitName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                $empInitials = count($initWords) >= 2
                                    ? strtoupper(mb_substr($initWords[0], 0, 1) . mb_substr($initWords[1], 0, 1))
                                    : strtoupper(mb_substr($cleanInitName !== '' ? $cleanInitName : 'PG', 0, 2));
                            @endphp
                            <tbody x-data="{ open: false }" class="border-b border-slate-200 dark:border-slate-800">
                                <tr @if($evalCount > 0) @click="open = !open" :class="open ? 'bg-slate-50/90 dark:bg-slate-800/45' : 'hover:bg-slate-50/70 dark:hover:bg-slate-800/35'" @else class="hover:bg-slate-50/50 dark:hover:bg-slate-800/25" @endif
                                    class="transition-colors align-top {{ $evalCount > 0 ? 'cursor-pointer' : '' }}">
                                    <td class="px-2.5 py-3 text-center text-slate-500 dark:text-slate-400 font-medium">
                                        <div class="inline-flex items-center gap-1">
                                            @if($evalCount > 0)
                                                <svg :class="open ? 'rotate-90 text-indigo-600 dark:text-indigo-400' : 'text-slate-400'"
                                                     class="w-3.5 h-3.5 transition-transform duration-150 shrink-0"
                                                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="m9 18 6-6-6-6"/>
                                                </svg>
                                            @endif
                                            <span>{{ $rowNum }}</span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 min-w-0">
                                        <div class="flex items-start gap-2.5 min-w-0">
                                            @if(!empty($photoUrl))
                                                <img src="{{ $photoUrl }}"
                                                     alt="Foto {{ $emp['name'] }}"
                                                     data-photo-popup
                                                     @click.stop="window.openSaansPhotoPopup?.(@js($photoUrl), @js($emp['name'] ?? 'Pegawai'), @js(strtoupper($emp['unit_name'] ?? '-') . ' • ' . ($emp['position'] ?? '-')))"
                                                     title="Klik untuk perbesar foto"
                                                     class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200 dark:border-slate-700 hover:ring-2 hover:ring-indigo-500 transition-all cursor-zoom-in mt-0.5">
                                            @else
                                                <div class="w-8 h-8 rounded-full flex items-center justify-center text-[11px] font-bold text-white shrink-0 shadow-xs mt-0.5" style="background:{{ $avatarColor }}">
                                                    {{ $empInitials }}
                                                </div>
                                            @endif
                                            <div class="min-w-0 flex-1">
                                                <div class="font-bold text-slate-900 dark:text-slate-100 leading-snug break-words">
                                                    {{ $emp['name'] }}
                                                </div>
                                                <div class="text-[10.5px] text-slate-500 dark:text-slate-400 mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5">
                                                    @if(str_contains($unitLower, 'paud'))
                                                        <span class="inline-flex items-center px-1.5 py-px rounded text-[9.5px] font-bold bg-teal-50 dark:bg-teal-900/30 text-teal-700 dark:text-teal-400 border border-teal-200/50 dark:border-teal-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                                    @elseif(str_contains($unitLower, 'sd'))
                                                        <span class="inline-flex items-center px-1.5 py-px rounded text-[9.5px] font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-200/50 dark:border-blue-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                                    @elseif(str_contains($unitLower, 'smp'))
                                                        <span class="inline-flex items-center px-1.5 py-px rounded text-[9.5px] font-bold bg-purple-50 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 border border-purple-200/50 dark:border-purple-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                                    @else
                                                        <span class="inline-flex items-center px-1.5 py-px rounded text-[9.5px] font-bold bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                                    @endif
                                                    @if(!empty($emp['niy']))
                                                        <span class="font-mono text-slate-600 dark:text-slate-300">{{ $emp['niy'] }}</span>
                                                        <span>&bull;</span>
                                                    @endif
                                                    <span class="truncate max-w-[140px]" title="{{ $emp['position'] ?? ($emp['subject_position'] ?? ($emp['employee_type']['name'] ?? '-')) }}">{{ $emp['position'] ?? ($emp['subject_position'] ?? ($emp['employee_type']['name'] ?? '-')) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        @if($latest)
                                            <div class="font-semibold text-slate-800 dark:text-slate-100">
                                                {{ $latest->evaluation_date?->translatedFormat('d M Y') ?? '-' }}
                                            </div>
                                            <div class="text-[10.5px] text-indigo-600 dark:text-indigo-400 font-semibold mt-0.5">
                                                {{ $evalCount }} pembinaan
                                            </div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 min-w-0">
                                        @if($latest)
                                            <div class="font-semibold text-slate-900 dark:text-slate-100 line-clamp-1 break-words" title="{{ $latest->case_title }}">
                                                {{ $latest->case_title }}
                                            </div>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 mt-0.5 leading-snug break-words" title="{{ $latest->evaluation_result }}">
                                                {{ $latest->evaluation_result }}
                                            </p>
                                        @else
                                            <button type="button"
                                                    @click.stop
                                                    onclick="window.dispatchEvent(new CustomEvent('open-eval-form', { detail: { empKey: @js($empKey) } }))"
                                                    class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer text-left">
                                                <i data-lucide="plus-circle" class="w-3.5 h-3.5 shrink-0"></i>
                                                <span>Belum ada catatan</span>
                                            </button>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 min-w-0">
                                        @if($latest)
                                            @php
                                                $tlTitle = \App\Models\EmployeeEvaluation::STATUSES[$latest->status] ?? $latest->status;
                                                $tlTip = $latest->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED
                                                    ? 'Proses pembinaan untuk catatan ini telah dinyatakan selesai.'
                                                    : 'Pembinaan masih dalam tahap pemantauan HRD.';
                                            @endphp
                                            <div class="inline-flex items-center gap-1 text-[11px] font-bold cursor-help {{ $latest->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}"
                                                 @mouseenter="showTip($el, @js($tlTitle), @js($tlTip))"
                                                 @mouseleave="hideTip()"
                                                 title="{{ $tlTitle }} — {{ $tlTip }}">
                                                {{ $tlTitle }}
                                            </div>
                                            <p class="text-[11px] text-slate-600 dark:text-slate-400 line-clamp-2 mt-0.5 leading-snug break-words" title="{{ $latest->follow_up }}">
                                                {{ $latest->follow_up }}
                                            </p>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 min-w-0">
                                        @if($latest)
                                            @php
                                                $latestIsUnack = ($latest->requires_acknowledgement ?? true) && is_null($latest->acknowledged_at);
                                                $otherUnackCount = max(0, $unackCount - ($latestIsUnack ? 1 : 0));
                                            @endphp
                                            @if(!($latest->requires_acknowledgement ?? true))
                                                <div class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 cursor-help leading-tight"
                                                     @mouseenter="showTip($el, 'Arsip (Tanpa Popup)', 'Catatan historis yang tidak memunculkan popup wajib konfirmasi ke pegawai.')"
                                                     @mouseleave="hideTip()"
                                                     title="Arsip historis tanpa popup konfirmasi ke pegawai">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                                    <span>Arsip</span>
                                                </div>
                                            @elseif($latest->acknowledged_at)
                                                @php
                                                    $ackTimeLabel = $latest->acknowledged_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';
                                                @endphp
                                                <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 cursor-help leading-tight"
                                                     @mouseenter="showTip($el, 'Terkonfirmasi', @js('Pegawai sudah membaca & menyetujui catatan ini pada ' . $ackTimeLabel . '.'))"
                                                     @mouseleave="hideTip()"
                                                     title="Pegawai sudah menyetujui catatan ini pada {{ $ackTimeLabel }}">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                                    <span>Terkonfirmasi</span>
                                                </div>
                                                <div class="text-[10px] text-slate-400 font-mono mt-0.5 pl-3 leading-tight">
                                                    {{ $ackTimeLabel }}
                                                </div>
                                            @else
                                                <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400 cursor-help leading-tight"
                                                     @mouseenter="showTip($el, 'Menunggu konfirmasi pegawai', 'Popup wajib sudah dikirim ke portal unit dan menunggu pegawai klik Paham & Setuju.')"
                                                     @mouseleave="hideTip()"
                                                     title="Menunggu konfirmasi pegawai">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                                    <span>Pending</span>
                                                </div>
                                            @endif

                                            @if($otherUnackCount > 0)
                                                <div class="text-[10px] font-semibold text-rose-600 dark:text-rose-400 mt-1 pl-3 cursor-help leading-tight"
                                                     @mouseenter="showTip($el, 'Ada catatan lama masih Pending', @js($otherUnackCount . ' catatan pembinaan sebelumnya juga masih menunggu konfirmasi pegawai. Klik baris ini untuk melihat rincian.'))"
                                                     @mouseleave="hideTip()"
                                                     title="{{ $otherUnackCount }} catatan lama masih menunggu konfirmasi pegawai">
                                                    +{{ $otherUnackCount }} pending lama
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-2.5 py-3 text-right whitespace-nowrap" @click.stop>
                                        <div class="inline-flex items-center justify-end gap-1">
                                            @if($evalCount > 0)
                                                <button type="button"
                                                        onclick="window.dispatchEvent(new CustomEvent('open-eval-detail', { detail: { empKey: @js($empKey) } }))"
                                                        title="Lihat popup arsip &amp; cetak PDF"
                                                        class="h-7 px-2 inline-flex items-center gap-1 rounded-md bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold transition-colors cursor-pointer">
                                                    <i data-lucide="eye" class="w-3 h-3"></i>
                                                    <span>Detail</span>
                                                </button>
                                            @endif
                                            <button type="button"
                                                    onclick="window.dispatchEvent(new CustomEvent('open-eval-form', { detail: { empKey: @js($empKey) } }))"
                                                    class="h-7 px-2 inline-flex items-center gap-1 rounded-md bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 text-white text-[11px] font-semibold shadow-2xs transition-colors cursor-pointer">
                                                <i data-lucide="plus" class="w-3 h-3"></i>
                                                <span>{{ $evalCount > 0 ? 'Tambah' : 'Catat' }}</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                @if($evalCount > 0)
                                    <tr x-show="open" x-cloak>
                                        <td colspan="7" class="bg-slate-50/80 dark:bg-slate-950/50 px-4 py-3.5 border-t border-slate-200/70 dark:border-slate-800">
                                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                                                <div class="text-[11px] font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                                    Riwayat Pembinaan &mdash; {{ $emp['name'] }} ({{ $evalCount }} catatan)
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <a href="{{ route('employee-evaluations.pdf', [$emp['effective_unit_id'], $emp['effective_employee_id']]) }}" target="_blank"
                                                       class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-100 text-[11px] font-semibold transition-colors">
                                                        <i data-lucide="file-text" class="w-3 h-3"></i>
                                                        <span>Cetak PDF</span>
                                                    </a>
                                                    <button type="button"
                                                            onclick="window.dispatchEvent(new CustomEvent('open-eval-form', { detail: { empKey: @js($empKey) } }))"
                                                            class="h-7 px-2.5 inline-flex items-center gap-1 rounded-md bg-slate-900 dark:bg-indigo-600 text-white hover:bg-slate-800 text-[11px] font-semibold cursor-pointer transition-colors">
                                                        <i data-lucide="plus" class="w-3 h-3"></i>
                                                        <span>Tambah Catatan</span>
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="border border-slate-200/90 dark:border-slate-800 rounded-lg overflow-hidden bg-white dark:bg-slate-900">
                                                <table class="w-full lg:table-fixed text-left border-collapse text-xs">
                                                    <thead>
                                                        <tr class="bg-slate-100/75 dark:bg-slate-950/70 border-b border-slate-200/80 dark:border-slate-800 text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
                                                            <th class="px-2.5 py-2.5 lg:w-10 text-center">#</th>
                                                            <th class="px-2.5 py-2.5 lg:w-[12%] whitespace-nowrap">Tanggal</th>
                                                            <th class="px-2.5 py-2.5">Hasil Evaluasi</th>
                                                            <th class="px-2.5 py-2.5 lg:w-[23%]">Tindak Lanjut</th>
                                                            <th class="px-2.5 py-2.5 lg:w-[15%]">Status</th>
                                                            <th class="px-2.5 py-2.5 lg:w-[156px] text-right">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                                                        @foreach($evals as $i => $ev)
                                                            @php
                                                                $evMatchesFilter = match ($evalStatus ?? '') {
                                                                    'unacknowledged' => (bool) ($ev->requires_acknowledgement ?? true) && is_null($ev->acknowledged_at),
                                                                    'acknowledged' => ! is_null($ev->acknowledged_at),
                                                                    'monitoring' => $ev->status === \App\Models\EmployeeEvaluation::STATUS_MONITORING,
                                                                    'resolved' => $ev->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED,
                                                                    default => false,
                                                                };
                                                            @endphp
                                                            <tr class="{{ $evMatchesFilter ? 'bg-indigo-50/45 dark:bg-indigo-950/20' : '' }} hover:bg-slate-50/50 dark:hover:bg-slate-800/25 align-top">
                                                                <td class="px-2.5 py-3 text-center font-mono text-[11px] font-bold text-slate-400">
                                                                    #{{ $evalCount - $i }}
                                                                </td>
                                                                <td class="px-3 py-3 min-w-0">
                                                                    <div class="font-semibold text-slate-800 dark:text-slate-100">
                                                                        {{ $ev->evaluation_date?->translatedFormat('d M Y') ?? '-' }}
                                                                    </div>
                                                                    <div class="text-[10.5px] text-slate-400 mt-0.5 truncate" title="Oleh {{ $ev->creator->name ?? 'HRD' }}">
                                                                        Oleh {{ $ev->creator->name ?? 'HRD' }}
                                                                    </div>
                                                                </td>
                                                                <td class="px-3 py-3 min-w-0 break-words">
                                                                    <div class="font-semibold text-slate-900 dark:text-slate-100">
                                                                        {{ $ev->case_title }}
                                                                    </div>
                                                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 whitespace-pre-line leading-relaxed mt-1">
                                                                        {{ $ev->evaluation_result }}
                                                                    </p>
                                                                </td>
                                                                <td class="px-3 py-3 min-w-0 break-words">
                                                                    @php
                                                                        $evTlTitle = \App\Models\EmployeeEvaluation::STATUSES[$ev->status] ?? $ev->status;
                                                                        $evTlTip = $ev->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED
                                                                            ? 'Proses pembinaan untuk catatan ini telah dinyatakan selesai.'
                                                                            : 'Pembinaan masih dalam tahap pemantauan HRD.';
                                                                    @endphp
                                                                    <div class="inline-flex text-[11px] font-bold cursor-help {{ $ev->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}"
                                                                         @mouseenter="showTip($el, @js($evTlTitle), @js($evTlTip))"
                                                                         @mouseleave="hideTip()"
                                                                         title="{{ $evTlTitle }} — {{ $evTlTip }}">
                                                                        {{ $evTlTitle }}
                                                                    </div>
                                                                    <p class="text-[11px] text-slate-600 dark:text-slate-400 whitespace-pre-line leading-relaxed mt-1">
                                                                        {{ $ev->follow_up }}
                                                                    </p>
                                                                </td>
                                                                <td class="px-3 py-3 min-w-0">
                                                                    @if(!($ev->requires_acknowledgement ?? true))
                                                                        <div class="inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-500 dark:text-slate-400 cursor-help leading-tight"
                                                                             @mouseenter="showTip($el, 'Arsip (Tanpa Popup)', 'Catatan historis tanpa popup wajib konfirmasi ke pegawai.')"
                                                                             @mouseleave="hideTip()"
                                                                             title="Arsip historis tanpa popup konfirmasi pegawai">
                                                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400 shrink-0"></span>
                                                                            <span>Arsip</span>
                                                                        </div>
                                                                    @elseif($ev->acknowledged_at)
                                                                        @php
                                                                            $evAckTime = $ev->acknowledged_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';
                                                                        @endphp
                                                                        <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 cursor-help leading-tight"
                                                                             @mouseenter="showTip($el, 'Terkonfirmasi', @js('Pegawai sudah membaca & menyetujui catatan ini pada ' . $evAckTime . '.'))"
                                                                             @mouseleave="hideTip()"
                                                                             title="Pegawai sudah menyetujui catatan ini pada {{ $evAckTime }}">
                                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                                                            <span>Terkonfirmasi</span>
                                                                        </div>
                                                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5 pl-3 leading-tight">
                                                                            {{ $evAckTime }}
                                                                        </div>
                                                                    @else
                                                                        <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400 cursor-help leading-tight"
                                                                             @mouseenter="showTip($el, 'Menunggu konfirmasi pegawai', 'Popup wajib sudah dikirim ke portal unit dan menunggu pegawai klik Paham & Setuju.')"
                                                                             @mouseleave="hideTip()"
                                                                             title="Menunggu konfirmasi pegawai">
                                                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                                                            <span>Pending</span>
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                                <td class="px-3 py-3 text-right">
                                                                    <div class="flex flex-wrap items-center justify-end gap-1">
                                                                        @if(($ev->requires_acknowledgement ?? true) && is_null($ev->acknowledged_at))
                                                                            <form method="POST" action="{{ route('employee-evaluations.archive', $ev->id) }}" onsubmit="return confirm('Ubah catatan tanggal {{ $ev->evaluation_date?->translatedFormat('d M Y') }} menjadi Arsip (tanpa popup konfirmasi pegawai)?')" class="inline">
                                                                                @csrf
                                                                                @method('PATCH')
                                                                                <button type="submit"
                                                                                        title="Nonaktifkan popup konfirmasi untuk catatan lama ini"
                                                                                        class="h-7 px-2 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 text-slate-600 dark:text-slate-300 text-[10.5px] font-semibold cursor-pointer">
                                                                                    Arsipkan
                                                                                </button>
                                                                            </form>
                                                                        @endif
                                                                        <button type="button"
                                                                                onclick="window.dispatchEvent(new CustomEvent('open-eval-form', { detail: { empKey: @js($empKey), evalId: {{ (int) $ev->id }} } }))"
                                                                                class="h-7 px-2 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-indigo-400 text-slate-700 dark:text-slate-200 hover:text-indigo-600 text-[10.5px] font-semibold cursor-pointer">
                                                                            Edit
                                                                        </button>
                                                                        <form method="POST" action="{{ route('employee-evaluations.destroy', $ev->id) }}" onsubmit="return confirm('Hapus catatan pembinaan ini?')" class="inline">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit"
                                                                                    class="h-7 px-2 rounded-md border border-rose-200/70 dark:border-rose-900/50 bg-rose-50/60 dark:bg-rose-950/30 hover:bg-rose-100 text-rose-600 dark:text-rose-400 text-[10.5px] font-semibold cursor-pointer">
                                                                                Hapus
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        @empty
                            <tbody>
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <i data-lucide="clipboard-list" class="w-8 h-8 text-slate-300 dark:text-slate-700"></i>
                                            <p class="text-xs">Tidak ada data pegawai yang sesuai dengan filter saat ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        @endforelse
                    </table>
                </div>

                @if($employees->total() > 0)
                    <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/20 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs text-slate-500 dark:text-slate-400">
                        <div>
                            Menampilkan <span class="font-bold text-slate-700 dark:text-slate-300">{{ $employees->firstItem() }}</span>
                            sampai <span class="font-bold text-slate-700 dark:text-slate-300">{{ $employees->lastItem() }}</span>
                            dari <span class="font-bold text-slate-700 dark:text-slate-300">{{ $employees->total() }}</span> pegawai
                        </div>
                        @if($employees->hasPages())
                            <div class="flex items-center gap-1.5 font-semibold">
                                @if ($employees->onFirstPage())
                                    <span class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400 dark:text-slate-600 flex items-center justify-center cursor-not-allowed bg-slate-50 dark:bg-slate-900/20">Sebelumnya</span>
                                @else
                                    <a href="{{ $employees->previousPageUrl() }}" data-no-loader="true" class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center transition-all bg-white dark:bg-slate-900">Sebelumnya</a>
                                @endif
                                <span class="px-3 py-1 font-medium text-slate-700 dark:text-slate-300">
                                    Hal {{ $employees->currentPage() }} / {{ $employees->lastPage() }}
                                </span>
                                @if ($employees->hasMorePages())
                                    <a href="{{ $employees->nextPageUrl() }}" data-no-loader="true" class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center transition-all bg-white dark:bg-slate-900">Berikutnya</a>
                                @else
                                    <span class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400 dark:text-slate-600 flex items-center justify-center cursor-not-allowed bg-slate-50 dark:bg-slate-900/20">Berikutnya</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </section>
        </div>

        <!-- POPUP 1: INFORMASI CATATAN & HASIL EVALUASI PEGAWAI (TIMELINE VIEW) -->
        <template x-teleport="body">
            <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-[70] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs" @click="showDetailModal = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div @click.stop class="relative w-full max-w-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden text-left">
                        <!-- PROFILE HEADER WITH PHOTO -->
                        <div class="px-6 py-4 bg-slate-50/90 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <template x-if="selectedEmp.photo_url">
                                    <img :src="selectedEmp.photo_url" :alt="'Foto ' + (selectedEmp.name || '')"
                                         @click.stop="window.openSaansPhotoPopup?.(selectedEmp.photo_url, selectedEmp.name || 'Pegawai', (selectedEmp.unit_name || '-') + ' • ' + (selectedEmp.position || '-'))"
                                         class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0 cursor-zoom-in">
                                </template>
                                <template x-if="!selectedEmp.photo_url">
                                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 font-extrabold text-base flex items-center justify-center shrink-0"
                                         x-text="getInitials(selectedEmp.name)"></div>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Timeline Pembinaan</span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-200/70 dark:bg-slate-800 text-[9.5px] font-bold uppercase text-slate-700 dark:text-slate-300"
                                              x-text="selectedEmp.unit_name || '-'"></span>
                                    </div>
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate mt-0.5" x-text="selectedEmp.name || '-'"></h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                        <span>NIY: <span class="font-mono text-slate-700 dark:text-slate-300" x-text="selectedEmp.niy || '-'"></span></span>
                                        <span class="mx-1.5 text-slate-300 dark:text-slate-600">&bull;</span>
                                        <span x-text="selectedEmp.position || '-'"></span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <template x-if="(selectedEmp.evaluations || []).length > 0">
                                    <a :href="selectedEmp.pdf_url" target="_blank"
                                       class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                        <span>Cetak PDF</span>
                                    </a>
                                </template>
                                <button type="button"
                                        @click="switchDetailToForm()"
                                        class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 text-white text-xs font-semibold cursor-pointer transition-colors">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                    <span>Tambah Pembinaan</span>
                                </button>
                                <button type="button" @click="showDetailModal = false"
                                        class="w-8 h-8 rounded-full bg-slate-200/70 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center justify-center text-slate-500 dark:text-slate-300 cursor-pointer transition-colors"
                                        aria-label="Tutup">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <!-- TIMELINE SUMMARY BAR -->
                        <template x-if="(selectedEmp.evaluations || []).length > 0">
                            <div class="px-6 py-2.5 bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px]">
                                <span class="text-slate-500 dark:text-slate-400">
                                    Total Riwayat: <strong class="text-slate-900 dark:text-slate-100" x-text="(selectedEmp.evaluations || []).length + ' pembinaan'"></strong>
                                </span>
                                <span class="text-emerald-600 dark:text-emerald-400">
                                    Terkonfirmasi: <strong x-text="(selectedEmp.evaluations || []).filter(e => e.is_acknowledged).length"></strong>
                                </span>
                                <span class="text-rose-600 dark:text-rose-400 cursor-help" title="Menunggu konfirmasi pegawai">
                                    Pending: <strong x-text="(selectedEmp.evaluations || []).filter(e => e.requires_acknowledgement && !e.is_acknowledged).length"></strong>
                                </span>
                                <span class="text-amber-600 dark:text-amber-400">
                                    Dalam Pemantauan: <strong x-text="(selectedEmp.evaluations || []).filter(e => e.status === 'monitoring').length"></strong>
                                </span>
                            </div>
                        </template>

                        <!-- CHRONOLOGICAL VERTICAL TIMELINE -->
                        <div class="max-h-[68vh] overflow-y-auto px-6 py-5">
                            <template x-if="(selectedEmp.evaluations || []).length === 0">
                                <div class="py-8 text-center space-y-2.5">
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada catatan pembinaan untuk pegawai ini.</p>
                                    <button type="button" @click="switchDetailToForm()"
                                            class="h-8 px-4 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white text-xs font-semibold cursor-pointer">
                                        + Tambah Pembinaan Sekarang
                                    </button>
                                </div>
                            </template>

                            <div class="relative space-y-6" x-show="(selectedEmp.evaluations || []).length > 0">
                                <!-- VERTICAL TIMELINE RAIL -->
                                <div class="absolute left-[11px] top-2 bottom-2 w-0.5 bg-slate-200 dark:bg-slate-800 pointer-events-none"></div>

                                <template x-for="(ev, idx) in (selectedEmp.evaluations || [])" :key="ev.id">
                                    <article class="relative pl-9">
                                        <!-- TIMELINE NODE ICON -->
                                        <div class="absolute left-0 top-0.5 w-6 h-6 rounded-full flex items-center justify-center ring-4 ring-white dark:ring-slate-900 shadow-xs"
                                             :class="!ev.requires_acknowledgement ? 'bg-slate-400 text-white' : (ev.is_acknowledged ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white')">
                                            <template x-if="ev.is_acknowledged">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                            </template>
                                            <template x-if="ev.requires_acknowledgement && !ev.is_acknowledged">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
                                            </template>
                                            <template x-if="!ev.requires_acknowledgement">
                                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="5" x="2" y="3" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/></svg>
                                            </template>
                                        </div>

                                        <!-- TIMELINE HEADER & ACTIONS -->
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div class="space-y-0.5">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-xs sm:text-sm font-bold text-slate-900 dark:text-slate-100" x-text="ev.evaluation_date_label"></span>
                                                    <span class="text-[11px] font-mono text-slate-400" x-text="'Catatan #' + ((selectedEmp.evaluations || []).length - idx)"></span>
                                                    <span class="text-[11px] font-bold"
                                                          :class="ev.status === 'resolved' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                                                          x-text="'• ' + ev.status_label"></span>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px]">
                                                    <span class="font-semibold cursor-help"
                                                          :title="!ev.requires_acknowledgement ? 'Arsip historis tanpa popup konfirmasi' : (ev.is_acknowledged ? ('Pegawai sudah menyetujui pada ' + (ev.acknowledged_at_label || '') + ' WIB') : 'Menunggu konfirmasi pegawai')"
                                                          :class="!ev.requires_acknowledgement ? 'text-slate-500 dark:text-slate-400' : (ev.is_acknowledged ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400')"
                                                          x-text="!ev.requires_acknowledgement ? 'Arsip (Tanpa Popup)' : (ev.is_acknowledged ? ('Terkonfirmasi pada ' + (ev.acknowledged_at_label || '') + ' WIB') : 'Pending')"></span>
                                                    <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                                                    <span class="text-slate-400" x-text="'Oleh ' + ev.creator_name"></span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <template x-if="ev.requires_acknowledgement && !ev.is_acknowledged">
                                                    <form method="POST" :action="ev.archive_url" onsubmit="return confirm('Ubah catatan ini menjadi Arsip tanpa popup konfirmasi pegawai?')" class="inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                                class="h-7 px-2.5 rounded-md border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 hover:bg-slate-100 text-slate-600 dark:text-slate-300 text-[11px] font-semibold cursor-pointer">
                                                            Jadikan Arsip
                                                        </button>
                                                    </form>
                                                </template>
                                                <button type="button" @click="switchDetailToForm(ev)"
                                                        class="h-7 px-2.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:border-indigo-400 text-slate-700 dark:text-slate-200 hover:text-indigo-600 text-[11px] font-semibold cursor-pointer">
                                                    Edit
                                                </button>
                                                <form method="POST" :action="ev.delete_url" onsubmit="return confirm('Hapus catatan pembinaan ini?')" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="h-7 px-2.5 rounded-md border border-rose-200/70 dark:border-rose-900/50 bg-rose-50/60 dark:bg-rose-950/30 hover:bg-rose-100 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer">
                                                        Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        <!-- TIMELINE CONTENT BODY (OPEN TYPOGRAPHY, NO NESTED CARD) -->
                                        <div class="mt-2.5 pb-5 border-b border-slate-100 dark:border-slate-800/80 space-y-2 text-xs">
                                            <div>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Kasus / Permasalahan</span>
                                                <p class="font-semibold text-slate-900 dark:text-slate-100 whitespace-pre-line leading-relaxed mt-0.5" x-text="ev.case_title"></p>
                                            </div>
                                            <div>
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Hasil Pembinaan Mandiri</span>
                                                <p class="text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed mt-0.5" x-text="ev.evaluation_result"></p>
                                            </div>
                                            <div class="border-l-2 border-slate-300 dark:border-slate-700 pl-3 pt-0.5">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tindak Lanjut</span>
                                                <p class="text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed mt-0.5" x-text="ev.follow_up"></p>
                                            </div>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </div>

                        <div class="px-6 py-3 bg-slate-50 dark:bg-slate-950/70 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end">
                            <button type="button" @click="showDetailModal = false"
                                    class="h-8 px-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 cursor-pointer">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- POPUP 2: MODAL FORM TAMBAH / EDIT PEMBINAAN PEGAWAI -->
        <template x-teleport="body">
            <div x-show="showFormModal" x-cloak class="fixed inset-0 z-[75] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs" @click="showFormModal = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div @click.stop class="relative w-full max-w-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden text-left">
                        <!-- PROFILE HEADER WITH PHOTO -->
                        <div class="px-6 py-4 bg-slate-50/90 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <template x-if="selectedEmp.photo_url">
                                    <img :src="selectedEmp.photo_url" :alt="'Foto ' + (selectedEmp.name || '')"
                                         @click.stop="window.openSaansPhotoPopup?.(selectedEmp.photo_url, selectedEmp.name || 'Pegawai', (selectedEmp.unit_name || '-') + ' • ' + (selectedEmp.position || '-'))"
                                         class="w-12 h-12 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0 cursor-zoom-in">
                                </template>
                                <template x-if="!selectedEmp.photo_url">
                                    <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 font-extrabold text-sm flex items-center justify-center shrink-0"
                                         x-text="getInitials(selectedEmp.name)"></div>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400"
                                              x-text="editingId ? 'Edit Catatan Pembinaan' : 'Input Pembinaan Mandiri'"></span>
                                        <span class="px-1.5 py-0.5 rounded bg-slate-200/70 dark:bg-slate-800 text-[9.5px] font-bold uppercase text-slate-700 dark:text-slate-300"
                                              x-text="selectedEmp.unit_name || '-'"></span>
                                    </div>
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white truncate mt-0.5" x-text="selectedEmp.name || '-'"></h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                        <span>NIY: <span class="font-mono text-slate-700 dark:text-slate-300" x-text="selectedEmp.niy || '-'"></span></span>
                                        <span class="mx-1.5 text-slate-300 dark:text-slate-600">&bull;</span>
                                        <span x-text="selectedEmp.position || '-'"></span>
                                    </p>
                                </div>
                            </div>
                            <button type="button" @click="showFormModal = false"
                                    class="w-8 h-8 rounded-full bg-slate-200/70 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 flex items-center justify-center text-slate-500 dark:text-slate-300 cursor-pointer shrink-0 transition-colors"
                                    aria-label="Tutup">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <form method="POST"
                              :action="editingId ? editingActionUrl : '{{ route('employee-evaluations.store') }}'"
                              @submit="submitting = true"
                              class="p-6 space-y-4 text-xs">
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

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div>
                                    <label class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Tanggal Pembinaan <span class="text-rose-500">*</span></label>
                                    <input type="date" name="evaluation_date" x-model="formDate" required
                                           @change="if (!editingId && $event.target.value) { formRequiresAck = ($event.target.value >= @js($todayStr)); }"
                                           class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Status Tindak Lanjut <span class="text-rose-500">*</span></label>
                                    <input type="hidden" name="status" :value="formStatus">
                                    <div class="grid grid-cols-2 gap-2 h-9">
                                        <button type="button" @click="formStatus = 'monitoring'"
                                                :class="formStatus === 'monitoring' ? 'bg-amber-500 text-white border-amber-500 shadow-2xs' : 'bg-white dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                                                class="rounded-lg border text-[11px] font-bold transition-colors cursor-pointer">
                                            Dalam Pemantauan
                                        </button>
                                        <button type="button" @click="formStatus = 'resolved'"
                                                :class="formStatus === 'resolved' ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs' : 'bg-white dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                                                class="rounded-lg border text-[11px] font-bold transition-colors cursor-pointer">
                                            Selesai
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Kasus / Pokok Permasalahan <span class="text-rose-500">*</span></label>
                                <textarea name="case_title" rows="2" x-model="formCase" required
                                          placeholder="Contoh: Keterlambatan hadir berulang / kedisiplinan / evaluasi kinerja mengajar..."
                                          class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500"></textarea>
                            </div>

                            <div>
                                <label class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Hasil Evaluasi / Pembinaan Mandiri <span class="text-rose-500">*</span></label>
                                <textarea name="evaluation_result" rows="3" x-model="formResult" required
                                          placeholder="Ketik hasil pembinaan mandiri, respon pegawai, dan kesepakatan yang dicapai..."
                                          class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500"></textarea>
                            </div>

                            <div>
                                <label class="block text-[10.5px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">Tindak Lanjut <span class="text-rose-500">*</span></label>
                                <textarea name="follow_up" rows="2" x-model="formFollowUp" required
                                          placeholder="Contoh: Pemantauan kehadiran 2 minggu ke depan &amp; evaluasi ulang bersama Kepala Unit..."
                                          class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500"></textarea>
                            </div>

                            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 space-y-2.5">
                                <template x-if="!(editingId && editingIsAcknowledged)">
                                    <div class="space-y-2">
                                        <label class="flex items-start gap-2.5 cursor-pointer">
                                            <input type="checkbox" name="requires_acknowledgement" value="1" x-model="formRequiresAck"
                                                   class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span class="text-[11px] text-slate-700 dark:text-slate-200 leading-snug">
                                                <strong>Kirim popup konfirmasi ke portal unit pegawai</strong>
                                                <span class="block text-[10.5px] text-slate-500 dark:text-slate-400 mt-0.5">Hapus centang bila hanya menginput arsip pembinaan tanggal lampau tanpa memunculkan popup.</span>
                                            </span>
                                        </label>
                                        <template x-if="formDate && formDate < @js($todayStr) && !formRequiresAck">
                                            <div class="border-l-2 border-slate-400 bg-slate-50 dark:bg-slate-800/50 px-3 py-1.5 text-[11px] text-slate-600 dark:text-slate-300">
                                                Tanggal lampau: otomatis disimpan sebagai <strong>Arsip (Tanpa Popup)</strong>. Centang kotak di atas jika tetap ingin mengirim popup konfirmasi.
                                            </div>
                                        </template>
                                        <template x-if="formDate && formDate < @js($todayStr) && formRequiresAck">
                                            <div class="border-l-2 border-amber-500 bg-amber-50/70 dark:bg-amber-950/30 px-3 py-1.5 text-[11px] text-amber-800 dark:text-amber-300">
                                                Tanggal lampau terdeteksi — jika ini arsip lama yang tidak perlu konfirmasi ulang, hapus centang di atas.
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="editingId && editingIsAcknowledged">
                                    <div class="space-y-2.5">
                                        <input type="hidden" name="requires_acknowledgement" value="1">
                                        <div class="border-l-2 border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30 px-3 py-2 text-[11px] text-emerald-800 dark:text-emerald-300 leading-relaxed">
                                            Catatan ini sudah <strong>Terkonfirmasi Pegawai</strong>. Mengubah status ke <strong>Selesai</strong> atau menyimpan perubahan tidak akan memunculkan popup lagi.
                                        </div>
                                        <label class="flex items-start gap-2.5 cursor-pointer pt-0.5">
                                            <input type="checkbox" name="reset_acknowledgement" value="1" x-model="formResetAck"
                                                   class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                            <span class="text-[11px] text-amber-700 dark:text-amber-300 leading-snug">
                                                <strong>Kirim ulang popup konfirmasi ke pegawai</strong> — centang hanya bila perubahan catatan perlu dikonfirmasi ulang di portal unit.
                                            </span>
                                        </label>
                                    </div>
                                </template>
                            </div>

                            <div class="pt-3 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="showFormModal = false"
                                        class="h-9 px-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 font-semibold hover:bg-slate-50 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" :disabled="submitting"
                                        class="h-9 px-5 rounded-lg bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 text-white font-semibold cursor-pointer disabled:opacity-60">
                                    <span x-text="submitting ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan' : 'Simpan Pembinaan')"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
        <!-- FLOATING STATUS HOVER TOOLTIP (TELEPORTED TO BODY SO NEVER CLIPPED BY TABLE SCROLL) -->
        <template x-teleport="body">
            <div x-show="tipVisible" x-cloak
                 :style="`position: fixed; left: ${tipX}px; top: ${tipY}px; transform: translate(-50%, -100%); z-index: 120;`"
                 class="pointer-events-none max-w-[260px] px-3 py-2 rounded-xl bg-slate-900 dark:bg-slate-800 text-white shadow-xl border border-slate-700/80 text-left">
                <div class="text-[11px] font-bold text-white leading-snug" x-text="tipTitle"></div>
                <div class="text-[10px] text-slate-300 leading-relaxed mt-0.5" x-show="tipBody" x-text="tipBody"></div>
            </div>
        </template>
    </div>

    <script>
        function readEvalPayload() {
            const el = document.getElementById('eval-page-data');
            if (!el) return {};
            try {
                return JSON.parse(el.textContent || '{}') || {};
            } catch (e) {
                return {};
            }
        }

        window.employeeEvaluationApp = function () {
            return {
                getInitials(name) {
                    const clean = String(name || '').split(',')[0].trim();
                    const parts = clean.split(/\s+/).filter(Boolean);
                    if (parts.length >= 2) {
                        return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
                    }
                    return (clean.substring(0, 2) || 'PG').toUpperCase();
                },
                tipVisible: false,
                tipTitle: '',
                tipBody: '',
                tipX: 0,
                tipY: 0,
                showTip(el, title, body = '') {
                    if (!el) return;
                    const rect = el.getBoundingClientRect();
                    const padding = 140;
                    const centerX = rect.left + (rect.width / 2);
                    this.tipX = Math.max(padding, Math.min(window.innerWidth - padding, centerX));
                    this.tipY = Math.max(56, rect.top - 8);
                    this.tipTitle = title || '';
                    this.tipBody = body || '';
                    this.tipVisible = true;
                },
                hideTip() {
                    this.tipVisible = false;
                },
                showDetailModal: false,
                showFormModal: false,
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
                    const map = readEvalPayload();
                    const emp = map[empKey];
                    if (!emp) return;
                    this.selectedEmp = emp;
                    this.showFormModal = false;
                    this.showDetailModal = true;
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },
                openForm(empKey, evOrId = null) {
                    const map = readEvalPayload();
                    const emp = map[empKey];
                    if (!emp) return;
                    let ev = null;
                    if (evOrId && typeof evOrId === 'object') {
                        ev = evOrId;
                    } else if (evOrId) {
                        ev = (emp.evaluations || []).find((item) => Number(item.id) === Number(evOrId)) || null;
                    }
                    this.selectedEmp = emp;
                    this.showDetailModal = false;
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
                    this.showFormModal = true;
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },
                switchDetailToForm(ev = null) {
                    const empKey = this.selectedEmp && this.selectedEmp.emp_key;
                    if (!empKey) return;
                    this.openForm(empKey, ev);
                }
            };
        };

        document.addEventListener('DOMContentLoaded', () => {
            window.triggerEvalFilter = function (element) {
                const form = element ? element.closest('form') : document.getElementById('eval-filter-form');
                if (form) {
                    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                }
            };

            async function loadEvalTable(url) {
                const container = document.getElementById('eval-table-container');
                if (!container) {
                    window.location.href = url;
                    return;
                }
                container.classList.add('opacity-40', 'pointer-events-none');
                if (typeof NProgress !== 'undefined') NProgress.start();

                try {
                    const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const htmlText = await response.text();
                    const doc = new DOMParser().parseFromString(htmlText, 'text/html');
                    const nextContainer = doc.getElementById('eval-table-container');
                    if (nextContainer) {
                        container.innerHTML = nextContainer.innerHTML;
                        window.history.pushState({}, '', url);
                        if (window.lucide) window.lucide.createIcons();
                        window.scanSearchableSelects?.(container);
                    } else {
                        window.location.href = url;
                    }
                } catch (e) {
                    window.location.href = url;
                } finally {
                    container.classList.remove('opacity-40', 'pointer-events-none');
                    if (typeof NProgress !== 'undefined') NProgress.done();
                }
            }

            document.addEventListener('submit', (e) => {
                const form = e.target.closest('#eval-filter-form');
                if (form) {
                    e.preventDefault();
                    const queryParams = new URLSearchParams(new FormData(form)).toString();
                    loadEvalTable(`${window.location.pathname}?${queryParams}`);
                }
            });

            document.addEventListener('click', (e) => {
                const link = e.target.closest('a');
                if (!link || !link.href) return;
                if (link.classList.contains('no-ajax')) return;
                if (link.closest('#eval-table-container') && (link.classList.contains('reset-filter-btn') || link.href.includes('page='))) {
                    e.preventDefault();
                    try {
                        const targetUrl = new URL(link.href);
                        loadEvalTable(targetUrl.pathname + targetUrl.search);
                    } catch (err) {
                        loadEvalTable(link.href);
                    }
                }
            });
        });
    </script>

    <style>
        @media (min-width: 768px) {
            .search-container {
                max-width: 280px !important;
            }
        }
    </style>
</x-admin-layout>
