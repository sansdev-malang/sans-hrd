@php
    $countTotal = count($reports);
    $countGreen = collect($reports)->filter(fn($r) => $r['percentage'] >= 95)->count();
    $countYellow = collect($reports)->filter(fn($r) => $r['percentage'] >= 90 && $r['percentage'] < 95)->count();
    $countRed = collect($reports)->filter(fn($r) => $r['percentage'] < 90)->count();
@endphp

<x-mobile-layout :title="'Persentase Kehadiran'" :subtitle="\Carbon\Carbon::parse($startDateReq)->format('d M') . ' – ' . \Carbon\Carbon::parse($endDateReq)->format('d M Y')" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{ zone: 'all', detailRep: null }">

        <!-- UNIT AVERAGE HORIZONTAL CAROUSEL -->
        <div data-ajax-sync="unit-carousel">
        @if(!empty($unitStats))
            <div class="flex gap-2.5 overflow-x-auto no-scrollbar pb-0.5">
                @foreach($unitStats as $stat)
                    @if(($stat['count'] ?? 0) > 0)
                        <div class="shrink-0 w-36 bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3 shadow-2xs">
                            <span class="text-[10px] font-extrabold uppercase text-slate-400 block truncate">{{ $stat['name'] }}</span>
                            <div class="text-lg font-extrabold font-mono mt-0.5 {{ $stat['average'] >= 95 ? 'text-[#009846] dark:text-emerald-400' : ($stat['average'] >= 90 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                {{ $stat['average'] }}%
                            </div>
                            <span class="text-[10px] text-slate-400">{{ $stat['count'] }} pegawai</span>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
        </div>

        <!-- ZONE FILTER CHIPS -->
        <div data-ajax-sync="zone-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <button type="button" @click="zone = 'all'" :class="zone === 'all' ? 'bg-slate-900 dark:bg-white text-white dark:text-slate-900' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Semua ({{ $countTotal }})</button>
            <button type="button" @click="zone = 'green'" :class="zone === 'green' ? 'bg-[#009846] text-white' : 'bg-emerald-50 dark:bg-emerald-950/40 text-[#009846] dark:text-emerald-400'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Aman ≥95% ({{ $countGreen }})</button>
            <button type="button" @click="zone = 'yellow'" :class="zone === 'yellow' ? 'bg-amber-500 text-white' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Waspada ({{ $countYellow }})</button>
            <button type="button" @click="zone = 'red'" :class="zone === 'red' ? 'bg-rose-600 text-white' : 'bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400'" class="px-3.5 h-8 rounded-full text-[11px] font-extrabold shrink-0">Kritis ({{ $countRed }})</button>
        </div>

        <!-- UNIT & SEARCH FORM -->
        <form method="GET" action="{{ route('attendance-percentage-reports.index') }}" class="flex items-center gap-2">
            <span data-ajax-sync="search-hidden">
                @if($unitId) <input type="hidden" name="unit_id" value="{{ $unitId }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a href="{{ route('attendance-percentage-reports.index', ['search' => request('search')]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ !$unitId ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">Semua Unit</a>
            @foreach($schoolUnits as $unit)
                <a href="{{ route('attendance-percentage-reports.index', ['unit_id' => $unit->id, 'search' => request('search')]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ (string) $unitId === (string) $unit->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">{{ $unit->name }}</a>
            @endforeach
            <a href="{{ route('attendance-percentage-reports.index', ['unit_id' => 'gpk', 'search' => request('search')]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ $unitId === 'gpk' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">GPK</a>
            <a href="{{ route('attendance-percentage-reports.index', ['unit_id' => 'gpq', 'search' => request('search')]) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ $unitId === 'gpq' ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">GPQ</a>
        </div>

        <!-- PERCENTAGE CARDS -->
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($reports as $rep)
                @php
                    $pct = $rep['percentage'] ?? 0;
                    $z = $pct >= 95 ? 'green' : ($pct >= 90 ? 'yellow' : 'red');
                @endphp
                <button type="button"
                        x-show="zone === 'all' || zone === '{{ $z }}'"
                        @click='detailRep = @json($rep)'
                        class="w-full text-left bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2.5 active:scale-[0.98] transition-transform">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $rep['employee']['name'] ?? 'Pegawai' }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ strtoupper($rep['employee']['unit_name'] ?? '-') }} • {{ $rep['employee']['position'] ?? ($rep['employee']['subject_position'] ?? 'Staf') }}</p>
                        </div>
                        <span class="text-sm font-extrabold font-mono shrink-0 {{ $pct >= 95 ? 'text-[#009846]' : ($pct >= 90 ? 'text-amber-600' : 'text-rose-600') }}">
                            {{ $pct }}%
                        </span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full {{ $pct >= 95 ? 'bg-[#009846]' : ($pct >= 90 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ min(100, max(0, $pct)) }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-[10px] text-slate-500 font-bold">
                        <span>Wajib: {{ $rep['total_work_days'] ?? 0 }} hr • Hadir: {{ $rep['total_present'] ?? 0 }}</span>
                        <span>Telat: {{ ($rep['waspada_late_count'] ?? 0) + ($rep['kritis_late_count'] ?? 0) }}x</span>
                    </div>
                </button>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Tidak ada laporan persentase kehadiran.
                </div>
            @endforelse
        </div>
        </div>

        <!-- BOTTOM SHEET DETAIL PERSENTASE -->
        <div x-show="detailRep" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="detailRep = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-start justify-between">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase text-[#009846]" x-text="detailRep?.employee?.unit_name"></span>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="detailRep?.employee?.name"></h3>
                    </div>
                    <span class="text-xl font-extrabold font-mono text-[#009846]" x-text="(detailRep?.percentage || 0) + '%'"></span>
                </div>
                <div class="grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950"><span class="block text-[10px] text-slate-400">Hadir</span><strong x-text="detailRep?.total_present || 0"></strong></div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950"><span class="block text-[10px] text-slate-400">Sakit/Izin/Cuti</span><strong x-text="(detailRep?.total_sakit || 0) + (detailRep?.total_izin || 0) + (detailRep?.total_cuti || 0)"></strong></div>
                    <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950"><span class="block text-[10px] text-slate-400">Alpa</span><strong class="text-rose-600" x-text="detailRep?.total_absent || 0"></strong></div>
                </div>
                <button type="button" @click="detailRep = null" class="w-full h-11 rounded-2xl bg-slate-100 dark:bg-zinc-800 font-bold text-xs">Tutup</button>
            </div>
        </div>
    </div>
</x-mobile-layout>
