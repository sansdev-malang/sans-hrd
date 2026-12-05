<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">
        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Slip Gaji Saya</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Arsip slip gaji resmi
                    @if($context['target_unit'])
                        untuk unit <strong>{{ $context['target_unit']->name }}</strong>
                    @endif
                    &bull; Data terpisah per unit kerja.
                </p>
            </div>
            @include('pimpinan.partials.unit-switcher')
        </section>

        @if(!empty($globalNote))
            <div class="p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/60 text-xs text-indigo-800 dark:text-indigo-200 flex items-start gap-2.5">
                <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 text-indigo-600 dark:text-indigo-400"></i>
                <div>
                    <div class="font-bold mb-0.5">Catatan Umum Slip Gaji</div>
                    <p class="leading-relaxed whitespace-pre-line">{{ $globalNote }}</p>
                </div>
            </div>
        @endif

        @if(!$context['employee'])
            <div class="p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Akun belum ditautkan ke data pegawai unit sekolah, sehingga daftar slip gaji belum tersedia.
            </div>
        @elseif($payslips->isEmpty())
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-10 text-center space-y-2 shadow-sm">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6"></i>
                </div>
                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum Ada Slip Gaji</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Slip gaji untuk unit {{ $context['target_unit']?->name ?? 'terpilih' }} belum diterbitkan oleh HRD / Keuangan.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($payslips as $payslip)
                    @php
                        $periodLabel = \Carbon\Carbon::parse($payslip->period . '-01')->translatedFormat('F Y');
                        $periodNote = $periodNotes[$payslip->period] ?? '';
                        $hasFile = !empty($payslip->file_path);
                        $hasAttachment = !empty($payslip->attachment_path);
                    @endphp
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold uppercase tracking-wider">
                                        {{ $payslip->schoolUnit?->code ?? $context['target_unit']?->code ?? 'UNIT' }}
                                    </span>
                                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mt-1.5">{{ $periodLabel }}</h3>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Periode {{ $payslip->period }}
                                    </p>
                                </div>
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                    <i data-lucide="file-text" class="w-5 h-5"></i>
                                </div>
                            </div>

                            @if(!empty($periodNote))
                                <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line">
                                    {{ $periodNote }}
                                </div>
                            @endif
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            @if($hasFile)
                                <div class="grid grid-cols-2 gap-2">
                                    <a href="{{ route('pimpinan.payslips.download', [$payslip->id, 'preview' => 1]) }}"
                                       target="_blank" rel="noopener"
                                       class="h-9 px-3 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold flex items-center justify-center gap-1.5">
                                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                        Lihat PDF
                                    </a>
                                    <a href="{{ route('pimpinan.payslips.download', $payslip->id) }}"
                                       class="h-9 px-3 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white hover:opacity-90 text-xs font-semibold flex items-center justify-center gap-1.5">
                                        <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                        Unduh
                                    </a>
                                </div>
                            @endif

                            @if($hasAttachment)
                                <a href="{{ route('pimpinan.payslips.download', [$payslip->id, 'type' => 'attachment', 'preview' => 1]) }}"
                                   target="_blank" rel="noopener"
                                   class="w-full h-8 px-3 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 text-[11px] font-semibold flex items-center justify-center gap-1.5 hover:bg-sky-100 dark:hover:bg-sky-950/70">
                                    <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                    Lampiran: {{ \Illuminate\Support\Str::limit($payslip->original_attachment_name ?: 'Lihat Lampiran', 28) }}
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-admin-layout>
