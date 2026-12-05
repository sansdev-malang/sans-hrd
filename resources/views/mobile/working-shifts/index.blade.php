<x-mobile-layout :title="'Shift Kerja'" :subtitle="'Template Jam Kerja'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{ tab: '{{ request('tab', 'active') }}' }">
        <div class="flex items-center justify-between gap-2">
            <div class="grid grid-cols-2 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold flex-1">
                <button type="button" @click="tab = 'active'" :class="tab === 'active' ? 'bg-white dark:bg-zinc-900 text-[#009846]' : 'text-slate-600'" class="h-9 rounded-xl">Aktif ({{ $activeShifts->total() }})</button>
                <button type="button" @click="tab = 'inactive'" :class="tab === 'inactive' ? 'bg-white dark:bg-zinc-900 text-[#009846]' : 'text-slate-600'" class="h-9 rounded-xl">Nonaktif ({{ $inactiveShifts->total() }})</button>
            </div>
            <a href="{{ route('working-shifts.sync') }}" class="h-11 px-3.5 rounded-2xl bg-[#009846]/12 text-[#009846] text-xs font-extrabold flex items-center gap-1.5 shrink-0">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sync
            </a>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <a href="{{ route('working-shifts.index') }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ !$unitId ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">Semua</a>
            @foreach($schoolUnits as $su)
                <a href="{{ route('working-shifts.index', ['unit_id' => $su->id]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ (string) $unitId === (string) $su->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">{{ $su->name }}</a>
            @endforeach
        </div>

        <div x-show="tab === 'active'" class="space-y-2.5">
            @foreach($activeShifts as $shift)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-[#009846] text-[9px] font-extrabold uppercase">{{ $shift->schoolUnit->name ?? 'Global' }}</span>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $shift->name }}</h3>
                        </div>
                        <form method="POST" action="{{ route('working-shifts.toggle-active', $shift) }}">
                            @csrf @method('PATCH')
                            <button type="submit" class="h-8 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-[11px] font-bold">Nonaktifkan</button>
                        </form>
                    </div>
                    <div class="flex flex-wrap gap-1.5 text-[10px] font-mono text-slate-500">
                        @foreach($shift->details as $d)
                            @if(!$d->is_off)
                                <span class="px-2 py-0.5 rounded-lg bg-slate-50 dark:bg-zinc-950 border border-slate-200/60 dark:border-zinc-800">
                                    H{{ $d->day_of_week }}: {{ substr($d->start_time, 0, 5) }}–{{ substr($d->end_time, 0, 5) }}
                                </span>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div x-show="tab === 'inactive'" x-cloak class="space-y-2.5">
            @foreach($inactiveShifts as $shift)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-700 dark:text-zinc-200">{{ $shift->name }}</h3>
                        <span class="text-[11px] text-slate-400">{{ $shift->schoolUnit->name ?? 'Global' }}</span>
                    </div>
                    <form method="POST" action="{{ route('working-shifts.toggle-active', $shift) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="h-8 px-3 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold">Aktifkan</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</x-mobile-layout>
