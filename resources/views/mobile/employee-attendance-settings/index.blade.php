<x-mobile-layout :title="'Absen Aplikasi Unit'" :subtitle="'Pengaturan darurat per unit'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4">

        @if(isset($errors) && $errors->any())
            <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 text-[11px] font-bold text-rose-700 dark:text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="p-3.5 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/60 text-[11px] text-slate-700 dark:text-zinc-300 leading-relaxed">
            Buka akses <strong class="text-slate-900 dark:text-white">Check-In / Check-Out</strong> di dashboard pegawai unit tertentu saat darurat (mis. pemadaman listrik). Semua pegawai aktif unit tersebut otomatis diizinkan tanpa selfie/GPS.
        </div>

        @foreach($unitCards as $card)
            @php
                $unit = $card['unit'];
                $setting = $card['setting'];
                $payload = $card['payload'];
                $isOpen = !empty($payload['is_open']);
                $isScheduled = !empty($payload['is_scheduled_future']);
                $initHours = $payload['duration_hours'] ? rtrim(rtrim((string) $payload['duration_hours'], '0'), '.') : '1';
            @endphp

            <section class="bg-white dark:bg-zinc-900 border {{ $isOpen ? 'border-emerald-400 dark:border-emerald-700' : 'border-slate-200/80 dark:border-zinc-800' }} rounded-3xl p-4 shadow-2xs space-y-3"
                     x-data="{
                        allowedMode: '{{ $setting?->allowed_mode ?: 'both' }}',
                        windowMode: '{{ $setting?->window_mode ?: 'duration' }}',
                        durationHours: '{{ $initHours }}',
                        startAt: '{{ $card['default_start'] }}',
                        endAt: '{{ $card['default_end'] }}',
                        notes: @js($setting?->notes ?? '')
                     }">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $unit->name }}</h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">Hari ini: In {{ $card['today_app_in'] }} &bull; Out {{ $card['today_app_out'] }}</p>
                    </div>
                    @if($isOpen)
                        <span class="px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[10px] font-extrabold uppercase">Dibuka</span>
                    @elseif($isScheduled)
                        <span class="px-2.5 py-1 rounded-full bg-sky-100 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 text-[10px] font-extrabold uppercase">Terjadwal</span>
                    @else
                        <span class="px-2.5 py-1 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 text-[10px] font-extrabold uppercase">Ditutup</span>
                    @endif
                </div>

                @if($isOpen || $isScheduled)
                    <div class="p-3 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 space-y-2 text-[11px]">
                        <div class="flex items-center justify-between font-bold text-emerald-800 dark:text-emerald-300">
                            <span>{{ $payload['mode_label'] }}</span>
                            @if($isOpen && $payload['remaining_minutes'] !== null)
                                <span class="font-mono">Sisa {{ $payload['remaining_minutes'] }} mnt</span>
                            @endif
                        </div>
                        <div class="text-slate-600 dark:text-zinc-300">
                            {{ $payload['start_at_formatted'] }} – {{ $payload['end_at_formatted'] }}
                        </div>
                        <form method="POST" action="{{ route('employee-attendance-settings.close', $unit->id) }}">
                            @csrf
                            <button type="submit" class="w-full h-9 rounded-xl bg-rose-600 text-white text-xs font-extrabold">
                                Tutup Akses Sekarang
                            </button>
                        </form>
                    </div>
                @endif

                <form method="POST" action="{{ route('employee-attendance-settings.open', $unit->id) }}" class="space-y-3 pt-1">
                    @csrf
                    <input type="hidden" name="allowed_mode" :value="allowedMode">
                    <div class="grid grid-cols-3 gap-1.5">
                        @foreach($modes as $mKey => $mLabel)
                            <button type="button" @click="allowedMode = '{{ $mKey }}'"
                                    :class="allowedMode === '{{ $mKey }}' ? 'bg-slate-900 text-white dark:bg-indigo-600' : 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'"
                                    class="py-2 px-1.5 rounded-xl text-[10.5px] font-extrabold text-center">
                                {{ $mKey === 'both' ? 'In & Out' : $mLabel }}
                            </button>
                        @endforeach
                    </div>

                    <input type="hidden" name="window_mode" :value="windowMode">
                    <div class="flex gap-1.5">
                        <button type="button" @click="windowMode = 'duration'"
                                :class="windowMode === 'duration' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'"
                                class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold">Durasi Jam</button>
                        <button type="button" @click="windowMode = 'schedule'"
                                :class="windowMode === 'schedule' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'"
                                class="px-2.5 py-1 rounded-lg text-[10.5px] font-bold">Jadwal Jam</button>
                    </div>

                    <div x-show="windowMode === 'duration'" class="space-y-2">
                        <div class="grid grid-cols-4 gap-1.5">
                            @foreach(['0.5' => '30 Mnt', '1' => '1 Jam', '2' => '2 Jam', '3' => '3 Jam'] as $hVal => $hLabel)
                                <button type="button" @click="durationHours = '{{ $hVal }}'"
                                        :class="String(durationHours) === '{{ $hVal }}' ? 'bg-emerald-600 text-white' : 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300'"
                                        class="h-8 rounded-xl text-[11px] font-bold">{{ $hLabel }}</button>
                            @endforeach
                        </div>
                        <input type="number" name="duration_hours" x-model="durationHours" min="0.25" max="168" step="0.25"
                               :required="windowMode === 'duration'"
                               class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-mono font-bold">
                    </div>

                    <div x-show="windowMode === 'schedule'" x-cloak class="space-y-2">
                        <input type="datetime-local" name="start_at" x-model="startAt" :required="windowMode === 'schedule'"
                               class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-mono">
                        <input type="datetime-local" name="end_at" x-model="endAt" :required="windowMode === 'schedule'"
                               class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-mono">
                    </div>

                    <input type="text" name="notes" x-model="notes" maxlength="255" placeholder="Catatan opsional (mis: Mati listrik)"
                           class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs">

                    <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-extrabold">
                        {{ ($isOpen || $isScheduled) ? 'Simpan / Perbarui Jadwal' : 'Buka Akses Unit' }}
                    </button>
                </form>
            </section>
        @endforeach
    </div>
</x-mobile-layout>
