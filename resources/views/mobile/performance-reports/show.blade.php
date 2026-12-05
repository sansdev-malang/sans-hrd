<x-mobile-layout :title="'Rapor Kinerja'" :subtitle="$employee['name']" :backUrl="route('performance-reports.index')">
    <div class="p-4 space-y-4">
        <!-- FINAL SCORE HERO -->
        <section class="bg-gradient-to-br from-[#009846] to-[#006b31] rounded-3xl p-5 text-white shadow-sm flex items-center justify-between gap-4">
            <div>
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-100">Nilai Akhir Rapor</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span class="text-4xl font-black tabular-nums">{{ round($report->final_score) }}</span>
                    <span class="text-xs font-bold text-emerald-100">/ 100</span>
                </div>
                <p class="text-xs font-bold text-emerald-100 mt-1">
                    TA {{ $report->academic_year }} • Semester {{ $report->semester == 1 ? 'Ganjil' : 'Genap' }}
                </p>
            </div>
            <div class="text-center shrink-0">
                <div class="w-14 h-14 rounded-2xl bg-white/20 border border-white/30 flex items-center justify-center text-2xl font-black mx-auto">
                    {{ $predicateLetter }}
                </div>
                <p class="text-[10px] font-extrabold mt-1 text-emerald-50">{{ $report->predicate ?? 'Baik' }}</p>
            </div>
        </section>

        <!-- IDENTITY CARD -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-2.5 text-xs">
            <div class="flex justify-between gap-2">
                <span class="text-slate-400">Nama Pegawai</span>
                <span class="font-extrabold text-slate-900 dark:text-white text-right">{{ $employee['name'] }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-400">Email</span>
                <span class="font-mono text-slate-600 dark:text-zinc-300 text-right truncate">{{ $employee['email'] }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-400">Unit Sekolah</span>
                <span class="font-bold text-[#009846] text-right">Unit {{ $report->schoolUnit->name ?? '-' }}</span>
            </div>
            <div class="flex justify-between gap-2">
                <span class="text-slate-400">Jabatan</span>
                <span class="font-bold text-slate-700 dark:text-zinc-200 capitalize text-right">{{ strtolower($pos ?? '-') }}</span>
            </div>
        </section>

        <!-- ASPECT SCORES -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3.5">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Rincian Aspek Penilaian</h3>
            @php
                $aspects = [
                    ['label' => 'Kompetensi Pedagogik', 'val' => round($report->score_pedagogik)],
                    ['label' => 'Kompetensi Kepribadian', 'val' => round($report->score_kepribadian)],
                    ['label' => 'Kompetensi Sosial', 'val' => round($report->score_sosial)],
                    ['label' => 'Kompetensi Profesional', 'val' => round($report->score_profesional)],
                    ['label' => 'Kedisiplinan & Loyalitas', 'val' => round($report->score_discipline)],
                ];
            @endphp
            @foreach($aspects as $asp)
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-700 dark:text-zinc-200">{{ $asp['label'] }}</span>
                        <span class="font-extrabold font-mono text-[#009846]">{{ $asp['val'] }}</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-slate-100 dark:bg-zinc-800 overflow-hidden">
                        <div class="h-full rounded-full bg-[#009846]" style="width: {{ max(0, min(100, $asp['val'])) }}%"></div>
                    </div>
                </div>
            @endforeach
        </section>

        @if(!empty($report->recommendations))
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-1.5">
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Catatan Pimpinan</h3>
                <p class="text-xs text-slate-700 dark:text-zinc-200 italic leading-relaxed whitespace-pre-line">"{{ $report->recommendations }}"</p>
            </section>
        @endif

        <button type="button" onclick="window.print()"
                class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold flex items-center justify-center gap-2 print:hidden">
            <i data-lucide="printer" class="w-4 h-4"></i>
            <span>Cetak / Simpan PDF</span>
        </button>
    </div>
</x-mobile-layout>
