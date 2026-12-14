@php
    $roleLabels = [
        'pimpinan' => 'Pimpinan Yayasan',
        'kepala_sekolah' => 'Kepala Sekolah',
        'waka' => 'Wakil Kepala Sekolah',
        'manajemen' => 'Manajemen Yayasan',
    ];
    $emp = $context['employee'];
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
    $jamMasuk = $attState['check_in_time'] ?? '-';
    $jamPulang = $attState['check_out_time'] ?? '-';
    $rawStatusText = (string) ($todayBonusSummary['status'] ?? ($attState['has_checked_out'] ? 'Selesai' : ($attState['has_checked_in'] ? 'Sedang Bertugas' : 'Belum Absen')));
    $statusText = in_array(strtolower(trim($rawStatusText)), ['alfa', 'alpha'], true) ? 'Alpa' : $rawStatusText;
    $statusLower = strtolower(trim($statusText));
    $statusTextColor = match (true) {
        in_array($statusLower, ['alpa', 'alfa', 'alpha', 'absent'], true) => 'text-rose-600 dark:text-rose-400',
        in_array($statusLower, ['terlambat'], true) => 'text-amber-600 dark:text-amber-400',
        in_array($statusLower, ['izin', 'sakit', 'cuti', 'cuti/izin', 'cuti tahunan', 'cuti melahirkan', 'leave', 'sick', 'permit'], true) => 'text-sky-600 dark:text-sky-400',
        in_array($statusLower, ['off', 'libur', 'belum absen', ''], true) => 'text-slate-500 dark:text-zinc-400',
        default => 'text-[#009846] dark:text-emerald-400',
    };

    $heroCutoffVal = (int) \App\Models\Setting::get('payroll_cutoff_date', 25);
    $heroNow = $today->copy();
    $heroTodayStr = $heroNow->format('Y-m-d');
    $heroMonth = $heroNow->day > $heroCutoffVal
        ? $heroNow->copy()->startOfMonth()->addMonth()
        : $heroNow->copy()->startOfMonth();
    $heroCutOffStart = $heroMonth->copy()->subMonthNoOverflow()->setDay($heroCutoffVal + 1)->format('Y-m-d');
    $heroEffectiveEnd = min($heroMonth->copy()->setDay($heroCutoffVal)->format('Y-m-d'), $heroTodayStr);

    $heroDetails = collect($myReport['daily_details'] ?? [])
        ->filter(fn ($det, $dDate) => (string) $dDate >= $heroCutOffStart && (string) $dDate <= $heroEffectiveEnd);
    if ($heroDetails->isNotEmpty()) {
        $heroHadir = $heroDetails->filter(function ($det) {
            $st = strtolower(trim((string) ($det['status'] ?? '')));
            return in_array($st, ['hadir', 'present', 'reward libur'], true) || !empty($det['is_reward']);
        })->count();
        $heroTerlambat = $heroDetails->filter(fn ($det) => !empty($det['is_late']))->count();
        $heroIzin = $heroDetails->filter(function ($det) {
            $st = strtolower(trim((string) ($det['status'] ?? '')));
            return in_array($st, ['cuti/izin', 'izin', 'sakit', 'cuti', 'cuti tahunan', 'cuti melahirkan', 'leave', 'sick', 'permit'], true);
        })->count();
        $heroAlpa = $heroDetails->filter(function ($det) {
            $st = strtolower(trim((string) ($det['status'] ?? '')));
            return in_array($st, ['alpa', 'alfa', 'alpha', 'absent'], true);
        })->count();
        $heroBonusFromDet = (float) $heroDetails->sum(fn ($det) => (float) ($det['calculated_bonus'] ?? ($det['bonus_nominal'] ?? 0)));
        $heroBonus = $heroBonusFromDet > 0 ? $heroBonusFromDet : (float) ($myReport['bonus_nominal'] ?? 0);
    } else {
        $heroHadir = (int) ($myReport['total_present'] ?? 0);
        $heroTerlambat = (int) ($myReport['total_late'] ?? 0);
        $heroIzin = (int) ($myReport['total_leave'] ?? 0);
        $heroAlpa = (int) ($myReport['total_alpha'] ?? 0);
        $heroBonus = (float) ($myReport['bonus_nominal'] ?? 0);
    }
@endphp

