@php
    $pimDipMap = [];
    foreach ($levels as $code => $label) {
        if ($d = $diplomaMap->get($code)) {
            $pimDipMap[$code] = [
                'institution_name' => $d['institution_name'] ?? '',
                'graduation_year' => $d['graduation_year'] ?? '',
                'diploma_number' => $d['diploma_number'] ?? '',
            ];
        }
    }
    $pimOtherMap = [];
    foreach ($otherList as $o) {
        $pimOtherMap[(string) $o['id']] = [
            'id' => $o['id'],
            'title' => $o['title'] ?? '',
            'notes' => $o['notes'] ?? '',
        ];
    }
@endphp

<x-mobile-layout :title="'Dokumen Pegawai'" :subtitle="$context['target_unit']?->name ?? 'Arsip Pribadi'" :backUrl="route('pimpinan.profile')">
    <div class="p-4 space-y-4"
         x-data="{
            activeTab: '{{ $activeTab }}',
            switchTab(tab) {
                if (this.activeTab === tab) return;
                this.activeTab = tab;
                this.formCategory = tab;
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tab);
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            },
            showSheet: false,
            modalMode: 'create',
            targetDocId: null,
            formCategory: '{{ $activeTab }}',
            formLevel: 's1',
            formLevelLabel: 'S1 / D4',
            formTitle: '',
            formGradYear: '',
            formDocNumber: '',
            formNotes: '',
            selectedFileName: '',
            selectedFileSize: '',
            submitting: false,
            formatBytes(bytes) {
                if (!bytes) return '';
                if (bytes < 1024) return bytes + ' B';
                if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
                return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
            },
            openDiploma(level, label) {
                const doc = (window.__pimMobDipMap || {})[level] || {};
                this.modalMode = 'create';
                this.targetDocId = null;
                this.formCategory = 'diploma';
                this.formLevel = level;
                this.formLevelLabel = label;
                this.formTitle = doc.institution_name || '';
                this.formGradYear = doc.graduation_year || '';
                this.formDocNumber = doc.diploma_number || '';
                this.formNotes = '';
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.submitting = false;
                if (this.$refs.pimDocFile) this.$refs.pimDocFile.value = '';
                const info = document.getElementById('pimpinanMobFileOptInfo');
                if (info) info.textContent = '';
                this.showSheet = true;
            },
            openOtherCreate() {
                this.modalMode = 'create';
                this.targetDocId = null;
                this.formCategory = 'other';
                this.formTitle = '';
                this.formNotes = '';
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.submitting = false;
                if (this.$refs.pimDocFile) this.$refs.pimDocFile.value = '';
                const info = document.getElementById('pimpinanMobFileOptInfo');
                if (info) info.textContent = '';
                this.showSheet = true;
            },
            openOtherEdit(docId) {
                const doc = (window.__pimMobOtherMap || {})[String(docId)] || {};
                this.modalMode = 'edit';
                this.targetDocId = doc.id || docId;
                this.formCategory = 'other';
                this.formTitle = doc.title || '';
                this.formNotes = doc.notes || '';
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.submitting = false;
                if (this.$refs.pimDocFile) this.$refs.pimDocFile.value = '';
                const info = document.getElementById('pimpinanMobFileOptInfo');
                if (info) info.textContent = '';
                this.showSheet = true;
            }
         }">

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
                <button type="button" @click="switchTab('diploma')"
                        :class="activeTab === 'diploma' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                        class="h-9 rounded-xl flex items-center justify-center transition-all">Ijazah</button>
                <button type="button" @click="switchTab('sk')"
                        :class="activeTab === 'sk' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                        class="h-9 rounded-xl flex items-center justify-center transition-all">SK Unit</button>
                <button type="button" @click="switchTab('other')"
                        :class="activeTab === 'other' ? 'bg-white dark:bg-zinc-900 text-[#009846] dark:text-emerald-400 shadow-2xs' : 'text-slate-600 dark:text-zinc-300'"
                        class="h-9 rounded-xl flex items-center justify-center transition-all">Lainnya</button>
            </div>

            <div x-show="activeTab === 'diploma'" @if($activeTab !== 'diploma') style="display: none;" @endif class="space-y-2.5">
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
                                <a href="{{ route('pimpinan.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank" class="h-8 px-2.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold flex items-center">Lihat</a>
                                <button type="button" @click="openDiploma('{{ $code }}', '{{ addslashes($label) }}')" class="h-8 px-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 font-bold">Ganti</button>
                                <form method="POST" action="{{ route('pimpinan.documents.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus ijazah {{ $code }}?')">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="source" value="{{ $doc['source'] }}">
                                    <input type="hidden" name="unit_id" value="{{ $doc['unit_id'] }}">
                                    <input type="hidden" name="category" value="diploma">
                                    <input type="hidden" name="level" value="{{ $code }}">
                                    <button type="submit" class="h-8 px-2.5 rounded-xl bg-rose-50 text-rose-600 font-bold">Hapus</button>
                                </form>
                            @else
                                <button type="button" @click="openDiploma('{{ $code }}', '{{ addslashes($label) }}')" class="h-8 px-3 rounded-xl bg-[#009846] text-white font-bold">Upload</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div x-show="activeTab === 'sk'" @if($activeTab !== 'sk') style="display: none;" @endif class="space-y-3">
                <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900 text-amber-800 dark:text-amber-200 text-[11px]">
                    SK unit <strong>{{ $context['target_unit']?->name }}</strong> bersifat lihat &amp; unduh (unggah hanya via Admin HRD Pusat).
                </div>
                <div class="space-y-2.5">
                    @forelse($skList as $sk)
                        <div class="p-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <h4 class="font-extrabold text-slate-900 dark:text-white truncate">{{ $sk['title'] }}</h4>
                                <p class="text-[10px] text-slate-400">{{ !empty($sk['document_number']) ? 'No. SK: ' . $sk['document_number'] : ($sk['original_filename'] ?? 'PDF') }}</p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <a href="{{ route('pimpinan.documents.download', [$sk['source'], $sk['unit_id'], $sk['id'], 'preview' => 1]) }}" target="_blank" class="h-8 px-2.5 rounded-xl border border-slate-200 dark:border-zinc-700 font-bold flex items-center">Lihat</a>
                                <a href="{{ route('pimpinan.documents.download', [$sk['source'], $sk['unit_id'], $sk['id']]) }}" class="h-8 px-3 rounded-xl bg-[#009846] text-white font-bold flex items-center">Unduh</a>
                            </div>
                        </div>
                    @empty
                        <div class="bg-white dark:bg-zinc-900 rounded-2xl p-8 text-center text-xs text-slate-400">Belum ada SK untuk unit ini.</div>
                    @endforelse
                </div>
            </div>

            <div x-show="activeTab === 'other'" @if($activeTab !== 'other') style="display: none;" @endif class="space-y-3">
                <button type="button" @click="openOtherCreate()"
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
                                @if($doc['source'] === 'hrd_doc')
                                    <button type="button" @click="openOtherEdit({{ $doc['id'] }})" class="h-8 px-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 font-bold">Edit</button>
                                @endif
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
            </div>
        @endif

        <template x-teleport="body">
            <div x-show="showSheet" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[70] flex items-end justify-center">
                <div @click="showSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 space-y-4">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white" x-text="formCategory === 'diploma' ? ('Unggah Ijazah PDF (' + formLevelLabel + ')') : (modalMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Unggah Dokumen Lainnya')"></h3>
                        <button type="button" @click="showSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <form method="POST" :action="modalMode === 'edit' && targetDocId ? '/pimpinan/documents/' + targetDocId : '{{ route('pimpinan.documents.store') }}'" enctype="multipart/form-data" class="space-y-3 text-xs">
                        @csrf
                        <template x-if="modalMode === 'edit'">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="category" :value="formCategory">
                        <template x-if="formCategory === 'diploma'">
                            <div class="space-y-3">
                                <input type="hidden" name="level" :value="formLevel">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nama Sekolah / Universitas (Opsional)</label>
                                    <input type="text" name="institution_name" x-model="formTitle" placeholder="Contoh: Universitas Negeri Surabaya" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Lulus (Opsional)</label>
                                        <input type="text" name="graduation_year" x-model="formGradYear" placeholder="Contoh: 2020" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. Ijazah (Opsional)</label>
                                        <input type="text" name="diploma_number" x-model="formDocNumber" placeholder="Contoh: DN-05 Ma 0123456" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                    </div>
                                </div>
                            </div>
                        </template>
                        <template x-if="formCategory === 'other'">
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Judul Dokumen <span class="text-rose-500">*</span></label>
                                    <input type="text" name="title" x-model="formTitle" required placeholder="Contoh: KTP / KK / Sertifikat Pendidik" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Keterangan (Opsional)</label>
                                    <input type="text" name="notes" x-model="formNotes" placeholder="Contoh: Catatan atau keterangan tambahan" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                </div>
                            </div>
                        </template>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">
                                File Dokumen <span x-show="modalMode !== 'edit'" class="text-rose-500">*</span>
                            </label>
                            <label for="pimMobDocFile"
                                   :class="selectedFileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                      :class="selectedFileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                                    <svg x-show="!selectedFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/></svg>
                                    <svg x-show="selectedFileName" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="selectedFileName || (modalMode === 'edit' ? 'Ketuk jika ingin mengganti file' : 'Ketuk untuk pilih berkas')"></p>
                                    <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="selectedFileSize ? ('Ukuran: ' + selectedFileSize + ' • Siap diunggah') : (formCategory === 'other' ? 'Format PDF, JPG, PNG, atau WEBP' : 'Hanya dokumen PDF (.pdf)')"></p>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="selectedFileName ? 'Ganti' : 'Pilih'"></span>
                            </label>
                            <input id="pimMobDocFile" x-ref="pimDocFile" type="file" name="file" :required="modalMode !== 'edit'"
                                   :accept="formCategory === 'other' ? 'application/pdf,.pdf,image/*' : 'application/pdf,.pdf'"
                                   onchange="window.compressSelectedFile(this, 'pimpinanMobFileOptInfo')"
                                   @change="const f = $event.target.files?.[0]; selectedFileName = f ? f.name : ''; selectedFileSize = f ? formatBytes(f.size) : '';"
                                   class="sr-only">
                            <p id="pimpinanMobFileOptInfo" class="text-[11px] font-semibold text-[#009846] mt-1"></p>
                        </div>
                        <button type="submit" :disabled="submitting" @click="submitting = true"
                                :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                                class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm flex items-center justify-center gap-2 transition">
                            <span x-text="submitting ? 'Menyimpan &amp; Sinkronkan...' : 'Simpan &amp; Sinkronkan'">Simpan &amp; Sinkronkan</span>
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </div>

    <script>
        window.__pimMobDipMap = @json($pimDipMap);
        window.__pimMobOtherMap = @json($pimOtherMap);
    </script>
    @include('employees.partials.client-compress-script')
</x-mobile-layout>
