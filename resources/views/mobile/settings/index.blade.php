<x-mobile-layout :title="'Setting Cut-OFF'" :subtitle="'Siklus Penggajian & Piket'" :backUrl="route('mobile.menu')">
    <div class="p-4">
        <form action="{{ route('cutoff-settings.update') }}" method="POST" class="space-y-4">
            @csrf @method('PUT')

            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Tanggal Cut-Off Bulanan</h3>
                <input type="number" min="1" max="31" name="payroll_cutoff_date" value="{{ old('payroll_cutoff_date', $cutoffDate) }}" required
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-mono font-bold">
                <p class="text-[11px] text-slate-400">Default periode aktif mulai {{ \Carbon\Carbon::parse($defaultPicketEffectiveDate)->format('d M Y') }}.</p>
            </section>

            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Skema Khusus Piket</h3>
                <select name="picket_bonus_schema_id" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <option value="">-- Gunakan Skema Reguler --</option>
                    @foreach($bonusSchemas as $schema)
                        <option value="{{ $schema->id }}" @selected($picketBonusSchemaId == $schema->id)>{{ $schema->name }}</option>
                    @endforeach
                </select>

                <div class="pt-2 space-y-2.5 border-t border-slate-100 dark:border-zinc-800">
                    <span class="block text-[11px] font-bold text-slate-500">Tanggal Berlaku Piket per Unit</span>
                    @foreach($schoolUnits as $unit)
                        <div class="flex items-center justify-between gap-2.5">
                            <span class="text-xs font-extrabold text-slate-800 dark:text-white truncate">{{ $unit->name }}</span>
                            <input type="date" name="unit_picket_effective_dates[{{ $unit->id }}]" value="{{ old('unit_picket_effective_dates.' . $unit->id, $unit->picket_effective_date) }}"
                                   class="h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-mono shrink-0">
                        </div>
                    @endforeach
                </div>
            </section>

            <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm shadow-lg shadow-[#009846]/25">
                Simpan Pengaturan
            </button>
        </form>
    </div>
</x-mobile-layout>
