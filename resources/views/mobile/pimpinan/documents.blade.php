<x-mobile-layout :title="'Dokumen Pegawai'" :subtitle="$context['target_unit']?->name ?? 'Arsip Pribadi'" :backUrl="route('pimpinan.profile')">
    <div class="p-4 space-y-4" x-data="{ showSheet: false, formCategory: '{{ $activeTab }}', formLevel: 's1', formTitle: '' }">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)<div>• {{ $err }}</div>@endforeach
            </div>
        @endif

        @if(!$context['employee'])
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Akun belum tertaut ke data pegawai.
            </div>
        @else
            <div class="grid grid-cols-3 p-1 rounded-2xl bg-slate-200/70 dark:bg-zinc-800/80 text-[11px] font-extrabold">
                <a href="{{ route('pimpinan.documents', ['tab' => 'diploma']) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'diploma' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">Ijazah</a>
                <a href="{{ route('pimpinan.documents', ['tab' => 'sk']) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'sk' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">SK Unit</a>
                <a href="{{ route('pimpinan.documents', ['tab' => 'other']) }}" class="h-9 rounded-xl flex items-center justify-center {{ $activeTab === 'other' ? 'bg-white dark:bg-zinc-900 text-[#009846] shadow-2xs' : 'text-slate-600 dark:text-zinc-300' }}">Lainnya</a>
            </div>

            @if($activeTab === 'diploma')
                <div class="space-y-2.5">
                    @foreach($levels as $code => $label)
                        @php $doc = $diplomaMap->get($code); @endphp
                        <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-extrabold text-slate-900 dark:text-white">{{ $label }}</span>
                                    @if($doc)<span class="px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] text-[9px] font-extrabold">PDF</span>@endif
                                </div>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $doc ? ($doc['institution_name'] ?? 'Tersimpan') : 'Belum diunggah' }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if($doc)
                                    <a href="{{ route('pimpinan.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank" class="h-8 px-3 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold flex items-center">Lihat</a>
                                @endif
                                <button type="button" @click="formCategory = 'diploma'; formLevel = '{{ $code }}'; formTitle = '{{ addslashes($doc['institution_name'] ?? '') }}'; showSheet = true"
                                        class="h-8 px-3 rounded-xl bg-[#009846] text-white font-bold">{{ $doc ? 'Ganti' : 'Upload' }}</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @elseif($activeTab === 'sk')
                <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900 text-amber-800 dark:text-amber-200 text-[11px]">
                    SK unit <strong>{{ $context['target_unit']?->name }}</strong> bersifat lihat &amp; unduh (unggah hanya via Admin HRD Pusat).
                </div>
                <div class="space-y-2.5">
                    @forelse($skList as $sk)
                        <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <h4 class="font-extrabold text-slate-900 dark:text-white truncate">{{ $sk['title'] }}</h4>
                                <p class="text-[10px] text-slate-400">{{ $sk['document_number'] ?: ($sk['original_filename'] ?? 'PDF') }}</p>
                            </div>
                            <a href="{{ route('pimpinan.documents.download', [$sk['source'], $sk['unit_id'], $sk['id']]) }}" class="h-8 px-3 rounded-xl bg-[#009846] text-white font-bold flex items-center shrink-0">Unduh</a>
                        </div>
                    @empty
                        <div class="bg-white dark:bg-zinc-900 rounded-2xl p-8 text-center text-xs text-slate-400">Belum ada SK untuk unit ini.</div>
                    @endforelse
                </div>
            @else
                <button type="button" @click="formCategory = 'other'; formTitle = ''; showSheet = true"
                        class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold">+ Tambah Dokumen Lainnya</button>
                <div class="space-y-2.5">
                    @forelse($otherList as $doc)
                        <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <h4 class="font-extrabold text-slate-900 dark:text-white truncate">{{ $doc['title'] }}</h4>
                                <p class="text-[10px] text-slate-400">{{ !empty($doc['file_size']) ? number_format(max(1, $doc['file_size'] / 1024), 0) . ' KB • ' : '' }}{{ $doc['notes'] ?: ($doc['original_filename'] ?? '') }}</p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <a href="{{ route('pimpinan.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank" class="h-8 px-2.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold flex items-center">Lihat</a>
                                <form method="POST" action="{{ route('pimpinan.documents.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus dokumen?')">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="source" value="{{ $doc['source'] }}">
                                    <input type="hidden" name="unit_id" value="{{ $doc['unit_id'] }}">
                                    <input type="hidden" name="sync_uuid" value="{{ $doc['sync_uuid'] ?? '' }}">
                                    <input type="hidden" name="category" value="other">
                                    <button type="submit" class="h-8 px-2.5 rounded-xl bg-rose-50 text-rose-600 font-bold">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white dark:bg-zinc-900 rounded-2xl p-8 text-center text-xs text-slate-400">Belum ada dokumen lainnya.</div>
                    @endforelse
                </div>
            @endif
        @endif

        <div x-show="showSheet" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center">
            <div @click="showSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
            <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="formCategory === 'diploma' ? 'Unggah Ijazah PDF' : 'Unggah Dokumen Lainnya'"></h3>
                <form method="POST" action="{{ route('pimpinan.documents.store') }}" enctype="multipart/form-data" class="space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="category" :value="formCategory">
                    <template x-if="formCategory === 'diploma'">
                        <div class="space-y-3">
                            <input type="hidden" name="level" :value="formLevel">
                            <input type="text" name="institution_name" x-model="formTitle" placeholder="Nama Sekolah / Universitas" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                            <input type="text" name="graduation_year" placeholder="Tahun Lulus (2018)" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        </div>
                    </template>
                    <template x-if="formCategory === 'other'">
                        <div class="space-y-3">
                            <input type="text" name="title" x-model="formTitle" required placeholder="Judul Dokumen *" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                            <input type="text" name="notes" placeholder="Keterangan (opsional)" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        </div>
                    </template>
                    <input type="file" name="file" required :accept="formCategory === 'other' ? 'application/pdf,.pdf,image/*' : 'application/pdf,.pdf'"
                           onchange="window.compressSelectedFile(this, 'pimpinanMobFileOptInfo')"
                           class="w-full text-xs p-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                    <p id="pimpinanMobFileOptInfo" class="text-[11px] text-[#009846]"></p>
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm">Simpan &amp; Sinkronkan</button>
                </form>
            </div>
        </div>
    </div>
    @include('employees.partials.client-compress-script')
</x-mobile-layout>
