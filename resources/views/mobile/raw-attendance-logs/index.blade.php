<x-mobile-layout :title="'Log Absensi Mentah'" :subtitle="'Data Raw ZKTeco & Portal'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{ showAdd: false }">
        <!-- SEARCH & FILTER -->
        <form method="GET" action="{{ route('raw-attendance-logs.index') }}" class="space-y-2">
            <div class="flex gap-2">
                <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama atau UID..."
                       class="flex-1 h-11 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800">
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="date" name="start_date" value="{{ $startDate }}" class="h-10 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
                <input type="date" name="end_date" value="{{ $endDate }}" class="h-10 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            </div>
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                <select name="unit_id" onchange="this.form.submit()" class="h-9 px-3 rounded-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-[11px] font-bold">
                    <option value="">Semua Unit</option>
                    @foreach($schoolUnits as $unit)
                        <option value="{{ $unit->id }}" {{ (string) $unitId === (string) $unit->id ? 'selected' : '' }}>{{ $unit->name }}</option>
                    @endforeach
                </select>
                <a href="{{ route('raw-attendance-logs.export', request()->query()) }}" data-no-loader
                   class="px-3.5 h-9 rounded-full bg-teal-600 text-white text-[11px] font-extrabold flex items-center gap-1 shrink-0">
                    <i data-lucide="file-down" class="w-3.5 h-3.5"></i> Ekspor
                </a>
                <button type="button" @click="showAdd = true"
                        class="px-3.5 h-9 rounded-full bg-[#009846] text-white text-[11px] font-extrabold flex items-center gap-1 shrink-0">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Manual
                </button>
            </div>
        </form>

        <!-- LOG LIST -->
        <div class="space-y-2">
            @forelse($logs as $log)
                @php
                    $stateLabel = match((int)$log->state) {
                        0 => 'Check-In',
                        1 => 'Check-Out',
                        2 => 'Break-Out',
                        3 => 'Break-In',
                        4 => 'Overtime-In',
                        5 => 'Overtime-Out',
                        15, 255 => 'Otomatis',
                        default => 'Auto (' . $log->state . ')'
                    };
                    $typeLabel = match((int)$log->type) {
                        0 => 'Password',
                        1, 15, 255 => 'Wajah',
                        4 => 'Kartu RFID',
                        default => 'Sensor (' . $log->type . ')'
                    };
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">
                                {{ $employeeMap[$log->uid] ?? 'Tidak Dikenal' }}
                            </h3>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold">
                                {{ $stateLabel }}
                            </span>
                        </div>
                        <p class="text-[11px] font-mono text-slate-500">{{ $log->timestamp }} • UID: {{ $log->uid }}</p>
                        <p class="text-[10px] text-slate-400">
                            {{ $typeLabel }} • {{ $log->source === 'app' ? 'Aplikasi Portal' : ($log->device->name ?? 'Mesin') }}
                        </p>
                    </div>
                    <form method="POST" action="{{ route('raw-attendance-logs.destroy', $log->id) }}" onsubmit="return confirm('Hapus log absensi ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center shrink-0">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </form>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Belum ada log absensi.
                </div>
            @endforelse
        </div>

        @if($logs->hasPages())
            <div>{{ $logs->appends(request()->query())->links() }}</div>
        @endif

        <!-- ADD MANUAL LOG SHEET -->
        <template x-teleport="body">
            <div x-show="showAdd" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showAdd = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 space-y-3 safe-pb">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Tambah Log Manual</h3>
                    <form method="POST" action="{{ route('raw-attendance-logs.store') }}" class="space-y-3">
                        @csrf
                        <select name="zkteco_device_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                            <option value="">-- Pilih Mesin Sumber --</option>
                            @foreach($devices ?? [] as $dev)
                                <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->sn ?? $dev->ip_address }})</option>
                            @endforeach
                        </select>
                        <select name="uid" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                            <option value="">-- Pilih Pegawai --</option>
                            @foreach($employees ?? [] as $emp)
                                <option value="{{ $emp['fingerprint_uid'] ?? $emp['id'] }}">{{ $emp['name'] ?? '-' }} ({{ $emp['unit_name'] ?? '-' }})</option>
                            @endforeach
                        </select>
                        <input type="datetime-local" name="timestamp" required value="{{ now()->format('Y-m-d\TH:i') }}"
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        <div class="grid grid-cols-2 gap-2">
                            <select name="state" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                                <option value="0">Check-In</option>
                                <option value="1">Check-Out</option>
                                <option value="255">Otomatis</option>
                            </select>
                            <select name="type" class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                                <option value="1">Wajah</option>
                                <option value="4">Kartu RFID</option>
                                <option value="0">Password</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Log</button>
                    </form>
                </div>
            </div>
        </template>
    </div>
</x-mobile-layout>
