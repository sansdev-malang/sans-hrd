@php
    $emp = $context['employee'];
    $todayDow = (int) $today->dayOfWeek;
    $isInternalUnit = (bool) ($targetUnit?->is_internal ?? false);
    $peersList = collect($unitPeers ?? [])->map(fn ($p) => [
        'id' => (int) ($p['id'] ?? 0),
        'name' => (string) ($p['name'] ?? ($p['full_name'] ?? 'Pegawai')),
        'position' => (string) ($p['position'] ?? ($p['employee_type']['name'] ?? 'Pegawai Yayasan')),
    ])->values()->all();
    $oldTargetId = (int) old('target_employee_id', 0);
    $hasSwapErrors = isset($errors) && ($errors->has('requested_date') || $errors->has('target_employee_id') || $errors->has('target_date') || $errors->has('notes'));
@endphp

<x-mobile-layout :title="'Jadwal Piket'" :subtitle="$targetUnit?->name ?? 'Unit'">
    <div class="p-4 space-y-4"
         x-data="{
             showSwapModal: {{ $hasSwapErrors ? 'true' : 'false' }},
             peerSearch: '',
             selectedPeerId: {{ $oldTargetId ?: 'null' }},
             peers: @js($peersList),
             get selectedPeer() {
                 return this.peers.find(p => Number(p.id) === Number(this.selectedPeerId)) || null;
             },
             get filteredPeers() {
                 const q = (this.peerSearch || '').toLowerCase().trim();
                 if (!q) return this.peers;
                 return this.peers.filter(p =>
                     p.name.toLowerCase().includes(q) || (p.position && p.position.toLowerCase().includes(q))
                 );
             }
         }">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if($academicYears->isNotEmpty())
            <form method="GET" action="{{ route('pimpinan.pickets') }}" class="flex items-center justify-between gap-2 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl px-3.5 py-2.5">
                @if(request('unit_id'))
                    <input type="hidden" name="unit_id" value="{{ request('unit_id') }}">
                @endif
                <span class="text-[11px] font-bold text-slate-500 dark:text-zinc-400">Tahun Ajaran</span>
                <select name="academic_year_id" onchange="this.form.submit()"
                        class="text-xs font-bold text-slate-800 dark:text-zinc-100 bg-transparent focus:outline-none">
                    @foreach($academicYears as $ay)
                        <option value="{{ $ay['id'] }}" {{ (int) $selectedYearId === (int) $ay['id'] ? 'selected' : '' }}>
                            TA {{ $ay['name'] }} {{ !empty($ay['is_active']) ? '(Aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
        @endif

        @if(!$targetUnit)
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                <p class="font-bold">Unit Kerja Belum Terhubung</p>
                <p class="mt-1">Akun Anda belum ditautkan ke data unit. Silakan hubungi admin HRD.</p>
            </div>
        @else
            <!-- Status Piket Hari Ini -->
            <section class="rounded-3xl p-4 {{ $todayPicket ? 'bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-md shadow-amber-500/20' : 'bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800' }} space-y-2">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <p class="text-[10px] font-extrabold uppercase tracking-wider {{ $todayPicket ? 'text-amber-100' : 'text-slate-400 dark:text-zinc-500' }}">
                            Piket Hari Ini &bull; {{ $today->translatedFormat('l, d M Y') }}
                        </p>
                        @if($todayPicket)
                            <h2 class="text-base font-extrabold leading-snug">{{ $todayPicket['area_name'] }}</h2>
                            <p class="text-xs text-amber-50">
                                Jam Tugas: <strong>{{ $todayPicket['duty_hours'] ?? '06:30 - 07:00' }}</strong>
                                @if(!empty($todayPicket['is_swap']))
                                    &bull; Tukar Piket
                                @endif
                            </p>
                            @if(!empty($todayPicket['jobs']))
                                <p class="text-[11px] text-amber-50/90 leading-relaxed pt-1">{{ $todayPicket['jobs'] }}</p>
                            @endif
                        @else
                            <h2 class="text-sm font-bold text-slate-800 dark:text-zinc-100">Tidak Terjadwal Hari Ini</h2>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">Anda tidak memiliki jadwal piket pada hari {{ $today->translatedFormat('l') }}.</p>
                        @endif
                    </div>
                    <span class="w-10 h-10 rounded-2xl {{ $todayPicket ? 'bg-white/20 text-white' : 'bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400' }} flex items-center justify-center shrink-0">
                        <i data-lucide="shield-check" class="w-5 h-5"></i>
                    </span>
                </div>

                @if($isInternalUnit && $targetEmpId > 0 && count($peersList) > 0)
                    <div class="pt-2">
                        <button type="button"
                                @click="showSwapModal = true"
                                class="w-full py-2.5 px-4 rounded-2xl {{ $todayPicket ? 'bg-white text-amber-700 font-bold' : 'bg-[#009846] text-white font-bold' }} text-xs flex items-center justify-center gap-1.5 active:scale-[0.98] transition-transform">
                            <i data-lucide="arrow-left-right" class="w-3.5 h-3.5"></i>
                            Ajukan Tukar Piket
                        </button>
                    </div>
                @endif
            </section>

            <!-- Jadwal Piket Saya -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Jadwal Piket Saya</h3>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold text-slate-600 dark:text-zinc-300">
                        {{ $myPickets->count() }} Jadwal
                    </span>
                </div>

                @forelse($myPickets as $mp)
                    @php
                        $mpDay = (int) ($mp['day_of_week'] ?? 1);
                        $isTodayCard = $mpDay === $todayDow;
                    @endphp
                    <div class="p-3.5 rounded-2xl border {{ $isTodayCard ? 'border-amber-300 dark:border-amber-700 bg-amber-50/40 dark:bg-amber-950/20' : 'border-slate-200 dark:border-zinc-800 bg-slate-50/60 dark:bg-zinc-950/40' }} space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $isTodayCard ? 'bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200' : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300' }}">
                                {{ $days[$mpDay] ?? 'Hari' }}{{ $isTodayCard ? ' · Hari Ini' : '' }}
                            </span>
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-zinc-400">{{ $mp['duty_hours'] ?? '06:30 - 07:00' }}</span>
                        </div>
                        <p class="text-xs font-bold text-slate-900 dark:text-zinc-100">{{ $mp['picket_area_name'] ?? 'Area Piket' }}</p>
                        @if(!empty($mp['picket_area_jobs']))
                            <p class="text-[11px] text-slate-600 dark:text-zinc-300 leading-relaxed">{{ $mp['picket_area_jobs'] }}</p>
                        @endif
                    </div>
                @empty
                    <div class="py-5 text-center text-xs text-slate-500 dark:text-zinc-400">
                        Belum ada jadwal piket yang ditugaskan kepada Anda.
                    </div>
                @endforelse
            </section>

            <!-- Permintaan Tukar Piket Masuk & Riwayat (Internal Yayasan) -->
            @if($isInternalUnit && $targetEmpId > 0)
                @if($pendingSwapsForMe->isNotEmpty())
                    <section class="bg-white dark:bg-zinc-900 border border-amber-200 dark:border-amber-800/70 rounded-3xl p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-extrabold uppercase tracking-wider text-amber-700 dark:text-amber-300">Permintaan Tukar Masuk</h3>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/60 text-[10px] font-bold text-amber-800 dark:text-amber-200">
                                {{ $pendingSwapsForMe->count() }}
                            </span>
                        </div>
                        @foreach($pendingSwapsForMe as $sw)
                            <div class="p-3.5 rounded-2xl border border-amber-200/80 dark:border-amber-800/50 bg-amber-50/40 dark:bg-amber-950/20 space-y-2.5">
                                <div>
                                    <p class="text-xs font-bold text-slate-900 dark:text-zinc-100">{{ $sw['requester_name'] ?? 'Rekan' }}</p>
                                    <p class="text-[11px] text-slate-600 dark:text-zinc-300 mt-0.5">
                                        Jadwal Pemohon: <strong>{{ !empty($sw['requested_date']) ? \Carbon\Carbon::parse($sw['requested_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                        &rarr;
                                        Tukar ke: <strong>{{ !empty($sw['target_date']) ? \Carbon\Carbon::parse($sw['target_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                    </p>
                                    @if(!empty($sw['notes']))
                                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1">{{ $sw['notes'] }}</p>
                                    @endif
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <form method="POST" action="{{ route('pimpinan.pickets.swaps.respond', $sw['id']) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <button type="submit" class="w-full py-2 rounded-xl border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 text-xs font-bold">
                                            Tolak
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('pimpinan.pickets.swaps.respond', $sw['id']) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="accept">
                                        <button type="submit" class="w-full py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">
                                            Setujui
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </section>
                @endif

                <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Riwayat Tukar Piket Saya</h3>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-[10px] font-bold text-slate-600 dark:text-zinc-300">
                            {{ $mySubmittedSwaps->count() }}
                        </span>
                    </div>
                    @forelse($mySubmittedSwaps as $sw)
                        @php
                            $st = $sw['status'] ?? 'pending';
                            $badgeClass = match ($st) {
                                'approved' => 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300',
                                'approved_by_target' => 'bg-sky-100 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300',
                                'rejected' => 'bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300',
                                default => 'bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300',
                            };
                            $statusLabel = match ($st) {
                                'approved' => 'Disetujui HRD',
                                'approved_by_target' => 'Diterima Rekan · Menunggu HRD',
                                'rejected' => 'Ditolak / Dibatalkan',
                                default => 'Menunggu Rekan',
                            };
                        @endphp
                        <div class="p-3.5 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50/60 dark:bg-zinc-950/40 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 dark:text-zinc-100">{{ $sw['target_employee_name'] ?? 'Rekan' }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badgeClass }}">{{ $statusLabel }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600 dark:text-zinc-300">
                                {{ !empty($sw['requested_date']) ? \Carbon\Carbon::parse($sw['requested_date'])->translatedFormat('d M Y') : '-' }}
                                &rarr;
                                {{ !empty($sw['target_date']) ? \Carbon\Carbon::parse($sw['target_date'])->translatedFormat('d M Y') : '-' }}
                            </p>
                            @if(in_array($st, ['pending', 'approved_by_target'], true))
                                <form method="POST" action="{{ route('pimpinan.pickets.swaps.respond', $sw['id']) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="cancel">
                                    <button type="submit" class="w-full py-1.5 rounded-xl border border-slate-300 dark:border-zinc-700 text-slate-600 dark:text-zinc-300 text-[11px] font-semibold">
                                        Batalkan Pengajuan
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-slate-500 dark:text-zinc-400">Belum ada pengajuan tukar piket.</p>
                    @endforelse
                </section>
            @endif

            <!-- Matriks Jadwal Piket Unit -->
            <section class="space-y-3">
                <h3 class="px-1 text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Jadwal Piket Unit ({{ $targetUnit->name }})</h3>

                @forelse($areasMatrix as $area)
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3">
                        <div class="pb-2.5 border-b border-slate-100 dark:border-zinc-800">
                            <div class="flex items-center justify-between gap-2">
                                <h4 class="text-sm font-bold text-slate-900 dark:text-zinc-100">{{ $area['name'] }}</h4>
                                @if(!empty($area['duty_hours']))
                                    <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">{{ $area['duty_hours'] }}</span>
                                @endif
                            </div>
                            @if(!empty($area['jobs']))
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-1 leading-snug">{{ $area['jobs'] }}</p>
                            @endif
                        </div>

                        <div class="space-y-2">
                            @foreach($days as $dNum => $dName)
                                @php $dayItems = $area['days'][$dNum] ?? []; @endphp
                                <div class="flex items-start justify-between gap-3 py-1.5 border-b border-slate-100/70 dark:border-zinc-800/70 last:border-b-0">
                                    <span class="w-16 shrink-0 text-[11px] font-bold {{ $todayDow === $dNum ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-zinc-400' }}">
                                        {{ $dName }}
                                    </span>
                                    <div class="flex-1 text-right space-y-1">
                                        @if(empty($dayItems))
                                            <span class="text-[11px] text-slate-300 dark:text-zinc-600">—</span>
                                        @else
                                            @foreach($dayItems as $item)
                                                @php $isMe = $targetEmpId > 0 && (int) ($item['employee_id'] ?? 0) === $targetEmpId; @endphp
                                                <div class="inline-block ml-1 mb-0.5 px-2.5 py-1 rounded-xl text-[11px] {{ $isMe ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold border border-indigo-200 dark:border-indigo-800' : 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 font-medium' }}">
                                                    {{ $item['employee_name'] ?? 'Pegawai' }}{{ $isMe ? ' (Anda)' : '' }}
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-6 text-center text-xs text-slate-500 dark:text-zinc-400">
                        Belum ada area &amp; jadwal piket aktif untuk unit {{ $targetUnit->name }}.
                    </div>
                @endforelse
            </section>
        @endif

        <!-- Bottom Sheet Ajukan Tukar Piket (Mobile Internal Yayasan) -->
        @if($isInternalUnit && $targetEmpId > 0)
            <div x-show="showSwapModal"
                 x-cloak
                 style="z-index: 9990;"
                 class="fixed inset-0 flex items-end justify-center bg-slate-950/60 backdrop-blur-sm">
                <div @click.away="showSwapModal = false"
                     class="w-full max-w-lg rounded-t-3xl bg-white dark:bg-zinc-900 border-t border-slate-200 dark:border-zinc-800 shadow-2xl max-h-[90vh] overflow-y-auto">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-zinc-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Ajukan Tukar Piket</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400">{{ $targetUnit?->name }}</p>
                        </div>
                        <button type="button" @click="showSwapModal = false" class="p-1.5 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-500">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('pimpinan.pickets.swaps.store') }}" class="p-5 space-y-4">
                        @csrf
                        <input type="hidden" name="target_employee_id" :value="selectedPeerId || ''">

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-200 mb-1.5">Pilih Rekan Pengganti</label>
                            <input type="text"
                                   x-model="peerSearch"
                                   placeholder="Cari nama pegawai..."
                                   class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 text-xs text-slate-800 dark:text-zinc-100 mb-2 focus:outline-none">
                            <div class="max-h-36 overflow-y-auto rounded-2xl border border-slate-200 dark:border-zinc-800 divide-y divide-slate-100 dark:divide-zinc-800">
                                <template x-for="peer in filteredPeers" :key="peer.id">
                                    <button type="button"
                                            @click="selectedPeerId = peer.id"
                                            class="w-full px-3.5 py-2.5 text-left text-xs flex items-center justify-between gap-2"
                                            :class="Number(selectedPeerId) === Number(peer.id) ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 font-bold' : 'text-slate-700 dark:text-zinc-200'">
                                        <span x-text="peer.name"></span>
                                        <span x-show="Number(selectedPeerId) === Number(peer.id)" class="text-[10px] font-bold">Dipilih</span>
                                    </button>
                                </template>
                                <div x-show="filteredPeers.length === 0" class="px-3.5 py-3 text-center text-[11px] text-slate-400">
                                    Pegawai tidak ditemukan.
                                </div>
                            </div>
                            @error('target_employee_id')
                                <p class="mt-1 text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-zinc-200 mb-1">Tgl Piket Saya</label>
                                <input type="date"
                                       name="requested_date"
                                       value="{{ old('requested_date', $today->format('Y-m-d')) }}"
                                       required
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs text-slate-800 dark:text-zinc-100">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-zinc-200 mb-1">Tgl Tukar Rekan</label>
                                <input type="date"
                                       name="target_date"
                                       value="{{ old('target_date', $today->copy()->addDay()->format('Y-m-d')) }}"
                                       required
                                       class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs text-slate-800 dark:text-zinc-100">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-zinc-200 mb-1">Catatan (Opsional)</label>
                            <textarea name="notes" rows="2"
                                      placeholder="Alasan tukar piket..."
                                      class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs text-slate-800 dark:text-zinc-100">{{ old('notes') }}</textarea>
                        </div>

                        <button type="submit" :disabled="!selectedPeerId"
                                class="w-full py-3 rounded-2xl bg-[#009846] disabled:opacity-50 text-white text-xs font-bold">
                            Kirim Permohonan Tukar Piket
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-mobile-layout>
