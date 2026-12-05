<x-mobile-layout :title="'Tipe Izin'" :subtitle="$totalCount . ' Kategori'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
            <span class="px-3 py-1.5 rounded-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-[11px] font-bold shrink-0">Total: {{ $totalCount }}</span>
            <span class="px-3 py-1.5 rounded-full bg-emerald-50 text-[#009846] text-[11px] font-extrabold shrink-0">Dapat Bonus: {{ $bonusCount }}</span>
            <span class="px-3 py-1.5 rounded-full bg-sky-50 text-sky-700 text-[11px] font-extrabold shrink-0">Auto-Approve: {{ $autoApproveCount }}</span>
        </div>

        @forelse($leaveTypes as $lt)
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] text-[10px] font-black">{{ $lt->code }}</span>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $lt->name }}</h3>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Target: {{ $lt->target_unit === 'all' ? 'Semua Unit' : $lt->target_unit }} •
                        {{ $lt->gets_presence_bonus ? 'Dapat Bonus' : 'Tanpa Bonus' }}
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $lt->requires_approval ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-[#009846]' }}">
                    {{ $lt->requires_approval ? 'Perlu ACC' : 'Auto' }}
                </span>
            </div>
        @empty
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada tipe izin.</div>
        @endforelse
    </div>
</x-mobile-layout>
