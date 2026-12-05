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
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Profil &amp; Berkas Ijazah PDF (SD–S3)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Biodata kepegawaian dan arsip ijazah PDF mandiri Anda.</p>
            </div>
            @include('pimpinan.partials.unit-switcher')
        </section>

        @php
            $emp = $context['employee'];
            $isNonLinkedCentral = $context['central_employee'] && !$context['central_employee']->isLinkedUnitEmployee();
            $diplomaMap = collect($emp['diplomas'] ?? [])->keyBy('level');
            $downloadUnitId = $context['target_unit_id'];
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

            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Berkas Ijazah PDF (SD s/d S3)</h3>
                        <p class="text-[11px] text-slate-500">Hanya menerima format file <strong>.pdf</strong> (maksimal 5 MB per jenjang).</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($levels as $code => $label)
                        @php $doc = $diplomaMap->get($code); @endphp
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-950/50 space-y-3 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-900 dark:text-slate-100">{{ $label }}</span>
                                @if($doc)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">PDF Ada</span>
                                @else
                                    <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-800 text-slate-500 text-[10px]">Kosong</span>
                                @endif
                            </div>

                            @if($doc)
                                <div class="text-[11px] text-slate-600 dark:text-slate-300 space-y-0.5">
                                    @if(!empty($doc['institution_name']))<div>{{ $doc['institution_name'] }}</div>@endif
                                    @if(!empty($doc['graduation_year']))<div>Lulus: {{ $doc['graduation_year'] }}</div>@endif
                                    <div class="flex items-center gap-2 pt-1.5">
                                        <a href="{{ route('pimpinan.diplomas.download', [$downloadUnitId, $doc['id'], 'preview' => 1]) }}" target="_blank" class="px-2.5 py-1 rounded bg-indigo-50 text-indigo-700 font-semibold text-[11px]">Lihat PDF</a>
                                        <a href="{{ route('pimpinan.diplomas.download', [$downloadUnitId, $doc['id']]) }}" class="px-2.5 py-1 rounded bg-slate-200 text-slate-700 font-semibold text-[11px]">Unduh</a>
                                        @if($isNonLinkedCentral)
                                            <form method="POST" action="{{ route('pimpinan.diplomas.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus ijazah {{ strtoupper($code) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 text-rose-700 font-semibold text-[11px] cursor-pointer">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            @if($isNonLinkedCentral)
                                <form method="POST" action="{{ route('pimpinan.diplomas.store') }}" enctype="multipart/form-data" class="space-y-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                                    @csrf
                                    <input type="hidden" name="level" value="{{ $code }}">
                                    <input type="text" name="institution_name" value="{{ $doc['institution_name'] ?? '' }}" placeholder="Nama Sekolah/Kampus" class="w-full h-8 px-2.5 text-[11px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    <input type="text" name="graduation_year" value="{{ $doc['graduation_year'] ?? '' }}" placeholder="Tahun Lulus (mis. 2010)" class="w-full h-8 px-2.5 text-[11px] bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full text-[11px]">
                                    <button type="submit" class="w-full h-8 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-[11px] font-semibold cursor-pointer">{{ $doc ? 'Ganti PDF' : 'Unggah PDF' }}</button>
                                </form>
                            @else
                                <p class="text-[10px] text-slate-400">Upload/ubah PDF ijazah dilakukan via Profil Pegawai di SIM Unit asal ({{ $context['target_unit']?->name }}).</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
