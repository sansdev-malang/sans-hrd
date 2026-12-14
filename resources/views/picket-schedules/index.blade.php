<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-3.5 sm:space-y-5 lg:space-y-6 text-left" x-data="{
        searchQuery: '{{ request('search', '') }}',
        activeTab: '{{ $activeTab }}',
        selectedUnit: '{{ $unitId ?? '' }}',
        assignModalOpen: false,
        areaDropdownOpen: false,
        assignForm: {
            picket_area_id: '{{ $allAreas->firstWhere('is_active', true)['id'] ?? ($allAreas->first()['id'] ?? '') }}',
            day_of_week: '1',
            employee_id: ''
        },
        empFilter: '',
        areaModalOpen: false,
        editAreaMode: false,
        areaForm: {
            id: '',
            name: '',
            start_time: '06:30',
            end_time: '07:00',
            jobs: '',
            is_active: true
        },
        openAssignModal(areaId = '', day = '1') {
            if (areaId) this.assignForm.picket_area_id = String(areaId);
            this.assignForm.day_of_week = String(day || '1');
            this.assignForm.employee_id = '';
            this.empFilter = '';
            this.areaDropdownOpen = false;
            this.assignModalOpen = true;
        },
        openNewAreaModal() {
            this.editAreaMode = false;
            this.areaForm = { id: '', name: '', start_time: '06:30', end_time: '07:00', jobs: '', is_active: true };
            this.areaModalOpen = true;
        },
        openEditAreaModal(area) {
            this.editAreaMode = true;
            this.areaForm = {
                id: String(area.id),
                name: area.name || '',
                start_time: area.start_time ? String(area.start_time).substring(0, 5) : '06:30',
                end_time: area.end_time ? String(area.end_time).substring(0, 5) : '07:00',
                jobs: area.jobs || '',
                is_active: Boolean(area.is_active ?? true)
            };
            this.areaModalOpen = true;
        }
    }">
        <!-- HEADER -->
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-2 sm:gap-3 w-full text-left">
            <div class="flex flex-col gap-0.5">
                <h2 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">
                    Manajemen Jadwal Piket Unit
                </h2>
                <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                    Kelola area piket, penugasan petugas harian, dan persetujuan tukar piket terpusat langsung ke unit sekolah.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full md:w-auto shrink-0">
                @if($selectedUnit)
                    @if($allAreas->where('is_active', true)->isNotEmpty())
                        <button type="button" @click="openAssignModal()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px] sm:text-xs rounded-lg shadow-sm transition-all cursor-pointer">
                            <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Penugasan</span>
                        </button>
                    @endif
                    <button type="button" @click="openNewAreaModal()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] sm:text-xs rounded-lg shadow-sm transition-all cursor-pointer">
                        <i data-lucide="map-pin-plus" class="w-3.5 h-3.5"></i>
                        <span>Tambah Area</span>
                    </button>
                @endif
                <form action="{{ route('picket-schedules.sync') }}" method="POST" class="m-0 p-0">
                    @csrf
                    <input type="hidden" name="unit_id" value="{{ $unitId }}">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800 font-semibold text-[11px] sm:text-xs rounded-lg shadow-sm transition-all cursor-pointer">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400"></i>
                        <span>Sinkronkan</span>
                    </button>
                </form>
            </div>
        </section>

        <!-- INFO BANNER -->
        <div class="p-3.5 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/40 flex items-start gap-3 text-xs text-indigo-900 dark:text-indigo-200 leading-relaxed">
            <i data-lucide="info" class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5"></i>
            <div>
                <strong>Sinkronisasi Dua Arah Aktif:</strong> Setiap perubahan area, penugasan petugas (mengikuti periode Tahun Ajaran aktif unit), maupun persetujuan tukar piket dari HRD langsung tersimpan ke sistem unit sekolah terkait dan otomatis memutakhirkan evaluasi jam hadir <strong>06:30 WIB</strong>.
            </div>
        </div>

        <!-- ULTRA-COMPACT KPI SUMMARY STRIP -->
        <section class="flex flex-wrap items-center gap-2 sm:gap-2.5 w-full text-xs">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs">
                <div class="w-5 h-5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <i data-lucide="calendar-check" class="w-3.5 h-3.5"></i>
                </div>
                <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Total Penugasan:</span>
                <span class="font-bold text-xs font-mono text-slate-900 dark:text-slate-50">{{ $stats['total_assignments'] }}</span>
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs">
                <div class="w-5 h-5 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                </div>
                <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Guru Bertugas:</span>
                <span class="font-bold text-xs font-mono text-emerald-600 dark:text-emerald-400">{{ $stats['total_teachers'] }}</span>
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs">
                <div class="w-5 h-5 rounded-md bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                </div>
                <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Area Aktif:</span>
                <span class="font-bold text-xs font-mono text-amber-600 dark:text-amber-400">{{ $stats['total_areas'] }}</span>
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xs">
                <div class="w-5 h-5 rounded-md bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                    <i data-lucide="repeat" class="w-3.5 h-3.5"></i>
                </div>
                <span class="font-medium text-[11px] text-slate-600 dark:text-slate-400">Riwayat Tukar:</span>
                <span class="font-bold text-xs font-mono text-sky-600 dark:text-sky-400">{{ $stats['total_swaps'] }}</span>
            </div>
        </section>

        <!-- CONTROLS & FILTER SECTION -->
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('picket-schedules.index', ['tab' => 'schedules', 'unit_id' => $unitId, 'academic_year_id' => $selectedYearId]) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-2 {{ $activeTab === 'schedules' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <i data-lucide="grid" class="w-3.5 h-3.5"></i>
                        <span>Matriks Jadwal</span>
                    </a>
                    <a href="{{ route('picket-schedules.index', ['tab' => 'areas', 'unit_id' => $unitId, 'academic_year_id' => $selectedYearId]) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-2 {{ $activeTab === 'areas' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                        <span>Kelola Area ({{ $allAreas->count() }})</span>
                    </a>
                    <a href="{{ route('picket-schedules.index', ['tab' => 'swaps', 'unit_id' => $unitId, 'academic_year_id' => $selectedYearId]) }}" class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-2 {{ $activeTab === 'swaps' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <i data-lucide="repeat" class="w-3.5 h-3.5"></i>
                        <span>Tukar Piket ({{ $swaps->count() }})</span>
                        @if(($stats['pending_admin_swaps'] ?? 0) > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $activeTab === 'swaps' ? 'bg-white/20 text-white' : 'bg-amber-500 text-white' }}">
                                {{ $stats['pending_admin_swaps'] }}
                            </span>
                        @endif
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto">
                    @if($academicYears->isNotEmpty())
                        <form method="GET" action="{{ route('picket-schedules.index') }}" class="m-0">
                            <input type="hidden" name="unit_id" value="{{ $unitId }}">
                            <input type="hidden" name="tab" value="{{ $activeTab }}">
                            <select name="academic_year_id" onchange="this.form.submit()" class="text-xs px-3 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-slate-100 font-semibold focus:outline-none focus:border-indigo-500">
                                @foreach($academicYears as $ay)
                                    <option value="{{ $ay['id'] }}" {{ (string) $selectedYearId === (string) $ay['id'] ? 'selected' : '' }}>
                                        TA {{ $ay['name'] }} {{ !empty($ay['is_active']) ? '(Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                    <div class="relative flex-1 md:w-56">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-2.5"></i>
                        <input type="text" x-model="searchQuery" placeholder="Cari nama guru / area..." class="w-full text-xs pl-9 pr-4 py-2 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-xl text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition-all">
                    </div>
                </div>
            </div>

            <!-- Unit Filter Tabs -->
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400 mr-1 flex items-center gap-1.5">
                    <i data-lucide="school" class="w-3.5 h-3.5"></i>
                    <span>Pilih Unit:</span>
                </span>
                @foreach($activeUnits as $u)
                    <a href="{{ route('picket-schedules.index', ['tab' => $activeTab, 'unit_id' => $u->id]) }}" class="px-3.5 py-1.5 rounded-xl text-xs transition-all inline-flex items-center gap-1.5 {{ (string)$unitId === (string)$u->id ? 'bg-indigo-600 text-white font-bold shadow-xs' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-slate-700 font-semibold' }}">
                        <span class="w-2 h-2 rounded-full {{ (string)$unitId === (string)$u->id ? 'bg-white' : 'bg-slate-400 dark:bg-slate-500' }}"></span>
                        <span>{{ $u->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>

        <!-- TAB 1: MATRIX BOARD VIEW PER UNIT -->
        @if($activeTab === 'schedules')
            <div class="space-y-8">
                @forelse($unitBoards as $board)
                    @php
                        $unitModel = $board['unit'];
                        $areas = $board['areas'];
                    @endphp
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs">
                        <div class="p-4 bg-slate-50/80 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-indigo-600 text-white font-black text-sm flex items-center justify-center shadow-xs">
                                    {{ strtoupper(substr($unitModel->name, 0, 2)) }}
                                </div>
                                <div>
                                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                                        <span>Matriks Jadwal Piket — {{ $unitModel->name }}</span>
                                    </h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Jam Kedatangan Piket: <strong class="text-amber-600 dark:text-amber-400 font-mono">06:30 WIB</strong> • Total {{ count($areas) }} Area Aktif
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200/40 dark:border-indigo-800/40">
                                    {{ $board['total_schedules'] }} Petugas Terjadwal
                                </span>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-xs border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/40 dark:bg-slate-950/40 border-b border-slate-200 dark:border-slate-800">
                                        <th class="px-4 py-3.5 text-left font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 min-w-[220px] max-w-xs w-72">
                                            Area & Tupoksi Piket
                                        </th>
                                        @foreach($days as $dayNum => $dayName)
                                            <th class="px-3 py-3.5 text-center font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 min-w-[160px]">
                                                {{ $dayName }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800/70">
                                    @forelse($areas as $area)
                                        <tr class="hover:bg-slate-50/40 dark:hover:bg-slate-800/20 transition-colors">
                                            <td class="px-4 py-4 align-top font-medium text-slate-800 dark:text-slate-200 border-r border-slate-100 dark:border-slate-800/50 space-y-3">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="flex items-start gap-2.5 min-w-0">
                                                        <div class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100/20 shadow-2xs mt-0.5">
                                                            <i data-lucide="map-pin" class="w-4 h-4"></i>
                                                        </div>
                                                        <div class="flex flex-col min-w-0">
                                                            <span class="font-bold text-slate-900 dark:text-slate-100 text-xs">{{ $area['name'] }}</span>
                                                            <span class="text-[10px] font-mono text-amber-600 dark:text-amber-400 font-bold mt-0.5 flex items-center gap-1">
                                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                                {{ $area['duty_hours'] }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                    @if(!empty($area['id']))
                                                        <button type="button" @click="openEditAreaModal(@js($area))" title="Edit Area Piket" class="p-1.5 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 transition cursor-pointer shrink-0">
                                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                        </button>
                                                    @endif
                                                </div>

                                                @if(!empty($area['jobs']))
                                                    <div class="p-2.5 rounded-xl bg-slate-50/80 dark:bg-slate-950/70 border border-slate-200/60 dark:border-slate-800/80 text-[10.5px] text-slate-600 dark:text-slate-400 leading-relaxed space-y-1.5">
                                                        <div class="text-[9.5px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider flex items-center gap-1">
                                                            <i data-lucide="clipboard-list" class="w-3 h-3 text-indigo-500"></i>
                                                            <span>Tupoksi:</span>
                                                        </div>
                                                        @foreach(explode("\n", $area['jobs']) as $job)
                                                            @if(trim($job))
                                                                <div class="flex items-start gap-1.5">
                                                                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 mt-1.5 shrink-0"></span>
                                                                    <p class="text-slate-600 dark:text-slate-300 leading-tight">{{ trim($job) }}</p>
                                                                </div>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>

                                            @foreach($days as $dayNum => $dayName)
                                                <td class="px-3 py-3.5 align-top border-r border-slate-100 dark:border-slate-800/40">
                                                    <div class="flex flex-col gap-2">
                                                        @php
                                                            $daySchedules = $area['days'][$dayNum] ?? [];
                                                        @endphp
                                                        @foreach($daySchedules as $schedule)
                                                            <div class="group p-2 border rounded-xl flex items-center gap-2 transition-all shadow-2xs"
                                                                :class="searchQuery.trim() !== '' && '{{ addslashes(strtolower($schedule['employee_name'] ?? '')) }}'.includes(searchQuery.toLowerCase())
                                                                    ? 'bg-indigo-500/10 border-indigo-500 dark:border-indigo-500 text-indigo-700 dark:text-indigo-300 shadow-xs'
                                                                    : 'bg-slate-50/70 dark:bg-slate-950/60 border-slate-200/60 dark:border-slate-800/80 text-slate-700 dark:text-slate-300'">
                                                                <div class="flex flex-col leading-tight min-w-0 flex-1">
                                                                    <span class="font-bold text-[11px] truncate text-slate-900 dark:text-slate-100">
                                                                        {{ $schedule['employee_name'] ?? '-' }}
                                                                    </span>
                                                                    <span class="text-[9px] text-slate-400 font-medium truncate mt-0.5">
                                                                        {{ $schedule['employee_position'] ?? 'Guru / Pegawai' }}
                                                                    </span>
                                                                </div>
                                                                @if(!empty($schedule['id']))
                                                                    <form action="{{ route('picket-schedules.assignments.destroy', [$unitModel->id, $schedule['id']]) }}" method="POST" class="m-0 p-0 shrink-0" onsubmit="return confirm('Hapus penugasan piket {{ addslashes($schedule['employee_name'] ?? 'petugas ini') }}?')">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <input type="hidden" name="tab" value="schedules">
                                                                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                                                        <button type="submit" title="Hapus penugasan" class="p-1 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/50 transition cursor-pointer">
                                                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                            </div>
                                                        @endforeach

                                                        @if(!empty($area['id']))
                                                            <button type="button" @click="openAssignModal('{{ $area['id'] }}', '{{ $dayNum }}')" class="w-full py-1.5 px-2 border border-dashed border-slate-200 dark:border-slate-800 hover:border-indigo-400 dark:hover:border-indigo-600 hover:bg-indigo-50/50 dark:hover:bg-indigo-950/30 rounded-xl text-[10px] font-semibold text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 flex items-center justify-center gap-1 transition cursor-pointer">
                                                                <i data-lucide="plus" class="w-3 h-3"></i>
                                                                <span>Tambah</span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-12 text-slate-400 dark:text-slate-500">
                                                <div class="flex flex-col items-center justify-center gap-2">
                                                    <i data-lucide="calendar-x" class="w-8 h-8 opacity-30"></i>
                                                    <p class="text-xs font-medium">Belum ada area piket aktif untuk unit {{ $unitModel->name }}.</p>
                                                    <button type="button" @click="openNewAreaModal()" class="mt-1 px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold cursor-pointer">+ Tambah Area Piket</button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl p-12 text-center text-slate-400 dark:text-slate-500">
                        <div class="flex flex-col items-center justify-center gap-2">
                            <i data-lucide="school" class="w-10 h-10 opacity-30"></i>
                            <p class="text-sm font-bold text-slate-700 dark:text-slate-300">Belum ada unit sekolah aktif yang terhubung.</p>
                        </div>
                    </div>
                @endforelse
            </div>
        @endif

        <!-- TAB 2: KELOLA AREA PIKET -->
        @if($activeTab === 'areas')
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs">
                <div class="p-4 bg-slate-50/80 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-emerald-500"></i>
                        <span>Daftar Area & Tupoksi Piket — {{ $selectedUnit?->name ?? '-' }}</span>
                    </h3>
                    @if($selectedUnit)
                        <button type="button" @click="openNewAreaModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer">
                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            <span>Tambah Area Piket</span>
                        </button>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50/40 dark:bg-slate-950/40 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase font-semibold text-[10px] tracking-wider">
                            <tr>
                                <th class="px-4 py-3 w-12 text-center">No</th>
                                <th class="px-4 py-3">Nama Area</th>
                                <th class="px-4 py-3">Jam Tugas</th>
                                <th class="px-4 py-3">Uraian Tupoksi</th>
                                <th class="px-4 py-3 text-center">Petugas</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60">
                            @forelse($allAreas as $idx => $area)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors"
                                    x-show="!searchQuery.trim() || '{{ addslashes(strtolower(($area['name'] ?? '') . ' ' . ($area['jobs'] ?? ''))) }}'.includes(searchQuery.toLowerCase())">
                                    <td class="px-4 py-3.5 text-center font-mono text-slate-400">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-slate-100">{{ $area['name'] }}</td>
                                    <td class="px-4 py-3.5 font-mono text-amber-600 dark:text-amber-400 font-semibold">{{ $area['duty_hours'] }}</td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-slate-300 max-w-md whitespace-pre-line">{{ $area['jobs'] ?: '-' }}</td>
                                    <td class="px-4 py-3.5 text-center font-mono font-bold">{{ $area['schedules_count'] ?? 0 }}</td>
                                    <td class="px-4 py-3.5 text-center">
                                        @if($area['is_active'] ?? true)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">Aktif</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" @click="openEditAreaModal(@js($area))" class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-[11px] font-semibold cursor-pointer">
                                                Edit
                                            </button>
                                            <form action="{{ route('picket-schedules.areas.destroy', [$selectedUnit->id, $area['id']]) }}" method="POST" class="m-0 p-0" onsubmit="return confirm('Hapus area piket {{ addslashes($area['name']) }} beserta semua penugasan di dalamnya?')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="tab" value="areas">
                                                <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-950/70 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-12 text-center text-slate-400">Belum ada area piket untuk unit ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- TAB 3: RIWAYAT & PERSETUJUAN TUKAR PIKET -->
        @if($activeTab === 'swaps')
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden shadow-xs">
                <div class="p-4 bg-slate-50/80 dark:bg-slate-950/70 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                        <i data-lucide="repeat" class="w-4 h-4 text-indigo-500"></i>
                        <span>Permohonan & Riwayat Tukar Piket — {{ $selectedUnit?->name ?? '-' }}</span>
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200/40">
                        Total {{ $swaps->count() }} Data
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50/40 dark:bg-slate-950/40 border-b border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 uppercase font-semibold text-[10px] tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-center w-12">No</th>
                                <th class="px-4 py-3">Guru Pemohon & Tanggal Asal</th>
                                <th class="px-4 py-3">Guru Pengganti & Tanggal Tugas</th>
                                <th class="px-4 py-3">Status Persetujuan</th>
                                <th class="px-4 py-3">Alasan / Catatan</th>
                                <th class="px-4 py-3 text-right">Aksi HRD</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium">
                            @forelse($swaps as $index => $swap)
                                @php $swStatus = $swap['status'] ?? 'pending'; @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="px-4 py-3.5 text-center text-slate-400 font-mono text-[11px]">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="space-y-0.5">
                                            <div class="font-bold text-slate-900 dark:text-slate-100">{{ $swap['requester_name'] ?? '-' }}</div>
                                            <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400 flex items-center gap-1">
                                                <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                                {{ !empty($swap['requested_date']) ? \Carbon\Carbon::parse($swap['requested_date'])->translatedFormat('d M Y') : '-' }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="space-y-0.5">
                                            <div class="font-bold text-slate-900 dark:text-slate-100">{{ $swap['target_employee_name'] ?? '-' }}</div>
                                            <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400 flex items-center gap-1">
                                                <i data-lucide="calendar" class="w-3 h-3 text-slate-400"></i>
                                                {{ !empty($swap['target_date']) ? \Carbon\Carbon::parse($swap['target_date'])->translatedFormat('d M Y') : '-' }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        @if($swStatus === 'approved')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                                <i data-lucide="check-circle" class="w-3 h-3"></i>
                                                <span>Disetujui</span>
                                            </span>
                                        @elseif($swStatus === 'approved_by_target')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                                <i data-lucide="clock" class="w-3 h-3"></i>
                                                <span>Menunggu Persetujuan HRD/Admin</span>
                                            </span>
                                        @elseif($swStatus === 'rejected')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-800">
                                                <i data-lucide="x-circle" class="w-3 h-3"></i>
                                                <span>Ditolak</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                Menunggu Guru Pengganti
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-500 dark:text-slate-400 text-xs italic">
                                        {{ $swap['notes'] ?: '-' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-right">
                                        @if($swStatus === 'approved_by_target')
                                            <div class="inline-flex items-center gap-1.5">
                                                <form action="{{ route('picket-schedules.swaps.decision', [$selectedUnit->id, $swap['id']]) }}" method="POST" class="m-0 p-0">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="approve">
                                                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold cursor-pointer">
                                                        Setujui
                                                    </button>
                                                </form>
                                                <form action="{{ route('picket-schedules.swaps.decision', [$selectedUnit->id, $swap['id']]) }}" method="POST" class="m-0 p-0" onsubmit="return confirm('Tolak permohonan tukar piket ini?')">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="reject">
                                                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif($swStatus === 'pending')
                                            <form action="{{ route('picket-schedules.swaps.decision', [$selectedUnit->id, $swap['id']]) }}" method="POST" class="m-0 p-0 inline-block" onsubmit="return confirm('Batalkan/tolak permohonan tukar piket ini?')">
                                                @csrf
                                                <input type="hidden" name="decision" value="reject">
                                                <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer">
                                                    Tolak
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-[11px] text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-12 text-center text-slate-400 dark:text-slate-500">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <i data-lucide="repeat" class="w-8 h-8 opacity-40"></i>
                                            <p class="font-medium text-xs">Belum ada riwayat tukar piket.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <!-- MODAL 1: TAMBAH PENUGASAN PIKET -->
        @if($selectedUnit)
            @php
                $activeAreaOptions = $allAreas->where('is_active', true)->values();
            @endphp
            <div x-show="assignModalOpen" x-cloak style="z-index: 9990;"
                 class="fixed inset-0 z-[9990] flex items-center justify-center bg-slate-950/65 backdrop-blur-sm p-4"
                 @keydown.escape.window="assignModalOpen = false">
                <div @click.outside="assignModalOpen = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-visible">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">Tambah Penugasan Piket</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Unit {{ $selectedUnit->name }}</p>
                        </div>
                        <button type="button" @click="assignModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:text-slate-200 dark:hover:bg-slate-800 transition-colors cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <form action="{{ route('picket-schedules.assignments.store') }}" method="POST" class="p-5 space-y-4">
                        @csrf
                        <input type="hidden" name="school_unit_id" value="{{ $selectedUnit->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                        <input type="hidden" name="tab" value="schedules">
                        <input type="hidden" name="picket_area_id" :value="assignForm.picket_area_id">
                        <input type="hidden" name="day_of_week" :value="assignForm.day_of_week">
                        <input type="hidden" name="employee_id" :value="assignForm.employee_id">

                        <!-- Custom Area Dropdown -->
                        <div class="space-y-1.5 relative" @click.outside="areaDropdownOpen = false">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Area Piket</label>
                            <button type="button" @click="areaDropdownOpen = !areaDropdownOpen"
                                    class="w-full flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-950 text-xs font-semibold text-slate-900 dark:text-slate-100 hover:border-indigo-400 dark:hover:border-indigo-500 focus:outline-none focus:border-indigo-500 transition-colors cursor-pointer text-left">
                                <span class="truncate">
                                    @foreach($activeAreaOptions as $area)
                                        <span x-show="String(assignForm.picket_area_id) === '{{ $area['id'] }}'">
                                            {{ $area['name'] }} <span class="text-slate-400 font-mono font-normal">({{ $area['duty_hours'] }})</span>
                                        </span>
                                    @endforeach
                                    <span x-show="!assignForm.picket_area_id" class="text-slate-400">Pilih area piket...</span>
                                </span>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-150" :class="areaDropdownOpen ? 'rotate-180 text-indigo-500' : ''"></i>
                            </button>

                            <div x-show="areaDropdownOpen" x-transition
                                 class="absolute left-0 right-0 mt-1.5 z-50 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl max-h-52 overflow-y-auto p-1.5 space-y-0.5">
                                @foreach($activeAreaOptions as $area)
                                    <button type="button"
                                            @click="assignForm.picket_area_id = '{{ $area['id'] }}'; areaDropdownOpen = false"
                                            :class="String(assignForm.picket_area_id) === '{{ $area['id'] }}'
                                                ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold'
                                                : 'text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800/70 font-medium'"
                                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs text-left transition-colors cursor-pointer">
                                        <div class="min-w-0">
                                            <div class="truncate">{{ $area['name'] }}</div>
                                            <div class="text-[10px] font-mono text-amber-600 dark:text-amber-400">{{ $area['duty_hours'] }}</div>
                                        </div>
                                        <i data-lucide="check" x-show="String(assignForm.picket_area_id) === '{{ $area['id'] }}'" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Day Pills -->
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hari Tugas</label>
                            <div class="grid grid-cols-3 gap-1.5">
                                @foreach($days as $dNum => $dName)
                                    <button type="button"
                                            @click="assignForm.day_of_week = '{{ $dNum }}'"
                                            :class="String(assignForm.day_of_week) === '{{ $dNum }}'
                                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs'
                                                : 'bg-slate-50 dark:bg-slate-950 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800'"
                                            class="h-8.5 px-2 rounded-xl border text-xs font-bold transition-all cursor-pointer">
                                        {{ $dName }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Custom Searchable Employee Picker -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Guru / Pegawai ({{ $unitEmployees->count() }} Aktif)
                                </label>
                                <span x-show="assignForm.employee_id" class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">1 Dipilih</span>
                            </div>
                            <div class="relative">
                                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                                <input type="text" x-model="empFilter" placeholder="Cari nama atau jabatan..."
                                       class="w-full h-9 text-xs pl-8.5 pr-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-slate-100 focus:outline-none focus:border-indigo-500">
                            </div>
                            <div class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/40 dark:bg-slate-950/60 p-1.5 space-y-1">
                                @forelse($unitEmployees as $emp)
                                    <button type="button"
                                            @click="assignForm.employee_id = '{{ $emp['id'] }}'"
                                            x-show="!empFilter.trim() || '{{ addslashes(strtolower(($emp['name'] ?? '') . ' ' . ($emp['position'] ?? ''))) }}'.includes(empFilter.toLowerCase())"
                                            :class="String(assignForm.employee_id) === '{{ $emp['id'] }}'
                                                ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs'
                                                : 'bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 border-slate-200/70 dark:border-slate-800 hover:border-indigo-300 dark:hover:border-indigo-700'"
                                            class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg border text-left transition-all cursor-pointer">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold truncate">{{ $emp['name'] }}</div>
                                            <div class="text-[10px] truncate" :class="String(assignForm.employee_id) === '{{ $emp['id'] }}' ? 'text-indigo-100' : 'text-slate-400'">
                                                {{ $emp['position'] ?? ($emp['employee_type']['name'] ?? 'Pegawai') }}
                                            </div>
                                        </div>
                                        <i data-lucide="check-circle-2" x-show="String(assignForm.employee_id) === '{{ $emp['id'] }}'" class="w-4 h-4 text-white shrink-0"></i>
                                    </button>
                                @empty
                                    <div class="py-6 text-center text-xs text-slate-400">Tidak ada data pegawai aktif untuk unit ini.</div>
                                @endforelse
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="assignModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 cursor-pointer">Batal</button>
                            <button type="submit" :disabled="!assignForm.picket_area_id || !assignForm.employee_id"
                                    :class="(!assignForm.picket_area_id || !assignForm.employee_id) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700 cursor-pointer'"
                                    class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold transition-colors">
                                Simpan Jadwal
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- MODAL 2: TAMBAH / EDIT AREA PIKET -->
            <div x-show="areaModalOpen" x-cloak style="z-index: 9990;"
                 class="fixed inset-0 z-[9990] flex items-center justify-center bg-slate-950/65 backdrop-blur-sm p-4"
                 @keydown.escape.window="areaModalOpen = false">
                <div @click.outside="areaModalOpen = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="editAreaMode ? 'Edit Area Piket' : 'Tambah Area Piket Baru'"></h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Unit {{ $selectedUnit->name }}</p>
                        </div>
                        <button type="button" @click="areaModalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <form :action="editAreaMode ? '{{ url('picket-schedules/areas/' . $selectedUnit->id) }}/' + areaForm.id : '{{ route('picket-schedules.areas.store') }}'" method="POST" class="p-5 space-y-4">
                        @csrf
                        <template x-if="editAreaMode">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="school_unit_id" value="{{ $selectedUnit->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                        <input type="hidden" name="tab" value="{{ $activeTab }}">

                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Nama Area Piket</label>
                            <input type="text" name="name" x-model="areaForm.name" required placeholder="Misal: Gerbang Utama / Lobby" class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1.5">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Jam Mulai</label>
                                <input type="time" name="start_time" x-model="areaForm.start_time" required class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Jam Selesai</label>
                                <input type="time" name="end_time" x-model="areaForm.end_time" required class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">Uraian Tupoksi (1 poin per baris)</label>
                            <textarea name="jobs" x-model="areaForm.jobs" rows="4" placeholder="Menyambut kedatangan murid&#10;Membantu penyeberangan di gerbang" class="w-full text-xs px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-slate-900 dark:text-slate-100"></textarea>
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="areaForm.is_active" class="rounded accent-indigo-600">
                            <span>Area Piket Aktif</span>
                        </label>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <button type="button" @click="areaModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer" x-text="editAreaMode ? 'Simpan Perubahan' : 'Buat Area'"></button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
