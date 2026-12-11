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
                    'creator_name' => $ev->creator->name ?? 'HRD',
                    'updated_at_label' => $ev->updated_at ? $ev->updated_at->format('d/m/Y H:i') : '-',
                    'update_url' => route('employee-evaluations.update', $ev->id),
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
         @open-eval-form.window="openForm($event.detail.empKey, $event.detail.evalItem || null)">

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
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">Daftar seluruh pegawai lintas unit untuk mencatat hasil pembinaan mandiri, tanggal, kasus, dan tindak lanjut.</p>
                </div>
                <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 shadow-2xs shrink-0">
                    <i data-lucide="users-2" class="w-3.5 h-3.5"></i>
                    <span>Data Pegawai</span>
                </a>
            </section>

            <!-- KPI SUMMARY STRIP -->
            <section class="flex flex-wrap items-center gap-2 sm:gap-2.5 w-full text-xs">
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/60 dark:border-indigo-900/40 text-indigo-800 dark:text-indigo-300 shadow-2xs">
                    <i data-lucide="users" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Total Pegawai:</span>
                    <span class="font-bold text-xs font-mono text-indigo-700 dark:text-indigo-300">{{ $stats['total_employees'] }}</span>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/60 dark:border-emerald-900/40 text-emerald-800 dark:text-emerald-300 shadow-2xs">
                    <i data-lucide="clipboard-check" class="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Sudah Dibina:</span>
                    <span class="font-bold text-xs font-mono text-emerald-700 dark:text-emerald-300">{{ $stats['evaluated_employees'] }}</span>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/60 dark:border-amber-900/40 text-amber-800 dark:text-amber-300 shadow-2xs">
                    <i data-lucide="clock-3" class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Dalam Pemantauan:</span>
                    <span class="font-bold text-xs font-mono text-amber-700 dark:text-amber-300">{{ $stats['monitoring_employees'] }}</span>
                </div>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 shadow-2xs">
                    <i data-lucide="file-text" class="w-3.5 h-3.5 text-slate-500 shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-500 dark:text-slate-400">Total Catatan:</span>
                    <span class="font-bold text-xs font-mono text-slate-800 dark:text-slate-200">{{ $stats['total_notes'] }}</span>
                </div>
            </section>

            <!-- FILTERS & SEARCH -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm w-full text-left">
                <form id="eval-filter-form" data-no-loader="true" method="GET" action="{{ route('employee-evaluations.index') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
                    <div class="flex flex-wrap items-center gap-2 flex-1">
                        <div x-data="{ searchVal: @js((string) request('search', '')) }" class="flex items-center flex-1 min-w-[220px] search-container bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden shadow-inner">
                            <input type="text" name="search" x-model="searchVal" placeholder="Cari nama pegawai, NIY, jabatan, atau kasus..."
                                   style="border: none !important; outline: none !important; box-shadow: none !important;"
                                   class="w-full h-9 px-3 text-xs bg-transparent text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-0">
                            <button type="button" x-show="searchVal.trim() !== ''" @click="searchVal = ''; $nextTick(() => triggerEvalFilter($el));"
                                    class="h-9 px-2.5 text-slate-400 hover:text-slate-600 cursor-pointer bg-transparent border-0 flex items-center justify-center" title="Bersihkan pencarian">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="submit"
                                    :class="searchVal.trim() !== '' ? 'bg-indigo-600 text-white' : 'bg-slate-50 dark:bg-slate-800/50 text-slate-700 dark:text-slate-300'"
                                    class="h-9 px-4 font-bold text-xs transition-all cursor-pointer whitespace-nowrap flex items-center justify-center border-l border-slate-200 dark:border-slate-800">
                                Cari
                            </button>
                        </div>

                        <select name="unit" onchange="triggerEvalFilter(this)" class="h-9 px-3 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 cursor-pointer">
                            <option value="">Semua Unit</option>
                            @foreach($schoolUnits as $unit)
                                <option value="{{ $unit->id }}" {{ (string) request('unit') === (string) $unit->id ? 'selected' : '' }}>Unit {{ $unit->name }}</option>
                            @endforeach
                        </select>

                        <select name="eval_status" onchange="triggerEvalFilter(this)" class="h-9 px-3 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 cursor-pointer">
                            <option value="">Semua Status Evaluasi</option>
                            <option value="has_notes" {{ request('eval_status') === 'has_notes' ? 'selected' : '' }}>Sudah Ada Pembinaan</option>
                            <option value="monitoring" {{ request('eval_status') === 'monitoring' ? 'selected' : '' }}>Dalam Pemantauan</option>
                            <option value="resolved" {{ request('eval_status') === 'resolved' ? 'selected' : '' }}>Selesai Dibina</option>
                            <option value="none" {{ request('eval_status') === 'none' ? 'selected' : '' }}>Belum Ada Catatan</option>
                        </select>

                        <select name="per_page" onchange="triggerEvalFilter(this)" class="h-9 px-3 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 cursor-pointer">
                            @foreach([25, 50, 100] as $pp)
                                <option value="{{ $pp }}" {{ (int) request('per_page', 50) === $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                            @endforeach
                            <option value="all" {{ request('per_page') === 'all' ? 'selected' : '' }}>Semua</option>
                        </select>

                        @if(request()->anyFilled(['search', 'unit', 'eval_status']))
                            <a href="{{ route('employee-evaluations.index') }}" data-no-loader="true"
                               class="h-9 px-3 inline-flex items-center justify-center bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 rounded-lg reset-filter-btn" title="Reset Filter">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </section>

            <!-- EMPLOYEE EVALUATION TABLE -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden w-full text-left">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] font-bold">
                                <th class="px-4 py-3 w-12">No</th>
                                <th class="px-4 py-3 min-w-[230px]">Pegawai</th>
                                <th class="px-4 py-3 w-28">Unit</th>
                                <th class="px-4 py-3 min-w-[290px]">Hasil Evaluasi</th>
                                <th class="px-4 py-3 min-w-[210px]">Tanggal &amp; Tindak Lanjut</th>
                                <th class="px-4 py-3 text-right w-44">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @php
                                $colors = ['#6366f1', '#ec4899', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#14b8a6', '#f43f5e', '#0ea5e9', '#d946ef'];
                            @endphp
                            @forelse($employees as $idx => $emp)
                                @php
                                    $empKey = (string) ($emp['effective_unit_id'] . '-' . $emp['effective_employee_id']);
                                    $latest = $emp['latest_evaluation'];
                                    $evalCount = $emp['evaluation_count'];
                                    $rowNum = ($employees->firstItem() ?? 1) + $idx;
                                    $photoUrl = $emp['photo_url_resolved'] ?? '';
                                    $unitLower = strtolower((string) ($emp['unit_name'] ?? ''));
                                    $avatarColor = $colors[$idx % count($colors)];
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/35 transition-colors align-top">
                                    <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400 font-medium">
                                        {{ $rowNum }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if(!empty($photoUrl))
                                                <img src="{{ $photoUrl }}"
                                                     alt="Foto {{ $emp['name'] }}"
                                                     data-photo-popup
                                                     @click.stop="window.openSaansPhotoPopup?.(@js($photoUrl), @js($emp['name'] ?? 'Pegawai'), @js(strtoupper($emp['unit_name'] ?? '-') . ' • ' . ($emp['position'] ?? '-')))"
                                                     title="Klik untuk perbesar foto"
                                                     class="w-9 h-9 rounded-full object-cover shrink-0 border border-slate-200 dark:border-slate-700 hover:ring-2 hover:ring-indigo-500 transition-all cursor-zoom-in">
                                            @else
                                                <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold text-white shrink-0 shadow-xs" style="background:{{ $avatarColor }}">
                                                    {{ strtoupper(substr($emp['raw_name'] ?? $emp['name'], 0, 2)) }}
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <button type="button"
                                                        onclick="window.dispatchEvent(new CustomEvent('{{ $latest ? 'open-eval-detail' : 'open-eval-form' }}', { detail: { empKey: @js($empKey) } }))"
                                                        class="text-left font-bold text-slate-900 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer">
                                                    {{ $emp['name'] }}
                                                </button>
                                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 flex flex-wrap items-center gap-x-1.5">
                                                    @if(!empty($emp['niy']))
                                                        <span class="font-mono text-slate-600 dark:text-slate-300">NIY: {{ $emp['niy'] }}</span>
                                                        <span>&bull;</span>
                                                    @endif
                                                    <span>{{ $emp['position'] ?? ($emp['subject_position'] ?? ($emp['employee_type']['name'] ?? '-')) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if(str_contains($unitLower, 'paud'))
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 dark:bg-teal-900/30 text-teal-700 dark:text-teal-400 border border-teal-200/50 dark:border-teal-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                        @elseif(str_contains($unitLower, 'sd'))
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-200/50 dark:border-blue-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                        @elseif(str_contains($unitLower, 'smp'))
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 border border-purple-200/50 dark:border-purple-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if($latest)
                                            <button type="button"
                                                    onclick="window.dispatchEvent(new CustomEvent('open-eval-detail', { detail: { empKey: @js($empKey) } }))"
                                                    title="Klik untuk melihat detail catatan &amp; hasil evaluasi"
                                                    class="w-full text-left group rounded-lg p-2 -m-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/30 transition-colors cursor-pointer">
                                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                                    @if($latest->status === \App\Models\EmployeeEvaluation::STATUS_RESOLVED)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/60">
                                                            Selesai
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200/70 dark:border-amber-800/60">
                                                            Dalam Pemantauan
                                                        </span>
                                                    @endif
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 group-hover:bg-indigo-100 group-hover:text-indigo-700 dark:group-hover:bg-indigo-900/50 dark:group-hover:text-indigo-300 transition-colors">
                                                        <i data-lucide="eye" class="w-2.5 h-2.5"></i>
                                                        {{ $evalCount }} catatan
                                                    </span>
                                                </div>
                                                <div class="font-semibold text-slate-800 dark:text-slate-100 line-clamp-1 group-hover:text-indigo-700 dark:group-hover:text-indigo-300">
                                                    Kasus: {{ \Illuminate\Support\Str::limit($latest->case_title, 70) }}
                                                </div>
                                                <div class="text-[11px] text-slate-600 dark:text-slate-400 line-clamp-2 mt-0.5">
                                                    {{ \Illuminate\Support\Str::limit($latest->evaluation_result, 110) }}
                                                </div>
                                            </button>
                                        @else
                                            <button type="button"
                                                    onclick="window.dispatchEvent(new CustomEvent('open-eval-form', { detail: { empKey: @js($empKey) } }))"
                                                    class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-dashed border-slate-300 dark:border-slate-700 text-[11px] font-medium text-slate-400 hover:border-indigo-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer">
                                                <i data-lucide="edit-3" class="w-3 h-3"></i>
                                                <span>Belum ada hasil evaluasi — klik untuk isi</span>
                                            </button>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if($latest)
                                            <div class="inline-flex items-center gap-1.5 font-semibold text-slate-800 dark:text-slate-200 whitespace-nowrap">
                                                <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                                <span>{{ $latest->evaluation_date?->translatedFormat('d M Y') ?? '-' }}</span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 mt-0.5">
                                                {{ \Illuminate\Support\Str::limit($latest->follow_up, 85) }}
                                            </div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if($evalCount > 0)
                                                <button type="button"
                                                        onclick="window.dispatchEvent(new CustomEvent('open-eval-detail', { detail: { empKey: @js($empKey) } }))"
                                                        title="Lihat info catatan &amp; hasil evaluasi"
                                                        class="h-8 px-2.5 inline-flex items-center gap-1 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-[11px] font-semibold transition-colors cursor-pointer">
                                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                                    <span>Detail</span>
                                                </button>
                                            @endif
                                            <button type="button"
                                                    onclick="window.dispatchEvent(new CustomEvent('open-eval-form', { detail: { empKey: @js($empKey) } }))"
                                                    class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 text-white text-[11px] font-semibold shadow-2xs transition-colors cursor-pointer">
                                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                                <span>{{ $evalCount > 0 ? 'Tambah' : 'Catat' }}</span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <i data-lucide="clipboard-list" class="w-8 h-8 text-slate-300 dark:text-slate-700"></i>
                                            <p class="text-xs">Tidak ada data pegawai yang sesuai dengan filter saat ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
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

        <!-- POPUP 1: INFORMASI CATATAN & HASIL EVALUASI PEGAWAI (READ VIEW) -->
        <template x-teleport="body">
            <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-[70] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs" @click="showDetailModal = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div @click.stop class="relative w-full max-w-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden text-left">
                        <!-- HEADER -->
                        <div class="px-5 py-4 bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="selectedEmp.photo_url">
                                    <img :src="selectedEmp.photo_url" :alt="'Foto ' + (selectedEmp.name || '')"
                                         @click.stop="window.openSaansPhotoPopup?.(selectedEmp.photo_url, selectedEmp.name || 'Pegawai', (selectedEmp.unit_name || '-') + ' • ' + (selectedEmp.position || '-'))"
                                         class="w-11 h-11 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0 cursor-zoom-in">
                                </template>
                                <template x-if="!selectedEmp.photo_url">
                                    <div class="w-11 h-11 rounded-full bg-indigo-600 text-white font-bold text-sm flex items-center justify-center shrink-0"
                                         x-text="(selectedEmp.name || 'P').substring(0, 2).toUpperCase()"></div>
                                </template>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Informasi Hasil Evaluasi &amp; Pembinaan</span>
                                    </div>
                                    <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-slate-50 truncate" x-text="selectedEmp.name || '-'"></h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                                        <span class="font-bold text-slate-700 dark:text-slate-300 uppercase" x-text="selectedEmp.unit_name || '-'"></span>
                                        <span class="mx-1">&bull;</span>
                                        <span>NIY: <span class="font-mono" x-text="selectedEmp.niy || '-'"></span></span>
                                        <span class="mx-1">&bull;</span>
                                        <span x-text="selectedEmp.position || '-'"></span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <template x-if="(selectedEmp.evaluations || []).length > 0">
                                    <a :href="selectedEmp.pdf_url" target="_blank"
                                       class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900 text-xs font-semibold hover:bg-rose-100">
                                        <i data-lucide="file-text" class="w-3.5 h-3.5"></i>
                                        <span>Cetak PDF</span>
                                    </a>
                                </template>
                                <button type="button"
                                        @click="switchDetailToForm()"
                                        class="h-8 px-3 inline-flex items-center gap-1.5 rounded-lg bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 text-white text-xs font-semibold cursor-pointer">
                                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                    <span>Tambah Pembinaan</span>
                                </button>
                                <button type="button" @click="showDetailModal = false"
                                        class="w-8 h-8 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 cursor-pointer"
                                        aria-label="Tutup">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>

                        <!-- BODY: RIWAYAT CATATAN -->
                        <div class="p-5 max-h-[75vh] overflow-y-auto space-y-3.5">
                            <template x-if="(selectedEmp.evaluations || []).length === 0">
                                <div class="p-8 rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-center space-y-2">
                                    <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada catatan pembinaan untuk pegawai ini.</p>
                                    <button type="button" @click="switchDetailToForm()"
                                            class="h-8 px-4 rounded-lg bg-indigo-600 text-white text-xs font-semibold cursor-pointer">
                                        + Tambah Pembinaan Sekarang
                                    </button>
                                </div>
                            </template>

                            <template x-for="(ev, idx) in (selectedEmp.evaluations || [])" :key="ev.id">
                                <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/40 p-4 space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/70 dark:border-slate-800 pb-2.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10px] font-bold text-slate-600 dark:text-slate-300"
                                                  x-text="'#' + ((selectedEmp.evaluations || []).length - idx)"></span>
                                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-900 dark:text-slate-100">
                                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-indigo-500"></i>
                                                <span x-text="ev.evaluation_date_label"></span>
                                            </span>
                                            <span :class="ev.status === 'resolved' ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200/70 dark:border-emerald-800/60' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border-amber-200/70 dark:border-amber-800/60'"
                                                  class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                                  x-text="ev.status_label"></span>
                                            <span class="text-[11px] text-slate-400">
                                                Dicatat oleh <span class="font-semibold text-slate-600 dark:text-slate-300" x-text="ev.creator_name"></span>
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" @click="switchDetailToForm(ev)"
                                                    class="h-7 px-2.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-indigo-400 text-slate-700 dark:text-slate-200 hover:text-indigo-600 text-[11px] font-semibold cursor-pointer">
                                                Edit
                                            </button>
                                            <form method="POST" :action="ev.delete_url" onsubmit="return confirm('Hapus catatan pembinaan ini?')" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="h-7 px-2.5 rounded-lg bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 text-xs">
                                        <div class="rounded-lg bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-3">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1">Kasus / Pokok Permasalahan</span>
                                            <p class="text-slate-900 dark:text-slate-100 font-semibold whitespace-pre-line" x-text="ev.case_title"></p>
                                        </div>
                                        <div class="rounded-lg bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-3">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-500 block mb-1">Hasil Evaluasi / Pembinaan Mandiri</span>
                                            <p class="text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed" x-text="ev.evaluation_result"></p>
                                        </div>
                                        <div class="rounded-lg bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800 p-3">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 block mb-1">Tindak Lanjut</span>
                                            <p class="text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed" x-text="ev.follow_up"></p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="px-5 py-3 bg-slate-50 dark:bg-slate-950/70 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2">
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
                        <div class="px-5 py-4 bg-slate-50 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-bold text-slate-900 dark:text-slate-50"
                                    x-text="editingId ? 'Edit Catatan Pembinaan Pegawai' : 'Tambah Hasil Pembinaan Mandiri'"></h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate"
                                   x-text="(selectedEmp.name || '-') + ' • ' + (selectedEmp.unit_name || '-')"></p>
                            </div>
                            <button type="button" @click="showFormModal = false"
                                    class="w-8 h-8 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 cursor-pointer shrink-0"
                                    aria-label="Tutup">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <form method="POST"
                              :action="editingId ? editingActionUrl : '{{ route('employee-evaluations.store') }}'"
                              @submit="submitting = true"
                              class="p-5 space-y-3.5 text-xs">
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

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Tanggal Evaluasi / Pembinaan <span class="text-rose-500">*</span></label>
                                    <input type="date" name="evaluation_date" x-model="formDate" required
                                           class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Status Tindak Lanjut <span class="text-rose-500">*</span></label>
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
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Kasus / Pokok Permasalahan <span class="text-rose-500">*</span></label>
                                <textarea name="case_title" rows="2" x-model="formCase" required
                                          placeholder="Contoh: Keterlambatan hadir berulang / kedisiplinan / evaluasi kinerja mengajar..."
                                          class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500"></textarea>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Hasil Evaluasi / Pembinaan Mandiri <span class="text-rose-500">*</span></label>
                                <textarea name="evaluation_result" rows="3" x-model="formResult" required
                                          placeholder="Ketik hasil pembinaan mandiri, respon pegawai, dan kesepakatan yang dicapai..."
                                          class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500"></textarea>
                            </div>

                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Tindak Lanjut <span class="text-rose-500">*</span></label>
                                <textarea name="follow_up" rows="2" x-model="formFollowUp" required
                                          placeholder="Contoh: Pemantauan kehadiran 2 minggu ke depan &amp; evaluasi ulang bersama Kepala Unit..."
                                          class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500"></textarea>
                            </div>

                            <div class="pt-2 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="showFormModal = false"
                                        class="h-9 px-4 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 font-semibold hover:bg-slate-50 cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" :disabled="submitting"
                                        class="h-9 px-5 rounded-lg bg-slate-900 dark:bg-indigo-600 hover:bg-slate-800 dark:hover:bg-indigo-500 text-white font-semibold cursor-pointer disabled:opacity-60">
                                    <span x-text="submitting ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan' : 'Simpan Hasil Pembinaan')"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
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
                showDetailModal: false,
                showFormModal: false,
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
                openForm(empKey, ev = null) {
                    const map = readEvalPayload();
                    const emp = map[empKey];
                    if (!emp) return;
                    this.selectedEmp = emp;
                    this.showDetailModal = false;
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
</x-admin-layout>
