<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @php
            $roleLabels = [
                'pimpinan' => 'Pimpinan Yayasan (Auto-Approve Cuti)',
                'kepala_sekolah' => 'Kepala Sekolah',
                'waka' => 'Wakil Kepala Sekolah',
                'manajemen' => 'Manajemen Yayasan',
            ];
            $emp = $context['employee'];
        @endphp

        <!-- Header -->
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold uppercase tracking-wider mb-1">
                    {{ $roleLabels[$user->role] ?? strtoupper($user->role) }}
                </div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Portal Absensi &amp; Kedinasan Pimpinan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $today->translatedFormat('l, d F Y') }} &bull; Waktu Server: {{ $today->format('H:i') }} WIB</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pimpinan.leaves') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i>
                    Ajukan Izin / Cuti
                </a>
                <a href="{{ route('pimpinan.history') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold">
                    <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                    Riwayat &amp; Uang Hadir
                </a>
            </div>
        </section>

        @if(!$emp)
            <div class="p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-200 text-xs space-y-1">
                <p class="font-bold">Akun Belum Terhubung ke Data Pegawai</p>
                <p>Akun Anda ({{ $user->email }}) belum ditautkan ke data pegawai di Unit PIMPINAN / Unit Sekolah. Silakan hubungi Admin IT / HRD untuk menautkan akun ini agar absensi &amp; izin dapat dicatat.</p>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- Card Check-in / Check-out -->
                <div class="lg:col-span-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-800">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $emp['name'] }}</h3>
                            <p class="text-[11px] text-slate-500">
                                {{ $emp['position'] ?? ($emp['employee_type']['name'] ?? 'Pimpinan') }} &bull;
                                Unit: <strong>{{ $context['target_unit']?->name ?? $emp['unit_name'] }}</strong>
                                @if(!empty($emp['zkteco_uid']))
                                    &bull; PIN Mesin: <span class="font-mono font-semibold">{{ $emp['zkteco_uid'] }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Jadwal Shift Hari Ini</span>
                            @if($todayShift && !$todayShift['is_off'])
                                <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $todayShift['shift_name'] }} ({{ $todayShift['start_time'] }} – {{ $todayShift['end_time'] }})</span>
                            @elseif($todayShift && $todayShift['is_off'])
                                <span class="text-xs font-semibold text-slate-500">{{ $todayShift['shift_name'] }} (Hari Libur Shift)</span>
                            @else
                                <span class="text-xs text-slate-400">Belum ada jadwal shift aktif</span>
                            @endif
                        </div>
                    </div>

                    <!-- Ringkasan Masuk / Pulang -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Jam Masuk</span>
                            <span class="text-base font-bold font-mono text-slate-900 dark:text-slate-100 mt-1 block">
                                {{ $todayBonusSummary['check_in'] ?? ($todayLogs->first() ? \Carbon\Carbon::parse($todayLogs->first()->timestamp)->format('H:i') : '-') }}
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Jam Pulang</span>
                            <span class="text-base font-bold font-mono text-slate-900 dark:text-slate-100 mt-1 block">
                                {{ $todayBonusSummary['check_out'] ?? ($todayLogs->count() > 1 ? \Carbon\Carbon::parse($todayLogs->last()->timestamp)->format('H:i') : '-') }}
                            </span>
                        </div>
                        <div class="col-span-2 sm:col-span-1 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Status &amp; Terlambat</span>
                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100 mt-1 block">
                                {{ $todayBonusSummary['status'] ?? ($todayLogs->isNotEmpty() ? 'Tercatat' : 'Belum Absen') }}
                                @if(!empty($todayBonusSummary['late_minutes']) && $todayBonusSummary['late_minutes'] > 0)
                                    <span class="text-amber-600">(Telat {{ $todayBonusSummary['late_minutes'] }} mnt)</span>
                                @endif
                            </span>
                        </div>
                    </div>

                    <!-- Form Check-In / Check-Out Aplikasi -->
                    <form method="POST" action="{{ route('pimpinan.check-in-out') }}" class="space-y-3 pt-2">
                        @csrf
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Catatan Absensi (Opsional)</label>
                            <input type="text" name="notes" maxlength="255" placeholder="Contoh: Rapat di yayasan / Dinas luar / Hadir di unit..."
                                   class="w-full h-9 px-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="submit" name="check_type" value="in"
                                    class="h-11 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-colors">
                                <i data-lucide="log-in" class="w-4 h-4"></i>
                                Check-In (Masuk) via Aplikasi
                            </button>
                            <button type="submit" name="check_type" value="out"
                                    class="h-11 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-colors">
                                <i data-lucide="log-out" class="w-4 h-4"></i>
                                Check-Out (Pulang) via Aplikasi
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400">Anda juga tetap dapat melakukan tap wajah/sidik jari di mesin ZKTeco mana pun; sistem otomatis menggabungkan absen mesin dan aplikasi.</p>
                    </form>
                </div>

                <!-- Log Hari Ini -->
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Log Kehadiran Hari Ini</h4>
                    @forelse($todayLogs as $log)
                        <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 flex items-start justify-between gap-2 text-xs">
                            <div>
                                <div class="font-bold font-mono text-slate-900 dark:text-slate-100">{{ \Carbon\Carbon::parse($log->timestamp)->format('H:i:s') }} WIB</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    @if($log->source === 'app')
                                        <span class="text-indigo-600 dark:text-indigo-400 font-semibold">Aplikasi Portal</span>
                                        ({{ $log->check_type === 'out' ? 'Check-Out' : 'Check-In' }})
                                    @else
                                        <span>Mesin: {{ $log->device?->name ?? 'ZKTeco' }}</span>
                                    @endif
                                </div>
                                @if(!empty($log->notes))
                                    <div class="text-[10px] text-slate-400 italic mt-0.5">{{ $log->notes }}</div>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $log->source === 'app' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' }}">
                                {{ $log->source === 'app' ? 'APP' : 'MESIN' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-6 text-center">Belum ada catatan tap mesin maupun check-in aplikasi hari ini.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
