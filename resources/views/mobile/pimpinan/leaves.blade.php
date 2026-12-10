@php
    $selectedLeaveTypeId = (string) old('leave_type_id', '');
    $selectedLeaveTypeName = '';
    if ($selectedLeaveTypeId !== '' && isset($leaveTypes)) {
        $matchedLt = $leaveTypes->first(fn ($lt) => (string) $lt->id === $selectedLeaveTypeId);
        $selectedLeaveTypeName = $matchedLt?->name ?? '';
    }
    $leaveTypeOptions = isset($leaveTypes)
        ? $leaveTypes->map(fn ($lt) => ['id' => (string) $lt->id, 'name' => (string) $lt->name])->values()->all()
        : [];
@endphp

<x-mobile-layout :title="'Pengajuan Izin'" :subtitle="$user->isTopPimpinan() ? 'Auto-Approve Pimpinan' : 'Persetujuan HRD'">
    <div class="p-4 space-y-4" x-data="{
        statusFilter: 'all',
        showLeaveSheet: {{ $errors->any() ? 'true' : 'false' }},
        showLeaveTypePicker: false,
        leaveTypeSearch: '',
        leaveTypeError: false,
        leaveTypesList: @js($leaveTypeOptions),
        leaveTypeId: @js($selectedLeaveTypeId),
        leaveTypeName: @js($selectedLeaveTypeName),
        get filteredLeaveTypes() {
            const q = this.leaveTypeSearch.trim().toLowerCase();
            if (!q) return this.leaveTypesList;
            return this.leaveTypesList.filter(lt => String(lt.name || '').toLowerCase().includes(q));
        },
        selectLeaveType(lt) {
            this.leaveTypeId = String(lt.id);
            this.leaveTypeName = String(lt.name);
            this.leaveTypeError = false;
            this.showLeaveTypePicker = false;
            this.leaveTypeSearch = '';
        }
    }">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if(count($context['available_contexts'] ?? []) > 1)
            <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-900/60 text-emerald-800 dark:text-emerald-200 text-[11px] flex items-center gap-2">
                <i data-lucide="refresh-cw" class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                <span>Terhubung ke {{ collect($context['available_contexts'])->pluck('unit_code')->filter()->implode(' & ') }}. Pengajuan &amp; persetujuan izin otomatis tersinkron ke semua unit.</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        @if(!$context['employee'])
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Akun belum ditautkan ke data pegawai, sehingga belum dapat mengajukan izin/cuti.
            </div>
        @else
            <!-- HORIZONTAL FILTER CHIPS -->
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                @foreach(['all' => 'Semua', 'Pending' => 'Menunggu', 'Approved' => 'Disetujui', 'Rejected' => 'Ditolak'] as $val => $lbl)
                    <button type="button" @click="statusFilter = '{{ $val }}'"
                            :class="statusFilter === '{{ $val }}' ? 'bg-[#009846] text-white shadow-sm' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border border-slate-200 dark:border-zinc-800'"
                            class="px-4 h-9 rounded-full text-xs font-bold whitespace-nowrap transition-all">
                        {{ $lbl }}
                    </button>
                @endforeach
            </div>

            <!-- LEAVE LIST CARDS -->
            <div class="space-y-3">
                @forelse($leaveRequests as $lr)
                    <div x-show="statusFilter === 'all' || statusFilter === '{{ $lr->status }}'"
                         class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <span class="text-[11px] font-extrabold text-[#009846] dark:text-emerald-400 uppercase">{{ $lr->type_name }}</span>
                                <h4 class="text-xs font-extrabold text-slate-900 dark:text-white font-mono mt-0.5">
                                    {{ \Carbon\Carbon::parse($lr->start_date)->format('d M Y') }}
                                    @if($lr->start_date != $lr->end_date)
                                        – {{ \Carbon\Carbon::parse($lr->end_date)->format('d M Y') }}
                                    @endif
                                </h4>
                            </div>
                            @if($lr->status === 'Approved')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400">Disetujui</span>
                            @elseif($lr->status === 'Rejected')
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400">Ditolak</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400">Menunggu</span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed">{{ $lr->reason }}</p>

                        @php
                            $rawLrAtt = trim((string) ($lr->attachment ?? ''));
                            $lrAttUrl = $rawLrAtt !== ''
                                ? (preg_match('#^https?://#i', $rawLrAtt) ? $rawLrAtt : (str_starts_with(ltrim($rawLrAtt, '/'), 'storage/') ? '/' . ltrim($rawLrAtt, '/') : '/storage/' . ltrim($rawLrAtt, '/')))
                                : null;
                            $isLrImage = $lrAttUrl && preg_match('/\.(jpe?g|png|webp|gif)(\?.*)?$/i', $lrAttUrl);
                        @endphp
                        @if($lrAttUrl && $isLrImage)
                            <a href="{{ $lrAttUrl }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-2xl border border-slate-200/80 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                                <img src="{{ $lrAttUrl }}" alt="Lampiran Izin" loading="lazy" class="w-full max-h-40 object-cover">
                            </a>
                        @endif

                        @if($lr->notes || $lrAttUrl)
                            <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-[11px]">
                                <span class="text-slate-400 italic truncate">{{ $lr->notes ?? '' }}</span>
                                @if($lrAttUrl)
                                    <a href="{{ $lrAttUrl }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#009846]/10 text-[#009846] dark:bg-emerald-950/50 dark:text-emerald-400 border border-[#009846]/20 font-extrabold shrink-0">
                                        <i data-lucide="paperclip" class="w-3 h-3"></i>
                                        <span>Lihat Lampiran</span>
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 px-6 text-center text-slate-400">
                        <i data-lucide="calendar-off" class="w-9 h-9 mx-auto mb-2 opacity-60"></i>
                        <p class="text-xs font-semibold">Belum ada pengajuan izin/cuti.</p>
                    </div>
                @endforelse
            </div>

            <!-- FLOATING ACTION BUTTON -->
            <button type="button" @click="showLeaveSheet = true"
                    class="fixed right-4 bottom-24 z-30 h-12 px-5 rounded-2xl bg-[#009846] hover:bg-[#007d3a] active:scale-95 text-white font-extrabold text-xs shadow-xl shadow-[#009846]/30 flex items-center gap-2 transition-all">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Ajukan Izin</span>
            </button>

            <!-- BOTTOM SHEET FORM PENGAJUAN -->
            <div x-show="showLeaveSheet" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
                <div @click="showLeaveSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[90vh] overflow-y-auto space-y-4">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Pengajuan Izin / Cuti</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                                {{ $user->isTopPimpinan() ? 'Otomatis disetujui sistem.' : 'Akan diteruskan ke HRD.' }}
                            </p>
                        </div>
                        <button type="button" @click="showLeaveSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('pimpinan.leaves.store') }}" enctype="multipart/form-data"
                          @submit="if (leaveTypesList.length > 0 && !leaveTypeId) { $event.preventDefault(); leaveTypeError = true; showLeaveTypePicker = true; return; }"
                          class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Jenis Pengajuan</label>
                            @if(isset($leaveTypes) && $leaveTypes->isNotEmpty())
                                <input type="hidden" name="leave_type_id" :value="leaveTypeId">
                                <button type="button"
                                        @click="leaveTypeSearch = ''; showLeaveTypePicker = true"
                                        :class="leaveTypeError ? 'border-rose-400 dark:border-rose-600 ring-2 ring-rose-500/20' : (leaveTypeId ? 'border-[#009846]/50' : 'border-slate-200 dark:border-zinc-800')"
                                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border flex items-center justify-between gap-2 text-left transition-all">
                                    <span class="text-xs font-bold leading-snug"
                                          :class="leaveTypeId ? 'text-slate-900 dark:text-white' : 'text-slate-400 dark:text-zinc-500'"
                                          x-text="leaveTypeName || 'Pilih jenis izin / cuti'">Pilih jenis izin / cuti</span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <p x-show="leaveTypeError" x-cloak class="text-[11px] font-semibold text-rose-600 dark:text-rose-400 mt-1">Pilih jenis pengajuan terlebih dahulu.</p>
                            @else
                                <select name="type" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-semibold">
                                    <option value="Izin">Izin</option>
                                    <option value="Sakit">Sakit</option>
                                    <option value="Cuti">Cuti</option>
                                    <option value="Dinas">Dinas Luar</option>
                                </select>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Mulai</label>
                                <input type="date" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" required
                                       class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Selesai</label>
                                <input type="date" name="end_date" value="{{ old('end_date', date('Y-m-d')) }}" required
                                       class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100">
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Alasan / Keterangan</label>
                            <textarea name="reason" rows="3" required placeholder="Tuliskan keperluan izin/cuti..."
                                      class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">{{ old('reason') }}</textarea>
                        </div>

                        <div x-data="{ attName: '' }">
                            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1.5">
                                Lampiran
                                <span class="normal-case font-normal text-[10px] text-slate-400 dark:text-zinc-500">(opsional; gambar bebas ukuran otomatis dioptimasi, PDF maks. 5MB)</span>
                            </label>
                            <label for="mobile_pimpinan_attachment"
                                   class="flex items-center justify-between gap-3 p-3 rounded-2xl border border-dashed border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/70 hover:border-[#009846] active:scale-[0.99] transition-all cursor-pointer">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                                        <i data-lucide="paperclip" class="w-4 h-4"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-700 dark:text-zinc-200 truncate"
                                           x-text="attName || 'Ketuk untuk pilih berkas'"></p>
                                        <p class="text-[10px] text-slate-400 dark:text-zinc-500 truncate"
                                           x-text="attName ? 'Ketuk lagi untuk mengganti berkas' : 'Foto / gambar atau dokumen PDF'"></p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0"
                                      x-text="attName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="mobile_pimpinan_attachment" type="file" name="attachment" data-leave-attachment accept=".pdf,image/*"
                                   @change="attName = $event.target.files?.[0]?.name || ''"
                                   class="sr-only">
                        </div>

                        <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25">
                            Kirim Pengajuan
                        </button>
                    </form>
                    @include('partials.leave-attachment-optimizer')
                </div>
            </div>

            <!-- BOTTOM SHEET PICKER JENIS IZIN -->
            <div x-show="showLeaveTypePicker" x-cloak class="fixed inset-0 z-[85] flex items-end justify-center">
                <div @click="showLeaveTypePicker = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 max-h-[80vh] flex flex-col overflow-hidden shadow-2xl">
                    <div class="shrink-0 px-5 pt-3 pb-3 border-b border-slate-100 dark:border-zinc-800 space-y-2.5">
                        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Pilih Jenis Izin / Cuti</h3>
                            <button type="button" @click="showLeaveTypePicker = false"
                                    class="h-8 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-600 dark:text-zinc-300">
                                Tutup
                            </button>
                        </div>
                        <div class="relative">
                            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input type="search" x-model="leaveTypeSearch" placeholder="Cari jenis izin..."
                                   class="w-full h-9 pl-9 pr-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-[#009846] focus:ring-0">
                        </div>
                    </div>
                    <div class="flex-1 overflow-y-auto px-4 py-3 pb-7 space-y-1.5">
                        <template x-for="lt in filteredLeaveTypes" :key="lt.id">
                            <button type="button" @click="selectLeaveType(lt)"
                                    class="w-full px-3.5 py-3 rounded-2xl text-left text-xs font-bold flex items-center justify-between gap-3 transition-colors"
                                    :class="leaveTypeId === lt.id ? 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400 border border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 text-slate-700 dark:text-zinc-200 border border-slate-100 dark:border-zinc-800'">
                                <span class="leading-snug" x-text="lt.name"></span>
                                <span x-show="leaveTypeId === lt.id" class="text-[10px] font-extrabold shrink-0 px-2 py-0.5 rounded-full bg-[#009846]/15">Dipilih</span>
                            </button>
                        </template>
                        <div x-show="filteredLeaveTypes.length === 0" class="py-6 text-center text-xs text-slate-400 font-semibold">
                            Jenis izin tidak ditemukan.
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-mobile-layout>
