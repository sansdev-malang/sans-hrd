<x-mobile-layout :title="'Persetujuan Izin'" :subtitle="'Menunggu: ' . $pendingCount . ' • Rasio ' . $approvalRate . '%'">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{
        detailLeave: null,
        rejectTarget: null,
        editLeave: null,
        showFilterSheet: false
    }">
        <!-- KPI SUMMARY PILLS + SYNC -->
        <div class="flex items-center justify-between gap-2">
            <div data-ajax-sync="kpi-pills" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                <span class="px-3 py-1.5 rounded-full bg-amber-50 dark:bg-amber-950/40 border border-amber-200/60 dark:border-amber-900/50 text-[11px] font-extrabold text-amber-700 dark:text-amber-300 shrink-0">
                    Pending: {{ $pendingCount }}
                </span>
                <span class="px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/60 dark:border-emerald-900/50 text-[11px] font-extrabold text-[#009846] dark:text-emerald-400 shrink-0">
                    Diproses: {{ $processedCount }}
                </span>
            </div>
            <form action="{{ route('leave-approvals.sync') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="h-8 px-3 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
                    <span>Sync</span>
                </button>
            </form>
        </div>

        <!-- STICKY SEARCH & FILTER BAR -->
        <form method="GET" action="{{ route('leave-approvals.index') }}" class="flex items-center gap-2">
            <span data-ajax-sync="search-hidden">
                @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
                @if(request('unit_id')) <input type="hidden" name="unit_id" value="{{ request('unit_id') }}"> @endif
                @if(request('type')) <input type="hidden" name="type" value="{{ request('type') }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            <button type="button" @click="showFilterSheet = true"
                    class="h-11 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-slate-200 flex items-center gap-1.5 shrink-0">
                <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
            </button>
        </form>

        <!-- STATUS HORIZONTAL CHIPS -->
        <div data-ajax-links data-ajax-sync="status-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            @foreach(['' => 'Semua', 'Pending' => 'Pending', 'Approved' => 'Disetujui', 'Rejected' => 'Ditolak'] as $stVal => $stLbl)
                @php $active = (string) request('status') === (string) $stVal; @endphp
                <a href="{{ route('leave-approvals.index', array_merge(request()->except('page'), ['status' => $stVal ?: null])) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ $active ? 'bg-[#009846] text-white shadow-xs' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    {{ $stLbl }}
                </a>
            @endforeach
        </div>

        <!-- ACTIONABLE APPROVAL CARDS -->
        <div data-ajax-results class="space-y-3">
        <div class="space-y-3">
            @forelse($paginatedLeaves as $leave)
                @php
                    $startC = $leave->start_date ? \Carbon\Carbon::parse($leave->start_date) : null;
                    $endC = $leave->end_date ? \Carbon\Carbon::parse($leave->end_date) : null;
                    $days = ($startC && $endC) ? ($startC->diffInDays($endC) + 1) : 1;
                    $rawAtt = trim((string) ($leave->attachment ?? ''));
                    $attUrl = $rawAtt !== ''
                        ? (preg_match('#^https?://#i', $rawAtt) ? $rawAtt : (str_starts_with(ltrim($rawAtt, '/'), 'storage/') ? '/' . ltrim($rawAtt, '/') : '/storage/' . ltrim($rawAtt, '/')))
                        : '';
                    $isImageAtt = $attUrl !== '' && (bool) preg_match('/\.(jpe?g|png|webp|gif)(\?.*)?$/i', $attUrl);
                    $cardPayload = [
                        'id' => $leave->id,
                        'name' => $leave->employee_name ?? 'Pegawai',
                        'unit' => $leave->schoolUnit->name ?? '-',
                        'position' => $leave->employee_position ?? '-',
                        'type' => $leave->type,
                        'period' => $startC ? ($startC->format('d M Y') . ($endC && $startC->ne($endC) ? ' – ' . $endC->format('d M Y') : '')) : '-',
                        'days' => $days,
                        'reason' => $leave->reason ?? '-',
                        'status' => $leave->status,
                        'notes' => $leave->notes ?? '',
                        'attachment' => $attUrl,
                        'is_image_attachment' => $isImageAtt,
                        'start_date' => $startC ? $startC->format('Y-m-d') : '',
                        'end_date' => $endC ? $endC->format('Y-m-d') : '',
                    ];
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2" @click="detailLeave = @js($cardPayload)">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300">
                                    {{ $leave->schoolUnit->name ?? '-' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-[#009846]/10 text-[#009846] dark:text-emerald-400">
                                    {{ $leave->type }} ({{ $days }} Hr)
                                </span>
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1.5 truncate">{{ $leave->employee_name ?? 'Pegawai' }}</h3>
                            <p class="text-[11px] font-mono text-slate-500 dark:text-zinc-400">{{ $cardPayload['period'] }}</p>
                        </div>

                        <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold shrink-0 {{ $leave->status === 'Pending' ? 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300' : ($leave->status === 'Approved' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-600') }}">
                            {{ $leave->status === 'Pending' ? 'Menunggu' : ($leave->status === 'Approved' ? 'Disetujui' : 'Ditolak') }}
                        </span>
                    </div>

                    <p @click="detailLeave = @js($cardPayload)" class="text-xs text-slate-600 dark:text-zinc-300 line-clamp-2 leading-relaxed">
                        {{ $leave->reason }}
                    </p>

                    @if($attUrl !== '')
                        <div class="space-y-2">
                            @if($isImageAtt)
                                <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-2xl border border-slate-200/80 dark:border-zinc-800 bg-slate-50 dark:bg-zinc-950">
                                    <img src="{{ $attUrl }}" alt="Lampiran Izin" loading="lazy" class="w-full max-h-40 object-cover">
                                </a>
                            @endif
                            <a href="{{ $attUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#009846]/10 text-[#009846] dark:bg-emerald-950/50 dark:text-emerald-400 border border-[#009846]/20 text-[11px] font-extrabold active:scale-95 transition-transform">
                                <i data-lucide="paperclip" class="w-3.5 h-3.5 shrink-0"></i>
                                <span>Lihat Lampiran</span>
                                <i data-lucide="external-link" class="w-3 h-3 shrink-0 opacity-75"></i>
                            </a>
                        </div>
                    @endif

                    <div class="pt-2.5 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                        <button type="button" @click="detailLeave = @js($cardPayload)" class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">
                            Lihat Detail
                        </button>

                        @if($leave->status === 'Pending')
                            <div class="flex items-center gap-2">
                                <button type="button" @click="rejectTarget = @js($cardPayload)"
                                        class="h-8 px-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[11px] font-extrabold">
                                    Tolak
                                </button>
                                <form action="{{ route('leave-approvals.approve', $leave->id) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="h-8 px-3.5 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold shadow-xs">
                                        Setujui
                                    </button>
                                </form>
                            </div>
                        @else
                            <button type="button" @click="editLeave = @js($cardPayload)"
                                    class="h-8 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-[11px] font-bold">
                                Ubah Status
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 px-5 text-center text-slate-400">
                    <i data-lucide="inbox" class="w-9 h-9 mx-auto mb-2 opacity-60"></i>
                    <p class="text-xs font-semibold">Tidak ada data pengajuan izin.</p>
                </div>
            @endforelse
        </div>

        <!-- PAGINATION -->
        @if($paginatedLeaves->hasPages())
            <div class="flex items-center justify-between gap-2 pt-1">
                <a href="{{ $paginatedLeaves->appends(request()->query())->previousPageUrl() ?: '#' }}"
                   class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $paginatedLeaves->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">
                    Sebelumnya
                </a>
                <span class="text-[11px] font-bold text-slate-500">{{ $paginatedLeaves->currentPage() }} / {{ $paginatedLeaves->lastPage() }}</span>
                <a href="{{ $paginatedLeaves->appends(request()->query())->nextPageUrl() ?: '#' }}"
                   class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$paginatedLeaves->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">
                    Berikutnya
                </a>
            </div>
        @endif
        </div>

        <!-- BOTTOM SHEET FILTER -->
        <div x-show="showFilterSheet" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="showFilterSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Filter Pengajuan Izin</h3>
                <form method="GET" action="{{ route('leave-approvals.index') }}" @submit="showFilterSheet = false" class="space-y-3">
                    <span data-ajax-sync="filter-hidden">
                        @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                        @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
                    </span>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">Unit Sekolah</label>
                        <select name="unit_id" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <option value="">Semua Unit</option>
                            @foreach($schoolUnits as $su)
                                <option value="{{ $su->id }}" {{ request('unit_id') == $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-slate-400 mb-1">Tipe Izin</label>
                        <select name="type" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <option value="">Semua Tipe</option>
                            @foreach($leaveTypes as $lt)
                                <option value="{{ $lt }}" {{ request('type') == $lt ? 'selected' : '' }}>{{ $lt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 pt-2">
                        <a href="{{ route('leave-approvals.index') }}" data-ajax-link @click="showFilterSheet = false" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs flex items-center justify-center">Reset</a>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white font-extrabold text-xs">Terapkan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET REJECT -->
        <div x-show="rejectTarget" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="rejectTarget = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="'Tolak Izin: ' + (rejectTarget?.name || '')"></h3>
                <form method="POST" :action="rejectTarget ? '/leave-approvals/' + rejectTarget.id + '/reject' : ''" class="space-y-3">
                    @csrf
                    <textarea name="notes" rows="3" required placeholder="Alasan penolakan..." class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="rejectTarget = null" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-rose-600 text-white font-extrabold text-xs">Tolak Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET EDIT STATUS -->
        <div x-show="editLeave" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="editLeave = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="'Ubah Keputusan: ' + (editLeave?.name || '')"></h3>
                <form method="POST" :action="editLeave ? '/leave-approvals/' + editLeave.id : ''" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="start_date" :value="editLeave?.start_date">
                    <input type="hidden" name="end_date" :value="editLeave?.end_date">
                    <select name="status" :value="editLeave?.status" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        <option value="Pending">Menunggu (Pending)</option>
                        <option value="Approved">Disetujui (Approved)</option>
                        <option value="Rejected">Ditolak (Rejected)</option>
                    </select>
                    <textarea name="notes" rows="2" :value="editLeave?.notes" placeholder="Catatan HRD..." class="w-full p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800"></textarea>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="editLeave = null" class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs">Batal</button>
                        <button type="submit" class="h-11 rounded-2xl bg-[#009846] text-white font-extrabold text-xs">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- BOTTOM SHEET DETAIL -->
        <div x-show="detailLeave" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="detailLeave = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase text-[#009846]" x-text="(detailLeave?.unit || '') + ' • ' + (detailLeave?.type || '')"></span>
                        <h4 class="text-base font-extrabold text-slate-900 dark:text-white mt-0.5" x-text="detailLeave?.name"></h4>
                        <p class="text-xs text-slate-500" x-text="detailLeave?.position"></p>
                    </div>
                    <button type="button" @click="detailLeave = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 p-3.5 space-y-2 text-xs">
                    <div class="flex justify-between"><span class="text-slate-400">Periode</span><span class="font-bold font-mono" x-text="(detailLeave?.period || '') + ' (' + (detailLeave?.days || 1) + ' hr)'"></span></div>
                    <div class="flex justify-between"><span class="text-slate-400">Status</span><span class="font-bold" x-text="detailLeave?.status"></span></div>
                    <div class="pt-2 border-t border-slate-200/60 dark:border-zinc-800">
                        <span class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Alasan</span>
                        <p class="text-slate-700 dark:text-zinc-200" x-text="detailLeave?.reason"></p>
                    </div>
                    <template x-if="detailLeave?.attachment">
                        <div class="pt-2 space-y-2">
                            <template x-if="detailLeave?.is_image_attachment">
                                <a :href="detailLeave.attachment" target="_blank" rel="noopener noreferrer" class="block overflow-hidden rounded-2xl border border-slate-200/80 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                    <img :src="detailLeave.attachment" alt="Lampiran Izin" class="w-full max-h-48 object-cover">
                                </a>
                            </template>
                            <a :href="detailLeave.attachment" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#009846]/10 text-[#009846] dark:bg-emerald-950/50 dark:text-emerald-400 border border-[#009846]/20 text-[11px] font-extrabold">
                                <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                <span>Buka Lampiran</span>
                                <i data-lucide="external-link" class="w-3 h-3 opacity-75"></i>
                            </a>
                        </div>
                    </template>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <form method="POST" :action="detailLeave ? '/leave-approvals/' + detailLeave.id : ''" onsubmit="return confirm('Hapus pengajuan izin ini secara permanen?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-11 px-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 text-xs font-extrabold">Hapus</button>
                    </form>
                    <button type="button" @click="editLeave = detailLeave; detailLeave = null" class="flex-1 h-11 rounded-2xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-xs font-extrabold">
                        Edit Keputusan
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-mobile-layout>
