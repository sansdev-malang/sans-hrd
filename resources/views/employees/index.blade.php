<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-3.5 sm:space-y-5 lg:space-y-6 text-left" x-data="{ previewPhoto: null, showEmpDetailModal: false, showImportModal: false, showCreateModal: {{ $errors->any() && !old('_edit_id') && !old('_mutate_emp_data') && !$errors->has('mutate_error') && !old('_create_account_emp') ? 'true' : 'false' }}, showEditModal: {{ $errors->any() && old('_edit_id') ? 'true' : 'false' }}, showDeleteModal: false, showMutateModal: {{ ($errors->has('mutate_error') || ($errors->any() && old('_mutate_emp_data'))) ? 'true' : 'false' }}, showCreateAccountModal: {{ $errors->any() && old('_create_account_emp') ? 'true' : 'false' }}, accountEmp: {!! old('_create_account_emp') ? old('_create_account_emp') : 'null' !!}, accountEmailInput: '{{ old("email") }}', accountRoleInput: '{{ old("role", "manajemen") }}', openCreateAccount(emp) { this.accountEmp = emp; this.accountEmailInput = (emp && emp.email) ? emp.email : ''; const code = emp && (emp.employee_type_code || (emp.employee_type ? emp.employee_type.code : '')); this.accountRoleInput = code === 'pimpinan' ? 'pimpinan' : 'manajemen'; this.showEmpDetailModal = false; this.showCreateAccountModal = true; }, selectedEmp: {{ old('_edit_emp_data') ? json_encode(array_merge(json_decode(old('_edit_emp_data'), true) ?? [], request()->old(), ['raw_name' => old('name', json_decode(old('_edit_emp_data'), true)['raw_name'] ?? '')])) : (old('_mutate_emp_data') ? old('_mutate_emp_data') : 'null') }} }">
        <div id="employee-table-container" class="w-full space-y-3.5 sm:space-y-5 lg:space-y-6">

        <!-- HEADER -->
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2 sm:gap-3 w-full text-left">
            <div class="flex flex-col gap-0.5">
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Data Pegawai Terintegrasi</h2>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">Daftar gabungan dan manajemen guru/staf dari seluruh unit sekolah yang terhubung.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full md:w-auto shrink-0">
                <!-- EXPORT DROPDOWN -->
                <div x-data="{ open: false }" class="relative w-full sm:w-auto">
                    <button type="button" @click="open = !open" @click.outside="open = false" class="w-full sm:w-auto justify-center px-3 sm:px-4 py-2 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 font-semibold text-[11px] sm:text-xs rounded-lg shadow-sm transition-all cursor-pointer whitespace-nowrap flex items-center gap-1.5 sm:gap-2">
                        <i data-lucide="download" class="w-3.5 h-3.5 text-slate-500"></i>
                        <span>Ekspor</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 opacity-70"></i>
                    </button>
                    
                    <div x-show="open" x-transition.opacity.duration.150ms style="display: none;" class="absolute right-0 mt-2 w-48 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-lg z-50">
                        <a href="{{ route('employees.export.excel', request()->query()) }}" class="flex items-center gap-3 px-4 py-3 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors border-b border-slate-100 dark:border-slate-800">
                            <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-600 dark:text-emerald-500"></i>
                            Excel (.xlsx)
                        </a>
                        <a href="{{ route('employees.export.pdf', request()->query()) }}" class="flex items-center gap-3 px-4 py-3 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-rose-50 dark:hover:bg-rose-900/30 hover:text-rose-700 dark:hover:text-rose-400 transition-colors">
                            <i data-lucide="file-text" class="w-4 h-4 text-rose-600 dark:text-rose-500"></i>
                            PDF (.pdf)
                        </a>
                    </div>
                </div>
                @if(strtolower(auth()->user()->role ?? '') !== 'hrd')
                <form action="{{ route('employees.sync') }}" method="POST" class="inline m-0 p-0 w-full sm:w-auto" data-no-loader="true" onsubmit="this.querySelector('button').style.pointerEvents = 'none'; let icon = this.querySelector('i, svg'); if(icon) icon.classList.add('animate-spin');">
                    @csrf
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 bg-indigo-50 dark:bg-indigo-900/30 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-indigo-650 dark:text-indigo-400 text-[11px] sm:text-xs font-semibold rounded-lg border border-indigo-200 dark:border-indigo-800 transition-all cursor-pointer w-full sm:w-auto">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                        Sync Ulang Data
                    </button>
                </form>
                <button @click="showImportModal = true" class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 text-[11px] sm:text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-800 shadow-sm transition-all duration-100 cursor-pointer w-full sm:w-auto">
                    <i data-lucide="upload-cloud" class="w-3.5 h-3.5 text-slate-500"></i>
                    Impor Pegawai
                </button>
                @endif
                <button @click="showCreateModal = true" class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 bg-slate-900 dark:bg-slate-100 hover:bg-slate-800 dark:hover:bg-slate-200 text-white dark:text-slate-900 text-[11px] sm:text-xs font-semibold rounded-lg shadow-sm transition-all cursor-pointer w-full sm:w-auto">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                    Tambah Pegawai
                </button>
            </div>
        </section>

        <!-- ULTRA-COMPACT KPI SUMMARY STRIP -->
        <section class="flex flex-wrap items-center gap-2 sm:gap-2.5 w-full text-xs">
            <!-- Total Card -->
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/60 dark:border-indigo-900/40 text-indigo-800 dark:text-indigo-300 shadow-2xs">
                <i data-lucide="users" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0"></i>
                <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Total Pegawai:</span>
                <span class="font-bold text-xs font-mono text-indigo-700 dark:text-indigo-300">{{ collect($rawEmployees)->filter(fn($e) => empty($e['is_linked_unit_employee']))->count() }}</span>
            </div>

            <!-- Dynamic Unit Cards -->
            @foreach($schoolUnits as $unit)
                @php
                    $count = $unitCounts[$unit->id] ?? 0;
                    $badgeStyle = match(strtolower($unit->name)) {
                        'paud' => [
                            'pill' => 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-200/60 dark:border-amber-900/40 text-amber-800 dark:text-amber-300',
                            'icon_color' => 'text-amber-600 dark:text-amber-400',
                            'num_color' => 'text-amber-700 dark:text-amber-300',
                            'icon' => 'user'
                        ],
                        'sd' => [
                            'pill' => 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200/60 dark:border-emerald-900/40 text-emerald-800 dark:text-emerald-300',
                            'icon_color' => 'text-emerald-600 dark:text-emerald-400',
                            'num_color' => 'text-emerald-700 dark:text-emerald-300',
                            'icon' => 'graduation-cap'
                        ],
                        'smp' => [
                            'pill' => 'bg-blue-50/70 dark:bg-blue-950/30 border-blue-200/60 dark:border-blue-900/40 text-blue-800 dark:text-blue-300',
                            'icon_color' => 'text-blue-600 dark:text-blue-400',
                            'num_color' => 'text-blue-700 dark:text-blue-300',
                            'icon' => 'book-open'
                        ],
                        default => [
                            'pill' => 'bg-slate-50 dark:bg-slate-800/40 border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300',
                            'icon_color' => 'text-slate-500',
                            'num_color' => 'text-slate-800 dark:text-slate-200',
                            'icon' => 'user'
                        ]
                    };
                @endphp
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border {{ $badgeStyle['pill'] }} shadow-2xs">
                    <i data-lucide="{{ $badgeStyle['icon'] }}" class="w-3.5 h-3.5 {{ $badgeStyle['icon_color'] }} shrink-0"></i>
                    <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Unit {{ $unit->name }}:</span>
                    <span class="font-bold text-xs font-mono {{ $badgeStyle['num_color'] }}">{{ $count }}</span>
                </div>
            @endforeach
        </section>

        <!-- TAB SWITCHER: DATA PEGAWAI & RIWAYAT MUTASI -->
        <section class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800">
            <a href="{{ route('employees.index') }}" data-no-loader="true"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold border-b-2 transition-colors {{ ($activeTab ?? 'employees') !== 'mutations' ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                <span>Data Pegawai</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ ($activeTab ?? 'employees') !== 'mutations' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                    {{ collect($rawEmployees)->filter(fn($e) => empty($e['is_linked_unit_employee']))->count() }}
                </span>
            </a>
            <a href="{{ route('employees.index', ['tab' => 'mutations']) }}" data-no-loader="true"
               class="inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold border-b-2 transition-colors {{ ($activeTab ?? 'employees') === 'mutations' ? 'border-amber-600 text-amber-600 dark:text-amber-400' : 'border-transparent text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200' }}">
                <i data-lucide="arrow-left-right" class="w-3.5 h-3.5"></i>
                <span>Riwayat Mutasi</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono {{ ($activeTab ?? 'employees') === 'mutations' ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                    {{ $mutationCount ?? 0 }}
                </span>
            </a>
        </section>

        @if(($activeTab ?? 'employees') === 'mutations')
            <!-- FILTERS & SEARCH TAB MUTASI -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm w-full text-left">
                <form id="filter-form" data-no-loader="true" method="GET" action="{{ route('employees.index') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center">
                    <input type="hidden" name="tab" value="mutations">
                    <div x-data="{ searchVal: '{{ request('search') }}' }" class="flex items-center flex-1 min-w-[200px] search-container bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden shadow-inner">
                        <input type="text" name="search" x-model="searchVal" placeholder="Cari nama pegawai, NIY, email, atau nomor SK..."
                               style="border: none !important; outline: none !important; box-shadow: none !important;"
                               class="w-full h-9 px-3 text-xs bg-transparent text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-0">
                        <button type="button" x-show="searchVal.trim() !== ''" @click="searchVal = ''; $el.closest('.search-container').querySelector('input').focus();" class="h-9 px-2.5 text-slate-400 hover:text-slate-600 cursor-pointer bg-transparent border-0 flex items-center justify-center">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                        <button type="submit"
                                :class="searchVal.trim() !== '' ? 'bg-indigo-600 text-white' : 'bg-slate-50 dark:bg-slate-800/50 text-slate-700 dark:text-slate-300'"
                                class="h-9 px-4 font-bold text-xs transition-all cursor-pointer whitespace-nowrap flex items-center justify-center border-l border-slate-200 dark:border-slate-800">
                            Cari
                        </button>
                    </div>
                    <select name="from_unit" onchange="triggerFilterForm(this)" class="h-9 px-3 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 cursor-pointer">
                        <option value="">Semua Unit Asal</option>
                        @foreach($schoolUnits->filter(fn($u) => $u->isExternal()) as $su)
                            <option value="{{ $su->id }}" {{ (string) request('from_unit') === (string) $su->id ? 'selected' : '' }}>Dari: {{ $su->name }}</option>
                        @endforeach
                    </select>
                    <select name="to_unit" onchange="triggerFilterForm(this)" class="h-9 px-3 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 cursor-pointer">
                        <option value="">Semua Unit Tujuan</option>
                        @foreach($schoolUnits->filter(fn($u) => $u->isExternal()) as $su)
                            <option value="{{ $su->id }}" {{ (string) request('to_unit') === (string) $su->id ? 'selected' : '' }}>Ke: {{ $su->name }}</option>
                        @endforeach
                    </select>
                    @if(request()->anyFilled(['search', 'from_unit', 'to_unit']))
                        <a href="{{ route('employees.index', ['tab' => 'mutations']) }}" data-no-loader="true" class="h-9 px-3 flex items-center justify-center bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 rounded-lg reset-filter-btn" title="Reset Filter">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </a>
                    @endif
                </form>
            </section>

            <!-- TABEL RIWAYAT MUTASI -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden w-full text-left">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex justify-between items-center flex-wrap gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">Daftar Pegawai Mutasi Lintas Unit</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Riwayat perpindahan unit pegawai antara PAUD, SD, dan SMP. Data aktif pegawai tampil di unit barunya.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase text-[10px] font-bold">
                                <th class="px-4 py-3">TMT Mutasi</th>
                                <th class="px-4 py-3">Pegawai</th>
                                <th class="px-4 py-3">Perpindahan Unit</th>
                                <th class="px-4 py-3">Jabatan (Asal → Tujuan)</th>
                                <th class="px-4 py-3">No. SK & Catatan</th>
                                <th class="px-4 py-3">Diproses Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($mutations ?? [] as $mut)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3 whitespace-nowrap font-semibold text-slate-700 dark:text-slate-200">
                                        {{ $mut->mutation_date?->format('d M Y') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900 dark:text-slate-100">{{ $mut->employee_name }}</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ $mut->employee_niy ? 'NIY: ' . $mut->employee_niy : '' }}
                                            @if($mut->employee_niy && $mut->employee_email) • @endif
                                            {{ $mut->employee_email ?? '' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold">
                                                {{ $mut->fromSchoolUnit->name ?? '-' }}
                                            </span>
                                            <i data-lucide="arrow-right" class="w-3.5 h-3.5 text-amber-500"></i>
                                            <span class="px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 font-semibold">
                                                {{ $mut->toSchoolUnit->name ?? '-' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                        <span>{{ $mut->from_position ?: '-' }}</span>
                                        <span class="mx-1 text-slate-400">→</span>
                                        <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $mut->to_position ?: '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                        @if($mut->sk_number)
                                            <div class="font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">SK: {{ $mut->sk_number }}</div>
                                        @endif
                                        @if($mut->notes)
                                            <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $mut->notes }}</div>
                                        @endif
                                        @if(!$mut->sk_number && !$mut->notes)
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600 dark:text-slate-400">
                                        <div>{{ $mut->mutatedBy->name ?? 'HRD' }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $mut->created_at?->format('d/m/Y H:i') }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-12 text-center text-slate-400">
                                        <div class="flex flex-col items-center gap-2">
                                            <i data-lucide="arrow-left-right" class="w-8 h-8 text-slate-300 dark:text-slate-700"></i>
                                            <p class="text-xs">Belum ada riwayat mutasi pegawai lintas unit.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($mutations && $mutations->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100 dark:border-slate-800">
                        {{ $mutations->links() }}
                    </div>
                @endif
            </section>
        @else
        <!-- FILTERS & SEARCH & DATA TABLE WRAPPER -->
            <!-- FILTERS & SEARCH -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm w-full text-left">
                <form id="filter-form" data-no-loader="true" method="GET" action="{{ route('employees.index') }}" class="flex flex-col md:flex-row gap-4 items-stretch md:items-center justify-between">
                <!-- Left Side: Search & Filters -->
                <div class="flex flex-wrap items-center gap-2 flex-1">
                    <!-- Search Box Welded with Cari Button (Premium Input Group) -->
                    <div x-data="{ searchVal: '{{ request('search') }}' }" class="flex items-center flex-1 min-w-[200px] search-container bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden shadow-inner focus-within:ring-0 focus-within:border-slate-300 dark:focus-within:border-slate-700">
                        <input type="text" name="search" x-model="searchVal" placeholder="Cari pegawai..."
                            style="border: none !important; outline: none !important; box-shadow: none !important;"
                            class="w-full h-9 px-3 text-xs bg-transparent text-slate-900 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 focus:ring-0">
                        
                        <!-- Clear Button (x) -->
                        <button type="button" x-show="searchVal.trim() !== ''" @click="searchVal = ''; $el.closest('.search-container').querySelector('input').focus();" class="h-9 px-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors cursor-pointer bg-transparent border-0 flex items-center justify-center" title="Bersihkan pencarian">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>

                        <button type="submit" 
                            :class="searchVal.trim() !== '' ? 'bg-indigo-600 text-white dark:bg-indigo-500 dark:text-white' : 'bg-slate-50 dark:bg-slate-800/50 text-slate-700 dark:text-slate-300'"
                            class="h-9 px-4 font-bold text-xs transition-all duration-150 cursor-pointer whitespace-nowrap flex items-center justify-center border-l border-slate-200 dark:border-slate-800">
                            Cari
                        </button>
                    </div>

                    <!-- Unit -->
                    <select name="unit" onchange="const pos = this.form.querySelector('select[name=position]'); if(pos) pos.value = ''; triggerFilterForm(this)"
                        class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-44 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                        <option value="">Semua Unit</option>
                        @foreach($schoolUnits as $su)
                            <option value="{{ $su->id }}" {{ request('unit') == $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                        @endforeach
                    </select>

                    <!-- Jabatan -->
                    <select name="position" onchange="triggerFilterForm(this)"
                        class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-44 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                        <option value="">Semua Jabatan</option>
                        @foreach($positions as $pos)
                            <option value="{{ $pos }}" {{ ($position ?? request('position')) == $pos ? 'selected' : '' }}>{{ $pos }}</option>
                        @endforeach
                    </select>

                    <!-- Status -->
                    <select name="status" onchange="triggerFilterForm(this)"
                        class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-36 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                        <option value="">Semua Status</option>
                        <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>Aktif</option>
                        <option value="Leave" {{ request('status') == 'Leave' ? 'selected' : '' }}>Cuti</option>
                        <option value="Inactive" {{ request('status') == 'Inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>

                    @if(request()->anyFilled(['search', 'unit', 'position', 'status']) || request()->filled('per_page') && request('per_page') != 50)
                        <a href="{{ route('employees.index') }}" data-no-loader="true" class="h-9 px-3 flex items-center justify-center bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 rounded-lg transition-colors reset-filter-btn" title="Reset Filter">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>

                <!-- Right Side: Per Page Options -->
                <div class="flex items-center gap-2 w-full md:w-auto shrink-0 self-end md:self-auto justify-end">
                    <select name="per_page" onchange="triggerFilterForm(this)"
                        class="h-9 pl-2.5 pr-8 flex-1 sm:flex-initial sm:w-24 text-xs font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-700 dark:text-slate-300 focus:outline-none cursor-pointer text-ellipsis overflow-hidden whitespace-nowrap">
                        <option value="10" {{ request('per_page') == '10' ? 'selected' : '' }}>10 baris</option>
                        <option value="25" {{ request('per_page') == '25' ? 'selected' : '' }}>25 baris</option>
                        <option value="50" {{ request('per_page', '50') == '50' ? 'selected' : '' }}>50 baris</option>
                        <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100 baris</option>
                        <option value="500" {{ request('per_page') == '500' ? 'selected' : '' }}>500 baris</option>
                        <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>Semua</option>
                    </select>
                </div>
            </form>
        </section>

        <!-- DATA TABLE -->
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden w-full text-left">
            <div class="p-5 border-b border-slate-100 dark:border-slate-900 flex justify-between items-center flex-wrap gap-2 bg-white dark:bg-slate-900">
                <h3 class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                    @if(request('unit') && $schoolUnits->firstWhere('id', request('unit')))
                        Daftar Pegawai {{ $schoolUnits->firstWhere('id', request('unit'))->name }}
                    @else
                        Daftar Pegawai
                    @endif
                </h3>
                <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-400 dark:text-slate-500 md:hidden bg-slate-50 dark:bg-slate-900/50 px-2 py-1 rounded-md border border-slate-200/50 dark:border-slate-800/40">
                    <i data-lucide="move-horizontal" class="w-3.5 h-3.5 animate-pulse text-indigo-500"></i>
                    <span>Geser tabel</span>
                </div>
            </div>
            <div class="overflow-x-auto overflow-y-auto custom-scrollbar" style="max-height: calc(100vh - 240px);">
                <table class="w-full min-w-[900px] text-xs border-collapse">
                                        <thead class="z-10">
                        <tr class="border-b border-slate-200 dark:border-slate-800">
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-14">No</th>
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider min-w-[200px]">Nama Lengkap</th>
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-28 whitespace-nowrap">NIY</th>
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-24">Unit</th>
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider min-w-[120px] whitespace-nowrap">Tipe Pegawai</th>
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider min-w-[240px]">Jabatan</th>
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-40 whitespace-nowrap">Kontak</th>
                            @if(auth()->user()->role === 'super_admin')
                                <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider min-w-[120px] w-36">ZK ID</th>
                            @endif
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-24">Status</th>
                            <th class="sticky top-0 z-10 bg-slate-50 dark:bg-slate-900 px-3 md:px-6 py-3 md:py-4 text-right text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @php
                            $colors = ['#6366f1', '#ec4899', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#14b8a6', '#f43f5e', '#0ea5e9', '#d946ef'];
                        @endphp
                        @forelse($employees as $index => $emp)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-900/20 transition-colors text-left">
                                <td class="px-3 md:px-6 py-3 md:py-4 text-slate-900 dark:text-slate-50 font-medium">{{ $index + 1 }}</td>
                                <td class="px-3 md:px-6 py-3 md:py-4">
                                    <div class="flex items-center gap-3">
                                        @php
                                            $resolvedPhoto = !empty($emp['photo'])
                                                ? (!empty($emp['photo_url'])
                                                    ? $emp['photo_url']
                                                    : (str_contains($emp['photo'], 'photos/') ? rtrim($emp['unit_url'], '/') . '/storage/' . $emp['photo'] : rtrim($emp['unit_url'], '/') . '/storage/photos/' . $emp['photo']))
                                                : '';
                                            $emp['photo_url'] = $resolvedPhoto;
                                            $emp['nik_nuptk'] = $emp['nik'] ?? $emp['nuptk'] ?? '-';
                                            $emp['unit_name'] = strtoupper($emp['unit_name'] ?? '-');
                                            $emp['zkteco_device_ids'] = !empty($emp['zkteco_uid']) ? \App\Models\EmployeeDeviceMapping::where('zkteco_uid', $emp['zkteco_uid'])->pluck('zkteco_device_id')->toArray() : [];
                                            if (!auth()->user()->isSuperAdmin()) {
                                                unset(
                                                    $emp['allow_machine_attendance'],
                                                    $emp['allow_app_attendance'],
                                                    $emp['allow_app_checkin'],
                                                    $emp['allow_app_checkout']
                                                );
                                            }
                                            $color = $colors[$index % count($colors)];
                                        @endphp
                                        @if(!empty($resolvedPhoto))
                                            <img data-photo-popup
                                                 data-photo-name="{{ $emp['name'] ?? 'Pegawai' }}"
                                                 data-photo-meta="{{ ($emp['unit_name'] ?? '-') . (!empty($emp['position']) ? ' • ' . $emp['position'] : '') }}"
                                                 src="{{ $resolvedPhoto }}"
                                                 alt="Foto {{ $emp['name'] ?? 'Pegawai' }}"
                                                 title="Klik untuk perbesar foto"
                                                 class="w-8 h-8 cursor-pointer rounded-full object-cover shrink-0 border border-slate-200/50 dark:border-slate-800/40 hover:ring-2 hover:ring-indigo-500 transition-all">
                                        @else
                                            @php $avatarColor = $colors[$index % count($colors)]; @endphp
                                            <div @click='selectedEmp = @json($emp); showEmpDetailModal = true' class="w-8 h-8 cursor-pointer rounded-full flex items-center justify-center text-xs font-bold text-white shrink-0 shadow-sm" style="background:{{ $avatarColor }}">
                                                {{ strtoupper(substr($emp['raw_name'] ?? $emp['name'], 0, 2)) }}
                                            </div>
                                        @endif
                                        <div class="flex flex-col text-left">
                                            <div @click='selectedEmp = @json($emp); showEmpDetailModal = true' class="font-semibold text-slate-900 dark:text-slate-200 inline-block cursor-pointer hover:text-indigo-600 dark:hover:text-indigo-400 hover:scale-[1.03] transform transition-all duration-200 origin-left">{{ $emp['name'] }}</div>
                                            <div class="text-[10px] text-slate-500 dark:text-slate-400">
                                                {{ $emp['email'] ?? 'Tidak ada email' }}
                                                @if(!empty($emp['is_linked_unit_employee']) && !empty($emp['linked_unit_name']))
                                                    <span class="ml-1 px-1.5 py-0.2 rounded bg-indigo-50 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-300 font-semibold text-[9px]">Tautan {{ $emp['linked_unit_name'] }}</span>
                                                @endif
                                                @if(auth()->user()->isSuperAdmin() && !empty($emp['is_central']))
                                                    @if(!empty($emp['has_account']))
                                                        <span class="ml-1 px-1.5 py-0.2 rounded bg-emerald-50 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 font-semibold text-[9px]" title="Sudah punya akun login: {{ $emp['account_email'] ?? '' }}">Akun Aktif</span>
                                                    @else
                                                        <span class="ml-1 px-1.5 py-0.2 rounded bg-amber-50 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 font-semibold text-[9px]">Belum Ada Akun</span>
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 md:px-6 py-3 md:py-4 font-mono text-slate-700 dark:text-slate-300 text-xs whitespace-nowrap">
                                    {{ $emp['niy'] ?? '-' }}
                                </td>
                                <td class="px-3 md:px-6 py-3 md:py-4">
                                     @if(str_contains(strtolower($emp['unit_name']), 'paud'))
                                         <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-teal-50 dark:bg-teal-900/30 text-teal-700 dark:text-teal-400 border border-teal-200/50 dark:border-teal-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                     @elseif(str_contains(strtolower($emp['unit_name']), 'sd'))
                                         <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border border-blue-200/50 dark:border-blue-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                     @elseif(str_contains(strtolower($emp['unit_name']), 'smp'))
                                         <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 border border-purple-200/50 dark:border-purple-800/40 uppercase">{{ $emp['unit_name'] }}</span>
                                     @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[10px] font-bold bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50 uppercase tracking-wider">{{ $emp['unit_name'] }}</span>
                                     @endif
                                </td>
                                <td class="px-3 md:px-6 py-3 md:py-4 text-slate-600 dark:text-slate-400 font-medium whitespace-nowrap">
                                    {{ $emp['employee_type']['name'] ?? 'Pegawai' }}
                                </td>
                                <td class="px-3 md:px-6 py-3 md:py-4">
                                    <span class="block text-slate-700 dark:text-slate-300 font-medium">{{ $emp['position'] ?? '-' }}</span>
                                    @if(!empty($emp['additional_position']))
                                        <span class="block text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $emp['additional_position'] }}</span>
                                    @endif
                                </td>
                                <td class="px-3 md:px-6 py-3 md:py-4 text-slate-600 dark:text-slate-400 font-mono text-xs whitespace-nowrap">
                                    {{ $emp['phone'] ?? '-' }}
                                </td>
                                @if(auth()->user()->role === 'super_admin')
                                    <td class="px-3 md:px-6 py-3 md:py-4">
                                        @if(!empty($emp['zkteco_uid']))
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 font-mono text-xs">ID: {{ $emp['zkteco_uid'] }}</span>
                                        @else
                                            <span class="text-slate-400 dark:bg-slate-600">-</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="px-3 md:px-6 py-3 md:py-4">
                                    @php
                                        $s = strtolower(trim((string)($emp['status'] ?? 'active')));
                                    @endphp
                                    @if(in_array($s, ['active', 'aktif', '1', 'true']))
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-lime-50 dark:bg-lime-900/30 text-lime-700 dark:text-lime-400 border border-lime-200/50 dark:border-lime-800/40">Aktif</span>
                                    @elseif(in_array($s, ['leave', 'cuti']))
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border border-amber-200/50 dark:border-amber-800/40">Cuti</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 border border-red-200/50 dark:border-red-800/40">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="px-3 md:px-6 py-3 md:py-4 text-right">
                                    <div class="flex gap-2 justify-end">
                                        @if(auth()->user()->isSuperAdmin() && !empty($emp['is_central']) && empty($emp['has_account']))
                                            <button type="button" @click='openCreateAccount(@json($emp))' class="h-8 px-2.5 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-xs font-semibold rounded-lg border border-emerald-200/70 dark:border-emerald-800/50 transition-all cursor-pointer flex items-center gap-1 whitespace-nowrap" title="Buatkan akun login HRD untuk pegawai Yayasan">
                                                <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                                                Buat Akun
                                            </button>
                                        @endif
                                        @if(empty($emp['is_central']) && empty($emp['is_linked_unit_employee']) && !in_array($s, ['inactive', 'nonaktif', '0', 'false']))
                                            <button type="button" @click='selectedEmp = @json($emp); showMutateModal = true; if(window.initMutateModal) window.initMutateModal(selectedEmp);' class="h-8 px-2.5 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 text-xs font-semibold rounded-lg border border-indigo-200/70 dark:border-indigo-800/50 transition-all cursor-pointer flex items-center gap-1" title="Mutasi pegawai ke unit lain">
                                                <i data-lucide="arrow-left-right" class="w-3.5 h-3.5"></i>
                                                Mutasi
                                            </button>
                                        @endif
                                        <button type="button" @click='selectedEmp = @json($emp); showEditModal = true; if(window.loadEditEmployeeTypes) window.loadEditEmployeeTypes(selectedEmp.unit_id, selectedEmp.employee_type_code || (selectedEmp.employee_type ? selectedEmp.employee_type.code : ""));' class="h-8 px-2.5 bg-slate-50 hover:bg-slate-100 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-lg border border-slate-200 dark:border-slate-800 transition-all cursor-pointer flex items-center gap-1">
                                            <i data-lucide="edit" class="w-3.5 h-3.5"></i>
                                            Edit
                                        </button>
                                        <button type="button" @click='selectedEmp = @json($emp); showDeleteModal = true' class="h-8 px-2.5 bg-rose-50 hover:bg-rose-100 dark:bg-rose-900/20 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-400 text-xs font-semibold rounded-lg border border-rose-200/30 dark:border-rose-900/30 transition-all cursor-pointer flex items-center gap-1">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->role === 'super_admin' ? 10 : 9 }}" class="px-6 py-12 text-center text-slate-400">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <i data-lucide="users-2" class="w-8 h-8 text-slate-300 dark:text-slate-700"></i>
                                        <p class="text-xs">Tidak ada data pegawai yang dapat ditampilkan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- PAGINATION & COUNT FOOTER -->
            @if($employees instanceof \Illuminate\Pagination\LengthAwarePaginator && $employees->total() > 0)
                <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-900 bg-slate-50/30 dark:bg-slate-900/10 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                    <div>
                        Menampilkan
                        <span class="font-bold text-slate-700 dark:text-slate-300">{{ $employees->firstItem() }}</span>
                        sampai
                        <span class="font-bold text-slate-700 dark:text-slate-300">{{ $employees->lastItem() }}</span>
                        dari
                        <span class="font-bold text-slate-700 dark:text-slate-300">{{ $employees->total() }}</span>
                        pegawai
                    </div>
                    <div class="flex items-center gap-1.5 font-semibold">
                        @if ($employees->onFirstPage())
                            <span class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400 dark:text-slate-600 flex items-center justify-center cursor-not-allowed select-none bg-slate-50 dark:bg-slate-900/20">Sebelumnya</span>
                        @else
                            <a href="{{ $employees->previousPageUrl() }}" data-no-loader="true" class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-900 text-slate-700 dark:text-slate-300 flex items-center justify-center transition-all bg-white dark:bg-slate-900">Sebelumnya</a>
                        @endif

                        <span class="px-3 py-1 font-medium text-slate-700 dark:text-slate-300">
                            Halaman {{ $employees->currentPage() }} dari {{ $employees->lastPage() }}
                        </span>

                        @if ($employees->hasMorePages())
                            <a href="{{ $employees->nextPageUrl() }}" data-no-loader="true" class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-900 text-slate-700 dark:text-slate-300 flex items-center justify-center transition-all bg-white dark:bg-slate-900">Berikutnya</a>
                        @else
                            <span class="h-8 px-3 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-400 dark:text-slate-600 flex items-center justify-center cursor-not-allowed select-none bg-slate-50 dark:bg-slate-900/20">Berikutnya</span>
                        @endif
                    </div>
                </div>
            @endif
            </section>
        @endif
        </div>
        <!-- IMPORT MODAL -->
        <div x-show="showImportModal" 
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="import-modal-title" 
             role="dialog" 
             aria-modal="true">
             
            <!-- Backdrop -->
            <div x-show="showImportModal" 
                 x-transition:enter="ease-out "
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in "
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" 
                 @click="showImportModal = false"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <!-- Modal Panel -->
                <div x-show="showImportModal"
                     x-transition:enter="ease-out "
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in "
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative transform overflow-visible rounded-xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-lg border border-slate-200 dark:border-slate-800">
                    
                    <form action="{{ route('employees.import') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                                @if($errors->has('api_error'))
                                <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 text-xs font-medium flex items-start gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <span>{{ $errors->first('api_error') }}</span>
                                </div>
                                @endif

                        <div class="p-6 space-y-4">
                            <!-- Header -->
                            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-900 dark:text-slate-50" id="import-modal-title">Impor Pegawai dari Excel</h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Unggah berkas Excel untuk mengimpor data pegawai secara kolektif.</p>
                                </div>
                                <button type="button" @click="showImportModal = false" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-500 cursor-pointer transition-colors">
                                    <i data-lucide="x" class="w-4 h-4"></i>
                                </button>
                            </div>

                            <!-- Template Format Box -->
                            <div class="space-y-2 bg-slate-50 dark:bg-slate-900/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                                <div class="flex items-center gap-2">
                                    <i data-lucide="file-spreadsheet" class="w-4 h-4 text-indigo-600 dark:text-indigo-400"></i>
                                    <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300">Format Template Pengisian</h4>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                                    Unduh template Excel resmi terlebih dahulu untuk memahami susunan kolom data pegawai yang benar. Pastikan kolom "Unit Sekolah" diisi dengan tepat (paud/sd/smp).
                                </p>
                                <a href="{{ route('employees.download-template') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 hover:underline pt-1">
                                    <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                    Unduh Template Excel (.xlsx)
                                </a>
                            </div>

                            <!-- File Selection -->
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Pilih File Excel (.xlsx)</label>
                                <input type="file" name="file" accept=".xlsx, .xls" required class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 file:mr-4 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-600 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/50 cursor-pointer">
                            </div>
                        </div>

                        <!-- Footer -->
                        <div class="bg-slate-50 dark:bg-slate-900/50 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-slate-200 dark:border-slate-800">
                            <button type="button" @click="showImportModal = false" class="h-9 px-4 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-9 px-4 inline-flex items-center justify-center rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold shadow-sm hover:bg-slate-800 dark:hover:bg-slate-200 transition-colors cursor-pointer">
                                Mulai Impor
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- POPUP PREVIEW FOTO PROFIL PEGAWAI (DESKTOP LIGHTBOX) -->
        <template x-teleport="body">
            <div x-show="previewPhoto" x-cloak @keydown.escape.window="previewPhoto = null"
                 class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
                 @click.self="previewPhoto = null">
                <div class="relative w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-2xl">
                    <button type="button" @click="previewPhoto = null"
                            class="absolute top-3 right-3 z-10 w-8 h-8 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                    <img :src="previewPhoto?.url" :alt="previewPhoto?.name" class="w-full max-h-[75vh] object-contain bg-black">
                    <div class="p-4 bg-slate-900 text-white">
                        <p class="text-sm font-bold truncate" x-text="previewPhoto?.name"></p>
                        <p class="text-xs text-slate-400 truncate mt-0.5" x-text="previewPhoto?.meta"></p>
                    </div>
                </div>
            </div>
        </template>

        <!-- MODAL DETAIL PEGAWAI -->
        <div x-show="showEmpDetailModal" 
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="detail-modal-title" 
             role="dialog" 
             aria-modal="true">
             
            <!-- Backdrop -->
            <div x-show="showEmpDetailModal" 
                 x-transition:enter="ease-out "
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in "
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" 
                 @click="showEmpDetailModal = false"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <!-- Modal Panel -->
                <div x-show="showEmpDetailModal"
                     x-transition:enter="ease-out "
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in "
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative transform overflow-hidden rounded-xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-2xl border border-slate-200 dark:border-slate-800">
                    
                    <div class="p-6">
                        <!-- Header -->
                        <div class="flex items-center justify-between mb-5 border-b border-slate-100 dark:border-slate-800 pb-4">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-slate-50" id="detail-modal-title">Profil Pegawai</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Detail informasi dan status pegawai terdaftar.</p>
                            </div>
                            <button type="button" @click="showEmpDetailModal = false" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-500 cursor-pointer transition-colors">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <!-- Body -->
                        <div class="space-y-6">
                            <div class="flex items-center gap-4">
                                <!-- Photo / Initials -->
                                <div class="shrink-0">
                                    <template x-if="selectedEmp && selectedEmp.photo_url">
                                        <img data-photo-popup
                                             :data-photo-name="selectedEmp.name || 'Pegawai'"
                                             :data-photo-meta="(selectedEmp.unit_name || '-') + (selectedEmp.position ? ' • ' + selectedEmp.position : '')"
                                             @click.stop="window.openSaansPhotoPopup(selectedEmp.photo_url, selectedEmp.name, (selectedEmp.unit_name || '-') + (selectedEmp.position ? ' • ' + selectedEmp.position : ''))"
                                             :src="selectedEmp.photo_url"
                                             :alt="'Foto ' + (selectedEmp.name || 'Pegawai')"
                                             title="Klik untuk perbesar foto"
                                             class="w-16 h-16 rounded-xl object-cover border border-slate-200 dark:border-slate-800 shadow-sm cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all">
                                    </template>
                                    <template x-if="!selectedEmp || !selectedEmp.photo_url">
                                        <div class="w-16 h-16 rounded-xl bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 font-bold flex items-center justify-center text-2xl uppercase border border-slate-200 dark:border-slate-800 shadow-sm">
                                            <span x-text="selectedEmp ? selectedEmp.name.substring(0,2) : ''"></span>
                                        </div>
                                    </template>
                                </div>
                                <div class="space-y-1">
                                    <h4 class="text-sm font-bold text-slate-900 dark:text-slate-50" x-text="selectedEmp ? selectedEmp.name : ''"></h4>
                                    <p class="text-slate-500 dark:text-slate-400 font-mono text-[11px]" x-text="selectedEmp ? 'NIP/NUPTK: ' + (selectedEmp.nik_nuptk || '-') : ''"></p>
                                    <span class="inline-flex px-2 py-0.5 rounded text-[9px] font-bold bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 uppercase" x-text="selectedEmp ? selectedEmp.position : ''"></span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-y-4 gap-x-3 text-[11px] pt-4 border-t border-slate-100 dark:border-slate-800 max-h-[50vh] overflow-y-auto pr-2 custom-scrollbar">
                                <div class="col-span-full bg-slate-50 dark:bg-slate-900/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                                    <h5 class="text-xs font-bold text-slate-700 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 pb-1.5">Informasi Umum</h5>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-y-3 gap-x-3 text-[11px]">
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Unit Kerja</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 uppercase break-words block" x-text="selectedEmp ? selectedEmp.unit_name : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Email</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-all block" x-text="selectedEmp ? (selectedEmp.email || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Jenis Kelamin</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 block" x-text="selectedEmp ? (selectedEmp.gender === 'Male' ? 'Laki-laki' : (selectedEmp.gender === 'Female' ? 'Perempuan' : '-')) : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Tempat, Tgl Lahir</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? ((selectedEmp.birth_place || '-') + ', ' + (selectedEmp.birth_date || '-')) : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Alamat</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? (selectedEmp.address || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">No. HP</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-all block" x-text="selectedEmp ? (selectedEmp.phone || '-') : '-'"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-span-full bg-slate-50 dark:bg-slate-900/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                                    <h5 class="text-xs font-bold text-slate-700 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 pb-1.5">Informasi Status Pegawai</h5>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-y-3 gap-x-3 text-[11px]">
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Status Pegawai</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 block" x-text="selectedEmp ? (selectedEmp.employment_status || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Status Keaktifan</span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold mt-0.5"
                                                :class="{
                                                    'bg-lime-50 dark:bg-lime-900/30 text-lime-700 dark:text-lime-400 border border-lime-200/50 dark:border-lime-800/40': selectedEmp && ['active', 'aktif', '1', 'true'].includes((selectedEmp.status || 'active').toLowerCase()),
                                                    'bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 border border-amber-200/50 dark:border-amber-800/40': selectedEmp && ['leave', 'cuti'].includes((selectedEmp.status || '').toLowerCase()),
                                                    'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400 border border-red-200/50 dark:border-red-800/40': selectedEmp && !['active', 'aktif', '1', 'true', 'leave', 'cuti'].includes((selectedEmp.status || '').toLowerCase())
                                                }"
                                                x-text="selectedEmp ? (['active', 'aktif', '1', 'true'].includes((selectedEmp.status || 'active').toLowerCase()) ? 'Aktif' : (['leave', 'cuti'].includes((selectedEmp.status || '').toLowerCase()) ? 'Cuti' : 'Nonaktif')) : '-'">
                                            </span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Jabatan</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? (selectedEmp.position || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Tugas Tambahan</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? (selectedEmp.additional_position || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Masa Kerja</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 block" x-text="selectedEmp ? (selectedEmp.work_period || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Pangkat/Golongan</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? (selectedEmp.pangkat_golongan || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">ID ZKTeco</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 font-mono break-all block" x-text="selectedEmp ? (selectedEmp.zkteco_uid || '-') : '-'"></span>
                                        </div>
                                        @if(auth()->user()->role === 'super_admin')
                                        <div class="min-w-0 col-span-2 sm:col-span-3">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold mb-1">Izin Metode Absensi</span>
                                            <div class="flex flex-wrap gap-1.5" x-show="selectedEmp">
                                                <template x-if="selectedEmp && selectedEmp.allow_machine_attendance !== false && selectedEmp.allow_machine_attendance !== 0 && selectedEmp.allow_machine_attendance !== '0'">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">Mesin ZKTeco</span>
                                                </template>
                                                <template x-if="selectedEmp && selectedEmp.allow_app_attendance !== false && selectedEmp.allow_app_attendance !== 0 && selectedEmp.allow_app_attendance !== '0'">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
                                                          x-text="'Aplikasi: ' + ([
                                                              (selectedEmp.allow_app_checkin !== false && selectedEmp.allow_app_checkin !== 0 && selectedEmp.allow_app_checkin !== '0') ? 'Check-In' : null,
                                                              (selectedEmp.allow_app_checkout !== false && selectedEmp.allow_app_checkout !== 0 && selectedEmp.allow_app_checkout !== '0') ? 'Check-Out' : null
                                                          ].filter(Boolean).join(' & ') || '-')"></span>
                                                </template>
                                                <template x-if="selectedEmp && (selectedEmp.allow_app_attendance === false || selectedEmp.allow_app_attendance === 0 || selectedEmp.allow_app_attendance === '0')">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">Tombol Aplikasi Disembunyikan</span>
                                                </template>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-span-full bg-slate-50 dark:bg-slate-900/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                                    <h5 class="text-xs font-bold text-slate-700 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 pb-1.5">Informasi Pegawai</h5>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-y-3 gap-x-3 text-[11px]">
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">NIK</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 font-mono break-all block" x-text="selectedEmp ? (selectedEmp.nik || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">NUPTK</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 font-mono break-all block" x-text="selectedEmp ? (selectedEmp.nuptk || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">NIY</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 font-mono break-all block" x-text="selectedEmp ? (selectedEmp.niy || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">No. UKG</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 font-mono break-all block" x-text="selectedEmp ? (selectedEmp.no_ukg || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">NRG</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 font-mono break-all block" x-text="selectedEmp ? (selectedEmp.nrg || '-') : '-'"></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-span-full bg-slate-50 dark:bg-slate-900/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                                    <h5 class="text-xs font-bold text-slate-700 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800 pb-1.5">Pendidikan & SK</h5>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-y-3 gap-x-3 text-[11px]">
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Pendidikan Terakhir</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? (selectedEmp.last_education || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Jurusan</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? (selectedEmp.major || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Tgl Mulai Tugas</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 block" x-text="selectedEmp ? (selectedEmp.task_start_date || '-') : '-'"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-slate-400 text-[9px] uppercase font-semibold">Info SK</span>
                                            <span class="font-bold text-slate-900 dark:text-slate-100 break-words block" x-text="selectedEmp ? ((selectedEmp.last_sk_number || 'Tidak Ada SK') + (selectedEmp.last_sk_date ? ' (' + selectedEmp.last_sk_date + ')' : '')) : '-'"></span>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-span-full bg-slate-50 dark:bg-slate-900/50 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-2.5">
                                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-1.5">
                                        <h5 class="text-xs font-bold text-slate-700 dark:text-slate-300">Berkas Ijazah PDF (SD–S3)</h5>
                                        <a href="{{ route('employees.diplomas') }}" class="text-[10px] font-semibold text-indigo-600 hover:underline">Kelola Arsip Ijazah</a>
                                    </div>
                                    <template x-if="selectedEmp && selectedEmp.diplomas && selectedEmp.diplomas.length">
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="doc in selectedEmp.diplomas" :key="doc.id + '-' + doc.level">
                                                <a :href="'/employees/diplomas/' + (selectedEmp.is_linked_unit_employee && selectedEmp.linked_school_unit_id ? selectedEmp.linked_school_unit_id : selectedEmp.unit_id) + '/' + doc.id + '/download?preview=1'" target="_blank"
                                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-900 text-[11px] font-semibold hover:bg-emerald-100">
                                                    <span class="uppercase font-bold" x-text="doc.level"></span>
                                                    <span class="text-[10px] opacity-75" x-text="doc.graduation_year ? '(' + doc.graduation_year + ')' : 'PDF'"></span>
                                                </a>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!selectedEmp || !selectedEmp.diplomas || !selectedEmp.diplomas.length">
                                        <p class="text-[11px] text-slate-400">Belum ada berkas ijazah PDF yang diunggah.</p>
                                    </template>
                                </div>

                                <div class="col-span-full mt-2">
                                    <span class="block text-slate-400 text-[9px] uppercase font-semibold">Catatan</span>
                                    <div class="p-2.5 bg-slate-50 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 mt-1" x-text="selectedEmp && selectedEmp.notes ? selectedEmp.notes : 'Tidak ada catatan tambahan.'"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="bg-slate-50 dark:bg-slate-900/50 px-6 py-4 flex items-center justify-between gap-3 border-t border-slate-200 dark:border-slate-800">
                        <div>
                            @if(auth()->user()->isSuperAdmin())
                                <template x-if="selectedEmp && selectedEmp.is_central && selectedEmp.has_account">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 text-emerald-700 dark:text-emerald-300 text-[11px] font-semibold">
                                        Akun Login: <span class="font-mono" x-text="selectedEmp.account_email"></span>
                                        <span class="uppercase text-[10px] opacity-80" x-text="'(' + (selectedEmp.account_role || '-') + ')'"></span>
                                    </span>
                                </template>
                                <template x-if="selectedEmp && selectedEmp.is_central && !selectedEmp.has_account">
                                    <button type="button" @click="openCreateAccount(selectedEmp)" class="h-9 px-3.5 inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                                        <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                                        <span>Buatkan Akun Login</span>
                                    </button>
                                </template>
                            @endif
                        </div>
                        <button type="button" @click="showEmpDetailModal = false" class="h-9 px-4 inline-flex items-center justify-center rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold shadow-sm hover:bg-slate-800 dark:hover:bg-slate-200 transition-colors cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        @if(auth()->user()->isSuperAdmin())
        <!-- MODAL BUAT AKUN LOGIN PEGAWAI YAYASAN -->
        <template x-teleport="body">
            <div x-show="showCreateAccountModal" x-cloak class="fixed inset-0 z-[105] overflow-y-auto" role="dialog" aria-modal="true">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="showCreateAccountModal = false"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div @click.outside="showCreateAccountModal = false" class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl overflow-hidden text-left text-xs">
                        <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/50 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">Buat Akun Login Yayasan</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="accountEmp ? (accountEmp.name + ' (' + (accountEmp.unit_name || 'YAYASAN') + ')') : ''"></p>
                            </div>
                            <button type="button" @click="showCreateAccountModal = false" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center cursor-pointer">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                        <form method="POST" :action="accountEmp ? ('/employees/' + accountEmp.unit_id + '/' + accountEmp.id + '/create-account') : ''" class="p-5 space-y-4">
                            @csrf
                            <input type="hidden" name="_create_account_emp" :value="accountEmp ? JSON.stringify(accountEmp) : ''">
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 dark:text-slate-300">Email Login <span class="text-rose-500">*</span></label>
                                <input type="email" name="email" x-model="accountEmailInput" required placeholder="nama@sans.dev"
                                       class="w-full h-9 px-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100">
                                @error('email')<span class="text-[10px] text-rose-500 font-medium block">{{ $message }}</span>@enderror
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 dark:text-slate-300">Hak Akses (Role) <span class="text-rose-500">*</span></label>
                                <select name="role" x-model="accountRoleInput" required class="w-full h-9 px-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100">
                                    <option value="manajemen">Manajemen Yayasan</option>
                                    <option value="pimpinan">Pimpinan Yayasan (Auto-Approve Cuti)</option>
                                    <option value="kepala_sekolah">Kepala Sekolah</option>
                                    <option value="waka">Wakil Kepala Sekolah</option>
                                    <option value="hrd">Staf HRD</option>
                                </select>
                                @error('role')<span class="text-[10px] text-rose-500 font-medium block">{{ $message }}</span>@enderror
                            </div>
                            <div class="space-y-1.5">
                                <label class="block font-bold text-slate-700 dark:text-slate-300">Password Login <span class="text-rose-500">*</span></label>
                                <input type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter..."
                                       class="w-full h-9 px-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100">
                                @error('password')<span class="text-[10px] text-rose-500 font-medium block">{{ $message }}</span>@enderror
                            </div>
                            <p class="text-[10px] text-slate-400">Pegawai dapat langsung login ke SAANS HRD menggunakan email dan password ini.</p>
                            <div class="pt-2 flex justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="showCreateAccountModal = false" class="h-9 px-4 rounded-lg border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 font-semibold cursor-pointer">Batal</button>
                                <button type="submit" class="h-9 px-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold cursor-pointer">Buat Akun Sekarang</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
        @endif

        <!-- ===== MODAL TAMBAH PEGAWAI ===== -->
        <div x-show="showCreateModal" 
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="create-modal-title" 
             role="dialog" 
             aria-modal="true">
             
            <!-- Backdrop -->
            <div x-show="showCreateModal" 
                 x-transition:enter="ease-out "
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in "
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity" 
                 @click="if('{{ $errors->any() }}') { window.location.href = window.location.pathname; } else { showCreateModal = false; document.getElementById('create-employee-form').reset(); }"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <!-- Modal Panel -->
                <div x-show="showCreateModal"
                     x-transition:enter="ease-out "
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in "
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative transform overflow-hidden rounded-xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-3xl border border-slate-200 dark:border-slate-800">
                    
                    <div class="flex flex-col max-h-[85vh] text-left">
                        <!-- Header -->
                        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 shrink-0">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-slate-50" id="create-modal-title">Tambah Pegawai Baru</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Tambahkan guru atau staf baru ke dalam unit sekolah terkait.</p>
                            </div>
                            <button type="button" @click="if('{{ $errors->any() }}') { window.location.href = window.location.pathname; } else { showCreateModal = false; document.getElementById('create-employee-form').reset(); }" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-500 cursor-pointer transition-colors">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <!-- Scrollable Form Body -->
                        <div class="px-6 py-4 overflow-y-auto custom-scrollbar flex-1">
                            <form id="create-employee-form" method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data" class="space-y-4 text-xs">
                                @csrf
                                @if($errors->has('api_error'))
                                <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 text-xs font-medium flex items-start gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <span>{{ $errors->first('api_error') }}</span>
                                </div>
                                @endif


                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                                    <!-- Unit Sekolah -->
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Unit Sekolah Tujuan <span class="text-rose-500">*</span></label>
                                        <select name="school_unit_id" id="modal_school_unit_id" required class="w-full text-xs h-9 pl-3 pr-8 bg-white dark:bg-slate-900 border @error('school_unit_id') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 cursor-pointer">
                                            <option value="">-- Pilih Unit Sekolah --</option>
                                            @foreach($schoolUnits as $unit)
                                                <option value="{{ $unit->id }}" data-internal="{{ $unit->is_internal ? '1' : '0' }}" {{ old('school_unit_id') == $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                                            @endforeach
                                        </select>
                                        @error('school_unit_id')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- Mode Input Khusus Unit YAYASAN (Internal) -->
                                    <div id="pimpinan-mode-wrapper" class="col-span-full hidden p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900 space-y-3">
                                        <div>
                                            <label class="block text-[10px] font-bold text-indigo-700 dark:text-indigo-300 uppercase tracking-wider mb-1.5">Sumber Data Pegawai YAYASAN</label>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                <label class="flex items-start gap-2 p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-800 cursor-pointer">
                                                    <input type="radio" name="pimpinan_mode" value="central" class="mt-0.5 text-indigo-600" {{ old('pimpinan_mode', 'central') !== 'linked' ? 'checked' : '' }}>
                                                    <div>
                                                        <span class="block font-bold text-slate-800 dark:text-slate-100 text-xs">Buat Pegawai Pusat Baru</span>
                                                        <span class="block text-[10px] text-slate-500">Untuk Direktur / Manajemen Yayasan yang belum terdaftar di PAUD/SD/SMP.</span>
                                                    </div>
                                                </label>
                                                <label class="flex items-start gap-2 p-2.5 rounded-lg bg-white dark:bg-slate-900 border border-indigo-200 dark:border-indigo-800 cursor-pointer">
                                                    <input type="radio" name="pimpinan_mode" value="linked" class="mt-0.5 text-indigo-600" {{ old('pimpinan_mode') === 'linked' ? 'checked' : '' }}>
                                                    <div>
                                                        <span class="block font-bold text-slate-800 dark:text-slate-100 text-xs">Tautkan dari Unit PAUD / SD / SMP</span>
                                                        <span class="block text-[10px] text-slate-500">Untuk Kepsek / Waka / Manajemen unit agar jadwal &amp; absensi tidak ganda.</span>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>

                                        <div id="pimpinan-linked-fields" class="hidden grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-indigo-200/70 dark:border-indigo-800/70">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Unit Asal <span class="text-rose-500">*</span></label>
                                                <select name="linked_school_unit_id" id="modal_linked_school_unit_id" class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                                                    <option value="">-- Pilih Unit Asal --</option>
                                                    @foreach($schoolUnits->where('is_internal', false) as $extUnit)
                                                        <option value="{{ $extUnit->id }}" {{ old('linked_school_unit_id') == $extUnit->id ? 'selected' : '' }}>{{ $extUnit->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Pilih Pegawai Unit <span class="text-rose-500">*</span></label>
                                                <select name="linked_employee_id" id="modal_linked_employee_id" data-searchable="true" data-search-placeholder="Ketik nama pegawai unit..." class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                                                    <option value="">-- Pilih Unit Asal Dahulu --</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Jabatan di Yayasan (Opsional)</label>
                                                <input type="text" name="position" value="{{ old('position') }}" placeholder="Contoh: Kepala Sekolah SD" class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Status Keaktifan</label>
                                                <select name="status" class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                                                    <option value="Active" selected>Aktif</option>
                                                    <option value="Leave">Cuti</option>
                                                    <option value="Inactive">Nonaktif</option>
                                                </select>
                                            </div>
                                            <div class="col-span-full">
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Catatan</label>
                                                <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Catatan penautan pimpinan unit" class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                                            </div>
                                        </div>

                                        @if(auth()->user()->isSuperAdmin())
                                        <!-- Pembuatan Akun Login Langsung untuk Pegawai Yayasan -->
                                        <div id="pimpinan-account-box" class="pt-3 border-t border-indigo-200/70 dark:border-indigo-800/70 space-y-2.5">
                                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                                <input type="checkbox" name="create_account" id="modal_create_account_cb" value="1" {{ old('create_account') ? 'checked' : '' }}
                                                       class="rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                                <span class="font-bold text-slate-800 dark:text-slate-100 text-xs">Sekaligus buatkan akun login HRD</span>
                                            </label>
                                            <div id="pimpinan-account-fields" class="{{ old('create_account') ? '' : 'hidden' }} grid grid-cols-1 md:grid-cols-3 gap-3 bg-white dark:bg-slate-900 p-3 rounded-lg border border-indigo-100 dark:border-indigo-900">
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Email Akun Login <span class="text-rose-500">*</span></label>
                                                    <input type="email" name="account_email" id="modal_account_email" value="{{ old('account_email') }}" placeholder="nama@sans.dev"
                                                           class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border @error('account_email') border-rose-500 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg">
                                                    @error('account_email')<span class="text-[10px] text-rose-500 font-medium block mt-0.5">{{ $message }}</span>@enderror
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Hak Akses (Role) <span class="text-rose-500">*</span></label>
                                                    <select name="account_role" id="modal_account_role" class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border @error('account_role') border-rose-500 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg">
                                                        <option value="manajemen" {{ old('account_role', 'manajemen') === 'manajemen' ? 'selected' : '' }}>Manajemen Yayasan</option>
                                                        <option value="pimpinan" {{ old('account_role') === 'pimpinan' ? 'selected' : '' }}>Pimpinan Yayasan</option>
                                                        <option value="kepala_sekolah" {{ old('account_role') === 'kepala_sekolah' ? 'selected' : '' }}>Kepala Sekolah</option>
                                                        <option value="waka" {{ old('account_role') === 'waka' ? 'selected' : '' }}>Wakil Kepala Sekolah</option>
                                                        <option value="hrd" {{ old('account_role') === 'hrd' ? 'selected' : '' }}>Staf HRD</option>
                                                    </select>
                                                    @error('account_role')<span class="text-[10px] text-rose-500 font-medium block mt-0.5">{{ $message }}</span>@enderror
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase mb-1">Password Login <span class="text-rose-500">*</span></label>
                                                    <input type="password" name="account_password" id="modal_account_password" minlength="8" placeholder="Min. 8 karakter"
                                                           class="w-full h-9 px-3 text-xs bg-white dark:bg-slate-900 border @error('account_password') border-rose-500 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg">
                                                    @error('account_password')<span class="text-[10px] text-rose-500 font-medium block mt-0.5">{{ $message }}</span>@enderror
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                    </div>

                                    <!-- Biodata Pegawai Non-Linked -->
                                    <div id="create-biodata-fields" class="contents">

                                    <!-- Gelar & Nama -->
                                    <div class="col-span-full grid grid-cols-1 md:grid-cols-4 gap-4">
                                        <!-- Gelar Depan -->
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Gelar Depan</label>
                                            <input type="text" name="front_title" placeholder="Dr., Ir."
                                                value="{{ old('front_title') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('front_title') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('front_title')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                        </div>
                                        <!-- Nama Lengkap -->
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                                            <input type="text" name="name" required placeholder="Eko Wibowo"
                                                value="{{ old('name') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('name') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('name')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                        </div>
                                        <!-- Gelar Belakang -->
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Gelar Belakang</label>
                                            <input type="text" name="back_title" placeholder="S.Pd., M.Kom."
                                                value="{{ old('back_title') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('back_title') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('back_title')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                        </div>
                                    </div>

                                    <!-- Email -->
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Alamat Email</label>
                                        <input type="email" name="email" placeholder="Contoh: nama@sans.dev" 
                                            value="{{ old('email') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('email') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('email')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- Tipe Pegawai -->
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tipe Pegawai <span class="text-rose-500">*</span></label>
                                        <select name="employee_type_code" id="modal_employee_type_code" required disabled class="w-full text-xs h-9 pl-3 pr-8 bg-white dark:bg-slate-900 border @error('employee_type_code') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 cursor-pointer">
                                            <option value="">-- Pilih Unit Sekolah Dahulu --</option>
                                        </select>
                                        @error('employee_type_code')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- SECTION: DATA DIRI -->
                                    <div class="col-span-full mt-2 mb-1 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300">Data Diri</h4>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tempat Lahir</label>
                                        <input type="text" name="birth_place" value="{{ old('birth_place') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('birth_place') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('birth_place')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Lahir</label>
                                        <input type="date" name="birth_date" value="{{ old('birth_date') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('birth_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('birth_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jenis Kelamin</label>
                                        <select name="gender" required class="w-full text-xs h-9 pl-3 pr-8 bg-white dark:bg-slate-900 border @error('gender') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 cursor-pointer">
                                            <option value="Male" {{ old('gender') == 'Male' ? 'selected' : '' }}>Laki-laki</option>
                                            <option value="Female" {{ old('gender') == 'Female' ? 'selected' : '' }}>Perempuan</option>
                                        </select>
                                        @error('gender')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Alamat</label>
                                        <input type="text" name="address" value="{{ old('address') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('address') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('address')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">No. HP / WA</label>
                                        <input type="text" name="phone" value="{{ old('phone') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('phone') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('phone')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- SECTION: DATA KEPEGAWAIAN -->
                                    <div class="col-span-full mt-2 mb-1 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300">Data Kepegawaian &amp; Identitas</h4>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NIK</label>
                                        <input type="text" name="nik" value="{{ old('nik') }}" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('nik') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('nik')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NIY</label>
                                        <input type="text" name="niy" value="{{ old('niy') }}" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('niy') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('niy')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NUPTK</label>
                                        <input type="text" name="nuptk" value="{{ old('nuptk') }}" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('nuptk') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('nuptk')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NO UKG</label>
                                        <input type="text" name="no_ukg" value="{{ old('no_ukg') }}" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('no_ukg') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('no_ukg')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NRG</label>
                                        <input type="text" name="nrg" value="{{ old('nrg') }}" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('nrg') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('nrg')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Pangkat / Golongan</label>
                                        <input type="text" name="pangkat_golongan" value="{{ old('pangkat_golongan') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('pangkat_golongan') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('pangkat_golongan')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Pendidikan Terakhir</label>
                                        <input type="text" name="last_education" value="{{ old('last_education') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('last_education') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('last_education')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jurusan</label>
                                        <input type="text" name="major" value="{{ old('major') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('major') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('major')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jabatan Utama</label>
                                        <input type="text" name="position" value="{{ old('position') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('position') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('position')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jabatan Tambahan</label>
                                        <input type="text" name="additional_position" value="{{ old('additional_position') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('additional_position') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('additional_position')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status Kepegawaian</label>
                                        <input type="text" name="employment_status" value="{{ old('employment_status') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('employment_status') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('employment_status')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Mulai Tugas</label>
                                        <input type="date" name="task_start_date" value="{{ old('task_start_date') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('task_start_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('task_start_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Diangkat</label>
                                        <input type="date" name="appointment_date" value="{{ old('appointment_date') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('appointment_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('appointment_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal SK Terakhir</label>
                                        <input type="date" name="last_sk_date" value="{{ old('last_sk_date') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('last_sk_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('last_sk_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Nomor SK Terakhir</label>
                                        <input type="text" name="last_sk_number" value="{{ old('last_sk_number') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('last_sk_number') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('last_sk_number')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Masa Kerja Golongan</label>
                                        <input type="text" name="work_period" value="{{ old('work_period') }}" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('work_period') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('work_period')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    @if(auth()->user()->role === 'super_admin')
                                    <!-- SECTION: SISTEM ABSENSI -->
                                    <div class="col-span-full mt-2 mb-1 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300">Sistem Absensi &amp; Foto</h4>
                                    </div>

                                    <div class="col-span-full grid grid-cols-1 md:grid-cols-2 gap-4"
                                         x-data="{
                                             allowMachine: {{ old('allow_machine_attendance', '1') !== '0' ? 'true' : 'false' }},
                                             allowApp: {{ old('allow_app_attendance', '1') !== '0' ? 'true' : 'false' }},
                                             allowCheckin: {{ old('allow_app_checkin', '1') !== '0' ? 'true' : 'false' }},
                                             allowCheckout: {{ old('allow_app_checkout', '1') !== '0' ? 'true' : 'false' }}
                                         }">
                                        <div class="col-span-full space-y-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Izin Metode Absensi <span class="text-rose-500">*</span></label>
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Tentukan apakah pegawai dapat melakukan absensi via mesin fingerprint/wajah, aplikasi portal, atau keduanya.</p>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition-colors"
                                                       :class="allowMachine ? 'border-indigo-400 bg-indigo-50/60 dark:border-indigo-700 dark:bg-indigo-950/30' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900'">
                                                    <input type="hidden" name="allow_machine_attendance" value="0">
                                                    <input type="checkbox" name="allow_machine_attendance" value="1" x-model="allowMachine" class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                    <div>
                                                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">Mesin Absensi (ZKTeco)</span>
                                                        <span class="block text-[10px] text-slate-500 dark:text-slate-400">Tap wajah / sidik jari pada mesin fisik unit.</span>
                                                    </div>
                                                </label>
                                                <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition-colors"
                                                       :class="allowApp ? 'border-emerald-400 bg-emerald-50/60 dark:border-emerald-700 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900'">
                                                    <input type="hidden" name="allow_app_attendance" value="0">
                                                    <input type="checkbox" name="allow_app_attendance" value="1" x-model="allowApp" @change="if (allowApp && !allowCheckin && !allowCheckout) { allowCheckin = true; allowCheckout = true; }" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                    <div>
                                                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">Aplikasi (Portal Absensi)</span>
                                                        <span class="block text-[10px] text-slate-500 dark:text-slate-400">Absen online melalui portal pegawai.</span>
                                                    </div>
                                                </label>
                                            </div>

                                            <div x-show="allowApp" x-transition class="pt-2.5 border-t border-slate-200/80 dark:border-slate-800 space-y-2">
                                                <label class="block text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Hak Tombol Absensi di Aplikasi <span class="text-rose-500">*</span></label>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <label class="flex items-center gap-2.5 p-2 rounded-lg border cursor-pointer transition-colors"
                                                           :class="allowCheckin ? 'border-emerald-300 bg-white dark:border-emerald-800 dark:bg-slate-900' : 'border-slate-200 dark:border-slate-800 bg-slate-100/60 dark:bg-slate-900/40'">
                                                        <input type="hidden" name="allow_app_checkin" value="0">
                                                        <input type="checkbox" name="allow_app_checkin" value="1" x-model="allowCheckin" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Check-In (Masuk)</span>
                                                    </label>
                                                    <label class="flex items-center gap-2.5 p-2 rounded-lg border cursor-pointer transition-colors"
                                                           :class="allowCheckout ? 'border-emerald-300 bg-white dark:border-emerald-800 dark:bg-slate-900' : 'border-slate-200 dark:border-slate-800 bg-slate-100/60 dark:bg-slate-900/40'">
                                                        <input type="hidden" name="allow_app_checkout" value="0">
                                                        <input type="checkbox" name="allow_app_checkout" value="1" x-model="allowCheckout" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Check-Out (Pulang)</span>
                                                    </label>
                                                </div>
                                            </div>

                                            <div x-show="!allowMachine && !allowApp" class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                                Minimal pilih satu metode absensi (Mesin atau Aplikasi).
                                            </div>
                                            <div x-show="allowApp && !allowCheckin && !allowCheckout" class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                                Jika absensi Aplikasi diizinkan, pilih minimal Check-In atau Check-Out.
                                            </div>
                                            @if($errors->has('allow_machine_attendance') || $errors->has('allow_app_attendance') || $errors->has('allow_app_checkin') || $errors->has('allow_app_checkout'))
                                                <div class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                                    {{ $errors->first('allow_machine_attendance') ?: ($errors->first('allow_app_attendance') ?: ($errors->first('allow_app_checkin') ?: $errors->first('allow_app_checkout'))) }}
                                                </div>
                                            @endif
                                        </div>

                                        <div class="col-span-full grid grid-cols-1 md:grid-cols-2 gap-4" x-show="allowMachine" x-transition>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">ID ZKTeco / PIN Fingerprint</label>
                                                <div class="flex items-center gap-2">
                                                    <input type="text" name="zkteco_uid" id="modal_zkteco_uid" value="{{ old('zkteco_uid') }}" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('zkteco_uid') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                                @error('zkteco_uid')
                                                    <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                                @enderror
                                                    <button type="button" id="modal_btn_generate_uid" class="px-3 h-9 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg transition-colors whitespace-nowrap">Buat ID Otomatis</button>
                                                </div>
                                            </div>
                                            <div class="col-span-full">
                                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">Sinkronisasi Mesin ZKTeco (Opsional)</label>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    @foreach($devices as $dev)
                                                    <label class="flex items-center gap-2 p-2 border rounded-lg dark:border-slate-800 bg-slate-50 dark:bg-slate-900 cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-800">
                                                        <input type="checkbox" name="zkteco_device_ids[]" value="{{ $dev->id }}" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $dev->name }} <span class="text-slate-400">({{ $dev->sn }})</span></span>
                                                    </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                        <div x-show="!allowMachine" class="col-span-full text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-lg px-3 py-2">
                                            Absensi mesin dinonaktifkan. Pegawai tidak akan disinkronkan ke mesin ZKTeco.
                                        </div>
                                    </div>
                                    @endif

                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status Keaktifan <span class="text-rose-500">*</span></label>
                                        <select name="status" required class="w-full text-xs h-9 pl-3 pr-8 bg-white dark:bg-slate-900 border @error('status') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 cursor-pointer">
                                            <option value="Active" {{ old('status', 'Active') == 'Active' ? 'selected' : '' }}>Aktif</option>
                                            <option value="Leave" {{ old('status') == 'Leave' ? 'selected' : '' }}>Cuti</option>
                                            <option value="Inactive" {{ old('status') == 'Inactive' ? 'selected' : '' }}>Nonaktif</option>
                                        </select>
                                        @error('status')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="col-span-full">
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Foto Profil</label>
                                        <input type="file" name="photo" accept="image/*"
                                            class="w-full text-xs px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none file:mr-4 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-600 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/50 cursor-pointer">
                                        <span class="text-[10px] text-slate-400 block mt-1">Format: JPG, JPEG, PNG, GIF, SVG. Maksimal 2MB.</span>
                                    </div>

                                    </div><!-- end #create-biodata-fields -->
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Footer Actions -->
                    <div class="bg-slate-50 dark:bg-slate-900/50 px-6 py-4 flex items-center justify-end gap-2.5 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="if('{{ $errors->any() }}') { window.location.href = window.location.pathname; } else { showCreateModal = false; document.getElementById('create-employee-form').reset(); }" class="h-9 px-4 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer">Batal</button>
                        <button type="submit" form="create-employee-form" class="h-9 px-4 inline-flex items-center justify-center rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold shadow-sm hover:bg-slate-800 dark:hover:bg-slate-200 transition-colors cursor-pointer">Simpan Data Pegawai</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== MODAL EDIT PEGAWAI ===== -->
        <div x-show="showEditModal"
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="edit-modal-title"
             role="dialog"
             aria-modal="true">

            <!-- Backdrop -->
            <div x-show="showEditModal"
                 x-transition:enter="ease-out "
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in "
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity"
                 @click="if('{{ $errors->any() }}') { window.location.href = window.location.pathname; } else { showEditModal = false; document.getElementById('edit-employee-form').reset(); }"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <!-- Modal Panel -->
                <div x-show="showEditModal"
                     x-transition:enter="ease-out "
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in "
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative transform overflow-hidden rounded-xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-3xl border border-slate-200 dark:border-slate-800">

                    <div class="flex flex-col max-h-[85vh] text-left">
                        <!-- Header -->
                        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-800 shrink-0">
                            <div>
                                <h3 class="text-lg font-bold text-slate-900 dark:text-slate-50" id="edit-modal-title">Edit Data Pegawai</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Perbarui data guru atau staf pada unit sekolah secara terpusat.</p>
                            </div>
                            <button type="button" @click="if('{{ $errors->any() }}') { window.location.href = window.location.pathname; } else { showEditModal = false; document.getElementById('edit-employee-form').reset(); }" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-900 dark:hover:bg-slate-800 text-slate-500 cursor-pointer transition-colors">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <!-- Scrollable Form Body -->
                        <div class="px-6 py-4 overflow-y-auto custom-scrollbar flex-1">
                            <form id="edit-employee-form" method="POST" :action="selectedEmp ? '/employees/' + selectedEmp.unit_id + '/' + selectedEmp.id : ''" enctype="multipart/form-data" class="space-y-4 text-xs">
                                @csrf
                                <input type="hidden" name="_edit_id" :value="selectedEmp ? selectedEmp.id : ''">
                                <input type="hidden" name="_edit_emp_data" :value="selectedEmp ? JSON.stringify(selectedEmp) : ''">
                                @if($errors->has('api_error'))
                                <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 text-xs font-medium flex items-start gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <span>{{ $errors->first('api_error') }}</span>
                                </div>
                                @endif

                                @method('PUT')
                                <!-- Info Tautan Unit -->
                                <div x-show="selectedEmp && selectedEmp.is_linked_unit_employee" class="p-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-900 text-[11px] text-indigo-800 dark:text-indigo-200">
                                    <strong>Pegawai Tautan Unit (<span x-text="selectedEmp ? selectedEmp.linked_unit_name : ''"></span>):</strong>
                                    Biodata induk, mesin fingerprint, dan jadwal shift mengikuti unit asalnya agar tidak ganda. Perubahan di sini memperbarui catatan/jabatan di unit YAYASAN.
                                </div>
                                <!-- Foto Profil Preview (Edit Only) -->
                                <div class="col-span-full flex items-center gap-4 p-4 border border-slate-200 dark:border-slate-800 rounded-xl bg-slate-50 dark:bg-slate-900/50 mb-2">
                                    <template x-if="selectedEmp && selectedEmp.photo_url">
                                        <img id="photo-preview" data-photo-popup :data-photo-name="selectedEmp.name || 'Foto Profil'" :src="selectedEmp.photo_url" title="Klik untuk perbesar foto" class="w-16 h-16 rounded-full object-cover border-2 border-white dark:border-slate-800 shadow-sm cursor-pointer hover:ring-2 hover:ring-indigo-500 transition-all" :alt="selectedEmp.name">
                                    </template>
                                    <template x-if="!selectedEmp || !selectedEmp.photo_url">
                                        <div id="photo-fallback" class="w-16 h-16 rounded-full bg-slate-200 dark:bg-slate-800 flex items-center justify-center text-lg font-bold text-slate-700 dark:text-slate-300 border-2 border-white dark:border-slate-800 uppercase" x-text="selectedEmp && (selectedEmp.raw_name || selectedEmp.name) ? (selectedEmp.raw_name || selectedEmp.name).substring(0, 2).toUpperCase() : 'XX'">
                                        </div>
                                    </template>
                                    <div class="flex flex-col gap-1 text-left">
                                        <h4 class="text-xs font-bold text-slate-800 dark:text-slate-200">Foto Profil Saat Ini</h4>
                                        <p class="text-[10px] text-slate-400 dark:text-slate-500">Ganti foto dengan mengunggah file baru pada field di bawah.</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                    <!-- Unit Sekolah (Read-only) -->
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Unit Sekolah</label>
                                        <select disabled class="w-full text-xs h-9 pl-3 pr-8 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-500 dark:text-slate-400 focus:outline-none cursor-not-allowed">
                                            @foreach($schoolUnits as $unit)
                                                <option value="{{ $unit->id }}" :selected="selectedEmp && selectedEmp.unit_id == {{ $unit->id }}">{{ $unit->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Gelar & Nama -->
                                    <div class="col-span-full grid grid-cols-1 md:grid-cols-4 gap-4">
                                        <!-- Gelar Depan -->
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Gelar Depan</label>
                                            <input type="text" name="front_title" :value="selectedEmp ? selectedEmp.front_title : ''" placeholder="Dr., Ir."
                                                class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('front_title') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('front_title')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                        </div>
                                        <!-- Nama Lengkap -->
                                        <div class="md:col-span-2">
                                            <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                                            <input type="text" name="name" required :value="selectedEmp ? selectedEmp.raw_name : ''" placeholder="Eko Wibowo"
                                                class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('name') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('name')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                        </div>
                                        <!-- Gelar Belakang -->
                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Gelar Belakang</label>
                                            <input type="text" name="back_title" :value="selectedEmp ? selectedEmp.back_title : ''" placeholder="S.Pd., M.Kom."
                                                class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('back_title') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('back_title')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                        </div>
                                    </div>

                                    <!-- Email -->
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Alamat Email</label>
                                        <input type="email" name="email" :value="selectedEmp ? selectedEmp.email : ''"
                                            class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('email') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('email')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- Tipe Pegawai -->
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tipe Pegawai <span class="text-rose-500">*</span></label>
                                        <select name="employee_type_code" id="modal_edit_employee_type_code" required class="w-full text-xs h-9 pl-3 pr-8 bg-white dark:bg-slate-900 border @error('employee_type_code') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 cursor-pointer">
                                            <option value="">Memuat...</option>
                                        </select>
                                        @error('employee_type_code')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- SECTION: DATA DIRI -->
                                    <div class="col-span-full mt-2 mb-1 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300">Data Diri</h4>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tempat Lahir</label>
                                        <input type="text" name="birth_place" :value="selectedEmp ? selectedEmp.birth_place : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('birth_place') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('birth_place')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Lahir</label>
                                        <input type="date" name="birth_date" :value="selectedEmp ? selectedEmp.birth_date : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('birth_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('birth_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jenis Kelamin</label>
                                        <select name="gender" required class="w-full text-xs h-9 pl-3 pr-8 bg-white dark:bg-slate-900 border @error('gender') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 cursor-pointer">
                                            <option value="Male" x-bind:selected="selectedEmp && selectedEmp.gender == 'Male'">Laki-laki</option>
                                            <option value="Female" x-bind:selected="selectedEmp && selectedEmp.gender == 'Female'">Perempuan</option>
                                        </select>
                                        @error('gender')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Alamat</label>
                                        <input type="text" name="address" :value="selectedEmp ? selectedEmp.address : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('address') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('address')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">No. HP / WA</label>
                                        <input type="text" name="phone" :value="selectedEmp ? selectedEmp.phone : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('phone') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('phone')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    <!-- SECTION: DATA KEPEGAWAIAN -->
                                    <div class="col-span-full mt-2 mb-1 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300">Data Kepegawaian &amp; Identitas</h4>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NIK</label>
                                        <input type="text" name="nik" :value="selectedEmp ? selectedEmp.nik : ''" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('nik') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('nik')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NIY</label>
                                        <input type="text" name="niy" :value="selectedEmp ? selectedEmp.niy : ''" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('niy') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('niy')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NUPTK</label>
                                        <input type="text" name="nuptk" :value="selectedEmp ? selectedEmp.nuptk : ''" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('nuptk') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('nuptk')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NO UKG</label>
                                        <input type="text" name="no_ukg" :value="selectedEmp ? selectedEmp.no_ukg : ''" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('no_ukg') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('no_ukg')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">NRG</label>
                                        <input type="text" name="nrg" :value="selectedEmp ? selectedEmp.nrg : ''" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('nrg') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('nrg')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Pangkat / Golongan</label>
                                        <input type="text" name="pangkat_golongan" :value="selectedEmp ? selectedEmp.pangkat_golongan : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('pangkat_golongan') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('pangkat_golongan')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Pendidikan Terakhir</label>
                                        <input type="text" name="last_education" :value="selectedEmp ? selectedEmp.last_education : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('last_education') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('last_education')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jurusan</label>
                                        <input type="text" name="major" :value="selectedEmp ? selectedEmp.major : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('major') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('major')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jabatan Utama</label>
                                        <input type="text" name="position" :value="selectedEmp ? selectedEmp.position : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('position') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('position')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Jabatan Tambahan</label>
                                        <input type="text" name="additional_position" :value="selectedEmp ? selectedEmp.additional_position : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('additional_position') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('additional_position')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status Kepegawaian</label>
                                        <input type="text" name="employment_status" :value="selectedEmp ? selectedEmp.employment_status : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('employment_status') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('employment_status')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Mulai Tugas</label>
                                        <input type="date" name="task_start_date" :value="selectedEmp ? selectedEmp.task_start_date : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('task_start_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('task_start_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal Diangkat</label>
                                        <input type="date" name="appointment_date" :value="selectedEmp ? selectedEmp.appointment_date : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('appointment_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('appointment_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Tanggal SK Terakhir</label>
                                        <input type="date" name="last_sk_date" :value="selectedEmp ? selectedEmp.last_sk_date : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('last_sk_date') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('last_sk_date')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Nomor SK Terakhir</label>
                                        <input type="text" name="last_sk_number" :value="selectedEmp ? selectedEmp.last_sk_number : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('last_sk_number') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('last_sk_number')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Masa Kerja Golongan</label>
                                        <input type="text" name="work_period" :value="selectedEmp ? selectedEmp.work_period : ''" class="w-full text-xs h-9 px-3 bg-white dark:bg-slate-900 border @error('work_period') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        @error('work_period')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>

                                    @if(auth()->user()->role === 'super_admin')
                                    <!-- SECTION: SISTEM ABSENSI -->
                                    <div class="col-span-full mt-2 mb-1 border-b border-slate-100 dark:border-slate-800 pb-1.5">
                                        <h4 class="text-xs font-bold text-slate-700 dark:text-slate-300">Sistem Absensi &amp; Foto</h4>
                                    </div>

                                    <div class="col-span-full grid grid-cols-1 md:grid-cols-2 gap-4"
                                         x-data="{
                                             flagBool(val, fallback = true) {
                                                 if (val === undefined || val === null || val === '') return fallback;
                                                 if (val === false || val === 0 || val === '0' || val === 'false') return false;
                                                 return Boolean(val);
                                             },
                                             allowMachine: true,
                                             allowApp: true,
                                             allowCheckin: true,
                                             allowCheckout: true,
                                             syncFromEmp(emp) {
                                                 if (!emp) return;
                                                 this.allowMachine = this.flagBool(emp.allow_machine_attendance, true);
                                                 this.allowApp = this.flagBool(emp.allow_app_attendance, true);
                                                 this.allowCheckin = this.flagBool(emp.allow_app_checkin, true);
                                                 this.allowCheckout = this.flagBool(emp.allow_app_checkout, true);
                                             }
                                         }"
                                         x-effect="if (showEditModal && selectedEmp) syncFromEmp(selectedEmp)">
                                        <div class="col-span-full space-y-3 p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/50">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 uppercase tracking-wider">Izin Metode Absensi <span class="text-rose-500">*</span></label>
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Atur apakah pegawai bisa absen lewat mesin saja, aplikasi saja, atau semuanya.</p>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition-colors"
                                                       :class="allowMachine ? 'border-indigo-400 bg-indigo-50/60 dark:border-indigo-700 dark:bg-indigo-950/30' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900'">
                                                    <input type="hidden" name="allow_machine_attendance" value="0">
                                                    <input type="checkbox" name="allow_machine_attendance" value="1" x-model="allowMachine" class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                    <div>
                                                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">Mesin Absensi (ZKTeco)</span>
                                                        <span class="block text-[10px] text-slate-500 dark:text-slate-400">Tap wajah / sidik jari pada mesin fisik unit.</span>
                                                    </div>
                                                </label>
                                                <label class="flex items-start gap-2.5 p-2.5 rounded-lg border cursor-pointer transition-colors"
                                                       :class="allowApp ? 'border-emerald-400 bg-emerald-50/60 dark:border-emerald-700 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900'">
                                                    <input type="hidden" name="allow_app_attendance" value="0">
                                                    <input type="checkbox" name="allow_app_attendance" value="1" x-model="allowApp" @change="if (allowApp && !allowCheckin && !allowCheckout) { allowCheckin = true; allowCheckout = true; }" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                    <div>
                                                        <span class="block text-xs font-bold text-slate-800 dark:text-slate-200">Aplikasi (Portal Absensi)</span>
                                                        <span class="block text-[10px] text-slate-500 dark:text-slate-400">Check-In / Check-Out melalui aplikasi portal.</span>
                                                    </div>
                                                </label>
                                            </div>

                                            <div x-show="allowApp" x-transition class="pt-2.5 border-t border-slate-200/80 dark:border-slate-800 space-y-2">
                                                <label class="block text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Hak Tombol Absensi di Aplikasi <span class="text-rose-500">*</span></label>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                                    <label class="flex items-center gap-2.5 p-2 rounded-lg border cursor-pointer transition-colors"
                                                           :class="allowCheckin ? 'border-emerald-300 bg-white dark:border-emerald-800 dark:bg-slate-900' : 'border-slate-200 dark:border-slate-800 bg-slate-100/60 dark:bg-slate-900/40'">
                                                        <input type="hidden" name="allow_app_checkin" value="0">
                                                        <input type="checkbox" name="allow_app_checkin" value="1" x-model="allowCheckin" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Check-In (Masuk)</span>
                                                    </label>
                                                    <label class="flex items-center gap-2.5 p-2 rounded-lg border cursor-pointer transition-colors"
                                                           :class="allowCheckout ? 'border-emerald-300 bg-white dark:border-emerald-800 dark:bg-slate-900' : 'border-slate-200 dark:border-slate-800 bg-slate-100/60 dark:bg-slate-900/40'">
                                                        <input type="hidden" name="allow_app_checkout" value="0">
                                                        <input type="checkbox" name="allow_app_checkout" value="1" x-model="allowCheckout" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Check-Out (Pulang)</span>
                                                    </label>
                                                </div>
                                            </div>

                                            <div x-show="!allowMachine && !allowApp" class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                                Minimal pilih satu metode absensi (Mesin atau Aplikasi).
                                            </div>
                                            <div x-show="allowApp && !allowCheckin && !allowCheckout" class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                                Jika absensi Aplikasi diizinkan, pilih minimal Check-In atau Check-Out.
                                            </div>
                                            @if($errors->has('allow_machine_attendance') || $errors->has('allow_app_attendance') || $errors->has('allow_app_checkin') || $errors->has('allow_app_checkout'))
                                                <div class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                                    {{ $errors->first('allow_machine_attendance') ?: ($errors->first('allow_app_attendance') ?: ($errors->first('allow_app_checkin') ?: $errors->first('allow_app_checkout'))) }}
                                                </div>
                                            @endif
                                        </div>

                                        <div class="col-span-full grid grid-cols-1 md:grid-cols-2 gap-4" x-show="allowMachine" x-transition>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">ID ZKTeco / PIN Fingerprint</label>
                                                <div class="flex items-center gap-2">
                                                    <input type="text" name="zkteco_uid" id="modal_edit_zkteco_uid" :value="selectedEmp ? selectedEmp.zkteco_uid : ''" class="w-full text-xs h-9 px-3 font-mono bg-white dark:bg-slate-900 border @error('zkteco_uid') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                                @error('zkteco_uid')
                                                    <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                                @enderror
                                                    <button type="button" id="modal_edit_btn_generate_uid" class="px-3 h-9 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg transition-colors whitespace-nowrap">Buat ID Otomatis</button>
                                                </div>
                                            </div>
                                            <div class="col-span-full">
                                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">Sinkronisasi Mesin ZKTeco (Opsional)</label>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                    @foreach($devices as $dev)
                                                    <label class="flex items-center gap-2 p-2 border rounded-lg dark:border-slate-800 bg-slate-50 dark:bg-slate-900 cursor-pointer hover:bg-slate-100 dark:hover:bg-slate-800">
                                                        <input type="checkbox" name="zkteco_device_ids[]" value="{{ $dev->id }}" x-bind:checked="selectedEmp && selectedEmp.zkteco_device_ids && selectedEmp.zkteco_device_ids.includes({{ $dev->id }})" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                                        <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $dev->name }} <span class="text-slate-400">({{ $dev->sn }})</span></span>
                                                    </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                        <div x-show="!allowMachine" class="col-span-full text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-lg px-3 py-2">
                                            Absensi mesin dinonaktifkan. Saat disimpan, mapping perangkat ZKTeco untuk pegawai ini akan dilepas (PIN lama tetap tersimpan untuk riwayat).
                                        </div>
                                    </div>
                                    @endif

                                    <div>
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status Keaktifan <span class="text-rose-500">*</span></label>
                                        <select name="status" required class="w-full text-xs h-9 pl-3 pr-8 bg-white dark:bg-slate-900 border @error('status') border-rose-500 focus:ring-rose-200 dark:focus:ring-rose-900/40 @else border-slate-200 dark:border-slate-800 @enderror rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 cursor-pointer">
                                            <option value="Active" x-bind:selected="selectedEmp && selectedEmp.status == 'Active'">Aktif</option>
                                            <option value="Leave" x-bind:selected="selectedEmp && selectedEmp.status == 'Leave'">Cuti</option>
                                            <option value="Inactive" x-bind:selected="selectedEmp && selectedEmp.status == 'Inactive'">Nonaktif</option>
                                        </select>
                                        @error('status')
                                            <span class="text-[10px] text-rose-500 mt-1 block font-medium">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="col-span-full">
                                        <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Foto Profil</label>
                                        <input type="file" name="photo" accept="image/*"
                                            class="w-full text-xs px-3 py-2 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none file:mr-4 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-600 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/50 cursor-pointer">
                                        <span class="text-[10px] text-slate-400 block mt-1">Format: JPG, JPEG, PNG, GIF, SVG. Maksimal 2MB.</span>
                                    </div>

                                </div>
                            </form>
                        </div>
                        
                        <!-- Footer Actions -->
                        <div class="px-6 py-4 bg-slate-50 dark:bg-slate-900/50 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-3 shrink-0">
                            <button type="button" @click="if('{{ $errors->any() }}') { window.location.href = window.location.pathname; } else { showEditModal = false; document.getElementById('edit-employee-form').reset(); }" class="h-9 px-4 inline-flex items-center justify-center rounded-lg border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors cursor-pointer">Batal</button>
                            <button type="submit" form="edit-employee-form" class="h-9 px-4 inline-flex items-center justify-center rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold shadow-sm hover:bg-slate-800 dark:hover:bg-slate-200 transition-colors cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== MODAL HAPUS PEGAWAI ===== -->
        <div x-show="showDeleteModal"
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="delete-modal-title"
             role="dialog"
             aria-modal="true">

            <!-- Backdrop -->
            <div x-show="showDeleteModal"
                 x-transition:enter="ease-out "
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in "
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity"
                 @click="showDeleteModal = false"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <!-- Modal Panel -->
                <div x-show="showDeleteModal"
                     x-transition:enter="ease-out "
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in "
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative transform overflow-hidden rounded-xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-sm border border-slate-200 dark:border-slate-800">

                    <!-- Body -->
                    <div class="p-6 text-center">
                        <div class="w-16 h-16 rounded-full bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center mx-auto mb-4">
                            <i data-lucide="alert-triangle" class="w-8 h-8 text-rose-600 dark:text-rose-400"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-50 mb-2" id="delete-modal-title">Hapus Pegawai?</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-6 leading-relaxed">
                            Anda yakin ingin menghapus <strong class="text-slate-700 dark:text-slate-300" x-text="selectedEmp ? selectedEmp.name : ''"></strong> dari unit <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selectedEmp ? selectedEmp.unit_name : ''"></span>? Data yang telah dihapus tidak dapat dikembalikan.
                        </p>

                        <div class="flex justify-center gap-3">
                            <button type="button" @click="showDeleteModal = false" class="flex-1 h-10 px-4 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold rounded-xl cursor-pointer transition-colors">
                                Batal
                            </button>
                            <form id="delete-employee-form" data-confirm="false" method="POST" :action="selectedEmp ? '/employees/' + selectedEmp.unit_id + '/' + selectedEmp.id : ''" class="flex-1">
                                @csrf
                                <input type="hidden" name="zkteco_uid" :value="selectedEmp ? selectedEmp.zkteco_uid : ''">
                                @if($errors->has('api_error'))
                                <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 text-xs font-medium flex items-start gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <span>{{ $errors->first('api_error') }}</span>
                                </div>
                                @endif

                                @method('DELETE')
                                <button type="submit" class="w-full h-10 px-4 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl cursor-pointer transition-colors flex items-center justify-center gap-2">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    Ya, Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== MODAL MUTASI PEGAWAI LINTAS UNIT ===== -->
        <div x-show="showMutateModal"
             style="display: none;"
             class="fixed inset-0 z-50 overflow-y-auto"
             aria-labelledby="mutate-modal-title"
             role="dialog"
             aria-modal="true">

            <div x-show="showMutateModal"
                 x-transition:enter="ease-out"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm transition-opacity"
                 @click="showMutateModal = false"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div x-show="showMutateModal"
                     x-transition:enter="ease-out"
                     x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave="ease-in"
                     x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                     class="relative transform overflow-visible rounded-xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-lg border border-slate-200 dark:border-slate-800">

                    <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-base font-bold text-slate-900 dark:text-slate-50" id="mutate-modal-title">Mutasi Pegawai Lintas Unit</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="selectedEmp ? selectedEmp.name : ''"></span>
                                <span class="mx-1">•</span>
                                Unit Asal: <span class="font-semibold text-indigo-600 dark:text-indigo-400" x-text="selectedEmp ? selectedEmp.unit_name : ''"></span>
                            </p>
                        </div>
                        <button type="button" @click="showMutateModal = false" class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-500 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <form id="mutate-employee-form" method="POST" :action="selectedEmp ? '/employees/' + selectedEmp.unit_id + '/' + selectedEmp.id + '/mutate' : ''" class="p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="_mutate_emp_data" :value="selectedEmp ? JSON.stringify(selectedEmp) : ''">

                        @if($errors->has('mutate_error') || ($errors->any() && old('_mutate_emp_data')))
                            <div class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                                @foreach($errors->all() as $err)
                                    <div class="flex items-start gap-2">
                                        <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
                                        <span>{{ $err }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="p-3 rounded-lg bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/70 dark:border-indigo-900/50 text-[11px] text-indigo-800 dark:text-indigo-300 leading-relaxed">
                            Profil lengkap, foto, berkas ijazah PDF, UID ZKTeco, serta email & password login disalin otomatis ke unit tujuan. Akun & data di unit asal dinonaktifkan (riwayat absensi & slip gaji lama tetap tersimpan).
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Unit Tujuan <span class="text-rose-500">*</span></label>
                                <select id="modal_mutate_to_unit_id" name="to_school_unit_id" required
                                        onchange="if(window.loadMutateEmployeeTypes) window.loadMutateEmployeeTypes(this.value, document.getElementById('modal_mutate_employee_type_code').dataset.preferred || ''); if(window.refreshMutateShiftOptions) window.refreshMutateShiftOptions(this.value);"
                                        class="w-full h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">
                                    <option value="">-- Pilih Unit Tujuan --</option>
                                    @foreach($schoolUnits->filter(fn($u) => $u->isExternal()) as $u)
                                        <option value="{{ $u->id }}" {{ (string) old('to_school_unit_id') === (string) $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tipe Pegawai Tujuan <span class="text-rose-500">*</span></label>
                                <select id="modal_mutate_employee_type_code" name="employee_type_code" required
                                        data-preferred="{{ old('employee_type_code') }}"
                                        class="w-full h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">
                                    <option value="">Pilih unit tujuan dulu...</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal Efektif (TMT Mutasi) <span class="text-rose-500">*</span></label>
                                <input type="date" id="modal_mutate_date" name="mutation_date" value="{{ old('mutation_date', date('Y-m-d')) }}" required
                                       class="w-full h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nomor SK Mutasi</label>
                                <input type="text" id="modal_mutate_sk_number" name="sk_number" value="{{ old('sk_number') }}" placeholder="Contoh: 045/SK-YYS/XII/2026"
                                       class="w-full h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">
                            </div>

                            <div class="relative"
                                 x-data="{
                                     posOpen: false,
                                     posShowAll: true,
                                     posValue: '{{ addslashes((string) old('position', '')) }}',
                                     unitPositions: [],
                                     get filteredPositions() {
                                         if (this.posShowAll || !this.posValue.trim()) {
                                             return this.unitPositions;
                                         }
                                         const q = this.posValue.toLowerCase().trim();
                                         return this.unitPositions.filter(p => p.toLowerCase().includes(q));
                                     }
                                 }"
                                 @mutate-unit-changed.window="
                                     unitPositions = ($event.detail && $event.detail.positions) ? $event.detail.positions : [];
                                     if ($event.detail && typeof $event.detail.defaultPosition === 'string') {
                                         posValue = $event.detail.defaultPosition;
                                     }
                                     posShowAll = true;
                                 "
                                 @click.outside="posOpen = false">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan di Unit Tujuan</label>
                                <div class="relative flex items-center">
                                    <input type="text"
                                           id="modal_mutate_position"
                                           name="position"
                                           x-model="posValue"
                                           @focus="posShowAll = true; posOpen = true"
                                           @input="posShowAll = false; posOpen = true"
                                           autocomplete="off"
                                           placeholder="Pilih dari daftar atau ketik jabatan baru..."
                                           class="w-full h-9 pl-3 pr-14 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                    <div class="absolute right-1.5 flex items-center gap-0.5">
                                        <button type="button"
                                                x-show="posValue.trim() !== ''"
                                                @click="posValue = ''; posShowAll = true; posOpen = true; $nextTick(() => document.getElementById('modal_mutate_position')?.focus())"
                                                class="p-1 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                                                title="Kosongkan jabatan">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                        </button>
                                        <button type="button"
                                                @click="posShowAll = true; posOpen = !posOpen"
                                                class="p-1 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 cursor-pointer"
                                                title="Lihat pilihan jabatan di unit tujuan">
                                            <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                </div>

                                <div x-show="posOpen"
                                     style="display: none;"
                                     class="absolute z-30 mt-1 w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-xl max-h-48 overflow-y-auto custom-scrollbar">
                                    <div class="px-2.5 py-1.5 border-b border-slate-100 dark:border-slate-800 bg-slate-50 dark:bg-slate-950/60 text-[10px] font-semibold text-slate-500 dark:text-slate-400 flex items-center justify-between">
                                        <span>Daftar Jabatan di Unit Tujuan</span>
                                        <span class="font-mono" x-text="filteredPositions.length"></span>
                                    </div>
                                    <template x-for="posItem in filteredPositions" :key="posItem">
                                        <button type="button"
                                                @click="posValue = posItem; posOpen = false"
                                                class="w-full text-left px-3 py-2 text-xs hover:bg-indigo-50 dark:hover:bg-indigo-950/50 text-slate-700 dark:text-slate-200 flex items-center justify-between gap-2 cursor-pointer transition-colors">
                                            <span x-text="posItem"></span>
                                            <span x-show="posValue.toLowerCase() === posItem.toLowerCase()" class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">Dipilih</span>
                                        </button>
                                    </template>
                                    <div x-show="filteredPositions.length === 0" class="px-3 py-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        Tidak ada di daftar unit tujuan.
                                    </div>
                                    <div x-show="posValue.trim() !== '' && !unitPositions.some(p => p.toLowerCase() === posValue.trim().toLowerCase())"
                                         class="px-3 py-2 border-t border-slate-100 dark:border-slate-800 bg-amber-50/70 dark:bg-amber-950/30 text-[11px] text-amber-800 dark:text-amber-300">
                                        Jabatan baru: <strong x-text="posValue"></strong>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jabatan Tambahan</label>
                                <input type="text" id="modal_mutate_additional_position" name="additional_position" :value="'{{ old('additional_position') }}' || (selectedEmp ? (selectedEmp.additional_position || '') : '')" placeholder="Opsional (mis. GPQ)"
                                       class="w-full h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jadwal / Shift Unit Tujuan</label>
                                <select id="modal_mutate_working_shift_id" name="working_shift_id"
                                        onchange="if(window.onMutateShiftChange) window.onMutateShiftChange(this.value)"
                                        class="w-full h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">
                                    <option value="">-- Atur Nanti (Roster / Manual) --</option>
                                    @foreach($workingShifts ?? [] as $ws)
                                        <option value="{{ $ws->id }}" data-name="{{ strtoupper($ws->name) }}" {{ (string) old('working_shift_id') === (string) $ws->id ? 'selected' : '' }}>
                                            {{ $ws->name }}{{ $ws->short_code ? ' (' . $ws->short_code . ')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Skema Uang Kehadiran</label>
                                <select id="modal_mutate_bonus_schema_id" name="bonus_schema_id"
                                        class="w-full h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">
                                    <option value="">-- Default / Sesuai Jadwal --</option>
                                    @foreach($bonusSchemas ?? [] as $bs)
                                        <option value="{{ $bs->id }}" data-name="{{ strtoupper($bs->name) }}" {{ (string) old('bonus_schema_id') === (string) $bs->id ? 'selected' : '' }}>
                                            {{ $bs->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan / Keterangan Mutasi</label>
                            <textarea name="notes" rows="2" placeholder="Opsional, misal: Kebutuhan formasi guru di unit baru..."
                                      class="w-full p-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-xs text-slate-900 dark:text-slate-100">{{ old('notes') }}</textarea>
                        </div>

                        <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="showMutateModal = false" class="h-9 px-4 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold rounded-lg cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="h-9 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg cursor-pointer inline-flex items-center gap-1.5">
                                <i data-lucide="arrow-left-right" class="w-3.5 h-3.5"></i>
                                Proses Mutasi Pegawai
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Script for modal create employee -->
        <script>
            (function() {
                const unitSel = document.getElementById('modal_school_unit_id');
                const typeSel = document.getElementById('modal_employee_type_code');


                function loadModalEmployeeTypes(unitId, oldSelected = null) {
                    const typeSel = document.getElementById('modal_employee_type_code');
                    if (!typeSel) return;
                    if (!unitId) {
                        typeSel.innerHTML = '<option value="">Pilih Unit Sekolah Dahulu</option>';
                        typeSel.disabled = true;
                        return;
                    }
                    typeSel.disabled = true;
                    typeSel.innerHTML = '<option value="">Memuat tipe pegawai...</option>';
                    fetch(`/school-units/${unitId}/employee-types`)
                        .then(r => r.json())
                        .then(data => {
                            typeSel.innerHTML = '';
                            if (!data.length) {
                                typeSel.innerHTML = '<option value="">Tidak ada tipe tersedia</option>';
                                return;
                            }
                            data.forEach(t => {
                                const o = document.createElement('option');
                                o.value = t.code;
                                o.textContent = `${t.name} (${t.code})`;
                                if (oldSelected && t.code === oldSelected) o.selected = true;
                                typeSel.appendChild(o);
                            });
                            typeSel.disabled = false;
                        })
                        .catch(() => {
                            typeSel.innerHTML = '<option value="">Gagal memuat data</option>';
                        });
                }

                if (unitSel) {
                    const extEmployeesByUnit = {!! json_encode(
                        collect($rawEmployees ?? [])
                            ->filter(fn($e) => empty($e['is_central']))
                            ->groupBy('unit_id')
                            ->map(fn($items) => $items->map(fn($e) => [
                                'id' => $e['id'],
                                'name' => $e['name'],
                                'email' => $e['email'] ?? '',
                                'position' => $e['position'] ?? ($e['employee_type']['name'] ?? ''),
                            ])->values())
                            ->all()
                    ) !!};
                    const modeWrapper = document.getElementById('pimpinan-mode-wrapper');
                    const linkedFields = document.getElementById('pimpinan-linked-fields');
                    const biodataFields = document.getElementById('create-biodata-fields');
                    const linkedUnitSel = document.getElementById('modal_linked_school_unit_id');
                    const linkedEmpSel = document.getElementById('modal_linked_employee_id');
                    const modeRadios = document.querySelectorAll('input[name="pimpinan_mode"]');
                    const createAccountCb = document.getElementById('modal_create_account_cb');
                    const accountFieldsBox = document.getElementById('pimpinan-account-fields');
                    const accountEmailEl = document.getElementById('modal_account_email');
                    const accountRoleEl = document.getElementById('modal_account_role');
                    const accountPassEl = document.getElementById('modal_account_password');
                    const biodataEmailEl = document.querySelector('#create-employee-form input[name="email"]');
                    const empTypeSel = document.getElementById('modal_employee_type_code');

                    function toggleCreateAccountFields() {
                        if (!createAccountCb || !accountFieldsBox) return;
                        const active = createAccountCb.checked && modeWrapper && !modeWrapper.classList.contains('hidden');
                        accountFieldsBox.classList.toggle('hidden', !createAccountCb.checked);
                        [accountEmailEl, accountRoleEl, accountPassEl].forEach(el => {
                            if (!el) return;
                            el.disabled = !active;
                            if (el !== accountRoleEl) el.required = active;
                        });
                        if (active && accountEmailEl && !accountEmailEl.value) {
                            const activeRadio = document.querySelector('input[name="pimpinan_mode"]:checked');
                            if (activeRadio && activeRadio.value === 'linked' && linkedEmpSel) {
                                const opt = linkedEmpSel.options[linkedEmpSel.selectedIndex];
                                if (opt && opt.dataset.email) accountEmailEl.value = opt.dataset.email;
                            } else if (biodataEmailEl && biodataEmailEl.value) {
                                accountEmailEl.value = biodataEmailEl.value;
                            }
                        }
                    }

                    function setSectionDisabled(container, disabled) {
                        if (!container) return;
                        container.querySelectorAll('input, select, textarea').forEach(el => {
                            if (disabled) {
                                el.setAttribute('data-was-disabled', el.disabled ? '1' : '0');
                                el.disabled = true;
                            } else if (el.id !== 'modal_employee_type_code') {
                                el.disabled = false;
                            }
                        });
                    }

                    function updatePimpinanCreateMode() {
                        const selectedOpt = unitSel.options[unitSel.selectedIndex];
                        const isInternal = selectedOpt && selectedOpt.dataset.internal === '1';
                        const activeRadio = document.querySelector('input[name="pimpinan_mode"]:checked');
                        const mode = isInternal && activeRadio ? activeRadio.value : 'central';

                        if (modeWrapper) modeWrapper.classList.toggle('hidden', !isInternal);
                        const isLinked = isInternal && mode === 'linked';

                        if (linkedFields) {
                            linkedFields.classList.toggle('hidden', !isLinked);
                            setSectionDisabled(linkedFields, !isLinked);
                        }
                        if (biodataFields) {
                            biodataFields.classList.toggle('hidden', isLinked);
                            setSectionDisabled(biodataFields, isLinked);
                        }
                        if (createAccountCb) createAccountCb.disabled = !isInternal;
                        toggleCreateAccountFields();
                    }

                    function populateLinkedEmployees(sourceUnitId, oldEmpId = null) {
                        if (!linkedEmpSel) return;
                        const list = extEmployeesByUnit[sourceUnitId] || [];
                        linkedEmpSel.innerHTML = '';
                        if (!list.length) {
                            linkedEmpSel.innerHTML = '<option value="">Tidak ada pegawai di unit ini</option>';
                            return;
                        }
                        list.forEach(emp => {
                            const o = document.createElement('option');
                            o.value = emp.id;
                            o.dataset.email = emp.email || '';
                            o.textContent = emp.position ? `${emp.name} (${emp.position})` : emp.name;
                            if (oldEmpId && String(oldEmpId) === String(emp.id)) o.selected = true;
                            linkedEmpSel.appendChild(o);
                        });
                    }

                    if (createAccountCb) {
                        createAccountCb.addEventListener('change', toggleCreateAccountFields);
                    }
                    if (empTypeSel && accountRoleEl) {
                        empTypeSel.addEventListener('change', () => {
                            if (empTypeSel.value === 'pimpinan') accountRoleEl.value = 'pimpinan';
                            else if (empTypeSel.value === 'management') accountRoleEl.value = 'manajemen';
                        });
                    }
                    if (linkedEmpSel && accountEmailEl) {
                        linkedEmpSel.addEventListener('change', () => {
                            const opt = linkedEmpSel.options[linkedEmpSel.selectedIndex];
                            if (createAccountCb?.checked && opt?.dataset?.email) {
                                accountEmailEl.value = opt.dataset.email;
                            }
                        });
                    }

                    modeRadios.forEach(r => r.addEventListener('change', updatePimpinanCreateMode));
                    if (linkedUnitSel) {
                        linkedUnitSel.addEventListener('change', e => populateLinkedEmployees(e.target.value));
                        if (linkedUnitSel.value) {
                            populateLinkedEmployees(linkedUnitSel.value, '{{ old("linked_employee_id") }}');
                        }
                    }

                    unitSel.addEventListener('change', e => {
                        updatePimpinanCreateMode();
                        loadModalEmployeeTypes(e.target.value);
                    });

                    // Trigger on page load if old value exists
                    updatePimpinanCreateMode();
                    if (unitSel.value) {
                        loadModalEmployeeTypes(unitSel.value, '{{ old("employee_type_code") }}');
                    }
                }

                // Generate UID Create
                const btnGen = document.getElementById('modal_btn_generate_uid');
                const inputUid = document.getElementById('modal_zkteco_uid');
                if (btnGen && inputUid) {
                    btnGen.addEventListener('click', function() {
                        const unitId = unitSel ? unitSel.value : '';
                        if (!unitId) { alert('Silakan pilih Unit Sekolah terlebih dahulu!'); return; }
                        const orig = btnGen.textContent;
                        btnGen.textContent = 'Memuat...';
                        btnGen.disabled = true;
                        fetch(`/employees/generate-uid/${unitId}`)
                            .then(r => r.json())
                            .then(d => { if (d.status === 'success') inputUid.value = d.next_uid; else alert('Gagal memuat UID'); })
                            .catch(() => alert('Terjadi kesalahan jaringan.'))
                            .finally(() => { btnGen.textContent = orig; btnGen.disabled = false; });
                    });
                }
                
                // Load Employee Types for Edit Modal
                window.loadEditEmployeeTypes = function(unitId, currentTypeCode) {
                    const typeSel = document.getElementById('modal_edit_employee_type_code');
                    if (!typeSel) return;
                    typeSel.disabled = true;
                    typeSel.innerHTML = '<option value="">Memuat...</option>';
                    fetch(`/school-units/${unitId}/employee-types`)
                        .then(r => r.json())
                        .then(data => {
                            typeSel.innerHTML = '';
                            if (!data.length) {
                                typeSel.innerHTML = '<option value="">Tidak ada tipe tersedia</option>';
                                return;
                            }
                            data.forEach(t => {
                                const o = document.createElement('option');
                                o.value = t.code;
                                o.textContent = `${t.name} (${t.code})`;
                                if (t.code === currentTypeCode) o.selected = true;
                                typeSel.appendChild(o);
                            });
                            typeSel.disabled = false;
                        });
                };

                // Mutate Modal Helpers
                window.mutatePositionsByUnit = {!! json_encode(
                    collect($rawEmployees ?? [])
                        ->filter(fn($e) => empty($e['is_central']) && empty($e['is_linked_unit_employee']))
                        ->groupBy('unit_id')
                        ->map(fn($items) => $items
                            ->map(fn($e) => trim((string) ($e['position'] ?? $e['subject_position'] ?? '')))
                            ->filter()
                            ->unique()
                            ->sort()
                            ->values()
                            ->all()
                        )
                        ->all()
                ) !!};

                window.mutateWorkingShifts = {!! json_encode(($workingShifts ?? collect())->map(fn($ws) => [
                    'id' => $ws->id,
                    'name' => $ws->name,
                    'short_code' => $ws->short_code,
                    'is_shift' => (bool) $ws->is_shift,
                ])->values()->all()) !!};

                window.mutateUnitNames = {!! json_encode(($schoolUnits ?? collect())->pluck('name', 'id')->all()) !!};

                window.refreshMutateShiftOptions = function(targetUnitId, keepShiftId = null) {
                    const shiftSel = document.getElementById('modal_mutate_working_shift_id');
                    const bonusSel = document.getElementById('modal_mutate_bonus_schema_id');
                    if (!shiftSel) return;

                    const currentVal = keepShiftId !== null ? String(keepShiftId) : String(shiftSel.value || '');
                    const unitName = String((window.mutateUnitNames && window.mutateUnitNames[String(targetUnitId)]) || '').toUpperCase();
                    const allShifts = window.mutateWorkingShifts || [];

                    const recommended = [];
                    const others = [];
                    allShifts.forEach(ws => {
                        const upper = String(ws.name || '').toUpperCase();
                        if (unitName && upper.includes(unitName)) {
                            recommended.push(ws);
                        } else {
                            others.push(ws);
                        }
                    });

                    shiftSel.innerHTML = '';
                    const emptyOpt = document.createElement('option');
                    emptyOpt.value = '';
                    emptyOpt.textContent = '-- Atur Nanti (Roster / Manual) --';
                    shiftSel.appendChild(emptyOpt);

                    const addGroup = (label, items) => {
                        if (!items.length) return;
                        const grp = document.createElement('optgroup');
                        grp.label = label;
                        items.forEach(ws => {
                            const o = document.createElement('option');
                            o.value = String(ws.id);
                            o.textContent = ws.short_code ? `${ws.name} (${ws.short_code})` : ws.name;
                            if (currentVal && String(ws.id) === currentVal) {
                                o.selected = true;
                            }
                            grp.appendChild(o);
                        });
                        shiftSel.appendChild(grp);
                    };

                    if (recommended.length && unitName) {
                        addGroup(`Disarankan untuk Unit ${unitName}`, recommended);
                        addGroup('Shift Lainnya', others);
                    } else {
                        allShifts.forEach(ws => {
                            const o = document.createElement('option');
                            o.value = String(ws.id);
                            o.textContent = ws.short_code ? `${ws.name} (${ws.short_code})` : ws.name;
                            if (currentVal && String(ws.id) === currentVal) {
                                o.selected = true;
                            }
                            shiftSel.appendChild(o);
                        });
                    }

                    if (bonusSel && !currentVal && keepShiftId === null) {
                        bonusSel.value = '';
                    }
                };

                window.onMutateShiftChange = function(shiftId) {
                    const bonusSel = document.getElementById('modal_mutate_bonus_schema_id');
                    if (!bonusSel) return;
                    if (shiftId && !bonusSel.value) {
                        const regOpt = Array.from(bonusSel.options).find(o => (o.dataset.name || '').includes('REGULER'));
                        if (regOpt) {
                            bonusSel.value = regOpt.value;
                        }
                    }
                };

                window.dispatchMutatePositions = function(unitId, defaultPosition = undefined) {
                    const positions = (unitId && window.mutatePositionsByUnit && window.mutatePositionsByUnit[String(unitId)])
                        ? window.mutatePositionsByUnit[String(unitId)]
                        : [];
                    window.dispatchEvent(new CustomEvent('mutate-unit-changed', {
                        detail: { unitId, positions, defaultPosition }
                    }));
                };

                window.loadMutateEmployeeTypes = function(unitId, preferredCode = '') {
                    window.dispatchMutatePositions(unitId);
                    const typeSel = document.getElementById('modal_mutate_employee_type_code');
                    if (!typeSel) return;
                    if (!unitId) {
                        typeSel.innerHTML = '<option value="">Pilih unit tujuan dulu...</option>';
                        return;
                    }
                    typeSel.disabled = true;
                    typeSel.innerHTML = '<option value="">Memuat...</option>';
                    fetch(`/school-units/${unitId}/employee-types`)
                        .then(r => r.json())
                        .then(data => {
                            typeSel.innerHTML = '';
                            if (!data.length) {
                                typeSel.innerHTML = '<option value="">Tidak ada tipe tersedia</option>';
                                return;
                            }
                            let matched = false;
                            data.forEach(t => {
                                const o = document.createElement('option');
                                o.value = t.code;
                                o.textContent = `${t.name} (${t.code})`;
                                if (preferredCode && t.code === preferredCode) {
                                    o.selected = true;
                                    matched = true;
                                }
                                typeSel.appendChild(o);
                            });
                            if (!matched && data.length) {
                                typeSel.options[0].selected = true;
                            }
                            typeSel.disabled = false;
                        });
                };

                window.initMutateModal = function(emp) {
                    const unitSel = document.getElementById('modal_mutate_to_unit_id');
                    const typeSel = document.getElementById('modal_mutate_employee_type_code');
                    if (!unitSel || !emp) return;

                    const preferredType = (emp.employee_type_code || (emp.employee_type ? emp.employee_type.code : '')) || '';
                    if (typeSel) typeSel.dataset.preferred = preferredType;

                    let firstAvailable = '';
                    Array.from(unitSel.options).forEach(opt => {
                        if (!opt.value) return;
                        const isOrigin = String(opt.value) === String(emp.unit_id);
                        opt.hidden = isOrigin;
                        opt.disabled = isOrigin;
                        if (isOrigin && opt.selected) {
                            opt.selected = false;
                        }
                        if (!isOrigin && !firstAvailable) {
                            firstAvailable = opt.value;
                        }
                    });

                    if (!unitSel.value || String(unitSel.value) === String(emp.unit_id)) {
                        unitSel.value = firstAvailable;
                    }
                    window.dispatchMutatePositions(unitSel.value, emp.position || '');
                    if (window.refreshMutateShiftOptions) {
                        window.refreshMutateShiftOptions(unitSel.value, '');
                    }
                    if (unitSel.value) {
                        window.loadMutateEmployeeTypes(unitSel.value, preferredType);
                    }
                };
                
                // Generate UID Edit
                const btnGenEdit = document.getElementById('modal_edit_btn_generate_uid');
                const inputUidEdit = document.getElementById('modal_edit_zkteco_uid');
                if (btnGenEdit && inputUidEdit) {
                    btnGenEdit.addEventListener('click', function() {
                        // In alpine, selectedEmp is stored on the document context or we can get it from the window if bound, 
                        // but since we are outside Alpine component, we can use the form action to extract unit_id
                        const form = document.getElementById('edit-employee-form');
                        const action = form.getAttribute('action') || form.action;
                        // Expected action format: /employees/{unitId}/{id}
                        const match = action.match(/\/employees\/(\d+)\/\d+/);
                        const unitId = match ? match[1] : '';
                        
                        if (!unitId) { alert('Unit Sekolah tidak terdeteksi!'); return; }
                        const orig = btnGenEdit.textContent;
                        btnGenEdit.textContent = 'Memuat...';
                        btnGenEdit.disabled = true;
                        fetch(`/employees/generate-uid/${unitId}`)
                            .then(r => r.json())
                            .then(d => { if (d.status === 'success') inputUidEdit.value = d.next_uid; else alert('Gagal memuat UID'); })
                            .catch(() => alert('Terjadi kesalahan jaringan.'))
                            .finally(() => { btnGenEdit.textContent = orig; btnGenEdit.disabled = false; });
                    });
                }

                // Reset form when create modal is closed
                const _origToggle = window.toggleModal;
                window.toggleModal = function(modalId) {
                    if (modalId === 'create-employee-modal') {
                        const modal = document.getElementById(modalId);
                        const panel = modal.firstElementChild;
                        if (modal.classList.contains('hidden')) {
                            modal.classList.remove('hidden');
                            setTimeout(() => {
                                modal.style.opacity = '1';
                                panel.style.opacity = '1';
                                panel.style.transform = 'scale(1)';
                            }, 20);
                        } else {
                            panel.style.opacity = '0';
                            panel.style.transform = 'scale(0.95)';
                            modal.style.opacity = '0';
                            setTimeout(() => modal.classList.add('hidden'), 200);
                        }
                    } else {
                        _origToggle(modalId);
                    }
                };
                
                // If edit modal is open on load (due to errors), trigger employee types loading
                if ({{ $errors->any() && old('_edit_id') ? 'true' : 'false' }}) {
                    const oldEditData = {!! old('_edit_emp_data') ?: 'null' !!};
                    if (oldEditData && oldEditData.unit_id) {
                        window.loadEditEmployeeTypes(oldEditData.unit_id, '{{ old("employee_type_code") }}');
                    }
                }
                if ({{ ($errors->has('mutate_error') || ($errors->any() && old('_mutate_emp_data'))) ? 'true' : 'false' }}) {
                    const oldMutateData = {!! old('_mutate_emp_data') ?: 'null' !!};
                    if (oldMutateData && oldMutateData.unit_id) {
                        window.initMutateModal(oldMutateData);
                        const mutUnitSel = document.getElementById('modal_mutate_to_unit_id');
                        if (mutUnitSel && '{{ old("to_school_unit_id") }}') {
                            mutUnitSel.value = '{{ old("to_school_unit_id") }}';
                            window.dispatchMutatePositions(mutUnitSel.value, '{{ addslashes((string) old("position", "")) }}');
                            if (window.refreshMutateShiftOptions) {
                                window.refreshMutateShiftOptions(mutUnitSel.value, '{{ old("working_shift_id") }}');
                            }
                            window.loadMutateEmployeeTypes(mutUnitSel.value, '{{ old("employee_type_code") }}');
                        }
                    }
                }
            })();
        </script>
    </div>

<style>
    .custom-scrollbar::-webkit-scrollbar {
        width: 4px;
        height: 5px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .dark .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #334155;
    }
    @media (min-width: 768px) {
        .search-container {
            max-width: 280px !important;
        }
    }
    .search-container button[type="submit"]:hover {
        background-color: #0f172a !important; /* bg-slate-900 */
        color: #ffffff !important; /* text-white */
    }
    .dark .search-container button[type="submit"]:hover {
        background-color: #f8fafc !important; /* bg-slate-105 */
        color: #0f172a !important; /* text-slate-900 */
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('filter-form');
    const tableContainer = document.getElementById('employee-table-container');

    if (!filterForm || !tableContainer) return;

    // Helper to submit form via event
    window.triggerFilterForm = function(element) {
        const form = element.closest('form');
        if (form) {
            form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
        }
    };

    // Helper to fetch and replace table container content
    async function loadTableContent(url) {
        // Show loading state
        tableContainer.classList.add('opacity-40', 'pointer-events-none');
        if (typeof NProgress !== 'undefined') NProgress.start();
        
        try {
            const response = await fetch(url);
            if (!response.ok) throw new Error('Network response was not ok');
            
            const htmlText = await response.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(htmlText, 'text/html');
            
            const newTable = doc.getElementById('employee-table-container');
            if (newTable) {
                tableContainer.innerHTML = newTable.innerHTML;
                
                // Update URL in browser address bar without reload
                window.history.pushState({}, '', url);
                
                // Re-initialize Lucide icons for new rows
                if (window.lucide) {
                    window.lucide.createIcons();
                }
            }
        } catch (error) {
            console.error('Error filtering table:', error);
            // Fallback: full reload using relative path
            window.location.href = url;
        } finally {
            tableContainer.classList.remove('opacity-40', 'pointer-events-none');
            if (typeof NProgress !== 'undefined') NProgress.done();
        }
    }

    // Intercept form submit globally (delegated) since form is replaced by AJAX
    document.addEventListener('submit', (e) => {
        const form = e.target.closest('#filter-form');
        if (form) {
            e.preventDefault();
            const formData = new FormData(form);
            const queryParams = new URLSearchParams(formData).toString();
            // Use relative URL to prevent CORS/domain mismatch blocks
            const url = `${window.location.pathname}?${queryParams}`;
            loadTableContent(url);
        }
    });

    // Intercept pagination link clicks and reset filter button clicks
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a');
        if (link && link.href) {
            // Check if link is inside the table container (e.g. pagination) or is the reset button
            if (link.closest('#employee-table-container') || link.classList.contains('reset-filter-btn')) {
                // Ensure it is not a delete/edit action or modal trigger link
                if (!link.classList.contains('no-ajax') && !link.hasAttribute('@click') && !link.hasAttribute('x-on:click')) {
                    e.preventDefault();
                    
                    // Convert absolute URL to relative path to bypass CORS blocks
                    try {
                        const targetUrl = new URL(link.href);
                        const relativeUrl = targetUrl.pathname + targetUrl.search;
                        loadTableContent(relativeUrl);
                    } catch (err) {
                        loadTableContent(link.href);
                    }
                }
            }
        }
    });
});
</script>
</x-admin-layout>



