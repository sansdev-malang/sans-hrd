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

<x-admin-layout>
    <div class="p-3.5 sm:p-5 lg:p-6 space-y-5 text-left"
         x-data="{
            showModal: false,
            modalMode: 'create',
            targetDocId: null,
            formCategory: '{{ $activeTab }}',
            formLevel: 's1',
            formLevelLabel: 'S1 / D4',
            formTitle: '',
            formGradYear: '',
            formDocNumber: '',
            formNotes: '',
            openDiplomaModal(level, label) {
                const doc = (window.__pimDipMap || {})[level] || {};
                this.modalMode = 'create';
                this.targetDocId = null;
                this.formCategory = 'diploma';
                this.formLevel = level;
                this.formLevelLabel = label;
                this.formTitle = doc.institution_name || '';
                this.formGradYear = doc.graduation_year || '';
                this.formDocNumber = doc.diploma_number || '';
                this.formNotes = '';
                this.showModal = true;
            },
            openOtherCreate() {
                this.modalMode = 'create';
                this.targetDocId = null;
                this.formCategory = 'other';
                this.formTitle = '';
                this.formNotes = '';
                this.showModal = true;
            },
            openOtherEdit(docId) {
                const doc = (window.__pimOtherMap || {})[String(docId)] || {};
                this.modalMode = 'edit';
                this.targetDocId = doc.id || docId;
                this.formCategory = 'other';
                this.formTitle = doc.title || '';
                this.formNotes = doc.notes || '';
                this.showModal = true;
            }
         }">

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
                <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-slate-50">Dokumen Pegawai</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Arsip pribadi Ijazah PDF (SD–S3), SK unit <strong>{{ $context['target_unit']?->name ?? '-' }}</strong>, dan Dokumen Lainnya.
                </p>
            </div>
            @include('pimpinan.partials.unit-switcher')
        </section>

        @if(!$context['employee'])
            <div class="p-5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 text-xs text-amber-800 dark:text-amber-200">
                Akun belum tertaut ke data pegawai, sehingga fitur Dokumen Pegawai belum tersedia.
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-2 shadow-sm">
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['diploma' => 'Ijazah (PDF SD–S3)', 'sk' => 'SK Pegawai (Unit Aktif)', 'other' => 'Lainnya (PDF / Gambar)'] as $tKey => $tLabel)
                        <a href="{{ route('pimpinan.documents', ['tab' => $tKey]) }}"
                           class="px-4 py-2 rounded-lg text-xs font-semibold transition-all {{ $activeTab === $tKey ? 'bg-slate-900 dark:bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            {{ $tLabel }}
                        </a>
                    @endforeach
                </div>
                @if($activeTab === 'other')
                    <button type="button" @click="openOtherCreate()"
                            class="px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white text-xs font-semibold cursor-pointer">
                        + Tambah Dokumen
                    </button>
                @endif
            </div>

            @if($activeTab === 'diploma')
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($levels as $code => $label)
                        @php $doc = $diplomaMap->get($code); @endphp
                        <div class="bg-white dark:bg-slate-900 border {{ $doc ? 'border-emerald-200 dark:border-emerald-900/50' : 'border-slate-200 dark:border-slate-800' }} rounded-xl p-4 shadow-sm flex flex-col justify-between gap-3 text-xs">
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900 dark:text-slate-100">{{ $label }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $doc ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-400' }}">
                                        {{ $doc ? 'PDF Ada' : 'Kosong' }}
                                    </span>
                                </div>
                                @if($doc)
                                    <p class="text-[11px] text-slate-600 dark:text-slate-300">{{ $doc['institution_name'] ?? 'Dokumen Tersimpan' }}</p>
                                    <p class="text-[10px] text-slate-400">
                                        {{ collect([$doc['graduation_year'] ? 'Lulus ' . $doc['graduation_year'] : null, !empty($doc['file_size']) ? number_format(max(1, $doc['file_size'] / 1024), 0) . ' KB' : null])->filter()->implode(' • ') }}
                                    </p>
                                @else
                                    <p class="text-[11px] text-slate-400">Belum ada file PDF diunggah.</p>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                                @if($doc)
                                    <a href="{{ route('pimpinan.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold">Lihat</a>
                                    <a href="{{ route('pimpinan.documents.download', [$doc['source'], $doc['unit_id'], $doc['id']]) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-[11px] font-semibold">Unduh</a>
                                    <button type="button" @click="openDiplomaModal('{{ $code }}', '{{ addslashes($label) }}')"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-[11px] font-semibold cursor-pointer">Ganti</button>
                                    <form method="POST" action="{{ route('pimpinan.documents.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus ijazah {{ strtoupper($code) }}?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="source" value="{{ $doc['source'] }}">
                                        <input type="hidden" name="unit_id" value="{{ $doc['unit_id'] }}">
                                        <input type="hidden" name="category" value="diploma">
                                        <input type="hidden" name="level" value="{{ $code }}">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 text-[11px] font-semibold cursor-pointer">Hapus</button>
                                    </form>
                                @else
                                    <button type="button" @click="openDiplomaModal('{{ $code }}', '{{ addslashes($label) }}')"
                                            class="px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white text-[11px] font-semibold cursor-pointer">+ Upload PDF</button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

            @elseif($activeTab === 'sk')
                <div class="p-3.5 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/60 text-amber-800 dark:text-amber-200 text-xs flex items-center gap-2">
                    <i data-lucide="lock" class="w-4 h-4 shrink-0"></i>
                    <span>Daftar <strong>SK Pegawai (PDF)</strong> untuk unit <strong>{{ $context['target_unit']?->name }}</strong>. Upload &amp; pembaruan SK hanya dilakukan oleh Admin HRD Pusat.</span>
                </div>

                @if(empty($skList))
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-10 text-center text-xs text-slate-400">
                        Belum ada dokumen SK yang diterbitkan HRD untuk unit {{ $context['target_unit']?->name }}.
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($skList as $sk)
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm flex items-center justify-between gap-3 text-xs">
                                <div class="min-w-0">
                                    <h4 class="font-bold text-slate-900 dark:text-slate-100 truncate">{{ $sk['title'] }}</h4>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        {{ collect([!empty($sk['document_number']) ? 'No. SK: ' . $sk['document_number'] : null, !empty($sk['document_date']) ? $sk['document_date'] : null, !empty($sk['file_size']) ? number_format(max(1, $sk['file_size'] / 1024), 0) . ' KB' : null])->filter()->implode(' • ') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a href="{{ route('pimpinan.documents.download', [$sk['source'], $sk['unit_id'], $sk['id'], 'preview' => 1]) }}" target="_blank"
                                       class="px-3 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 font-semibold">Lihat</a>
                                    <a href="{{ route('pimpinan.documents.download', [$sk['source'], $sk['unit_id'], $sk['id']]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-indigo-600 text-white font-semibold">Unduh</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

            @else
                @if(empty($otherList))
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-10 text-center space-y-2 text-xs text-slate-400">
                        <p>Belum ada dokumen lainnya. Klik <strong>+ Tambah Dokumen</strong> untuk mengunggah PDF atau foto dokumen (teroptimasi otomatis).</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($otherList as $doc)
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-4 shadow-sm flex flex-col justify-between gap-3 text-xs">
                                <div>
                                    <div class="flex items-center justify-between gap-2">
                                        <h4 class="font-bold text-slate-900 dark:text-slate-100 truncate">{{ $doc['title'] }}</h4>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold uppercase text-slate-600 dark:text-slate-300">
                                            {{ str_contains($doc['mime_type'] ?? '', 'image') ? 'Gambar' : 'PDF' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">{{ $doc['notes'] ?: ($doc['original_filename'] ?? '') }}</p>
                                    @if(!empty($doc['file_size']))
                                        <p class="text-[10px] text-slate-400 mt-0.5">Ukuran: {{ number_format(max(1, $doc['file_size'] / 1024), 0) }} KB</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                                    <a href="{{ route('pimpinan.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold">Lihat</a>
                                    <a href="{{ route('pimpinan.documents.download', [$doc['source'], $doc['unit_id'], $doc['id']]) }}"
                                       class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-[11px] font-semibold">Unduh</a>
                                    @if($doc['source'] === 'hrd_doc')
                                        <button type="button" @click="openOtherEdit({{ $doc['id'] }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 text-[11px] font-semibold cursor-pointer">Edit</button>
                                    @endif
                                    <form method="POST" action="{{ route('pimpinan.documents.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="source" value="{{ $doc['source'] }}">
                                        <input type="hidden" name="unit_id" value="{{ $doc['unit_id'] }}">
                                        <input type="hidden" name="sync_uuid" value="{{ $doc['sync_uuid'] ?? '' }}">
                                        <input type="hidden" name="category" value="other">
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 text-[11px] font-semibold cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        @endif

        <template x-teleport="body">
            <div x-show="showModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 overflow-y-auto">
                <div @click="showModal = false" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>
                <div class="flex min-h-full items-center justify-center p-4">
                    <div class="relative w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-2xl p-6 text-left">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="formCategory === 'diploma' ? ('Unggah Ijazah PDF (' + formLevelLabel + ')') : (modalMode === 'edit' ? 'Edit Dokumen Lainnya' : 'Unggah Dokumen Lainnya')"></h3>
                            <button type="button" @click="showModal = false" class="p-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 cursor-pointer"><i data-lucide="x" class="w-4 h-4"></i></button>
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
                                        <input type="text" name="institution_name" x-model="formTitle" placeholder="Contoh: Universitas Negeri Surabaya" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Lulus (Opsional)</label>
                                            <input type="text" name="graduation_year" x-model="formGradYear" maxlength="10" placeholder="Contoh: 2020" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">No. Ijazah (Opsional)</label>
                                            <input type="text" name="diploma_number" x-model="formDocNumber" placeholder="Contoh: DN-05 Ma 0123456" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="formCategory === 'other'">
                                <div class="space-y-3">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Judul Dokumen <span class="text-rose-500">*</span></label>
                                        <input type="text" name="title" x-model="formTitle" required placeholder="Contoh: KTP / KK / Sertifikat Pendidik" class="w-full h-9 px-3 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg">
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Keterangan (Opsional)</label>
                                        <textarea name="notes" rows="2" x-model="formNotes" placeholder="Contoh: Catatan atau keterangan tambahan" class="w-full p-2.5 bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-lg"></textarea>
                                    </div>
                                </div>
                            </template>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1" x-text="formCategory === 'other' ? 'File (PDF / Gambar JPG, PNG, WebP)' : 'File PDF Saja (maks 10MB) *'"></label>
                                <input type="file" name="file" :required="modalMode !== 'edit'"
                                       :accept="formCategory === 'other' ? 'application/pdf,.pdf,image/*' : 'application/pdf,.pdf'"
                                       onchange="window.compressSelectedFile(this, 'pimpinanFileOptInfo')"
                                       class="w-full text-xs p-2 border border-slate-200 dark:border-slate-800 rounded-lg bg-slate-50 dark:bg-slate-950">
                                <p id="pimpinanFileOptInfo" class="text-[10px] text-emerald-600 dark:text-emerald-400 mt-1"></p>
                            </div>
                            <div class="pt-2 flex justify-end gap-2">
                                <button type="button" @click="showModal = false" class="h-9 px-4 border border-slate-200 dark:border-slate-800 rounded-lg font-semibold cursor-pointer">Batal</button>
                                <button type="submit" class="h-9 px-4 bg-slate-900 dark:bg-indigo-600 text-white rounded-lg font-semibold cursor-pointer">Simpan &amp; Sinkronkan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        window.__pimDipMap = @json($pimDipMap);
        window.__pimOtherMap = @json($pimOtherMap);
    </script>
    @include('employees.partials.client-compress-script')
</x-admin-layout>
