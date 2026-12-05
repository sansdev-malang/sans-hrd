<x-mobile-layout :title="'Slip Gaji'" :subtitle="\Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y')" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{
        activeEmp: null,
        showNotesSheet: false,
        openEmp(emp) {
            this.activeEmp = emp;
        }
    }">

        <!-- PERIOD HERO CARD -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] to-emerald-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Periode Slip Gaji</span>
                <div class="text-base font-extrabold mt-0.5 truncate">{{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}</div>
                <div class="text-[11px] text-emerald-100/90 mt-0.5">{{ $paginatedEmployees->total() }} Pegawai</div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" @click="showNotesSheet = true" class="h-9 px-3 rounded-xl bg-white/15 text-white text-[11px] font-extrabold flex items-center gap-1">
                    <i data-lucide="sticky-note" class="w-3.5 h-3.5"></i> Catatan
                </button>
            </div>
        </section>

        <!-- MONTH + SEARCH -->
        <form method="GET" action="{{ route('payslips.index') }}" class="flex items-center gap-2">
            @if($unitId) <input type="hidden" name="unit_id" value="{{ $unitId }}"> @endif
            <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                   class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold shrink-0">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai..."
                       class="w-full h-11 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            </div>
        </form>

        <!-- UNIT HORIZONTAL CHIPS -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a href="{{ route('payslips.index', ['month' => $month, 'search' => request('search')]) }}"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ !$unitId ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                Semua Unit
            </a>
            @foreach($units as $u)
                <a href="{{ route('payslips.index', ['month' => $month, 'unit_id' => $u->id, 'search' => request('search')]) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ (string) $unitId === (string) $u->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    {{ $u->name }}
                </a>
            @endforeach
        </div>

        <!-- PAYSLIP CARDS -->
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
            <div class="flex items-center justify-between pt-1">
                <a href="{{ $paginatedEmployees->appends(request()->query())->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $paginatedEmployees->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                <span class="text-[11px] font-bold text-slate-500">{{ $paginatedEmployees->currentPage() }} / {{ $paginatedEmployees->lastPage() }}</span>
                <a href="{{ $paginatedEmployees->appends(request()->query())->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$paginatedEmployees->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
            </div>
        @endif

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
                    <input type="hidden" name="period" value="{{ $month }}">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Unggah / Ganti Slip Gaji (PDF)</label>
                        <input type="file" name="file" accept="application/pdf,.pdf" class="w-full text-xs p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Lampiran Pendukung (Opsional - PDF/JPG/PNG)</label>
                        <input type="file" name="attachment" accept=".pdf,image/*" class="w-full text-xs p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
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
                <form method="POST" action="{{ route('payslips.notes.update') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="period" value="{{ $month }}">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Catatan Khusus ({{ $month }})</label>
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
