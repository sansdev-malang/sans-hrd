<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">
        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Pengajuan Izin, Sakit, Cuti &amp; Dinas</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    @if($user->isTopPimpinan())
                        Pengajuan oleh role Pimpinan otomatis disetujui sistem dan tercatat di HRD Pusat.
                    @else
                        Pengajuan oleh Kepala Sekolah / Waka / Manajemen akan diteruskan ke HRD Pusat untuk persetujuan.
                    @endif
                </p>
            </div>
            @include('pimpinan.partials.unit-switcher')
        </section>

        @if(count($context['available_contexts'] ?? []) > 1)
            <div class="p-3.5 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/60 text-indigo-800 dark:text-indigo-200 text-xs flex items-center gap-2.5">
                <i data-lucide="refresh-cw" class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400"></i>
                <span>Akun Anda terhubung ke beberapa unit ({{ collect($context['available_contexts'])->pluck('unit_code')->filter()->implode(', ') }}). Setiap pengajuan &amp; persetujuan izin otomatis tersinkron ke seluruh unit tersebut.</span>
            </div>
        @endif

        @if(!$context['employee'])
            <div class="p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Akun belum ditautkan ke data pegawai, sehingga belum dapat mengajukan izin/cuti.
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 mb-3">Formulir Pengajuan Baru</h3>
                    <form method="POST" action="{{ route('pimpinan.leaves.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenis Pengajuan <span class="text-rose-500">*</span></label>
                            @if(isset($leaveTypes) && $leaveTypes->isNotEmpty())
                                <select name="leave_type_id" required class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    <option value="">-- Pilih Tipe Izin / Cuti --</option>
                                    @foreach($leaveTypes as $lt)
                                        <option value="{{ $lt->id }}" @selected(old('leave_type_id') == $lt->id)>{{ $lt->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <select name="type" required class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    <option value="Izin">Izin</option>
                                    <option value="Sakit">Sakit</option>
                                    <option value="Cuti">Cuti</option>
                                    <option value="Dinas">Dinas Luar</option>
                                </select>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tanggal Mulai <span class="text-rose-500">*</span></label>
                                <input type="date" name="start_date" value="{{ old('start_date', date('Y-m-d')) }}" required class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tanggal Selesai <span class="text-rose-500">*</span></label>
                                <input type="date" name="end_date" value="{{ old('end_date', date('Y-m-d')) }}" required class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Alasan / Keterangan <span class="text-rose-500">*</span></label>
                            <textarea name="reason" rows="3" required placeholder="Tuliskan keperluan izin/cuti..." class="w-full p-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">{{ old('reason') }}</textarea>
                        </div>
                        <div x-data="{ attName: '' }">
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">
                                Lampiran
                                <span class="normal-case font-normal text-[10px] text-slate-400">(opsional; gambar bebas ukuran otomatis dioptimasi, PDF maks. 5MB)</span>
                            </label>
                            <label for="desktop_pimpinan_attachment"
                                   class="flex items-center justify-between gap-2.5 p-2.5 rounded-lg border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 hover:border-indigo-500 transition-colors cursor-pointer">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <i data-lucide="paperclip" class="w-4 h-4 text-slate-400 shrink-0"></i>
                                    <span class="text-xs font-medium text-slate-600 dark:text-slate-300 truncate"
                                          x-text="attName || 'Pilih file gambar / PDF...'"></span>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10px] font-semibold text-slate-600 dark:text-slate-300 shrink-0"
                                      x-text="attName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="desktop_pimpinan_attachment" type="file" name="attachment" data-leave-attachment accept=".pdf,image/*"
                                   @change="attName = $event.target.files?.[0]?.name || ''"
                                   class="sr-only">
                        </div>
                        <button type="submit" class="w-full h-10 bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 rounded-xl font-bold cursor-pointer">Kirim Pengajuan</button>
                    </form>
                    @include('partials.leave-attachment-optimizer')
                </div>

                <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Riwayat Pengajuan Saya</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">Jenis</th>
                                    <th class="px-4 py-3">Alasan</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">Catatan HRD</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                                @forelse($leaveRequests as $lr)
                                    <tr>
                                        <td class="px-4 py-3 font-mono whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($lr->start_date)->format('d/m/Y') }}
                                            @if($lr->start_date != $lr->end_date)
                                                – {{ \Carbon\Carbon::parse($lr->end_date)->format('d/m/Y') }}
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 font-semibold">{{ $lr->type_name }}</td>
                                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300">{{ $lr->reason }}</td>
                                        <td class="px-4 py-3">
                                            @if($lr->status === 'Approved')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300">Disetujui</span>
                                            @elseif($lr->status === 'Rejected')
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300">Ditolak</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300">Menunggu HRD</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-500">{{ $lr->notes ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-slate-400">Belum ada pengajuan izin/cuti.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
