<x-mobile-layout :title="'Log Absensi'" :subtitle="'Data ZKTeco & Portal'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="mobileRawAttendanceLogs()">
        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs">
                <ul class="list-disc list-inside space-y-0.5 font-semibold">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- SEARCH & FILTER -->
        <form method="GET" action="{{ route('raw-attendance-logs.index') }}" class="space-y-2">
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau UID..."
                           class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
                </div>
                <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <select name="unit_id" x-model="filterUnitId" @change="filterPosition = ''"
                        class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="">Semua Unit</option>
                    @foreach($schoolUnits as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                    @endforeach
                </select>
                <select name="position" x-model="filterPosition"
                        class="h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold">
                    <option value="">Semua Jabatan</option>
                    <template x-for="pos in filterPositionsList" :key="pos">
                        <option :value="pos" x-text="pos" :selected="filterPosition === pos"></option>
                    </template>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label for="raw-start-date" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500 mb-1">Dari Tanggal</label>
                    <input id="raw-start-date" type="date" name="start_date" value="{{ $startDate }}"
                           class="w-full h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100 focus:outline-none focus:border-[#009846]">
                </div>
                <div>
                    <label for="raw-end-date" class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500 mb-1">Sampai Tanggal</label>
                    <input id="raw-end-date" type="date" name="end_date" value="{{ $endDate }}"
                           class="w-full h-11 px-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100 focus:outline-none focus:border-[#009846]">
                </div>
            </div>
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                <button type="submit" class="px-3.5 h-9 rounded-full bg-slate-900 dark:bg-white text-white dark:text-slate-900 text-[11px] font-extrabold shrink-0">
                    Terapkan Filter
                </button>
                <span data-ajax-sync="export-reset" class="contents">
                @if($search || $unitId || $position || $startDate || $endDate)
                    <a href="{{ route('raw-attendance-logs.index') }}" data-ajax-link
                       class="px-3 h-9 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[11px] font-bold flex items-center shrink-0">
                        Reset
                    </a>
                @endif
                <a href="{{ route('raw-attendance-logs.export', request()->query()) }}" data-no-loader
                   class="px-3.5 h-9 rounded-full bg-teal-600 text-white text-[11px] font-extrabold flex items-center gap-1 shrink-0">
                    <i data-lucide="file-down" class="w-3.5 h-3.5"></i> Ekspor
                </a>
                </span>
                <button type="button" @click="showImport = true"
                        class="px-3.5 h-9 rounded-full bg-blue-600 text-white text-[11px] font-extrabold flex items-center gap-1 shrink-0">
                    <i data-lucide="file-up" class="w-3.5 h-3.5"></i> Import
                </button>
                <button type="button" @click="openAdd()"
                        class="px-3.5 h-9 rounded-full bg-[#009846] text-white text-[11px] font-extrabold flex items-center gap-1 shrink-0">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Manual
                </button>
            </div>
        </form>

        <!-- LOG LIST -->
        <div data-ajax-results class="space-y-2.5">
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
                        3 => 'Sidik Jari',
                        4 => 'Kartu RFID',
                        default => 'Sensor (' . $log->type . ')'
                    };
                    $logPayload = [
                        'id' => $log->id,
                        'uid' => $log->uid,
                        'zkteco_device_id' => $log->zkteco_device_id,
                        'timestamp' => (string) $log->timestamp,
                        'state' => (int) $log->state,
                        'type' => (int) $log->type,
                        'local_name' => $log->local_name,
                    ];
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 shadow-2xs flex items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1 flex-1">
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
                            @if($log->local_name)
                                • {{ $log->local_name }}
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" @click="openEdit({{ Js::from($logPayload) }})"
                                class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 flex items-center justify-center"
                                aria-label="Edit Log">
                            <i data-lucide="pencil" class="w-4 h-4"></i>
                        </button>
                        <button type="button" @click="openDelete({{ Js::from(['id' => $log->id, 'name' => $employeeMap[$log->uid] ?? ('UID: ' . $log->uid), 'timestamp' => (string) $log->timestamp]) }})"
                                class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center"
                                aria-label="Hapus Log">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                        </button>
                    </div>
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
        </div>

        <!-- ADD MANUAL LOG SHEET -->
        <template x-teleport="body">
            <div x-show="showAdd" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showAdd = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 pb-8 space-y-3 max-h-[90vh] overflow-y-auto safe-pb-nav">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Tambah Log Manual</h3>
                        <button type="button" @click="showAdd = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('raw-attendance-logs.store') }}" class="space-y-3 text-xs"
                          @submit="if(!String(createUid || '').trim()){ $event.preventDefault(); createErr = 'Pilih pegawai terlebih dahulu.'; }">
                        @csrf
                        <input type="hidden" name="uid" :value="createUid">

                        <!-- FILTER PEGAWAI BERDASARKAN UNIT & JABATAN -->
                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 space-y-2">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Filter Pegawai</p>
                            <div class="grid grid-cols-2 gap-2">
                                <select x-model="createUnit" @change="createPosition = ''"
                                        class="h-10 px-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="">Semua Unit</option>
                                    @foreach($schoolUnits as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                <select x-model="createPosition"
                                        class="h-10 px-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="">Semua Jabatan</option>
                                    <template x-for="pos in createPositionsList" :key="pos">
                                        <option :value="pos" x-text="pos"></option>
                                    </template>
                                </select>
                            </div>
                            <input type="text" x-model="createSearch" placeholder="Cari nama atau UID..."
                                   class="w-full h-10 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700">
                            <div class="max-h-48 overflow-y-auto rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 divide-y divide-slate-100 dark:divide-zinc-800">
                                <template x-for="emp in filteredCreateEmployees" :key="emp.unit_id + '-' + emp.id + '-' + emp.zkteco_uid">
                                    <button type="button"
                                            @click="createUid = emp.zkteco_uid; createLabel = `${emp.name} (UID: ${emp.zkteco_uid})`; createErr = '';"
                                            :class="String(createUid) === String(emp.zkteco_uid) ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846]' : 'text-slate-700 dark:text-zinc-200'"
                                            class="w-full px-3 py-2 text-left flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-bold truncate" x-text="emp.name"></p>
                                            <p class="text-[10px] text-slate-400 truncate" x-text="`${emp.unit_name || '-'} • ${emp.position || emp.subject_position || '-'} • UID: ${emp.zkteco_uid}`"></p>
                                        </div>
                                        <span x-show="String(createUid) === String(emp.zkteco_uid)" class="text-[10px] font-extrabold shrink-0">Dipilih</span>
                                    </button>
                                </template>
                                <div x-show="filteredCreateEmployees.length === 0" class="p-3 text-center text-[11px] text-slate-400">
                                    Pegawai dengan UID mesin tidak ditemukan.
                                </div>
                            </div>
                            <div class="flex items-center justify-between text-[10px] text-slate-500">
                                <span x-text="createLabel ? 'Terpilih: ' + createLabel : 'Belum ada pegawai dipilih'"></span>
                                <span x-text="filteredCreateEmployees.length + ' pegawai'"></span>
                            </div>
                            <p x-show="createErr" x-cloak x-text="createErr" class="text-[11px] font-bold text-rose-600"></p>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Mesin Sumber *</label>
                            <select name="zkteco_device_id" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-bold">
                                <option value="">-- Pilih Mesin Sumber --</option>
                                @foreach($devices ?? [] as $dev)
                                    <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->sn ?? $dev->ip_address }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Waktu Absen *</label>
                            <input type="datetime-local" name="timestamp" required value="{{ now()->format('Y-m-d\TH:i') }}"
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Status Kehadiran</label>
                                <select name="state" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="0">Check-In (Masuk)</option>
                                    <option value="1">Check-Out (Pulang)</option>
                                    <option value="2">Break-Out</option>
                                    <option value="3">Break-In</option>
                                    <option value="4">Overtime-In</option>
                                    <option value="5">Overtime-Out</option>
                                    <option value="255">Otomatis</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Metode Verifikasi</label>
                                <select name="type" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="15">Wajah</option>
                                    <option value="3">Sidik Jari</option>
                                    <option value="4">Kartu RFID</option>
                                    <option value="0">Password (PIN)</option>
                                    <option value="255">Wajah (API)</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Nama Lokal di Mesin (Opsional)</label>
                            <input type="text" name="local_name" placeholder="misal: Hadi"
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        </div>

                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Log</button>
                    </form>
                </div>
            </div>
        </template>

        <!-- EDIT LOG SHEET -->
        <template x-teleport="body">
            <div x-show="showEdit" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showEdit = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 pb-8 space-y-3 max-h-[90vh] overflow-y-auto safe-pb-nav">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Edit Log Absensi</h3>
                        <button type="button" @click="showEdit = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <form method="POST" :action="editId ? `{{ url('raw-attendance-logs') }}/${editId}` : '#'" class="space-y-3 text-xs"
                          @submit="if(!String(editUid || '').trim()){ $event.preventDefault(); editErr = 'Pilih pegawai terlebih dahulu.'; }">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="uid" :value="editUid">

                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 space-y-2">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Pegawai (<span class="text-[#009846]" x-text="editLabel"></span>)</p>
                            <div class="grid grid-cols-2 gap-2">
                                <select x-model="editUnit" @change="editPosition = ''"
                                        class="h-10 px-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="">Semua Unit</option>
                                    @foreach($schoolUnits as $unit)
                                        <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                    @endforeach
                                </select>
                                <select x-model="editPosition"
                                        class="h-10 px-2.5 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="">Semua Jabatan</option>
                                    <template x-for="pos in editPositionsList" :key="pos">
                                        <option :value="pos" x-text="pos"></option>
                                    </template>
                                </select>
                            </div>
                            <input type="text" x-model="editSearch" placeholder="Cari ganti pegawai atau UID..."
                                   class="w-full h-10 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700">
                            <div class="max-h-40 overflow-y-auto rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 divide-y divide-slate-100 dark:divide-zinc-800">
                                <template x-for="emp in filteredEditEmployees" :key="emp.unit_id + '-' + emp.id + '-' + emp.zkteco_uid">
                                    <button type="button"
                                            @click="editUid = emp.zkteco_uid; editLabel = `${emp.name} (UID: ${emp.zkteco_uid})`; editErr = '';"
                                            :class="String(editUid) === String(emp.zkteco_uid) ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846]' : 'text-slate-700 dark:text-zinc-200'"
                                            class="w-full px-3 py-2 text-left flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-bold truncate" x-text="emp.name"></p>
                                            <p class="text-[10px] text-slate-400 truncate" x-text="`${emp.unit_name || '-'} • ${emp.position || emp.subject_position || '-'} • UID: ${emp.zkteco_uid}`"></p>
                                        </div>
                                        <span x-show="String(editUid) === String(emp.zkteco_uid)" class="text-[10px] font-extrabold shrink-0">Dipilih</span>
                                    </button>
                                </template>
                            </div>
                            <p x-show="editErr" x-cloak x-text="editErr" class="text-[11px] font-bold text-rose-600"></p>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Mesin Sumber *</label>
                            <select name="zkteco_device_id" x-model="editDeviceId" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-bold">
                                <option value="">-- Pilih Mesin Sumber --</option>
                                @foreach($devices ?? [] as $dev)
                                    <option value="{{ $dev->id }}">{{ $dev->name }} ({{ $dev->sn ?? $dev->ip_address }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Waktu Absen *</label>
                            <input type="datetime-local" name="timestamp" x-model="editTimestamp" required
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Status Kehadiran</label>
                                <select name="state" x-model="editState" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="0">Check-In (Masuk)</option>
                                    <option value="1">Check-Out (Pulang)</option>
                                    <option value="2">Break-Out</option>
                                    <option value="3">Break-In</option>
                                    <option value="4">Overtime-In</option>
                                    <option value="5">Overtime-Out</option>
                                    <option value="15">Otomatis (Sensor)</option>
                                    <option value="255">Otomatis</option>
                                    <option x-show="editState !== '' && !['0','1','2','3','4','5','15','255'].includes(String(editState))" :value="editState" x-text="'Auto (' + editState + ')'"></option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Metode Verifikasi</label>
                                <select name="type" x-model="editType" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-bold">
                                    <option value="15">Wajah</option>
                                    <option value="1">Wajah (Mesin)</option>
                                    <option value="3">Sidik Jari</option>
                                    <option value="4">Kartu RFID</option>
                                    <option value="0">Password (PIN)</option>
                                    <option value="255">Wajah (API)</option>
                                    <option x-show="editType !== '' && !['0','1','3','4','15','255'].includes(String(editType))" :value="editType" x-text="'Sensor (' + editType + ')'"></option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Nama Lokal di Mesin (Opsional)</label>
                            <input type="text" name="local_name" x-model="editLocalName" placeholder="misal: Hadi"
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
                        </div>

                        <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        </template>

        <!-- IMPORT EXCEL SHEET -->
        <template x-teleport="body">
            <div x-show="showImport" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showImport = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 pb-8 space-y-4 safe-pb-nav">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Import Log Excel</h3>
                        <button type="button" @click="showImport = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <a href="{{ route('raw-attendance-logs.template') }}" data-no-loader
                       class="w-full h-10 rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 text-xs font-extrabold flex items-center justify-center gap-2">
                        <i data-lucide="download" class="w-4 h-4"></i> Download Template &amp; Referensi UID
                    </a>
                    <form method="POST" action="{{ route('raw-attendance-logs.import') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">File Excel (.xlsx, .xls) <span class="text-rose-500">*</span></label>
                            <label for="rawLogImportFile"
                                   :class="importFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                      :class="importFileName ? 'bg-[#009846] text-white' : 'bg-blue-500/12 text-blue-600 dark:text-blue-400'">
                                    <i data-lucide="file-spreadsheet" class="w-5 h-5"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="importFileName || 'Ketuk untuk pilih file Excel'"></p>
                                    <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="importFileSize ? ('Ukuran: ' + importFileSize + ' • Siap diimport') : 'Format .xlsx atau .xls sesuai template'"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="importFileName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="rawLogImportFile" type="file" name="file" accept=".xlsx,.xls" required
                                   @change="const f = $event.target.files?.[0]; importFileName = f ? f.name : ''; importFileSize = f ? (f.size < 1048576 ? Math.max(1, Math.round(f.size / 1024)) + ' KB' : (f.size / 1048576).toFixed(2) + ' MB') : '';"
                                   class="sr-only">
                        </div>
                        <button type="submit" class="w-full h-11 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold transition">Import Data</button>
                    </form>
                </div>
            </div>
        </template>
        <!-- DELETE CONFIRMATION SHEET -->
        <template x-teleport="body">
            <div x-show="showDelete" x-cloak class="fixed inset-0 z-[95] flex items-end justify-center bg-slate-950/55 backdrop-blur-xs" @click.self="showDelete = false">
                <div class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl border-t border-slate-200 dark:border-zinc-800 p-5 pb-8 space-y-4 safe-pb-nav">
                    <div class="w-10 h-1 bg-slate-300 dark:bg-zinc-700 rounded-full mx-auto"></div>
                    <div class="space-y-1">
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Hapus Log Absensi?</h3>
                        <p class="text-xs text-slate-500 dark:text-zinc-400">
                            Data log untuk <strong class="text-slate-800 dark:text-zinc-200" x-text="deleteTarget?.name || '-'"></strong>
                            (<span class="font-mono" x-text="deleteTarget?.timestamp || '-'"></span>) akan dihapus permanen.
                        </p>
                    </div>
                    <form method="POST" :action="deleteTarget ? `{{ url('raw-attendance-logs') }}/${deleteTarget.id}` : '#'" class="grid grid-cols-2 gap-2.5">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="showDelete = false"
                                class="h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs text-slate-700 dark:text-slate-200">
                            Batal
                        </button>
                        <button type="submit"
                                class="h-11 rounded-2xl bg-rose-600 text-white font-extrabold text-xs">
                            Ya, Hapus Log
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('mobileRawAttendanceLogs', () => ({
                showAdd: false,
                showEdit: false,
                showImport: false,
                importFileName: '',
                importFileSize: '',
                showDelete: false,
                deleteTarget: null,
                employees: @json($employees),
                unitPositions: @json($unitPositions ?? []),
                allPositions: @json($positions ?? []),

                // Main filter state
                filterUnitId: @json((string) ($unitId ?? '')),
                filterPosition: @json((string) ($position ?? '')),
                init() {
                    const initialPos = this.filterPosition;
                    this.$nextTick(() => {
                        this.filterPosition = initialPos;
                    });
                },
                get filterPositionsList() {
                    if (this.filterUnitId && this.unitPositions[this.filterUnitId]) {
                        return this.unitPositions[this.filterUnitId];
                    }
                    return this.allPositions;
                },

                // Create state
                createUnit: '',
                createPosition: '',
                createSearch: '',
                createUid: '',
                createLabel: '',
                createErr: '',
                get createPositionsList() {
                    if (this.createUnit && this.unitPositions[this.createUnit]) {
                        return this.unitPositions[this.createUnit];
                    }
                    return this.allPositions;
                },
                get filteredCreateEmployees() {
                    return this.employees.filter(emp => {
                        if (!emp.zkteco_uid) return false;
                        if (this.createUnit && String(emp.unit_id) !== String(this.createUnit)) return false;
                        if (this.createPosition && (emp.position || emp.subject_position || '') !== this.createPosition) return false;
                        if (this.createSearch) {
                            const s = this.createSearch.toLowerCase();
                            if (!(emp.name || '').toLowerCase().includes(s) && !String(emp.zkteco_uid).toLowerCase().includes(s)) return false;
                        }
                        return true;
                    });
                },
                openAdd() {
                    this.createUnit = this.filterUnitId || '';
                    this.createPosition = '';
                    this.createSearch = '';
                    this.createUid = '';
                    this.createLabel = '';
                    this.createErr = '';
                    this.showAdd = true;
                },

                // Edit state
                editId: null,
                editUnit: '',
                editPosition: '',
                editSearch: '',
                editUid: '',
                editLabel: '',
                editDeviceId: '',
                editTimestamp: '',
                editState: '0',
                editType: '15',
                editLocalName: '',
                editErr: '',
                get editPositionsList() {
                    if (this.editUnit && this.unitPositions[this.editUnit]) {
                        return this.unitPositions[this.editUnit];
                    }
                    return this.allPositions;
                },
                get filteredEditEmployees() {
                    return this.employees.filter(emp => {
                        if (!emp.zkteco_uid) return false;
                        if (this.editUnit && String(emp.unit_id) !== String(this.editUnit)) return false;
                        if (this.editPosition && (emp.position || emp.subject_position || '') !== this.editPosition) return false;
                        if (this.editSearch) {
                            const s = this.editSearch.toLowerCase();
                            if (!(emp.name || '').toLowerCase().includes(s) && !String(emp.zkteco_uid).toLowerCase().includes(s)) return false;
                        }
                        return true;
                    });
                },
                openEdit(log) {
                    this.editId = log.id;
                    this.editUnit = '';
                    this.editPosition = '';
                    this.editSearch = '';
                    this.editUid = String(log.uid ?? '');
                    const emp = this.employees.find(e => String(e.zkteco_uid) === String(log.uid))
                        || this.employees.find(e => e.unit_id && e.id && (`APP-${e.unit_id}-${e.id}` === String(log.uid)));
                    this.editLabel = emp ? `${emp.name} (UID: ${emp.zkteco_uid || log.uid})` : `UID: ${log.uid}`;
                    this.editDeviceId = log.zkteco_device_id ? String(log.zkteco_device_id) : '';
                    this.editTimestamp = log.timestamp ? String(log.timestamp).replace(' ', 'T').substring(0, 16) : '';
                    this.editState = String(log.state ?? '0');
                    this.editType = String(log.type ?? '15');
                    this.editLocalName = log.local_name || '';
                    this.editErr = '';
                    this.showEdit = true;
                },
                openDelete(target) {
                    this.deleteTarget = target;
                    this.showDelete = true;
                }
            }));
        });
    </script>
</x-mobile-layout>
