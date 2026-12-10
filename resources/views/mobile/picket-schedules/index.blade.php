<x-mobile-layout :title="'Jadwal Piket Unit'" :subtitle="$stats['total_teachers'] . ' Guru • ' . $stats['total_areas'] . ' Area'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{ tab: '{{ $activeTab ?? 'schedules' }}', q: '{{ request('search', '') }}' }">

        <!-- KPI & SYNC -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                <span class="px-3 py-1.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-[11px] font-extrabold shrink-0">⚡ Jam 06:30</span>
                <span class="px-3 py-1.5 rounded-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-[11px] font-bold shrink-0">{{ $stats['total_assignments'] }} Tugas</span>
            </div>
            <form action="{{ route('picket-schedules.sync') }}" method="POST" class="shrink-0">
                @csrf
                <button type="submit" class="h-8 px-3 rounded-full bg-[#009846]/12 text-[#009846] text-[11px] font-extrabold flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sync
                </button>
            </form>
        </div>

        <!-- TABS + SEARCH -->
        <div data-ajax-links data-ajax-sync="mode-tabs" class="grid grid-cols-2 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold">
            <a href="{{ route('picket-schedules.index', ['tab' => 'schedules', 'unit_id' => $unitId]) }}" class="h-9 rounded-xl flex items-center justify-center {{ ($activeTab ?? 'schedules') === 'schedules' ? 'bg-white dark:bg-zinc-900 text-[#009846]' : 'text-slate-600' }}">Jadwal Piket</a>
            <a href="{{ route('picket-schedules.index', ['tab' => 'swaps', 'unit_id' => $unitId]) }}" class="h-9 rounded-xl flex items-center justify-center {{ ($activeTab ?? '') === 'swaps' ? 'bg-white dark:bg-zinc-900 text-[#009846]' : 'text-slate-600' }}">Tukar ({{ $swaps->count() }})</a>
        </div>

        <!-- UNIT CHIPS -->
        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <a href="{{ route('picket-schedules.index', ['tab' => $activeTab]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ !$unitId ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">Semua</a>
            @foreach($activeUnits as $u)
                <a href="{{ route('picket-schedules.index', ['tab' => $activeTab, 'unit_id' => $u->id]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ (string) $unitId === (string) $u->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">{{ $u->name }}</a>
            @endforeach
        </div>

        <div data-ajax-results class="space-y-3">
        @if(($activeTab ?? 'schedules') === 'swaps')
            <div class="space-y-2.5">
                @forelse($swaps as $sw)
                    @php $swObj = is_array($sw) ? (object) $sw : $sw; @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-1.5 text-xs">
                        <div class="font-extrabold text-slate-900 dark:text-white">
                            {{ $swObj->requester_name ?? ($swObj->from_employee_name ?? 'Pemohon') }} ⇄ {{ $swObj->target_name ?? ($swObj->to_employee_name ?? 'Pengganti') }}
                        </div>
                        <p class="text-[11px] text-slate-500">{{ $swObj->swap_date ?? ($swObj->date ?? '-') }} • {{ $swObj->status ?? '-' }}</p>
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
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-[#009846] text-[10px] font-extrabold">{{ $board['total_schedules'] }} Petugas</span>
                        </div>
                        @foreach($areas as $area)
                            <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/60 dark:border-zinc-800 space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-extrabold text-slate-800 dark:text-white">📍 {{ $area['name'] }}</span>
                                    <span class="font-mono text-[10px] font-bold text-amber-600">{{ $area['duty_hours'] ?? '06:30' }}</span>
                                </div>
                                @foreach($days as $dayNum => $dayName)
                                    @php $dayList = $area['days'][$dayNum] ?? []; @endphp
                                    @if(!empty($dayList))
                                        <div class="text-[11px]">
                                            <span class="font-bold text-slate-400">{{ $dayName }}:</span>
                                            <span class="text-slate-700 dark:text-zinc-200">
                                                {{ collect($dayList)->map(fn($s) => is_array($s) ? ($s['employee_name'] ?? '-') : ($s->employee_name ?? '-'))->implode(', ') }}
                                            </span>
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
    </div>
</x-mobile-layout>
