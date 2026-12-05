<x-mobile-layout :title="'Data Pegawai'" :subtitle="'Arsip Ijazah PDF (SD–S3)'" :backUrl="route('employees.index')">
    <div class="p-4 space-y-3.5" x-data="{ selectedCentralEmp: null, detailEmp: null }">

        <!-- SEGMENTED TOP TABS (PEGAWAI | MUTASI | IJAZAH) -->
        <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold">
            <a href="{{ route('employees.index') }}" class="h-9 rounded-xl flex items-center justify-center text-slate-600 dark:text-zinc-300">Pegawai</a>
            <a href="{{ route('employees.index', ['tab' => 'mutations']) }}" class="h-9 rounded-xl flex items-center justify-center text-slate-600 dark:text-zinc-300">Mutasi</a>
            <span class="h-9 rounded-xl flex items-center justify-center bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs">Ijazah PDF</span>
        </div>

        <!-- SEARCH & UNIT CHIPS -->
        <form method="GET" action="{{ route('employees.diplomas') }}" class="flex items-center gap-2">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai / NIY..."
                       class="w-full h-11 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            </div>
            @if(request('unit')) <input type="hidden" name="unit" value="{{ request('unit') }}"> @endif
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shrink-0">Cari</button>
        </form>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a href="{{ route('employees.diplomas', ['search' => request('search')]) }}"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ !request('unit') ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                Semua
            </a>
            @foreach($schoolUnits as $unit)
                <a href="{{ route('employees.diplomas', ['unit' => $unit->id, 'search' => request('search')]) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ (string) request('unit') === (string) $unit->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    {{ $unit->name }}
                </a>
            @endforeach
        </div>

        <!-- EMPLOYEE DIPLOMA CARDS -->
        <div class="space-y-2.5">
            @forelse($employees as $emp)
                @php
                    $diplomaMap = collect($emp['diplomas'] ?? [])->keyBy('level');
                    $downloadUnitId = !empty($emp['is_linked_unit_employee']) && !empty($emp['linked_school_unit_id'])
                        ? $emp['linked_school_unit_id']
                        : $emp['unit_id'];
                    $isNonLinkedCentral = !empty($emp['is_central']) && empty($emp['is_linked_unit_employee']);
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                                {{ $emp['unit_name'] }}
                            </span>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1 truncate">{{ $emp['name'] }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $emp['position'] ?? ($emp['employee_type']['name'] ?? '-') }}</p>
                        </div>
                        @if($isNonLinkedCentral)
                            <button type="button" @click="selectedCentralEmp = @js($emp)"
                                    class="h-8 px-3 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold shrink-0">
                                + Upload
                            </button>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-1.5">
                        @foreach($levels as $code => $label)
                            @php $doc = $diplomaMap->get($code); @endphp
                            @if($doc)
                                <a href="{{ route('employees.diplomas.download', [$downloadUnitId, $doc['id'], 'preview' => 1]) }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/70 dark:border-emerald-900 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold">
                                    <i data-lucide="file-text" class="w-3 h-3"></i>
                                    {{ strtoupper($code) }}
                                </a>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-400 text-[11px] font-semibold">
                                    {{ strtoupper($code) }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Tidak ada data pegawai ditemukan.
                </div>
            @endforelse
        </div>

        <!-- UPLOAD IJAZAH CENTRAL BOTTOM SHEET -->
        <div x-show="selectedCentralEmp" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="selectedCentralEmp = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Unggah Ijazah PDF</h3>
                        <p class="text-xs text-slate-500" x-text="selectedCentralEmp?.name"></p>
                    </div>
                    <button type="button" @click="selectedCentralEmp = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" :action="selectedCentralEmp ? '/employees/diplomas/central/' + selectedCentralEmp.id : ''" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <select name="level" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        @foreach($levels as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="institution_name" placeholder="Nama Sekolah / Universitas" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <input type="text" name="graduation_year" placeholder="Tahun Lulus (mis. 2015)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full text-xs p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm">Simpan PDF</button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