<x-mobile-layout :title="'Beranda'" :subtitle="$roleLabels[$user->role] ?? strtoupper($user->role)">
    <div class="p-4 space-y-4">

        @include('mobile.pimpinan.partials.unit-switcher')

        <!-- HERO GREETING & LIVE CLOCK CARD (PLAY STORE APP FEEL) -->
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-5 shadow-lg shadow-[#009846]/20"
                 x-data="{
                     clock: '{{ $today->format('H:i:s') }}',
                     init() {
                         setInterval(() => {
                             const now = new Date();
                             this.clock = now.toLocaleTimeString('id-ID', { hour12: false, timeZone: 'Asia/Jakarta' }).replace(/\./g, ':');
                         }, 1000);
                     }
                 }">
            <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-10 -left-8 w-28 h-28 rounded-full bg-black/10"></div>

            @php
                $empPhotoUrl = $emp['photo_url'] ?? (!empty($emp['photo']) ? (str_starts_with((string) $emp['photo'], 'http') ? $emp['photo'] : asset('storage/' . ltrim((string) $emp['photo'], '/'))) : null);
                $displayName = trim((string) preg_replace('/\s*,?\s*\bSans\.?$/i', '', (string) ($emp['name'] ?? $user->name))) ?: ($emp['raw_name'] ?? $user->name);
                $initials = collect(preg_split('/\s+/', trim($displayName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'P';
                $positionLabel = $emp['position'] ?? ($emp['employee_type']['name'] ?? 'Pimpinan');
                $unitLabel = $context['target_unit']?->name ?? ($emp['unit_name'] ?? 'YAYASAN');
            @endphp

            <div class="relative flex items-start justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-12 h-12 rounded-2xl overflow-hidden bg-white/15 ring-2 ring-white/25 flex items-center justify-center shrink-0">
                        @if($empPhotoUrl)
                            <img src="{{ $empPhotoUrl }}" alt="{{ $displayName }}"
                                 data-photo-popup data-photo-name="{{ $displayName }}" data-photo-meta="{{ $positionLabel }}"
                                 onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden');"
                                 class="w-full h-full object-cover cursor-pointer">
                            <span class="hidden text-sm font-extrabold text-white tracking-wide">{{ $initials }}</span>
                        @else
                            <span class="text-sm font-extrabold text-white tracking-wide">{{ $initials }}</span>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-extrabold leading-tight truncate">{{ $displayName }}</h2>
                        <p class="text-[11px] text-emerald-50/95 font-medium mt-0.5 truncate">{{ $positionLabel }}</p>
                        <p class="text-[10px] text-emerald-100/90 font-semibold uppercase tracking-wide mt-0.5 truncate">
                            {{ $emp ? ('NIY ' . ($emp['niy'] ?: ($emp['nip'] ?? ($emp['nuptk'] ?? '-')))) : $unitLabel }}
                        </p>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <div class="text-xl font-extrabold font-mono tracking-tight" x-text="clock"></div>
                    <div class="text-[10px] text-emerald-100 font-semibold">WIB • {{ $today->translatedFormat('d M') }}</div>
                </div>
            </div>

            <!-- Today's Shift Pill -->
            <div class="relative mt-4 pt-3 border-t border-white/15 space-y-1.5 text-[11px]">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 text-emerald-50">
                        <i data-lucide="calendar-clock" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>Shift Hari Ini</span>
                    </div>
                    @if($todayShift && !$todayShift['is_off'])
                        <span class="font-bold text-white">{{ $todayShift['shift_name'] }} ({{ $todayShift['start_time'] }}–{{ $todayShift['end_time'] }})</span>
                    @elseif($todayShift && $todayShift['is_off'])
                        <span class="font-bold text-emerald-100">{{ $todayShift['shift_name'] }} (Libur)</span>
                    @else
                        <span class="text-emerald-100/80">Belum terjadwal</span>
                    @endif
                </div>
                @if(!empty($todayPicket))
                    <a href="{{ route('pimpinan.pickets') }}" class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-amber-400/20 border border-amber-200/30 text-amber-50 hover:bg-amber-400/30 transition-colors">
                        <span class="flex items-center gap-1.5 font-semibold">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5 shrink-0"></i>
                            Piket Hari Ini
                        </span>
                        <span class="font-bold text-right truncate">
                            {{ $todayPicket['area_name'] }}
                            @if(!empty($todayPicket['duty_hours']))
                                ({{ $todayPicket['duty_hours'] }})
                            @endif
                        </span>
                    </a>
                @endif
            </div>
        </section>

        @include('partials.mobile-pwa-card', ['pwaFallbackName' => 'SANS HRD'])

        @if(!$emp)
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-amber-800 dark:text-amber-200 text-xs space-y-1">
                <p class="font-extrabold">Akun Belum Terhubung ke Pegawai</p>
                <p class="leading-relaxed">Akun ({{ $user->email }}) belum ditautkan ke data pegawai unit YAYASAN / sekolah. Hubungi HRD Pusat agar absensi dan cuti aktif.</p>
            </div>
        @else
            @if(!empty($attState['allow_app_attendance']))
                <!-- LIVE CHECK-IN / OUT SUMMARY -->
                <section class="grid grid-cols-3 gap-2.5">
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 text-center shadow-2xs">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Masuk</span>
                        <span class="text-base font-extrabold font-mono text-slate-900 dark:text-white mt-1 block">{{ $jamMasuk }}</span>
                    </div>
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 text-center shadow-2xs">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Pulang</span>
                        <span class="text-base font-extrabold font-mono text-slate-900 dark:text-white mt-1 block">{{ $jamPulang }}</span>
                    </div>
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 text-center shadow-2xs">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Status</span>
                        <span class="text-xs font-extrabold text-[#009846] dark:text-emerald-400 mt-1.5 block truncate">{{ $statusText }}</span>
                    </div>
                </section>
            @endif

            <!-- PRESENSI HARIAN CARD -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Presensi Harian</h3>
                    </div>

                    @if($attState['status'] === 'completed')
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold shrink-0">
                            <i data-lucide="check-check" class="w-3 h-3"></i> Lengkap
                        </span>
                    @elseif($attState['status'] === 'checked_in')
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-[10px] font-extrabold shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Bertugas
                        </span>
                    @elseif(!empty($attState['allow_app_attendance']))
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[10px] font-extrabold shrink-0">
                            Siap Check-In
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[10px] font-extrabold shrink-0">
                            <i data-lucide="scan-face" class="w-3 h-3"></i> Mode Mesin
                        </span>
                    @endif
                </div>

                @if(!empty($attState['allow_app_attendance']))
                <!-- 2-STEP VISUAL STATUS STEPPER -->
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-2xl p-3 border {{ $attState['has_checked_in'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200/80 dark:border-zinc-800' }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] font-extrabold uppercase tracking-wide {{ $attState['has_checked_in'] ? 'text-[#009846] dark:text-emerald-400' : 'text-slate-500' }}">Check-In</span>
                            @if($attState['has_checked_in'])
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#009846] dark:text-emerald-400"></i>
                            @else
                                <i data-lucide="circle-dashed" class="w-4 h-4 text-slate-400"></i>
                            @endif
                        </div>
                        <p class="text-sm font-extrabold font-mono mt-1 {{ $attState['has_checked_in'] ? 'text-slate-900 dark:text-white' : 'text-slate-400' }}">
                            {{ $attState['check_in_time'] ? $attState['check_in_time'] . ' WIB' : '--:--' }}
                        </p>
                        <p class="text-[10px] mt-0.5 {{ $attState['has_checked_in'] ? 'text-[#009846] dark:text-emerald-400 font-bold' : 'text-slate-400' }}">
                            {{ $attState['has_checked_in'] ? ('Tercatat • ' . ($attState['check_in_source'] ?? 'APP')) : 'Menunggu masuk' }}
                        </p>
                    </div>

                    <div class="rounded-2xl p-3 border {{ $attState['has_checked_out'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#009846]/30' : ($attState['can_check_out'] ? 'bg-sky-50/60 dark:bg-sky-950/20 border-sky-300/60 dark:border-sky-800' : 'bg-slate-50/60 dark:bg-zinc-950/60 border-slate-200/70 dark:border-zinc-800 opacity-75') }}">
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] font-extrabold uppercase tracking-wide {{ $attState['has_checked_out'] ? 'text-[#009846] dark:text-emerald-400' : ($attState['can_check_out'] ? 'text-sky-700 dark:text-sky-300' : 'text-slate-400') }}">Check-Out</span>
                            @if($attState['has_checked_out'])
                                <i data-lucide="check-circle-2" class="w-4 h-4 text-[#009846] dark:text-emerald-400"></i>
                            @elseif($attState['can_check_out'])
                                <i data-lucide="log-out" class="w-4 h-4 text-sky-600 dark:text-sky-400"></i>
                            @else
                                <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400"></i>
                            @endif
                        </div>
                        <p class="text-sm font-extrabold font-mono mt-1 {{ $attState['has_checked_out'] ? 'text-slate-900 dark:text-white' : 'text-slate-400' }}">
                            {{ $attState['check_out_time'] ? $attState['check_out_time'] . ' WIB' : '--:--' }}
                        </p>
                        <p class="text-[10px] mt-0.5 {{ $attState['has_checked_out'] ? 'text-[#009846] dark:text-emerald-400 font-bold' : ($attState['can_check_out'] ? 'text-sky-700 dark:text-sky-300 font-bold' : 'text-slate-400') }}">
                            @if($attState['has_checked_out'])
                                Tercatat • {{ $attState['check_out_source'] ?? 'APP' }}
                            @elseif($attState['can_check_out'])
                                Terbuka untuk pulang
                            @else
                                Terkunci sblm masuk
                            @endif
                        </p>
                    </div>
                </div>

                @if($attState['status'] === 'completed')
                    <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-[#009846]/25 px-4 py-3 flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#009846] text-white flex items-center justify-center shrink-0">
                            <i data-lucide="badge-check" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-slate-900 dark:text-white">Presensi Hari Ini Selesai</p>
                            <p class="text-[11px] text-slate-600 dark:text-zinc-300 mt-0.5">
                                Masuk <span class="font-mono font-bold">{{ $attState['check_in_time'] }}</span> &bull; Pulang <span class="font-mono font-bold">{{ $attState['check_out_time'] }}</span> WIB
                            </p>
                        </div>
                    </div>
                @else
                    @php
                        $canClickInNow = $attState['can_check_in'] && $attState['allow_app_checkin'];
                        $canClickOutNow = $attState['can_check_out'] && $attState['allow_app_checkout'];
                    @endphp
                    @if($canClickInNow || $canClickOutNow)
                        <form method="POST" action="{{ route('pimpinan.check-in-out') }}" class="space-y-3">
                            @csrf
                            <input type="text" name="notes" maxlength="255"
                                   placeholder="{{ $canClickInNow ? 'Catatan masuk (mis. Dinas luar / Rapat yayasan)...' : 'Catatan pulang (opsional)...' }}"
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-[#009846] focus:outline-none">

                            @if($canClickInNow)
                                <div class="grid {{ $attState['allow_app_checkout'] ? 'grid-cols-5' : 'grid-cols-1' }} gap-2">
                                    <button type="submit" name="check_type" value="in"
                                            class="{{ $attState['allow_app_checkout'] ? 'col-span-3' : '' }} h-12 rounded-2xl bg-[#009846] hover:bg-[#007d3a] active:scale-[0.97] text-white text-xs font-extrabold flex items-center justify-center gap-2 shadow-md shadow-[#009846]/25 transition-all">
                                        <i data-lucide="log-in" class="w-4 h-4"></i>
                                        <span>Check-In Masuk</span>
                                    </button>
                                    @if($attState['allow_app_checkout'])
                                        <button type="button" disabled aria-disabled="true"
                                                class="col-span-2 h-12 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 dark:text-zinc-500 text-xs font-bold flex items-center justify-center gap-1.5 cursor-not-allowed">
                                            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                            <span>Check-Out</span>
                                        </button>
                                    @endif
                                </div>
                            @elseif($canClickOutNow)
                                <div class="grid {{ $attState['allow_app_checkin'] ? 'grid-cols-5' : 'grid-cols-1' }} gap-2">
                                    @if($attState['allow_app_checkin'])
                                        <button type="button" disabled aria-disabled="true"
                                                class="col-span-2 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-[#009846]/25 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold flex items-center justify-center gap-1.5 cursor-not-allowed">
                                            <i data-lucide="check" class="w-4 h-4"></i>
                                            <span>Sudah Masuk</span>
                                        </button>
                                    @endif
                                    <button type="submit" name="check_type" value="out"
                                            class="{{ $attState['allow_app_checkin'] ? 'col-span-3' : '' }} h-12 rounded-2xl bg-slate-900 dark:bg-white hover:bg-slate-800 active:scale-[0.97] text-white dark:text-slate-900 text-xs font-extrabold flex items-center justify-center gap-2 shadow-sm transition-all">
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Check-Out Pulang</span>
                                    </button>
                                </div>
                            @endif
                        </form>
                    @elseif($attState['has_checked_in'] && !$attState['allow_app_checkout'])
                        <div class="rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-[#009846]/25 px-4 py-3 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#009846] text-white flex items-center justify-center shrink-0">
                                <i data-lucide="check-circle-2" class="w-5 h-5"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white">Sudah Check-In ({{ $attState['check_in_time'] }} WIB)</p>
                                <p class="text-[11px] text-slate-600 dark:text-zinc-300 mt-0.5">
                                    Check-Out via aplikasi tidak aktif; silakan Check-Out di mesin absensi.
                                </p>
                            </div>
                        </div>
                    @elseif(!$attState['has_checked_in'] && !$attState['allow_app_checkin'] && $attState['allow_app_checkout'])
                        <div class="rounded-2xl bg-slate-50 dark:bg-zinc-800/70 border border-slate-200/80 dark:border-zinc-700 px-4 py-3 flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-slate-200 dark:bg-zinc-700 text-slate-600 dark:text-zinc-200 flex items-center justify-center shrink-0">
                                <i data-lucide="lock" class="w-5 h-5"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-slate-900 dark:text-white">Check-Out Terkunci (Belum Check-In)</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">
                                    Silakan Check-In melalui mesin ZKTeco terlebih dahulu agar tombol Check-Out aktif.
                                </p>
                            </div>
                        </div>
                    @endif
                @endif

                <p class="text-[11px] text-slate-400 dark:text-zinc-500 leading-relaxed">
                    @if($attState['allow_machine_attendance'])
                        Tap mesin ZKTeco di unit mana pun otomatis terhubung dengan status Check-In / Check-Out aplikasi.
                    @else
                        Mode absensi Anda diatur khusus melalui Aplikasi Portal (mesin ZKTeco dinonaktifkan).
                    @endif
                </p>
                @else
                <div class="grid grid-cols-3 gap-2.5">
                    <div class="rounded-2xl p-3 text-center border {{ $attState['has_checked_in'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200/80 dark:border-zinc-800' }}">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Masuk</span>
                        <span class="text-base font-extrabold font-mono {{ $attState['has_checked_in'] ? 'text-slate-900 dark:text-white' : 'text-slate-400' }} mt-1 block">{{ $jamMasuk }}</span>
                    </div>
                    <div class="rounded-2xl p-3 text-center border {{ $attState['has_checked_out'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#009846]/30' : 'bg-slate-50 dark:bg-zinc-950 border-slate-200/80 dark:border-zinc-800' }}">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Pulang</span>
                        <span class="text-base font-extrabold font-mono {{ $attState['has_checked_out'] ? 'text-slate-900 dark:text-white' : 'text-slate-400' }} mt-1 block">{{ $jamPulang }}</span>
                    </div>
                    <div class="rounded-2xl p-3 text-center border bg-slate-50 dark:bg-zinc-950 border-slate-200/80 dark:border-zinc-800">
                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Status</span>
                        <span class="text-xs font-extrabold {{ $statusTextColor }} mt-1.5 block truncate">{{ $statusText }}</span>
                    </div>
                </div>

                @if(empty($attState['allow_machine_attendance']))
                <p class="text-[11px] text-slate-400 dark:text-zinc-500 leading-relaxed">
                    Absensi mesin dan aplikasi saat ini dinonaktifkan oleh HRD.
                </p>
                @endif
                @endif

                @if(!empty($myReport))
                    <a href="{{ route('pimpinan.history') }}" class="block pt-3 border-t border-slate-100 dark:border-zinc-800 space-y-2.5 active:opacity-85 transition-opacity">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-bold text-slate-500 dark:text-zinc-400">Estimasi Uang Hadir</span>
                            <span class="font-extrabold font-mono text-xs text-[#009846] dark:text-emerald-400">Rp {{ number_format($heroBonus, 0, ',', '.') }}</span>
                        </div>
                        <div class="grid grid-cols-4 gap-2 text-center pt-0.5">
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Hadir</span>
                                <span class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $heroHadir }} Hr</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Terlambat</span>
                                <span class="text-xs font-extrabold text-amber-600 dark:text-amber-400">{{ $heroTerlambat }} Kali</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Izin</span>
                                <span class="text-xs font-extrabold text-sky-600 dark:text-sky-400">{{ $heroIzin }} Hr</span>
                            </div>
                            <div>
                                <span class="block text-[10px] text-slate-400 font-semibold">Alpa</span>
                                <span class="text-xs font-extrabold text-rose-600 dark:text-rose-400">{{ $heroAlpa }} Hr</span>
                            </div>
                        </div>
                    </a>
                @endif
            </section>

            <!-- QUICK SHORTCUTS -->
            <section class="grid grid-cols-4 gap-2">
                <a href="{{ route('pimpinan.leaves') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center">
                        <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Ajukan Izin</span>
                </a>
                <a href="{{ route('pimpinan.history') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                        <i data-lucide="clock" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Presensi</span>
                </a>
                <a href="{{ route('pimpinan.payslips') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                        <i data-lucide="wallet" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Slip Gaji</span>
                </a>
                <a href="{{ route('pimpinan.documents') }}" class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 flex flex-col items-center text-center gap-2 active:scale-95 transition-transform">
                    <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <i data-lucide="folder-open" class="w-4 h-4"></i>
                    </span>
                    <span class="text-[10px] font-bold text-slate-700 dark:text-zinc-200 leading-tight">Dokumen</span>
                </a>
            </section>

            <!-- JADWAL PIKET ENTRY CARD -->
            <a href="{{ route('pimpinan.pickets') }}" class="block bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 shadow-2xs active:scale-[0.99] transition-transform">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <i data-lucide="shield-check" class="w-5 h-5"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-800 dark:text-zinc-100">Jadwal Piket Unit</p>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                @if(!empty($todayPicket))
                                    Hari ini bertugas di {{ $todayPicket['area_name'] }}
                                @else
                                    Lihat jadwal piket &amp; pengajuan tukar piket
                                @endif
                            </p>
                        </div>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </div>
            </a>

            <!-- PENGUMUMAN TERBARU -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Pengumuman</h2>
                    <a href="{{ route('announcements.index') }}" class="inline-flex items-center gap-0.5 text-[11px] font-bold text-[#009846] dark:text-emerald-400">
                        <span>Semua</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                    </a>
                </div>
                <div class="space-y-2.5">
                    @forelse($latestAnnouncements ?? collect() as $ann)
                        @include('mobile.partials.announcement-card', ['ann' => $ann, 'compact' => true, 'canEdit' => false])
                    @empty
                        <div class="py-5 text-center space-y-1.5">
                            <span class="w-10 h-10 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                                <i data-lucide="megaphone" class="w-4 h-4"></i>
                            </span>
                            <p class="text-xs text-slate-400 dark:text-zinc-500">Belum ada pengumuman terbaru.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- TODAY TIMELINE LOGS -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Aktivitas Hari Ini</h3>
                    <span class="text-[10px] font-bold text-[#009846] dark:text-emerald-400">{{ $todayLogs->count() }} Log</span>
                </div>

                @forelse($todayLogs as $log)
                    <div class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $log->source === 'app' ? 'bg-[#009846]/15 text-[#009846] dark:text-emerald-400' : 'bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400' }}">
                                <i data-lucide="{{ $log->source === 'app' ? 'smartphone' : 'fingerprint' }}" class="w-4 h-4"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold font-mono text-slate-900 dark:text-white">{{ \Carbon\Carbon::parse($log->timestamp)->format('H:i:s') }} WIB</p>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                    {{ $log->source === 'app' ? ($log->check_type === 'out' ? 'Check-Out Aplikasi' : 'Check-In Aplikasi') : ('Mesin: ' . ($log->device?->name ?? 'ZKTeco')) }}
                                </p>
                                @if(!empty($log->notes))
                                    <p class="text-[10px] text-slate-400 italic truncate">{{ $log->notes }}</p>
                                @endif
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $log->source === 'app' ? 'bg-[#009846]/10 text-[#009846] dark:text-emerald-400' : 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300' }}">
                            {{ $log->source === 'app' ? 'APP' : 'MESIN' }}
                        </span>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-400 dark:text-zinc-500">
                        Belum ada tap mesin atau check-in aplikasi hari ini.
                    </div>
                @endforelse
            </section>
        @endif
    </div>
</x-mobile-layout>
