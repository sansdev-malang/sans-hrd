<x-mobile-layout :title="'Manajemen Piket Unit'" :subtitle="$stats['total_teachers'] . ' Guru • ' . $stats['total_areas'] . ' Area'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{
        tab: '{{ $activeTab ?? 'schedules' }}',
        q: '{{ request('search', '') }}',
        assignModalOpen: false,
        assignAreaId: '{{ $allAreas->firstWhere('is_active', true)['id'] ?? ($allAreas->first()['id'] ?? '') }}',
        assignDay: '1',
        empFilter: '',
        areaModalOpen: false,
        editAreaMode: false,
        areaForm: { id: '', name: '', start_time: '06:30', end_time: '07:00', jobs: '', is_active: true },
        openAssign(areaId = '', day = '1') {
            if (areaId) this.assignAreaId = String(areaId);
            this.assignDay = String(day || '1');
            this.empFilter = '';
            this.assignModalOpen = true;
        },
        openNewArea() {
            this.editAreaMode = false;
            this.areaForm = { id: '', name: '', start_time: '06:30', end_time: '07:00', jobs: '', is_active: true };
            this.areaModalOpen = true;
        },
        openEditArea(area) {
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

        <!-- KPI & ACTIONS -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                <span class="px-2.5 py-1.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-[10.5px] font-extrabold shrink-0">⚡ 06:30</span>
                <span class="px-2.5 py-1.5 rounded-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-[10.5px] font-bold shrink-0">{{ $stats['total_assignments'] }} Tugas</span>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                @if($selectedUnit && $allAreas->where('is_active', true)->isNotEmpty())
                    <button type="button" @click="openAssign()" class="h-8 px-2.5 rounded-full bg-[#009846] text-white text-[11px] font-extrabold flex items-center gap-1">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i> Jadwal
                    </button>
                @endif
                <form action="{{ route('picket-schedules.sync') }}" method="POST" class="shrink-0">
                    @csrf
                    <input type="hidden" name="unit_id" value="{{ $unitId }}">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                    <button type="submit" class="h-8 px-2.5 rounded-full bg-[#009846]/12 text-[#009846] text-[11px] font-extrabold flex items-center gap-1">
                        <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sync
                    </button>
                </form>
            </div>
        </div>

        <!-- 3 TABS -->
        <div data-ajax-links data-ajax-sync="mode-tabs" class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold">
            <a href="{{ route('picket-schedules.index', ['tab' => 'schedules', 'unit_id' => $unitId, 'academic_year_id' => $selectedYearId]) }}" class="h-9 rounded-xl flex items-center justify-center {{ ($activeTab ?? 'schedules') === 'schedules' ? 'bg-white dark:bg-zinc-900 text-[#009846]' : 'text-slate-600 dark:text-zinc-300' }}">Jadwal</a>
            <a href="{{ route('picket-schedules.index', ['tab' => 'areas', 'unit_id' => $unitId, 'academic_year_id' => $selectedYearId]) }}" class="h-9 rounded-xl flex items-center justify-center {{ ($activeTab ?? '') === 'areas' ? 'bg-white dark:bg-zinc-900 text-[#009846]' : 'text-slate-600 dark:text-zinc-300' }}">Area ({{ $allAreas->count() }})</a>
            <a href="{{ route('picket-schedules.index', ['tab' => 'swaps', 'unit_id' => $unitId, 'academic_year_id' => $selectedYearId]) }}" class="h-9 rounded-xl flex items-center justify-center gap-1 {{ ($activeTab ?? '') === 'swaps' ? 'bg-white dark:bg-zinc-900 text-[#009846]' : 'text-slate-600 dark:text-zinc-300' }}">
                <span>Tukar ({{ $swaps->count() }})</span>
            </a>
        </div>

        <!-- UNIT CHIPS & ACADEMIC YEAR -->
        <div class="flex items-center justify-between gap-2">
            <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                @foreach($activeUnits as $u)
                    <a href="{{ route('picket-schedules.index', ['tab' => $activeTab, 'unit_id' => $u->id]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ (string) $unitId === (string) $u->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">{{ $u->name }}</a>
                @endforeach
            </div>
            @if($academicYears->isNotEmpty())
                <form method="GET" action="{{ route('picket-schedules.index') }}" class="shrink-0">
                    <input type="hidden" name="unit_id" value="{{ $unitId }}">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <select name="academic_year_id" onchange="this.form.submit()" class="h-8 px-2 rounded-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-[10.5px] font-bold">
                        @foreach($academicYears as $ay)
                            <option value="{{ $ay['id'] }}" {{ (string) $selectedYearId === (string) $ay['id'] ? 'selected' : '' }}>{{ $ay['name'] }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        <div data-ajax-results class="space-y-3">
        @if(($activeTab ?? 'schedules') === 'areas')
            @if($selectedUnit)
                <button type="button" @click="openNewArea()" class="w-full h-10 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-1.5">
                    <i data-lucide="plus" class="w-4 h-4"></i> Tambah Area Piket Baru
                </button>
            @endif
            <div class="space-y-2.5">
                @forelse($allAreas as $area)
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 space-y-2 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-extrabold text-slate-900 dark:text-white">{{ $area['name'] }}</div>
                                <div class="text-[10.5px] font-mono text-amber-600 font-bold">{{ $area['duty_hours'] }} • {{ $area['schedules_count'] ?? 0 }} Petugas</div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ ($area['is_active'] ?? true) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-400' }}">
                                {{ ($area['is_active'] ?? true) ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        @if(!empty($area['jobs']))
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 whitespace-pre-line">{{ $area['jobs'] }}</p>
                        @endif
                        <div class="flex items-center gap-2 pt-1">
                            <button type="button" @click="openEditArea(@js($area))" class="flex-1 h-8 rounded-xl border border-slate-200 dark:border-zinc-700 text-[11px] font-bold">Edit</button>
                            <form action="{{ route('picket-schedules.areas.destroy', [$selectedUnit->id, $area['id']]) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus area piket ini?')">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="tab" value="areas">
                                <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                <button type="submit" class="h-8 px-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[11px] font-bold">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada area piket.</div>
                @endforelse
            </div>
        @elseif(($activeTab ?? 'schedules') === 'swaps')
            <div class="space-y-2.5">
                @forelse($swaps as $sw)
                    @php
                        $swObj = is_array($sw) ? (object) $sw : $sw;
                        $swStatus = $swObj->status ?? 'pending';
                    @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div class="font-extrabold text-slate-900 dark:text-white">
                                {{ $swObj->requester_name ?? 'Pemohon' }} ⇄ {{ $swObj->target_employee_name ?? 'Pengganti' }}
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold {{ $swStatus === 'approved' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : ($swStatus === 'approved_by_target' ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300' : ($swStatus === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-500')) }}">
                                {{ $swStatus === 'approved' ? 'Disetujui' : ($swStatus === 'approved_by_target' ? 'Menunggu HRD' : ($swStatus === 'rejected' ? 'Ditolak' : 'Menunggu Pengganti')) }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 font-mono">
                            {{ !empty($swObj->requested_date) ? \Carbon\Carbon::parse($swObj->requested_date)->format('d M Y') : '-' }} → {{ !empty($swObj->target_date) ? \Carbon\Carbon::parse($swObj->target_date)->format('d M Y') : '-' }}
                        </p>
                        @if(!empty($swObj->notes))
                            <p class="text-[11px] italic text-slate-500">"{{ $swObj->notes }}"</p>
                        @endif
                        @if($selectedUnit && in_array($swStatus, ['approved_by_target', 'pending'], true))
                            <div class="flex items-center gap-2 pt-1">
                                @if($swStatus === 'approved_by_target')
                                    <form action="{{ route('picket-schedules.swaps.decision', [$selectedUnit->id, $swObj->id]) }}" method="POST" class="flex-1 m-0">
                                        @csrf
                                        <input type="hidden" name="decision" value="approve">
                                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                        <button type="submit" class="w-full h-8 rounded-xl bg-emerald-600 text-white text-[11px] font-bold">Setujui</button>
                                    </form>
                                @endif
                                <form action="{{ route('picket-schedules.swaps.decision', [$selectedUnit->id, $swObj->id]) }}" method="POST" class="{{ $swStatus === 'approved_by_target' ? '' : 'flex-1' }} m-0" onsubmit="return confirm('Tolak permohonan tukar piket ini?')">
                                    @csrf
                                    <input type="hidden" name="decision" value="reject">
                                    <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                    <button type="submit" class="w-full h-8 px-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[11px] font-bold">Tolak</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada riwayat tukar piket.</div>
                @endforelse
            </div>
        @else
            <div class="relative">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="q" placeholder="Filter nama guru piket..." class="w-full h-11 pl-10 pr-3 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs">
            </div>

            <div class="space-y-3">
                @forelse($unitBoards as $board)
                    @php $unitModel = $board['unit']; $areas = $board['areas'] ?? []; @endphp
                    <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Unit {{ $unitModel->name }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] text-[10px] font-extrabold">{{ $board['total_schedules'] }} Petugas</span>
                        </div>
                        @foreach($areas as $area)
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/60 dark:border-zinc-800 space-y-2.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <div>
                                        <span class="font-extrabold text-slate-800 dark:text-white">📍 {{ $area['name'] }}</span>
                                        <span class="ml-1.5 font-mono text-[10px] font-bold text-amber-600">{{ $area['duty_hours'] ?? '06:30' }}</span>
                                    </div>
                                    @if(!empty($area['id']))
                                        <button type="button" @click="openAssign('{{ $area['id'] }}', '1')" class="px-2.5 py-1 rounded-lg bg-[#009846]/12 text-[#009846] text-[10.5px] font-extrabold">+ Petugas</button>
                                    @endif
                                </div>
                                @foreach($days as $dayNum => $dayName)
                                    @php $dayList = $area['days'][$dayNum] ?? []; @endphp
                                    @if(!empty($dayList))
                                        <div class="space-y-1 text-[11px]">
                                            <div class="font-bold text-slate-400">{{ $dayName }}:</div>
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($dayList as $s)
                                                    @php
                                                        $sName = is_array($s) ? ($s['employee_name'] ?? '-') : ($s->employee_name ?? '-');
                                                        $sId = is_array($s) ? ($s['id'] ?? null) : ($s->id ?? null);
                                                    @endphp
                                                    <span x-show="!q.trim() || '{{ addslashes(strtolower($sName)) }}'.includes(q.toLowerCase())" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-[11px] font-semibold">
                                                        <span>{{ $sName }}</span>
                                                        @if($sId)
                                                            <form action="{{ route('picket-schedules.assignments.destroy', [$unitModel->id, $sId]) }}" method="POST" class="inline m-0" onsubmit="return confirm('Hapus {{ addslashes($sName) }} dari piket?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <input type="hidden" name="tab" value="schedules">
                                                                <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                                                                <button type="submit" class="text-rose-500 font-black ml-0.5">×</button>
                                                            </form>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </section>
                @empty
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada jadwal piket unit.</div>
                @endforelse
            </div>
        @endif
        </div>

        <!-- MOBILE MODAL: TAMBAH PENUGASAN -->
        @if($selectedUnit)
            <div x-show="assignModalOpen" x-cloak style="z-index: 9990;" class="fixed inset-0 z-[9990] bg-black/60 backdrop-blur-xs flex items-end justify-center">
                <div @click.outside="assignModalOpen = false" class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl p-5 space-y-3.5 max-h-[85vh] overflow-y-auto">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">Tambah Penugasan Piket ({{ $selectedUnit->name }})</h4>
                        <button type="button" @click="assignModalOpen = false" class="text-slate-400 font-bold text-lg">×</button>
                    </div>
                    <form action="{{ route('picket-schedules.assignments.store') }}" method="POST" class="space-y-3">
                        @csrf
                        <input type="hidden" name="school_unit_id" value="{{ $selectedUnit->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                        <input type="hidden" name="tab" value="schedules">
                        <select name="picket_area_id" x-model="assignAreaId" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                            @foreach($allAreas->where('is_active', true) as $area)
                                <option value="{{ $area['id'] }}">{{ $area['name'] }}</option>
                            @endforeach
                        </select>
                        <select name="day_of_week" x-model="assignDay" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                            @foreach($days as $dNum => $dName)
                                <option value="{{ $dNum }}">{{ $dName }}</option>
                            @endforeach
                        </select>
                        <input type="text" x-model="empFilter" placeholder="Cari nama pegawai..." class="w-full h-9 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-slate-50 dark:bg-zinc-950 text-xs">
                        <select name="employee_id" required size="5" class="w-full p-2 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                            @foreach($unitEmployees as $emp)
                                <option value="{{ $emp['id'] }}" x-show="!empFilter.trim() || '{{ addslashes(strtolower($emp['name'] ?? '')) }}'.includes(empFilter.toLowerCase())">{{ $emp['name'] }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-extrabold">Simpan Penugasan</button>
                    </form>
                </div>
            </div>

            <!-- MOBILE MODAL: AREA -->
            <div x-show="areaModalOpen" x-cloak style="z-index: 9990;" class="fixed inset-0 z-[9990] bg-black/60 backdrop-blur-xs flex items-end justify-center">
                <div @click.outside="areaModalOpen = false" class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-t-3xl p-5 space-y-3.5 max-h-[85vh] overflow-y-auto">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="editAreaMode ? 'Edit Area Piket' : 'Tambah Area Piket'"></h4>
                        <button type="button" @click="areaModalOpen = false" class="text-slate-400 font-bold text-lg">×</button>
                    </div>
                    <form :action="editAreaMode ? '{{ url('picket-schedules/areas/' . $selectedUnit->id) }}/' + areaForm.id : '{{ route('picket-schedules.areas.store') }}'" method="POST" class="space-y-3">
                        @csrf
                        <template x-if="editAreaMode">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="school_unit_id" value="{{ $selectedUnit->id }}">
                        <input type="hidden" name="academic_year_id" value="{{ $selectedYearId }}">
                        <input type="hidden" name="tab" value="areas">
                        <input type="text" name="name" x-model="areaForm.name" required placeholder="Nama Area" class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="time" name="start_time" x-model="areaForm.start_time" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                            <input type="time" name="end_time" x-model="areaForm.end_time" required class="w-full h-10 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs">
                        </div>
                        <textarea name="jobs" x-model="areaForm.jobs" rows="3" placeholder="Tupoksi..." class="w-full p-3 rounded-xl border border-slate-200 dark:border-zinc-700 bg-white dark:bg-zinc-950 text-xs"></textarea>
                        <label class="inline-flex items-center gap-2 text-xs font-bold">
                            <input type="checkbox" name="is_active" value="1" x-model="areaForm.is_active" class="accent-[#009846]">
                            <span>Area Aktif</span>
                        </label>
                        <button type="submit" class="w-full h-10 rounded-xl bg-[#009846] text-white text-xs font-extrabold" x-text="editAreaMode ? 'Simpan Perubahan' : 'Buat Area'"></button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-mobile-layout>
