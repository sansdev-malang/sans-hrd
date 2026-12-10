<x-mobile-layout :title="'Jadwal Pegawai'" :subtitle="'Batch Shift & Roster'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{ showNeglected: false }">
        <!-- SEGMENTED BAR + SYNC -->
        <div class="flex items-center justify-between gap-2">
            <div data-ajax-links data-ajax-sync="mode-tabs" class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-[11px] font-extrabold flex-1">
                <a href="{{ route('employee-working-shifts.index', array_filter(['tab' => 'roster', 'unit_id' => $selectedUnitId])) }}"
                   @click="showNeglected = false"
                   class="h-9 rounded-xl flex items-center justify-center transition-colors {{ ($activeTab ?? 'roster') === 'roster' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}"
                   :class="showNeglected ? '!bg-transparent !text-slate-600 dark:!text-zinc-300 !shadow-none' : ''">
                    Roster
                </a>
                <a href="{{ route('employee-working-shifts.index', array_filter(['tab' => 'batch', 'unit_id' => $selectedUnitId])) }}"
                   @click="showNeglected = false"
                   class="h-9 rounded-xl flex items-center justify-center transition-colors {{ ($activeTab ?? 'roster') === 'batch' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}"
                   :class="showNeglected ? '!bg-transparent !text-slate-600 dark:!text-zinc-300 !shadow-none' : ''">
                    Tetap
                </a>
                <button type="button" @click="showNeglected = !showNeglected"
                        :class="showNeglected ? 'bg-white dark:bg-zinc-900 text-rose-600 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                        class="h-9 rounded-xl flex items-center justify-center transition-colors">
                    Kosong ({{ count($neglectedEmployees ?? []) }})
                </button>
            </div>
            <form method="POST" action="{{ route('employee-working-shifts.sync-trigger') }}" class="shrink-0">
                @csrf
                <button type="submit" class="h-11 px-3 rounded-2xl bg-[#009846]/12 text-[#009846] text-xs font-extrabold flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                </button>
            </form>
        </div>

        <!-- UNIT FILTER CHIPS -->
        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <a href="{{ route('employee-working-shifts.index', ['tab' => $activeTab ?? 'roster']) }}"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ !$selectedUnitId ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                Semua
            </a>
            @foreach($units ?? [] as $u)
                <a href="{{ route('employee-working-shifts.index', ['tab' => $activeTab ?? 'roster', 'unit_id' => $u->id]) }}"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ (string) $selectedUnitId === (string) $u->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">
                    {{ $u->name }}
                </a>
            @endforeach
        </div>

        <!-- BATCHES / ROSTER LIST -->
        <div data-ajax-results class="space-y-3">
        <div x-show="!showNeglected" class="space-y-2.5">
            @forelse($batches as $b)
                @php
                    $isRoster = ($b['type'] ?? '') === 'roster';
                    $emps = $b['employees'] ?? [];
                    $title = $isRoster
                        ? ($b['roster_name'] ?: 'Roster Shift Bulanan')
                        : ($b['shift_name'] ?? 'Shift Kerja Tetap');
                    $periodLabel = $isRoster
                        ? ('Periode ' . ($b['month'] ?? '-') . '/' . ($b['year'] ?? '-'))
                        : (($b['start_date'] ?? '-') . ' s/d ' . ($b['end_date'] ?? 'Seterusnya'));
                    $isExpired = !empty($b['is_expired']);
                @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2"
                     x-data="{ open: false }">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">
                                    {{ $b['unit_name'] ?? '-' }}
                                </span>
                                @if(!empty($b['shift_code']))
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[9px] font-extrabold font-mono">
                                        {{ $b['shift_code'] }}
                                    </span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase {{ $isExpired ? 'bg-slate-100 text-slate-500' : 'bg-teal-50 text-teal-700 dark:bg-teal-950/50 dark:text-teal-300' }}">
                                    {{ $isExpired ? 'Selesai' : 'Aktif' }}
                                </span>
                            </div>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1.5 truncate">{{ $title }}</h3>
                        </div>
                        <button type="button" @click="open = !open"
                                class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-zinc-800 text-[11px] font-extrabold text-slate-700 dark:text-zinc-200 shrink-0 flex items-center gap-1">
                            <span>{{ count($emps) }} Org</span>
                            <i data-lucide="chevron-down" class="w-3 h-3 transition-transform" :class="open ? 'rotate-180' : ''"></i>
                        </button>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-zinc-400 font-mono">
                        <span>{{ $periodLabel }}</span>
                        @if(!empty($b['bonus_schema_name']))
                            <span class="text-[10px] font-sans font-bold text-[#009846]">{{ $b['bonus_schema_name'] }}</span>
                        @endif
                    </div>

                    <div x-show="open" x-cloak class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex flex-wrap gap-1.5">
                        @foreach($emps as $emp)
                            <span class="px-2.5 py-1 rounded-lg bg-slate-50 dark:bg-zinc-800/80 text-[11px] font-semibold text-slate-700 dark:text-zinc-200">
                                {{ $emp['name'] ?? '-' }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Belum ada jadwal kerja pada tab ini.
                </div>
            @endforelse
        </div>

        @if(method_exists($batches, 'links'))
            <div x-show="!showNeglected">{{ $batches->links() }}</div>
        @endif

        <!-- NEGLECTED EMPLOYEES LIST -->
        <div x-show="showNeglected" x-cloak class="space-y-2.5">
            @forelse($neglectedEmployees ?? [] as $ne)
                <div class="bg-white dark:bg-zinc-900 border border-rose-200/70 dark:border-zinc-800 rounded-2xl p-3.5 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $ne['name'] }}</h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $ne['unit_name'] }} • {{ $ne['position'] }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 text-[10px] font-extrabold shrink-0">Belum Ada Shift</span>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Semua pegawai sudah memiliki jadwal.
                </div>
            @endforelse
        </div>
        </div>
    </div>
</x-mobile-layout>
