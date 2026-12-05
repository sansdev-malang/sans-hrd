@php
    $emp = $context['employee'];
    $isNonLinkedCentral = $context['central_employee'] && !$context['central_employee']->isLinkedUnitEmployee();
    $diplomaMap = collect($emp['diplomas'] ?? [])->keyBy('level');
    $downloadUnitId = $context['target_unit_id'];
@endphp

<x-mobile-layout :title="'Profil Saya'" :subtitle="$user->email">
    <div class="p-4 space-y-4" x-data="{ uploadLevel: null, uploadLabel: '' }">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- DIGITAL ID HERO CARD -->
        <section class="rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 overflow-hidden shadow-2xs">
            <div class="h-16 bg-gradient-to-r from-[#009846] to-teal-600"></div>
            <div class="px-5 pb-5 -mt-8">
                <div class="w-16 h-16 rounded-2xl bg-white dark:bg-zinc-900 border-4 border-white dark:border-zinc-900 shadow-md flex items-center justify-center font-extrabold text-lg text-[#009846]">
                    {{ strtoupper(substr($emp['name'] ?? $user->name, 0, 2)) }}
                </div>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white mt-2">{{ $emp['name'] ?? $user->name }}</h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400">
                    {{ $emp['position'] ?? 'Pimpinan' }} • {{ $context['target_unit']?->name ?? ($emp['unit_name'] ?? 'YAYASAN') }}
                </p>

                @if($emp)
                    <div class="grid grid-cols-2 gap-2.5 mt-4 pt-3.5 border-t border-slate-100 dark:border-zinc-800 text-xs">
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-slate-400">NIK / NUPTK / NIY</span>
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $emp['nik'] ?? $emp['nuptk'] ?? $emp['niy'] ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-slate-400">PIN Mesin</span>
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $emp['zkteco_uid'] ?? '-' }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <!-- BERKAS IJAZAH PDF -->
        @if($emp)
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Arsip Ijazah PDF</h3>
                        <p class="text-[11px] text-slate-400">Jenjang SD sampai S3 (maks 5MB)</p>
                    </div>
                </div>

                <div class="space-y-2.5">
                    @foreach($levels as $code => $label)
                        @php $doc = $diplomaMap->get($code); @endphp
                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $label }}</span>
                                    @if($doc)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold">PDF</span>
                                    @endif
                                </div>
                                @if($doc)
                                    <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $doc['institution_name'] ?? 'Dokumen Tersimpan' }}</p>
                                @else
                                    <p class="text-[11px] text-slate-400 mt-0.5">Belum diunggah</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if($doc)
                                    <a href="{{ route('pimpinan.diplomas.download', [$downloadUnitId, $doc['id'], 'preview' => 1]) }}" target="_blank"
                                       class="h-8 px-3 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[11px] font-bold flex items-center">
                                        Lihat
                                    </a>
                                @endif
                                @if($isNonLinkedCentral)
                                    <button type="button" @click="uploadLevel = '{{ $code }}'; uploadLabel = '{{ $label }}'"
                                            class="h-8 px-3 rounded-xl bg-[#009846] text-white text-[11px] font-bold">
                                        {{ $doc ? 'Ganti' : 'Upload' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- APP PREFERENCES & LOGOUT -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <a href="{{ route('profile.edit') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50">
                <span class="flex items-center gap-3"><i data-lucide="key-round" class="w-4 h-4 text-[#009846]"></i> Ubah Password &amp; Akun</span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <a href="{{ route('ui-mode.switch', 'desktop') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50">
                <span class="flex items-center gap-3"><i data-lucide="monitor" class="w-4 h-4 text-slate-500"></i> Beralih ke Mode Desktop</span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 active:bg-rose-50/40">
                    <span class="flex items-center gap-3"><i data-lucide="log-out" class="w-4 h-4"></i> Keluar Aplikasi</span>
                </button>
            </form>
        </section>

        <!-- UPLOAD IJAZAH BOTTOM SHEET -->
        <div x-show="uploadLevel" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="uploadLevel = null" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="'Unggah Ijazah ' + uploadLabel"></h3>
                    <button type="button" @click="uploadLevel = null" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-500">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <form method="POST" action="{{ route('pimpinan.diplomas.store') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="hidden" name="level" :value="uploadLevel">
                    <input type="text" name="institution_name" placeholder="Nama Sekolah / Kampus" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <input type="text" name="graduation_year" placeholder="Tahun Lulus (mis. 2012)" class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <input type="file" name="file" accept="application/pdf,.pdf" required class="w-full text-xs p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm">Simpan PDF</button>
                </form>
            </div>
        </div>
    </div>
</x-mobile-layout>
