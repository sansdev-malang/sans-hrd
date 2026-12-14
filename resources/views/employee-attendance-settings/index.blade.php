<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">

        <!-- HEADER -->
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div class="flex flex-col gap-0.5">
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50 font-nasalization">
                    Setting Absensi Pegawai (Aplikasi Unit)
                </h2>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                    Buka atau tutup akses Check-In &amp; Check-Out melalui portal aplikasi secara independen untuk setiap unit sekolah (mis. saat pemadaman listrik).
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-[11px] font-semibold text-slate-600 dark:text-slate-300 shadow-2xs">
                    <i data-lucide="clock" class="w-3.5 h-3.5 text-indigo-500"></i>
                    <span>{{ $now->translatedFormat('l, d M Y • H:i') }} WIB</span>
                </span>
            </div>
        </section>

        @if(isset($errors) && $errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 text-xs text-rose-700 dark:text-rose-300 font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- INFO BANNER -->
        <div class="p-3.5 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/25 border border-indigo-200/80 dark:border-indigo-800/50 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 mt-0.5">
                <i data-lucide="shield-check" class="w-4 h-4"></i>
            </div>
            <div class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                <span class="font-bold text-slate-900 dark:text-white">Cara Kerja Mode Darurat Unit:</span>
                Saat jendela dibuka untuk suatu unit, tombol <span class="font-semibold">Check-In / Check-Out</span> otomatis muncul di <span class="font-semibold">Dashboard pegawai</span> unit tersebut (tanpa selfie &amp; GPS) untuk seluruh pegawai aktif unit, termasuk yang biasanya hanya absen di mesin. Jika sebelumnya pegawai sudah tap masuk di mesin fisik pada pagi hari, memilih mode <span class="font-semibold">Check-Out Saja</span> tetap bisa dipakai untuk absen pulang.
            </div>
        </div>

        <!-- UNIT CARDS GRID -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            @forelse($unitCards as $card)
                @php
                    /** @var \App\Models\SchoolUnit $unit */
                    $unit = $card['unit'];
                    $setting = $card['setting'];
                    $payload = $card['payload'];
                    $isOpen = !empty($payload['is_open']);
                    $isScheduled = !empty($payload['is_scheduled_future']);
                    $isExpired = !empty($payload['is_expired']);
                    $isActiveFlag = !empty($payload['is_active']);
                    $initMode = old('allowed_mode') ?: ($payload['allowed_mode'] ?? 'both');
                    $initWindowMode = $payload['window_mode'] ?? 'duration';
                    $initHours = $payload['duration_hours'] ? rtrim(rtrim((string) $payload['duration_hours'], '0'), '.') : '1';
                @endphp

                <div class="bg-white dark:bg-slate-900 border {{ $isOpen ? 'border-emerald-300 dark:border-emerald-700/80 ring-2 ring-emerald-500/15' : ($isScheduled ? 'border-sky-300 dark:border-sky-800/70' : 'border-slate-200 dark:border-slate-800') }} rounded-2xl shadow-sm flex flex-col justify-between overflow-hidden"
                     x-data="{
                        allowedMode: '{{ $setting?->allowed_mode ?: 'both' }}',
                        windowMode: '{{ $setting?->window_mode ?: 'duration' }}',
                        durationHours: '{{ $initHours }}',
                        startAt: '{{ $card['default_start'] }}',
                        endAt: '{{ $card['default_end'] }}',
                        notes: @js($setting?->notes ?? '')
                     }">
                    <div>
                        <!-- CARD HEADER -->
                        <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex items-start justify-between gap-3 {{ $isOpen ? 'bg-emerald-50/60 dark:bg-emerald-950/20' : '' }}">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wider bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900">
                                        {{ $unit->code ?: strtoupper(substr($unit->name, 0, 4)) }}
                                    </span>
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-50">{{ $unit->name }}</h3>
                                </div>
                                <div class="flex items-center gap-3 mt-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span>Hari ini App In: <strong class="text-slate-800 dark:text-slate-200">{{ $card['today_app_in'] }}</strong></span>
                                    <span>&bull;</span>
                                    <span>App Out: <strong class="text-slate-800 dark:text-slate-200">{{ $card['today_app_out'] }}</strong></span>
                                </div>
                            </div>

                            @if($isOpen)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 text-[10px] font-extrabold uppercase tracking-wide shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                                    Dibuka
                                </span>
                            @elseif($isScheduled)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-sky-100 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 text-[10px] font-extrabold uppercase tracking-wide shrink-0">
                                    <i data-lucide="calendar-clock" class="w-3 h-3"></i>
                                    Terjadwal
                                </span>
                            @elseif($isExpired)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 text-[10px] font-extrabold uppercase tracking-wide shrink-0">
                                    <i data-lucide="clock-alert" class="w-3 h-3"></i>
                                    Berakhir
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-extrabold uppercase tracking-wide shrink-0">
                                    <i data-lucide="lock" class="w-3 h-3"></i>
                                    Ditutup
                                </span>
                            @endif
                        </div>

                        <!-- ACTIVE WINDOW SUMMARY -->
                        @if($isOpen || $isScheduled)
                            <div class="mx-4 mt-4 p-3 rounded-xl {{ $isOpen ? 'bg-emerald-50/80 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60' : 'bg-sky-50/80 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/60' }} space-y-2">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold {{ $isOpen ? 'text-emerald-800 dark:text-emerald-300' : 'text-sky-800 dark:text-sky-300' }}">
                                        Mode: {{ $payload['mode_label'] }}
                                    </span>
                                    @if($isOpen && $payload['remaining_minutes'] !== null)
                                        @php
                                            $remMin = (int) $payload['remaining_minutes'];
                                            $remText = $remMin >= 60
                                                ? floor($remMin / 60) . 'j ' . ($remMin % 60) . 'm'
                                                : $remMin . ' mnt';
                                        @endphp
                                        <span class="px-2 py-0.5 rounded-md bg-white/80 dark:bg-slate-900/80 text-[10px] font-extrabold font-mono text-emerald-700 dark:text-emerald-300">
                                            Sisa {{ $remText }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                    <div>Mulai: <strong class="font-mono">{{ $payload['start_at_formatted'] ?: '-' }}</strong></div>
                                    <div>Tutup: <strong class="font-mono">{{ $payload['end_at_formatted'] ?: 'Tanpa batas' }}</strong></div>
                                    @if(!empty($payload['notes']))
                                        <div class="pt-0.5 text-slate-500 dark:text-slate-400 italic">"{{ $payload['notes'] }}"</div>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('employee-attendance-settings.close', $unit->id) }}" class="pt-1">
                                    @csrf
                                    <button type="submit"
                                            class="w-full h-8 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                        <i data-lucide="power-off" class="w-3.5 h-3.5"></i>
                                        Tutup Akses Sekarang
                                    </button>
                                </form>
                            </div>
                        @elseif($isExpired && !empty($payload['end_at_formatted']))
                            <div class="mx-4 mt-4 p-2.5 rounded-xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-800/50 text-[11px] text-amber-800 dark:text-amber-300">
                                Sesi terakhir ({{ $payload['mode_label'] }}) otomatis berakhir pada <strong class="font-mono">{{ $payload['end_at_formatted'] }}</strong>.
                            </div>
                        @endif

                        <!-- SETTING FORM -->
                        <form method="POST" action="{{ route('employee-attendance-settings.open', $unit->id) }}" class="p-4 space-y-3.5">
                            @csrf

                            <!-- Mode Buttons -->
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                                    Tombol yang Dibuka di Akun Pegawai
                                </label>
                                <input type="hidden" name="allowed_mode" :value="allowedMode">
                                <div class="grid grid-cols-3 gap-1.5">
                                    @foreach($modes as $mKey => $mLabel)
                                        <button type="button"
                                                @click="allowedMode = '{{ $mKey }}'"
                                                :class="allowedMode === '{{ $mKey }}'
                                                    ? 'bg-slate-900 text-white border-slate-900 dark:bg-indigo-600 dark:border-indigo-600'
                                                    : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100 dark:bg-slate-950 dark:text-slate-300 dark:border-slate-800 dark:hover:bg-slate-800'"
                                                class="px-2 py-2 rounded-lg border text-[11px] font-bold transition-colors cursor-pointer text-center leading-tight">
                                            {{ $mKey === 'both' ? 'Check-In & Out' : $mLabel }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Window Type Toggle -->
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1.5">
                                    Durasi / Waktu Buka
                                </label>
                                <input type="hidden" name="window_mode" :value="windowMode">
                                <div class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 mb-2.5">
                                    <button type="button" @click="windowMode = 'duration'"
                                            :class="windowMode === 'duration' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400'"
                                            class="h-7 rounded-lg text-[11px] font-bold transition-all cursor-pointer">
                                        Berapa Jam (Dari Skrg)
                                    </button>
                                    <button type="button" @click="windowMode = 'schedule'"
                                            :class="windowMode === 'schedule' ? 'bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-2xs' : 'text-slate-500 dark:text-slate-400'"
                                            class="h-7 rounded-lg text-[11px] font-bold transition-all cursor-pointer">
                                        Jam Buka &amp; Tutup
                                    </button>
                                </div>

                                <!-- Duration Inputs -->
                                <div x-show="windowMode === 'duration'" class="space-y-2">
                                    <div class="grid grid-cols-4 gap-1.5">
                                        @foreach(['0.5' => '30 Mnt', '1' => '1 Jam', '2' => '2 Jam', '3' => '3 Jam'] as $hVal => $hLabel)
                                            <button type="button"
                                                    @click="durationHours = '{{ $hVal }}'"
                                                    :class="String(durationHours) === '{{ $hVal }}'
                                                        ? 'bg-emerald-600 text-white border-emerald-600'
                                                        : 'bg-white dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-800 hover:bg-slate-50'"
                                                    class="h-8 rounded-lg border text-[11px] font-bold cursor-pointer transition-colors">
                                                {{ $hLabel }}
                                            </button>
                                        @endforeach
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="number" name="duration_hours" x-model="durationHours"
                                               min="0.25" max="168" step="0.25"
                                               :required="windowMode === 'duration'"
                                               class="flex-1 h-9 px-3 text-xs font-mono font-bold bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                        <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 shrink-0">Jam dari sekarang</span>
                                    </div>
                                </div>

                                <!-- Schedule Inputs -->
                                <div x-show="windowMode === 'schedule'" x-cloak class="space-y-2">
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mb-0.5">Dibuka Pada (WIB)</label>
                                        <input type="datetime-local" name="start_at" x-model="startAt"
                                               :required="windowMode === 'schedule'"
                                               class="w-full h-9 px-3 text-xs font-mono bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-semibold text-slate-500 dark:text-slate-400 mb-0.5">Ditutup Pada (WIB)</label>
                                        <input type="datetime-local" name="end_at" x-model="endAt"
                                               :required="windowMode === 'schedule'"
                                               class="w-full h-9 px-3 text-xs font-mono bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                                    </div>
                                </div>
                            </div>

                            <!-- Notes -->
                            <div>
                                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">
                                    Catatan / Alasan (Opsional)
                                </label>
                                <input type="text" name="notes" x-model="notes" maxlength="255"
                                       placeholder="Misal: Mati listrik / Mesin bermasalah..."
                                       class="w-full h-9 px-3 text-xs bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                            </div>

                            <button type="submit"
                                    class="w-full h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold flex items-center justify-center gap-2 shadow-sm transition-colors cursor-pointer">
                                <i data-lucide="unlock" class="w-4 h-4"></i>
                                <span>{{ ($isOpen || $isScheduled) ? 'Simpan / Perbarui Jadwal Buka' : 'Buka Akses Absensi Unit' }}</span>
                            </button>
                        </form>
                    </div>

                    @if($card['updated_at_human'])
                        <div class="px-4 py-2.5 bg-slate-50/70 dark:bg-slate-950/60 border-t border-slate-100 dark:border-slate-800 text-[10px] text-slate-400 flex items-center justify-between gap-2">
                            <span>Diperbarui: {{ $card['updated_at_human'] }}</span>
                            @if($card['updated_by_name'])
                                <span class="truncate font-semibold">{{ $card['updated_by_name'] }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="col-span-full p-8 text-center bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl text-xs text-slate-500">
                    Belum ada Unit Sekolah eksternal aktif yang terdaftar di menu Integrasi API Unit.
                </div>
            @endforelse
        </section>

        <!-- TODAY APP ATTENDANCE LOGS -->
        <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-4 py-3.5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Log Absensi Aplikasi Unit Hari Ini</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Menampilkan hingga 15 absensi terbaru yang dikirim dari dashboard pegawai unit hari ini.</p>
                </div>
                <a href="{{ route('raw-attendance-logs.index') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline shrink-0">
                    Lihat Semua Log &rarr;
                </a>
            </div>
            @if($recentAppLogs->isEmpty())
                <div class="p-6 text-center text-xs text-slate-400">Belum ada pegawai unit yang melakukan absensi melalui aplikasi hari ini.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-950/70 border-b border-slate-100 dark:border-slate-800 text-[10px] uppercase text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="px-4 py-2.5 font-bold">Waktu</th>
                                <th class="px-4 py-2.5 font-bold">Unit</th>
                                <th class="px-4 py-2.5 font-bold">Nama Pegawai</th>
                                <th class="px-4 py-2.5 font-bold">Jenis</th>
                                <th class="px-4 py-2.5 font-bold">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @foreach($recentAppLogs as $log)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                    <td class="px-4 py-2.5 font-mono font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($log->timestamp)->format('H:i:s') }} WIB
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-700 dark:text-slate-200">
                                            {{ $log->schoolUnit?->name ?? ('Unit #' . $log->school_unit_id) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-slate-100">{{ $log->local_name ?: '-' }}</td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        @if($log->check_type === 'in')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">Check-In</span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[10px] font-bold">Check-Out</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-slate-500 dark:text-slate-400">{{ $log->notes ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

    </div>
</x-admin-layout>
