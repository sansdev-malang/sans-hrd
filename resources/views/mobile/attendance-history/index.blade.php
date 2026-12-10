<x-mobile-layout :title="'Riwayat Kehadiran'" :subtitle="$startDateReq . ' – ' . $endDateReq" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope x-data="{ showFilter: false }">

        <!-- TOP FILTER BAR -->
        <form method="GET" action="{{ route('attendance-history.index') }}" class="flex items-center gap-2">
            <span data-ajax-sync="search-hidden">
                <input type="hidden" name="start_date" value="{{ $startDateReq }}">
                <input type="hidden" name="end_date" value="{{ $endDateReq }}">
                @if(request('unit_id')) <input type="hidden" name="unit_id" value="{{ request('unit_id') }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
            <button type="button" @click="showFilter = true" class="h-11 px-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-bold flex items-center gap-1.5 shrink-0">
                <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
            </button>
        </form>

        <!-- HISTORY FEED CARDS -->
        <div data-ajax-results class="space-y-3">
        <div class="space-y-2.5">
            @forelse($paginatedHistory as $row)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-3.5 shadow-2xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate">{{ $row['employee_name'] }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $row['unit_name'] }} • {{ $row['date_formatted'] }}</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ in_array($row['status'], ['Tepat waktu', 'Hadir'], true) ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : (in_array($row['status'], ['Terlambat'], true) ? 'bg-amber-50 text-amber-600' : 'bg-rose-50 text-rose-600') }}">
                            {{ $row['status'] === 'Libur' ? 'OFF' : $row['status'] }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-zinc-800 text-[11px]">
                        <span class="text-slate-500 truncate">{{ $row['shift_name'] }}</span>
                        <span class="font-mono font-bold text-slate-800 dark:text-slate-200 shrink-0">
                            {{ $row['check_in'] ?: '-' }} / {{ $row['check_out'] ?: '-' }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">
                    Tidak ada riwayat kehadiran pada filter ini.
                </div>
            @endforelse
        </div>

        @if($paginatedHistory->hasPages())
            <div class="flex items-center justify-between pt-1">
                <a href="{{ $paginatedHistory->appends(request()->query())->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $paginatedHistory->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                <span class="text-[11px] font-bold text-slate-500">{{ $paginatedHistory->currentPage() }} / {{ $paginatedHistory->lastPage() }}</span>
                <a href="{{ $paginatedHistory->appends(request()->query())->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$paginatedHistory->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
            </div>
        @endif
        </div>

        <!-- BOTTOM SHEET FILTER -->
        <div x-show="showFilter" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="showFilter = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Filter Riwayat Kehadiran</h3>
                <form method="GET" action="{{ route('attendance-history.index') }}" @submit="showFilter = false" class="space-y-3">
                    <span data-ajax-sync="filter-hidden">
                        @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                    </span>
                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Dari Tanggal</label>
                            <input type="date" name="start_date" value="{{ $startDateReq }}" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Sampai Tanggal</label>
                            <input type="date" name="end_date" value="{{ $endDateReq }}" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-800 dark:text-zinc-100">
                        </div>
                    </div>
                    <select name="unit_id" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        <option value="">Semua Unit</option>
                        @foreach($schoolUnits as $su)
                            <option value="{{ $su->id }}" {{ request('unit_id') == $su->id ? 'selected' : '' }}>{{ $su->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm">Terapkan</button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
