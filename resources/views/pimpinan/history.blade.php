<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Presensi &amp; Uang Kehadiran</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Periode Cutoff ({{ $startDate->format('d M Y') }} – {{ $endDate->format('d M Y') }})
                    @if($context['target_unit'])
                        &bull; Unit: <strong>{{ $context['target_unit']->name }}</strong>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @include('pimpinan.partials.unit-switcher')
                <form method="GET" action="{{ route('pimpinan.history') }}" class="flex items-center gap-2">
                    <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                           class="h-9 px-3 text-xs bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-slate-900 dark:text-slate-100">
                </form>
            </div>
        </section>

        @if(!$report)
            <div class="p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Data kehadiran tidak tersedia karena akun Anda belum ditautkan ke data pegawai.
            </div>
        @else
            <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <span class="text-[10px] font-bold uppercase text-slate-400">Total Hadir</span>
                    <div class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1">{{ $report['total_present'] ?? 0 }} Hari</div>
                </div>
                <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <span class="text-[10px] font-bold uppercase text-slate-400">Total Terlambat</span>
                    <div class="text-xl font-bold text-orange-600 dark:text-amber-400 mt-1">{{ $report['total_late_count'] ?? 0 }} Kali</div>
                </div>
                <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
                    <span class="text-[10px] font-bold uppercase text-slate-400">Tidak Hadir (Alpa)</span>
                    <div class="text-xl font-bold text-rose-600 mt-1">{{ $report['total_absent'] ?? 0 }} Hari</div>
                </div>
                <div class="p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-900 shadow-sm">
                    <span class="text-[10px] font-bold uppercase text-indigo-600 dark:text-indigo-300">Estimasi Uang Kehadiran</span>
                    <div class="text-xl font-bold text-indigo-700 dark:text-indigo-200 mt-1">Rp {{ number_format($report['bonus_nominal'] ?? 0, 0, ',', '.') }}</div>
                </div>
            </section>

            <section class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 dark:bg-slate-950/60 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold text-slate-500 uppercase">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Shift</th>
                                <th class="px-4 py-3">Masuk</th>
                                <th class="px-4 py-3">Pulang</th>
                                <th class="px-4 py-3">Terlambat</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Uang Hadir</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @foreach($report['daily_details'] ?? [] as $dateStr => $detail)
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-slate-900/40">
                                    <td class="px-4 py-2.5 font-medium text-slate-800 dark:text-slate-200">{{ \Carbon\Carbon::parse($dateStr)->translatedFormat('D, d M Y') }}</td>
                                    <td class="px-4 py-2.5 text-slate-500">
                                        {{ $detail['shift_name'] ?? '-' }}
                                        @if(!empty($detail['shift_start']))
                                            <span class="text-[10px] font-mono">({{ $detail['shift_start'] }}–{{ $detail['shift_end'] }})</span>
                                        @endif
                                    </td>
                                    @php
                                        $inColorKey = $detail['check_in_color'] ?? (!empty($detail['is_red_late']) ? 'rose' : (!empty($detail['is_late']) ? 'orange' : ((!empty($detail['check_in']) && preg_match('/^\d{2}:\d{2}/', (string)$detail['check_in'])) ? 'emerald' : 'slate')));
                                        $outColorKey = $detail['check_out_color'] ?? (!empty($detail['is_early_checkout']) ? 'rose' : 'slate');
                                        $inClass = match($inColorKey) {
                                            'rose' => 'text-rose-600 dark:text-rose-400 font-bold',
                                            'orange' => 'text-orange-600 dark:text-amber-400 font-bold',
                                            'emerald' => 'text-emerald-600 dark:text-emerald-400 font-bold',
                                            default => '',
                                        };
                                        $outClass = $outColorKey === 'rose' ? 'text-rose-600 dark:text-rose-400 font-bold' : '';
                                    @endphp
                                    <td class="px-4 py-2.5 font-mono {{ $inClass }}">{{ $detail['check_in'] ?? '-' }}</td>
                                    <td class="px-4 py-2.5 font-mono {{ $outClass }}">{{ $detail['check_out'] ?? '-' }}</td>
                                    <td class="px-4 py-2.5">{{ !empty($detail['late_minutes']) ? $detail['late_minutes'] . ' mnt' : '-' }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">{{ $detail['status'] }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono font-semibold text-emerald-700 dark:text-emerald-400">
                                        {{ !empty($detail['bonus_nominal']) ? 'Rp ' . number_format($detail['bonus_nominal'], 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-admin-layout>
