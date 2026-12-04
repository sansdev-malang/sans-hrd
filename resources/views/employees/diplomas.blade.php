<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-4 sm:space-y-5 text-left" x-data="{ showUploadModal: false, selectedCentralEmp: null }">
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs font-medium space-y-1">
                @foreach($errors->all() as $err)
                    <div class="flex items-center gap-2"><i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i><span>{{ $err }}</span></div>
                @endforeach
            </div>
        @endif

        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Arsip Ijazah Pegawai (PDF SD–S3)</h2>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">Kelola dan unduh berkas ijazah PDF mandiri dari pegawai PAUD, SD, SMP, serta Pimpinan Yayasan.</p>
            </div>
            <a href="{{ route('employees.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Kembali ke Data Pegawai
            </a>
        </section>

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm">
            <form method="GET" action="{{ route('employees.diplomas') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center">
                <div class="relative flex-1">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai, NIY, atau jabatan..."
                           class="w-full h-9 pl-9 pr-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                </div>
                <select name="unit" class="h-9 px-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100">
                    <option value="">Semua Unit</option>
                    @foreach($schoolUnits as $unit)
                        <option value="{{ $unit->id }}" {{ (string) request('unit') === (string) $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-9 px-4 bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold rounded-lg cursor-pointer">Filter</button>
                @if(request()->hasAny(['search', 'unit']))
                    <a href="{{ route('employees.diplomas') }}" class="h-9 px-3 inline-flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold rounded-lg">Reset</a>
                @endif
            </form>
        </section>

        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3">Pegawai</th>
                            <th class="px-4 py-3">Unit</th>
                            @foreach($levels as $code => $label)
                                <th class="px-2.5 py-3 text-center">{{ strtoupper($code) }}</th>
                            @endforeach
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                        @forelse($employees as $emp)
                            @php
                                $diplomaMap = collect($emp['diplomas'] ?? [])->keyBy('level');
                                $downloadUnitId = !empty($emp['is_linked_unit_employee']) && !empty($emp['linked_school_unit_id'])
                                    ? $emp['linked_school_unit_id']
                                    : $emp['unit_id'];
                                $isNonLinkedCentral = !empty($emp['is_central']) && empty($emp['is_linked_unit_employee']);
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900 dark:text-slate-100">{{ $emp['name'] }}</div>
                                    <div class="text-[10px] text-slate-500">{{ $emp['position'] ?? ($emp['employee_type']['name'] ?? '-') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 uppercase">
                                        {{ $emp['unit_name'] }}
                                    </span>
                                    @if(!empty($emp['is_linked_unit_employee']) && !empty($emp['linked_unit_name']))
                                        <span class="block text-[9px] text-slate-400 mt-0.5">Tautan {{ $emp['linked_unit_name'] }}</span>
                                    @endif
                                </td>
                                @foreach($levels as $code => $label)
                                    @php $doc = $diplomaMap->get($code); @endphp
                                    <td class="px-2.5 py-3 text-center">
                                        @if($doc)
                                            <div class="inline-flex items-center gap-1">
                                                <a href="{{ route('employees.diplomas.download', [$downloadUnitId, $doc['id'], 'preview' => 1]) }}" target="_blank"
                                                   title="Lihat {{ $doc['original_filename'] ?? $label }}"
                                                   class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-900 text-[10px] font-semibold hover:bg-emerald-100">
                                                    <i data-lucide="file-text" class="w-3 h-3"></i>
                                                    PDF
                                                </a>
                                                <a href="{{ route('employees.diplomas.download', [$downloadUnitId, $doc['id']]) }}"
                                                   title="Unduh PDF"
                                                   class="p-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200">
                                                    <i data-lucide="download" class="w-3 h-3"></i>
                                                </a>
                                                @if($isNonLinkedCentral)
                                                    <form method="POST" action="{{ route('employees.diplomas.central.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus ijazah {{ strtoupper($code) }} ini?')" class="inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus" class="p-1 rounded-md bg-rose-50 dark:bg-rose-950/30 text-rose-600 hover:bg-rose-100 cursor-pointer">
                                                            <i data-lucide="trash-2" class="w-3 h-3"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-[10px] text-slate-300 dark:text-slate-700">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="px-4 py-3 text-right">
                                    @if($isNonLinkedCentral)
                                        <button type="button" @click='selectedCentralEmp = @json($emp); showUploadModal = true'
                                                class="px-2.5 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold hover:bg-indigo-100 cursor-pointer">
                                            + Upload PDF
                                        </button>
                                    @else
                                        <span class="text-[10px] text-slate-400">Upload di SIM Unit</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-10 text-center text-slate-400 text-xs">Tidak ada data pegawai ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- MODAL UPLOAD IJAZAH CENTRAL -->
        <div x-show="showUploadModal" style="display: none;" class="fixed inset-0 z-50 overflow-y-auto">
            <div x-show="showUploadModal" @click="showUploadModal = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div x-show="showUploadModal" class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl p-6 text-left">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Unggah Ijazah PDF (Pegawai Pusat)</h3>
                            <p class="text-[11px] text-slate-500" x-text="selectedCentralEmp ? selectedCentralEmp.name : ''"></p>
                        </div>
                        <button type="button" @click="showUploadModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <form method="POST" :action="selectedCentralEmp ? '/employees/diplomas/central/' + selectedCentralEmp.id : ''" enctype="multipart/form-data" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenjang Pendidikan <span class="text-rose-500">*</span></label>
                            <select name="level" required class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                @foreach($levels as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Sekolah / Perguruan Tinggi</label>
                            <input type="text" name="institution_name" placeholder="Contoh: Universitas Brawijaya" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Lulus</label>
                                <input type="text" name="graduation_year" maxlength="10" placeholder="2012" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nomor Ijazah</label>
                                <input type="text" name="diploma_number" placeholder="Opsional" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">File PDF Ijazah (Maks 5MB) <span class="text-rose-500">*</span></label>
                            <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full text-xs p-2 border border-slate-200 dark:border-slate-800 rounded-lg bg-slate-50 dark:bg-slate-950">
                        </div>
                        <div class="pt-2 flex justify-end gap-2">
                            <button type="button" @click="showUploadModal = false" class="h-9 px-4 border border-slate-200 dark:border-slate-800 rounded-lg font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="h-9 px-4 bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 rounded-lg font-semibold cursor-pointer">Simpan PDF</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>
