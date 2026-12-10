<x-mobile-layout :title="'Rapor Kinerja'" :subtitle="'Evaluasi Pegawai (PKG)'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope>
        <form method="GET" action="{{ route('performance-reports.index') }}" class="flex items-center gap-2">
            <span data-ajax-sync="search-hidden">
                @if(request('unit_id')) <input type="hidden" name="unit_id" value="{{ request('unit_id') }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <a href="{{ route('performance-reports.index', array_filter(['search' => request('search')])) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ !request('unit_id') ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">Semua</a>
            @foreach($schoolUnits as $su)
                <a href="{{ route('performance-reports.index', array_filter(['unit_id' => $su->id, 'search' => request('search')])) }}" class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold shrink-0 {{ (string) request('unit_id') === (string) $su->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600' }}">{{ $su->name }}</a>
            @endforeach
        </div>

        <div data-ajax-results class="space-y-3">
        <div class="space-y-2.5">
            @forelse($reports as $report)
                @php $emp = $employeesMap[$report->unit_id . '_' . $report->employee_id] ?? null; @endphp
                <a href="{{ route('performance-reports.show', $report->id) }}"
                   class="block bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs active:scale-[0.98] transition-transform">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-[9px] font-extrabold uppercase">
                                {{ $report->schoolUnit->name ?? '-' }} • {{ $report->academic_year }}
                            </span>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1 truncate">{{ $emp['name'] ?? ('Pegawai #' . $report->employee_id) }}</h3>
                            <p class="text-[11px] text-slate-500">Semester {{ $report->semester == 1 ? 'Ganjil' : 'Genap' }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-lg font-extrabold text-[#009846]">{{ round($report->final_score) }}</span>
                            <span class="block text-[10px] font-extrabold uppercase text-slate-500">{{ $report->predicate ?? '-' }}</span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada data rapor kinerja.</div>
            @endforelse
        </div>

        @if($reports->hasPages())
            <div class="flex items-center justify-between pt-1">
                <a href="{{ $reports->previousPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ $reports->onFirstPage() ? 'opacity-40 pointer-events-none' : '' }}">Sebelumnya</a>
                <span class="text-[11px] font-bold text-slate-500">{{ $reports->currentPage() }} / {{ $reports->lastPage() }}</span>
                <a href="{{ $reports->nextPageUrl() ?: '#' }}" class="h-10 px-4 rounded-2xl border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-xs font-bold flex items-center {{ !$reports->hasMorePages() ? 'opacity-40 pointer-events-none' : '' }}">Berikutnya</a>
            </div>
        @endif
        </div>
    </div>
</x-mobile-layout>
