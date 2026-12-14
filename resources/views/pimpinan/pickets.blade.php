<x-admin-layout>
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

    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left"
         x-data="{
             showSwapModal: {{ $hasSwapErrors ? 'true' : 'false' }},
             peerSearch: '',
             selectedPeerId: {{ $oldTargetId ?: 'null' }},
             peers: @js($peersList),
             peerDropdownOpen: false,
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

        <!-- Header -->
        <section class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-3">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/70 text-amber-700 dark:text-amber-300 text-[10px] font-bold uppercase tracking-wider mb-1">
                    <i data-lucide="shield-check" class="w-3 h-3"></i>
                    Jadwal Piket &amp; Kedinasan
                </div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">
                    Jadwal Piket {{ $targetUnit?->name ?? 'Unit' }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ $today->translatedFormat('l, d F Y') }} &bull;
                    {{ $emp ? ($emp['name'] . ' — ' . ($emp['position'] ?? ($emp['employee_type']['name'] ?? 'Pegawai'))) : $user->name }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @include('pimpinan.partials.unit-switcher')

                @if($academicYears->isNotEmpty())
                    <form method="GET" action="{{ route('pimpinan.pickets') }}" class="inline-flex items-center">
                        @if(request('unit_id'))
                            <input type="hidden" name="unit_id" value="{{ request('unit_id') }}">
                        @endif
                        <select name="academic_year_id" onchange="this.form.submit()"
                                class="h-9 px-3 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                            @foreach($academicYears as $ay)
                                <option value="{{ $ay['id'] }}" {{ (int) $selectedYearId === (int) $ay['id'] ? 'selected' : '' }}>
                                    TA {{ $ay['name'] }} {{ !empty($ay['is_active']) ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if($isInternalUnit && $targetEmpId > 0 && count($peersList) > 0)
                    <button type="button"
                            @click="showSwapModal = true; peerDropdownOpen = false"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-colors">
                        <i data-lucide="arrow-left-right" class="w-3.5 h-3.5"></i>
                        Ajukan Tukar Piket
                    </button>
                @endif

                <a href="{{ route('pimpinan.dashboard') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                    Dashboard
                </a>
            </div>
        </section>

        @if(!$targetUnit)
            <div class="p-6 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-200 text-xs space-y-1">
                <p class="font-bold">Unit Kerja Belum Terhubung</p>
                <p>Akun Anda belum tertaut ke unit sekolah/yayasan. Silakan hubungi admin HRD.</p>
            </div>
        @else
            <!-- Highlight Status Piket Hari Ini -->
            <section class="rounded-xl border {{ $todayPicket ? 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/70' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800' }} p-4 sm:p-5 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="w-10 h-10 rounded-xl {{ $todayPicket ? 'bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400' }} flex items-center justify-center shrink-0">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </span>
                        <div class="space-y-0.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider {{ $todayPicket ? 'text-amber-700 dark:text-amber-300' : 'text-slate-400 dark:text-slate-500' }}">
                                Status Piket Hari Ini ({{ $today->translatedFormat('l') }})
                            </p>
                            @if($todayPicket)
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                    Anda Bertugas Piket — {{ $todayPicket['area_name'] }}
                                    @if(!empty($todayPicket['is_swap']))
                                        <span class="ml-1.5 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300">Tukar Piket</span>
                                    @endif
                                </h3>
                                <p class="text-xs text-slate-600 dark:text-slate-300">
                                    Jam Tugas: <strong>{{ $todayPicket['duty_hours'] ?? '06:30 - 07:00' }}</strong>
                                    @if(!empty($todayPicket['jobs']))
                                        &bull; Tupoksi: {{ $todayPicket['jobs'] }}
                                    @endif
                                </p>
                            @else
                                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Tidak Ada Jadwal Piket Hari Ini</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Anda tidak terjadwal piket pada hari {{ $today->translatedFormat('l') }}.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <!-- Jadwal Piket Saya -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Jadwal Piket Saya</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Daftar hari &amp; area tugas piket rutin Anda di unit {{ $targetUnit->name }}.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                        {{ $myPickets->count() }} Jadwal
                    </span>
                </div>

                @if($myPickets->isEmpty())
                    <div class="py-8 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                        Anda belum memiliki jadwal piket pada tahun ajaran yang dipilih.
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                        @foreach($myPickets as $mp)
                            @php
                                $mpDay = (int) ($mp['day_of_week'] ?? 1);
                                $isTodayCard = $mpDay === $todayDow;
                            @endphp
                            <div class="rounded-xl border {{ $isTodayCard ? 'border-amber-300 dark:border-amber-700 bg-amber-50/40 dark:bg-amber-950/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-950/30' }} p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isTodayCard ? 'bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200' : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300' }}">
                                        {{ $days[$mpDay] ?? 'Hari' }}
                                        @if($isTodayCard)
                                            &bull; Hari Ini
                                        @endif
                                    </span>
                                    <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                        {{ $mp['duty_hours'] ?? '06:30 - 07:00' }}
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $mp['picket_area_name'] ?? 'Area Piket' }}</p>
                                    @if(!empty($mp['picket_area_jobs']))
                                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">{{ $mp['picket_area_jobs'] }}</p>
                                    @endif
                                </div>
                                @if(!empty($mp['start_date']) || !empty($mp['end_date']))
                                    <p class="text-[11px] text-slate-400 pt-1 border-t border-slate-200/70 dark:border-slate-800">
                                        Periode: {{ !empty($mp['start_date']) ? \Carbon\Carbon::parse($mp['start_date'])->format('d M Y') : '-' }}
                                        s/d {{ !empty($mp['end_date']) ? \Carbon\Carbon::parse($mp['end_date'])->format('d M Y') : 'Selesai TA' }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Tukar Piket Internal Yayasan -->
            @if($isInternalUnit && $targetEmpId > 0)
                <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <!-- Permintaan Tukar Piket Masuk -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Permintaan Tukar Piket Masuk</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Pengajuan rekan yang meminta Anda menggantikan jadwal piketnya.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full {{ $pendingSwapsForMe->isNotEmpty() ? 'bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }} text-[11px] font-bold">
                                {{ $pendingSwapsForMe->count() }} Menunggu
                            </span>
                        </div>

                        @forelse($pendingSwapsForMe as $sw)
                            <div class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/40 dark:bg-amber-950/20 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $sw['requester_name'] ?? 'Rekan' }}</p>
                                        <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">
                                            Jadwal Pemohon: <strong>{{ !empty($sw['requested_date']) ? \Carbon\Carbon::parse($sw['requested_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                            &rarr;
                                            Tukar ke: <strong>{{ !empty($sw['target_date']) ? \Carbon\Carbon::parse($sw['target_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                        </p>
                                        @if(!empty($sw['notes']))
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Catatan: "{{ $sw['notes'] }}"</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-2">
                                    <form method="POST" action="{{ route('pimpinan.pickets.swaps.respond', $sw['id']) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 dark:border-rose-800 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-semibold">
                                            Tolak
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('pimpinan.pickets.swaps.respond', $sw['id']) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="accept">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                                            Setujui Tukar Piket
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="py-7 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                                Tidak ada permintaan tukar piket yang menunggu respons Anda.
                            </div>
                        @endforelse
                    </div>

                    <!-- Riwayat Pengajuan Tukar Piket Saya -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Riwayat Pengajuan Tukar Saya</h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Status persetujuan rekan dan finalisasi HRD.</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                                {{ $mySubmittedSwaps->count() }} Pengajuan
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
                                    default => 'Menunggu Konfirmasi Rekan',
                                };
                            @endphp
                            <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold text-slate-900 dark:text-slate-100">Pengganti: {{ $sw['target_employee_name'] ?? 'Rekan' }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badgeClass }}">{{ $statusLabel }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300">
                                        Tanggal Saya: <strong>{{ !empty($sw['requested_date']) ? \Carbon\Carbon::parse($sw['requested_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                        &rarr;
                                        Tanggal Pengganti: <strong>{{ !empty($sw['target_date']) ? \Carbon\Carbon::parse($sw['target_date'])->translatedFormat('d M Y') : '-' }}</strong>
                                    </p>
                                    @if(!empty($sw['notes']))
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Catatan: {{ $sw['notes'] }}</p>
                                    @endif
                                </div>
                                @if(in_array($st, ['pending', 'approved_by_target'], true))
                                    <form method="POST" action="{{ route('pimpinan.pickets.swaps.respond', $sw['id']) }}" class="shrink-0">
                                        @csrf
                                        <input type="hidden" name="decision" value="cancel">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div class="py-7 text-center rounded-xl border border-dashed border-slate-200 dark:border-slate-800 text-xs text-slate-500 dark:text-slate-400">
                                Belum ada riwayat pengajuan tukar piket.
                            </div>
                        @endforelse
                    </div>
                </section>
            @endif

            <!-- Matriks Jadwal Piket Mingguan Unit -->
            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Matriks Jadwal Piket Mingguan — {{ $targetUnit->name }}</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Pembagian petugas piket per area/tugas hari Senin s/d Sabtu.</p>
                    </div>
                </div>

                @if(empty($areasMatrix))
                    <div class="p-10 text-center text-xs text-slate-500 dark:text-slate-400">
                        Belum ada area &amp; jadwal piket aktif untuk unit {{ $targetUnit->name }}.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[820px]">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800">
                                    <th class="py-3 px-4 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 w-56">Area &amp; Tupoksi</th>
                                    @foreach($days as $dNum => $dName)
                                        <th class="py-3 px-3 text-[11px] font-bold uppercase tracking-wider {{ $todayDow === $dNum ? 'text-amber-700 dark:text-amber-300 bg-amber-50/70 dark:bg-amber-950/30' : 'text-slate-500 dark:text-slate-400' }}">
                                            {{ $dName }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach($areasMatrix as $area)
                                    <tr class="align-top hover:bg-slate-50/50 dark:hover:bg-slate-800/20">
                                        <td class="py-3.5 px-4">
                                            <p class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $area['name'] }}</p>
                                            @if(!empty($area['duty_hours']))
                                                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 mt-0.5">{{ $area['duty_hours'] }}</p>
                                            @endif
                                            @if(!empty($area['jobs']))
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">{{ $area['jobs'] }}</p>
                                            @endif
                                        </td>
                                        @foreach($days as $dNum => $dName)
                                            <td class="py-3.5 px-3 {{ $todayDow === $dNum ? 'bg-amber-50/40 dark:bg-amber-950/15' : '' }}">
                                                @php $dayItems = $area['days'][$dNum] ?? []; @endphp
                                                @if(empty($dayItems))
                                                    <span class="text-[11px] text-slate-300 dark:text-slate-600">—</span>
                                                @else
                                                    <div class="space-y-1.5">
                                                        @foreach($dayItems as $item)
                                                            @php $isMe = $targetEmpId > 0 && (int) ($item['employee_id'] ?? 0) === $targetEmpId; @endphp
                                                            <div class="px-2.5 py-1.5 rounded-lg border text-xs {{ $isMe ? 'bg-indigo-50 dark:bg-indigo-950/60 border-indigo-200 dark:border-indigo-800 text-indigo-800 dark:text-indigo-200 font-bold' : 'bg-white dark:bg-slate-950/50 border-slate-200/80 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-medium' }}">
                                                                <span class="block leading-snug">
                                                                    {{ $item['employee_name'] ?? 'Pegawai' }}
                                                                    @if($isMe)
                                                                        <span class="ml-1 inline-block text-[10px] font-bold text-indigo-600 dark:text-indigo-300">(Anda)</span>
                                                                    @endif
                                                                </span>
                                                                @if(!empty($item['start_date']) || !empty($item['end_date']))
                                                                    <span class="block text-[10px] text-slate-400 font-normal mt-0.5">
                                                                        {{ !empty($item['start_date']) ? \Carbon\Carbon::parse($item['start_date'])->format('d/m') : '' }}–{{ !empty($item['end_date']) ? \Carbon\Carbon::parse($item['end_date'])->format('d/m/y') : 'Seterusnya' }}
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif

        <!-- Modal Ajukan Tukar Piket (Internal Yayasan) -->
        @if($isInternalUnit && $targetEmpId > 0)
            <div x-show="showSwapModal"
                 x-cloak
                 @keydown.escape.window="showSwapModal = false"
                 style="z-index: 9990;"
                 class="fixed inset-0 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">
                <div @click.away="showSwapModal = false"
                     class="w-full max-w-lg rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Ajukan Tukar Piket</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih rekan pengganti di unit {{ $targetUnit?->name }}.</p>
                        </div>
                        <button type="button" @click="showSwapModal = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('pimpinan.pickets.swaps.store') }}" class="p-5 space-y-4">
                        @csrf

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Rekan Pengganti Piket</label>
                            <input type="hidden" name="target_employee_id" :value="selectedPeerId || ''">

                            <div class="relative" @click.away="peerDropdownOpen = false">
                                <button type="button"
                                        @click="peerDropdownOpen = !peerDropdownOpen"
                                        class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950/60 text-left text-xs font-medium text-slate-800 dark:text-slate-100 hover:border-emerald-500 focus:outline-none">
                                    <span x-text="selectedPeer ? (selectedPeer.name + (selectedPeer.position ? ' — ' + selectedPeer.position : '')) : 'Pilih rekan pengganti...'"
                                          :class="selectedPeer ? 'text-slate-900 dark:text-slate-100 font-semibold' : 'text-slate-400'"></span>
                                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 shrink-0"></i>
                                </button>

                                <div x-show="peerDropdownOpen"
                                     x-cloak
                                     class="mt-1.5 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 shadow-lg overflow-hidden">
                                    <div class="p-2 border-b border-slate-100 dark:border-slate-800">
                                        <input type="text"
                                               x-model="peerSearch"
                                               placeholder="Cari nama pegawai..."
                                               class="w-full px-3 py-1.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                                    </div>
                                    <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                                        <template x-for="peer in filteredPeers" :key="peer.id">
                                            <button type="button"
                                                    @click="selectedPeerId = peer.id; peerDropdownOpen = false"
                                                    class="w-full px-3.5 py-2 text-left text-xs hover:bg-emerald-50 dark:hover:bg-emerald-950/40 flex items-center justify-between gap-2"
                                                    :class="Number(selectedPeerId) === Number(peer.id) ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 font-bold' : 'text-slate-700 dark:text-slate-200'">
                                                <div>
                                                    <p x-text="peer.name" class="leading-snug"></p>
                                                    <p x-text="peer.position" class="text-[10px] text-slate-400 font-normal"></p>
                                                </div>
                                                <span x-show="Number(selectedPeerId) === Number(peer.id)" class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">Dipilih</span>
                                            </button>
                                        </template>
                                        <div x-show="filteredPeers.length === 0" class="px-3.5 py-3 text-center text-[11px] text-slate-400">
                                            Pegawai tidak ditemukan.
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @error('target_employee_id')
                                <p class="mt-1 text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal Piket Anda</label>
                                <input type="date"
                                       name="requested_date"
                                       value="{{ old('requested_date', $today->format('Y-m-d')) }}"
                                       required
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950/60 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                                @error('requested_date')
                                    <p class="mt-1 text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Tanggal Tukar Pengganti</label>
                                <input type="date"
                                       name="target_date"
                                       value="{{ old('target_date', $today->copy()->addDay()->format('Y-m-d')) }}"
                                       required
                                       class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950/60 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">
                                @error('target_date')
                                    <p class="mt-1 text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Alasan / Catatan (Opsional)</label>
                            <textarea name="notes" rows="2"
                                      placeholder="Contoh: Ada dinas luar kota / keperluan keluarga..."
                                      class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950/60 text-xs text-slate-800 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30">{{ old('notes') }}</textarea>
                            @error('notes')
                                <p class="mt-1 text-[11px] text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="showSwapModal = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                                Batal
                            </button>
                            <button type="submit" :disabled="!selectedPeerId"
                                    class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-semibold">
                                Kirim Permohonan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
