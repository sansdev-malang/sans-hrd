<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">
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
            <div class="flex flex-wrap items-center gap-2">
                @include('pimpinan.partials.unit-switcher')
                <a href="{{ route('pimpinan.payslips') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    <i data-lucide="wallet" class="w-3.5 h-3.5"></i>
                    Slip Gaji
                </a>
                <a href="{{ route('pimpinan.leaves') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i>
                    Ajukan Izin / Cuti
                </a>
                <a href="{{ route('pimpinan.pickets') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    Jadwal Piket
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
                <p>Akun Anda ({{ $user->email }}) belum ditautkan ke data pegawai di Unit YAYASAN / Unit Sekolah. Silakan hubungi Admin IT / HRD untuk menautkan akun ini agar absensi &amp; izin dapat dicatat.</p>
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
                        <div class="text-left sm:text-right space-y-1">
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-slate-400">Jadwal Shift Hari Ini</span>
                                @if($todayShift && !$todayShift['is_off'])
                                    <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $todayShift['shift_name'] }} ({{ $todayShift['start_time'] }} – {{ $todayShift['end_time'] }})</span>
                                @elseif($todayShift && $todayShift['is_off'])
                                    <span class="text-xs font-semibold text-slate-500">{{ $todayShift['shift_name'] }} (Hari Libur Shift)</span>
                                @else
                                    <span class="text-xs text-slate-400">Belum ada jadwal shift aktif</span>
                                @endif
                            </div>
                            @if(!empty($todayPicket))
                                <div>
                                    <a href="{{ route('pimpinan.pickets') }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/60 border border-amber-200 dark:border-amber-800/70 text-[11px] font-semibold text-amber-700 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/50 transition-colors">
                                        <i data-lucide="shield-check" class="w-3.5 h-3.5 shrink-0"></i>
                                        Piket Hari Ini: {{ $todayPicket['area_name'] }}
                                        @if(!empty($todayPicket['duty_hours']))
                                            ({{ $todayPicket['duty_hours'] }})
                                        @endif
                                        @if(!empty($todayPicket['is_swap']))
                                            · Tukar Piket
                                        @endif
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    @php
                        $attState = $attendanceState ?? [
                            'status' => 'not_checked_in',
                            'has_checked_in' => false,
                            'has_checked_out' => false,
                            'can_check_in' => true,
                            'can_check_out' => false,
                            'check_in_time' => null,
                            'check_in_source' => null,
                            'check_out_time' => null,
                            'check_out_source' => null,
                        ];
                    @endphp

                    <!-- Ringkasan Masuk / Pulang + Stepper Status -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3.5 rounded-xl border {{ $attState['has_checked_in'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/60' : 'bg-slate-50 dark:bg-slate-950/60 border-slate-200 dark:border-slate-800' }}">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase {{ $attState['has_checked_in'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400' }}">Check-In (Masuk)</span>
                                @if($attState['has_checked_in'])
                                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                                @endif
                            </div>
                            <span class="text-base font-bold font-mono text-slate-900 dark:text-slate-100 mt-1 block">
                                {{ $attState['check_in_time'] ?? '-' }}
                            </span>
                            <span class="text-[10px] text-slate-500 mt-0.5 block">
                                {{ $attState['has_checked_in'] ? ('Tercatat • ' . ($attState['check_in_source'] ?? 'APP')) : 'Belum Check-In' }}
                            </span>
                        </div>
                        <div class="p-3.5 rounded-xl border {{ $attState['has_checked_out'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/60' : ($attState['can_check_out'] ? 'bg-indigo-50/60 dark:bg-indigo-950/30 border-indigo-200 dark:border-indigo-800/60' : 'bg-slate-50 dark:bg-slate-950/60 border-slate-200 dark:border-slate-800 opacity-75') }}">
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase {{ $attState['has_checked_out'] ? 'text-emerald-700 dark:text-emerald-400' : ($attState['can_check_out'] ? 'text-indigo-700 dark:text-indigo-300' : 'text-slate-400') }}">Check-Out (Pulang)</span>
                                @if($attState['has_checked_out'])
                                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                                @elseif(!$attState['can_check_out'])
                                    <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400"></i>
                                @endif
                            </div>
                            <span class="text-base font-bold font-mono text-slate-900 dark:text-slate-100 mt-1 block">
                                {{ $attState['check_out_time'] ?? '-' }}
                            </span>
                            <span class="text-[10px] text-slate-500 mt-0.5 block">
                                @if($attState['has_checked_out'])
                                    Tercatat • {{ $attState['check_out_source'] ?? 'APP' }}
                                @elseif($attState['can_check_out'])
                                    Siap untuk Check-Out
                                @elseif(empty($attState['allow_app_attendance']))
                                    Belum Pulang
                                @else
                                    Terkunci sebelum Check-In
                                @endif
                            </span>
                        </div>
                        <div class="col-span-2 sm:col-span-1 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Status &amp; Terlambat</span>
                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100 mt-1 block">
                                {{ $todayBonusSummary['status'] ?? ($attState['has_checked_out'] ? 'Presensi Lengkap' : ($attState['has_checked_in'] ? 'Sedang Bertugas' : 'Belum Absen')) }}
                                @if(!empty($todayBonusSummary['late_minutes']) && $todayBonusSummary['late_minutes'] > 0)
                                    <span class="text-amber-600">(Telat {{ $todayBonusSummary['late_minutes'] }} mnt)</span>
                                @endif
                            </span>
                        </div>
                    </div>

                    @if($attState['allow_app_attendance'])
                    @if($attState['status'] === 'completed')
                        <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                <i data-lucide="badge-check" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200">Presensi Hari Ini Sudah Lengkap</p>
                                <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5">
                                    Check-In pukul <span class="font-mono font-bold">{{ $attState['check_in_time'] }} WIB</span> &bull; Check-Out pukul <span class="font-mono font-bold">{{ $attState['check_out_time'] }} WIB</span>.
                                </p>
                            </div>
                        </div>
                    @else
                        @php
                            $canClickInNow = $attState['can_check_in'] && $attState['allow_app_checkin'];
                            $canClickOutNow = $attState['can_check_out'] && $attState['allow_app_checkout'];
                        @endphp
                        @if($canClickInNow || $canClickOutNow)
                            <!-- Form Check-In / Check-Out Aplikasi -->
                            <form method="POST" action="{{ route('pimpinan.check-in-out') }}" class="space-y-3 pt-2">
                                @csrf
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Catatan Absensi (Opsional)</label>
                                    <input type="text" name="notes" maxlength="255" placeholder="Contoh: Rapat di yayasan / Dinas luar / Hadir di unit..."
                                           class="w-full h-9 px-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                </div>
                                <div class="grid grid-cols-1 {{ ($attState['allow_app_checkin'] && $attState['allow_app_checkout']) ? 'sm:grid-cols-2' : '' }} gap-3">
                                    @if($canClickInNow)
                                        <button type="submit" name="check_type" value="in"
                                                class="h-11 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-colors">
                                            <i data-lucide="log-in" class="w-4 h-4"></i>
                                            Check-In (Masuk) via Aplikasi
                                        </button>
                                        @if($attState['allow_app_checkout'])
                                            <button type="button" disabled aria-disabled="true"
                                                    class="h-11 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 text-xs font-bold flex items-center justify-center gap-2 cursor-not-allowed">
                                                <i data-lucide="lock" class="w-4 h-4"></i>
                                                Check-Out Terkunci (Belum Masuk)
                                            </button>
                                        @endif
                                    @elseif($canClickOutNow)
                                        @if($attState['allow_app_checkin'])
                                            <button type="button" disabled aria-disabled="true"
                                                    class="h-11 px-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 text-xs font-bold flex items-center justify-center gap-2 cursor-not-allowed">
                                                <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                                                Sudah Check-In ({{ $attState['check_in_time'] }} WIB)
                                            </button>
                                        @endif
                                        <button type="submit" name="check_type" value="out"
                                                class="h-11 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-colors">
                                            <i data-lucide="log-out" class="w-4 h-4"></i>
                                            Check-Out (Pulang) via Aplikasi
                                        </button>
                                    @endif
                                </div>
                            </form>
                        @elseif($attState['has_checked_in'] && !$attState['allow_app_checkout'])
                            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                    <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200">Sudah Check-In ({{ $attState['check_in_time'] }} WIB)</p>
                                    <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-0.5">
                                        Check-Out melalui aplikasi dinonaktifkan; silakan lakukan Check-Out di mesin absensi.
                                    </p>
                                </div>
                            </div>
                        @elseif(!$attState['has_checked_in'] && !$attState['allow_app_checkin'] && $attState['allow_app_checkout'])
                            <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950/60 border border-slate-200 dark:border-slate-800 flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0">
                                    <i data-lucide="lock" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-200">Check-Out Terkunci (Belum Check-In)</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Check-In aplikasi dinonaktifkan; silakan Check-In terlebih dahulu melalui mesin ZKTeco agar tombol Check-Out aktif.
                                    </p>
                                </div>
                            </div>
                        @endif
                    @endif
                    @endif
                    @if($attState['allow_app_attendance'])
                        <p class="text-[11px] text-slate-400">
                            @if($attState['allow_machine_attendance'])
                                Anda juga tetap dapat melakukan tap wajah/sidik jari di mesin ZKTeco mana pun; sistem otomatis menggabungkan absen mesin dan aplikasi.
                            @else
                                Mode absensi Anda diatur khusus melalui Aplikasi Portal (mesin ZKTeco dinonaktifkan).
                            @endif
                        </p>
                    @endif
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
