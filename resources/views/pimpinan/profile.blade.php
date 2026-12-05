<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left">
        @if(session('success'))
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900/60 text-emerald-700 dark:text-emerald-300 text-xs font-medium flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
        @endif

        <section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Profil Kepegawaian</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Biodata kepegawaian &amp; ringkasan informasi unit aktif Anda.</p>
            </div>
            @include('pimpinan.partials.unit-switcher')
        </section>

        @php
            $emp = $context['employee'];
        @endphp

        @if(!$emp)
            <div class="p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Akun belum terhubung dengan data pegawai.
            </div>
        @else
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div><span class="block text-[10px] uppercase font-bold text-slate-400">Nama Lengkap</span><span class="font-bold text-slate-900 dark:text-slate-100">{{ $emp['name'] }}</span></div>
                <div><span class="block text-[10px] uppercase font-bold text-slate-400">Jabatan</span><span class="font-semibold">{{ $emp['position'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] uppercase font-bold text-slate-400">Unit Efektif</span><span class="font-semibold">{{ $context['target_unit']?->name ?? $emp['unit_name'] }}</span></div>
                <div><span class="block text-[10px] uppercase font-bold text-slate-400">NIK / NUPTK / NIY</span><span class="font-mono">{{ $emp['nik'] ?? $emp['nuptk'] ?? $emp['niy'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] uppercase font-bold text-slate-400">PIN ZKTeco</span><span class="font-mono">{{ $emp['zkteco_uid'] ?? '-' }}</span></div>
                <div><span class="block text-[10px] uppercase font-bold text-slate-400">Pendidikan Terakhir</span><span>{{ $emp['last_education'] ?? '-' }}</span></div>
            </div>

            <div class="p-4 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/60 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5 text-indigo-800 dark:text-indigo-200">
                    <i data-lucide="folder-open" class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400"></i>
                    <span>Kelola berkas <strong>Ijazah PDF, SK Pegawai, &amp; Dokumen Lainnya</strong> kini tersedia di menu khusus <strong>Dokumen Pegawai</strong>.</span>
                </div>
                <a href="{{ route('pimpinan.documents') }}" class="px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white font-semibold shrink-0 hover:opacity-90">
                    Buka Dokumen Pegawai
                </a>
            </div>
        @endif
    </div>
</x-admin-layout>
