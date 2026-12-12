<x-mobile-layout :title="'Skema Uang Kehadiran'" :subtitle="$schemas->count() . ' Skema Tersedia'" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Daftar Skema</span>
            <a href="{{ route('bonus-schemas.sync') }}" class="h-8 px-3 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold flex items-center gap-1.5">
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i> Sync Unit
            </a>
        </div>

        @forelse($schemas as $schema)
            @php $isPicket = (int) $picketBonusSchemaId === (int) $schema->id; @endphp
            <div class="bg-white dark:bg-zinc-900 border {{ $isPicket ? 'border-amber-400 dark:border-amber-500/70' : 'border-slate-200/80 dark:border-zinc-800' }} rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @if($isPicket)
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-[9px] font-extrabold">⚡ Skema Piket</span>
                            @endif
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold {{ $schema->is_active ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400' : 'bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400' }}">
                                {{ $schema->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $schema->name }}</h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400">
                            Mode: {{ $schema->calculation_mode === 'early_arrival' ? 'Hadir Lebih Awal' : 'Toleransi Keterlambatan' }} • {{ $schema->tiers->count() }} Tier
                        </p>
                    </div>
                </div>

                @if($schema->tiers->isNotEmpty())
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($schema->tiers as $t)
                            <span class="px-2.5 py-1 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/60 dark:border-zinc-800 text-[10px] font-mono font-bold">
                                {{ $t->min_minutes ?? 0 }}–{{ $t->max_minutes ?? '∞' }}m → Rp {{ number_format($t->bonus_nominal, 0, ',', '.') }}
                            </span>
                        @endforeach
                    </div>
                @endif

                <div class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                    <form method="POST" action="{{ route('bonus-schemas.toggle-active', $schema) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="h-8 px-3 rounded-xl bg-slate-100 dark:bg-zinc-800 text-xs font-bold text-slate-700 dark:text-zinc-200">
                            {{ $schema->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                        </button>
                    </form>
                    @if($isPicket)
                        <form method="POST" action="{{ route('bonus-schemas.unset-picket') }}">
                            @csrf
                            <button type="submit" class="h-8 px-3 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 text-xs font-extrabold">Lepas Piket</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('bonus-schemas.set-picket', $schema) }}">
                            @csrf
                            <button type="submit" class="h-8 px-3 rounded-xl bg-[#009846]/12 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 text-xs font-extrabold">Jadikan Piket</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Belum ada skema uang kehadiran.</div>
        @endforelse
    </div>
</x-mobile-layout>
