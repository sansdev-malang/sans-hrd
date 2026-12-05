@php
    $unitName = $context['target_unit']?->name ?? 'Unit Kerja';
@endphp

<x-mobile-layout :title="'Slip Gaji Saya'" :subtitle="$unitName">
    <div class="p-4 space-y-4">

        @include('mobile.pimpinan.partials.unit-switcher')

        <!-- HERO SUMMARY CARD -->
        <section class="rounded-3xl bg-gradient-to-br from-[#009846] via-emerald-600 to-teal-700 text-white p-4 shadow-lg shadow-[#009846]/20 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-100">Slip Gaji Resmi</span>
                <div class="text-base font-extrabold mt-0.5 truncate">{{ $unitName }}</div>
                <div class="text-[11px] text-emerald-100/90 mt-0.5">{{ $payslips->count() }} Periode Tersedia</div>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-white/15 backdrop-blur-xs flex items-center justify-center shrink-0">
                <i data-lucide="wallet" class="w-5 h-5 text-white"></i>
            </div>
        </section>

        @if(!empty($globalNote))
            <div class="p-3.5 rounded-2xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200/80 dark:border-sky-900/60 text-sky-900 dark:text-sky-200 text-xs flex items-start gap-2.5">
                <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 text-sky-600 dark:text-sky-400"></i>
                <div>
                    <div class="font-bold text-[11px] uppercase tracking-wider mb-0.5">Catatan HRD</div>
                    <p class="leading-relaxed whitespace-pre-line">{{ $globalNote }}</p>
                </div>
            </div>
        @endif

        @if(!$context['employee'])
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Akun belum ditautkan ke data pegawai unit sekolah, sehingga daftar slip gaji belum tersedia.
            </div>
        @elseif($payslips->isEmpty())
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 px-6 text-center space-y-2">
                <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 dark:bg-zinc-800 text-slate-400 flex items-center justify-center">
                    <i data-lucide="wallet" class="w-6 h-6"></i>
                </div>
                <p class="text-sm font-extrabold text-slate-800 dark:text-white">Belum Ada Slip Gaji</p>
                <p class="text-xs text-slate-500 dark:text-zinc-400">
                    Slip gaji untuk unit {{ $unitName }} belum diterbitkan.
                </p>
            </div>
        @else
            <div class="space-y-3">
                @foreach($payslips as $payslip)
                    @php
                        $periodLabel = \Carbon\Carbon::parse($payslip->period . '-01')->translatedFormat('F Y');
                        $periodNote = $periodNotes[$payslip->period] ?? '';
                        $hasFile = !empty($payslip->file_path);
                        $hasAttachment = !empty($payslip->attachment_path);
                    @endphp
                    <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold uppercase">
                                    {{ $payslip->schoolUnit?->code ?? $context['target_unit']?->code ?? 'UNIT' }}
                                </span>
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">{{ $periodLabel }}</h3>
                                <p class="text-[11px] text-slate-500 dark:text-zinc-400">Periode {{ $payslip->period }}</p>
                            </div>
                            <span class="w-9 h-9 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-300 flex items-center justify-center shrink-0">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                            </span>
                        </div>

                        @if(!empty($periodNote))
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 text-[11px] text-slate-600 dark:text-zinc-300 leading-relaxed whitespace-pre-line">
                                {{ $periodNote }}
                            </div>
                        @endif

                        @if($hasFile || $hasAttachment)
                            <div class="space-y-2 pt-1">
                                @if($hasFile)
                                    <div class="grid grid-cols-2 gap-2">
                                        <a href="{{ route('pimpinan.payslips.download', [$payslip->id, 'preview' => 1]) }}"
                                           target="_blank" rel="noopener"
                                           class="h-10 rounded-xl border border-slate-200 dark:border-zinc-700 text-slate-700 dark:text-zinc-200 text-xs font-bold flex items-center justify-center gap-1.5 active:scale-95 transition-transform">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                            Lihat PDF
                                        </a>
                                        <a href="{{ route('pimpinan.payslips.download', $payslip->id) }}"
                                           class="h-10 rounded-xl bg-[#009846] text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm active:scale-95 transition-transform">
                                            <i data-lucide="download" class="w-3.5 h-3.5"></i>
                                            Unduh PDF
                                        </a>
                                    </div>
                                @endif
                                @if($hasAttachment)
                                    <a href="{{ route('pimpinan.payslips.download', [$payslip->id, 'type' => 'attachment', 'preview' => 1]) }}"
                                       target="_blank" rel="noopener"
                                       class="w-full h-9 rounded-xl bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 text-[11px] font-bold flex items-center justify-center gap-1.5">
                                        <i data-lucide="paperclip" class="w-3.5 h-3.5"></i>
                                        {{ \Illuminate\Support\Str::limit($payslip->original_attachment_name ?: 'Lihat Lampiran', 32) }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-mobile-layout>
