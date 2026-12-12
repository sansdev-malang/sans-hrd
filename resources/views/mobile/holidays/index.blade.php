<x-mobile-layout :title="'Hari Libur & Reward'" :subtitle="'Kalender Libur & Bonus Penuh'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" x-data="{ tab: 'reward', showAddHoliday: false }">
        <div class="flex items-center justify-between gap-2">
            <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-xs font-extrabold flex-1">
                <button type="button" @click="tab = 'reward'" :class="tab === 'reward' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400' : 'text-slate-600 dark:text-zinc-300'" class="h-9 rounded-xl">Reward ({{ count($holidayRewards) }})</button>
                <button type="button" @click="tab = 'annual_leave'" :class="tab === 'annual_leave' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400' : 'text-slate-600 dark:text-zinc-300'" class="h-9 rounded-xl">Cuti ({{ count($annualLeaves) }})</button>
                <button type="button" @click="tab = 'standard'" :class="tab === 'standard' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400' : 'text-slate-600 dark:text-zinc-300'" class="h-9 rounded-xl">Libur ({{ count($groupedHolidays) }})</button>
            </div>
            <a href="{{ route('holidays.sync') }}" class="h-11 px-3.5 rounded-2xl bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 text-xs font-extrabold flex items-center gap-1.5 shrink-0">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sync
            </a>
        </div>

        <div x-show="tab === 'reward'" class="space-y-2.5">
            @forelse($holidayRewards as $reward)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            @if($reward->gets_presence_bonus)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold">Dapat Uang Kehadiran (100%)</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[9px] font-extrabold">Tanpa Uang Kehadiran (Rp 0)</span>
                            @endif
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $reward->name }}</h3>
                            <p class="text-[11px] font-mono text-slate-500 mt-0.5">{{ $reward->start_date->format('d M Y') }} – {{ $reward->end_date->format('d M Y') }}</p>
                        </div>
                        <form action="{{ route('holidays.destroy-reward', $reward->id) }}" method="POST" onsubmit="return confirm('Hapus Reward Hari Libur ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </form>
                    </div>
                    <p class="text-[11px] text-slate-500">Unit: {{ !empty($reward->unit_names_list) ? implode(', ', $reward->unit_names_list) : 'Semua' }} • {{ $reward->is_all_employees ? 'Semua Pegawai' : (count($reward->employee_ids ?? []) . ' Pegawai') }}</p>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada reward hari libur.</div>
            @endforelse
        </div>

        <div x-show="tab === 'annual_leave'" x-cloak class="space-y-2.5">
            @forelse($annualLeaves as $leave)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            @if($leave->gets_presence_bonus)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold">Dapat Uang Kehadiran (100%)</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-[9px] font-extrabold">Tanpa Uang Kehadiran (Rp 0)</span>
                            @endif
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $leave->name }}</h3>
                            <p class="text-[11px] font-mono text-slate-500 mt-0.5">
                                {{ $leave->start_date->format('d M Y') }} – {{ $leave->end_date->format('d M Y') }}
                                <span class="font-sans font-bold text-sky-600 dark:text-sky-400">• {{ $leave->effective_work_days }} Hari Kerja</span>
                            </p>
                        </div>
                        <form action="{{ route('holidays.destroy-annual-leave', $leave->id) }}" method="POST" onsubmit="return confirm('Hapus data Cuti Tahunan ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="w-8 h-8 rounded-xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </form>
                    </div>
                    <p class="text-[11px] text-slate-500">Unit: {{ !empty($leave->unit_names_list) ? implode(', ', $leave->unit_names_list) : 'Semua' }} • {{ $leave->is_all_employees ? 'Semua Pegawai' : (count($leave->employee_ids ?? []) . ' Pegawai') }}</p>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada cuti tahunan.</div>
            @endforelse
        </div>

        <div x-show="tab === 'standard'" x-cloak class="space-y-2.5">
            @forelse($groupedHolidays as $item)
                @php $h = is_array($item) ? (object) $item : $item; @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-1.5">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $h->name ?? ($h->title ?? 'Hari Libur') }}</h3>
                    <p class="text-[11px] font-mono text-slate-500">
                        {{ isset($h->original_date) ? \Carbon\Carbon::parse($h->original_date)->format('d M Y') : ($h->date_range ?? ($h->start_date ?? '-')) }}
                    </p>
                    @if(!empty($h->description))
                        <p class="text-[11px] text-slate-400">{{ $h->description }}</p>
                    @endif
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada hari libur terdaftar.</div>
            @endforelse
        </div>
    </div>
</x-mobile-layout>
