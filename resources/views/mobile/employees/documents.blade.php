@php
    $empJsMap = [];
    $docJsMap = [];
    foreach ($employees as $idx => $e) {
        $empKey = (string) ($e['effective_unit_id'] . '-' . $e['effective_employee_id'] . '-' . $idx);
        $empJsMap[$empKey] = [
            'name' => $e['name'] ?? '',
            'unit_name' => $e['unit_name'] ?? '',
            'effective_unit_id' => $e['effective_unit_id'] ?? '',
            'effective_employee_id' => $e['effective_employee_id'] ?? '',
            'email' => $e['email'] ?? '',
        ];
        foreach (['merged_sk', 'merged_other'] as $bucket) {
            foreach (($e[$bucket] ?? []) as $d) {
                $dk = ($d['source'] ?? 'doc') . '-' . ($d['id'] ?? uniqid());
                $docJsMap[$dk] = [
                    'id' => $d['id'] ?? null,
                    'title' => $d['title'] ?? '',
                    'document_number' => $d['document_number'] ?? '',
                    'document_date' => $d['document_date'] ?? '',
                    'notes' => $d['notes'] ?? '',
                ];
            }
        }
    }
@endphp

<x-mobile-layout :title="'Dokumen Pegawai'" :subtitle="['diploma' => 'Ijazah PDF (SD–S3)', 'sk' => 'SK Pegawai (Per Unit)', 'other' => 'Dokumen Lainnya'][$activeTab]" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-3.5" data-ajax-scope
         x-data="{
            activeTab: '{{ $activeTab }}',
            switchTab(tab) {
                if (this.activeTab === tab) return;
                this.activeTab = tab;
                this.formCategory = tab;
                const labels = { diploma: 'Ijazah PDF (SD–S3)', sk: 'SK Pegawai (Per Unit)', other: 'Dokumen Lainnya' };
                const subEl = document.getElementById('mobile-header-subtitle');
                if (subEl && labels[tab]) subEl.textContent = labels[tab];
                try {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', tab);
                    window.history.replaceState({}, '', url.toString());
                } catch (e) {}
            },
            unitFilterUrl(unitId) {
                const params = new URLSearchParams();
                params.set('tab', this.activeTab);
                if (unitId) params.set('unit', unitId);
                let s = '';
                try { s = (new URL(window.location.href)).searchParams.get('search') || ''; } catch (e) {}
                if (s) params.set('search', s);
                return '{{ route('employees.documents.index') }}?' + params.toString();
            },
            showSheet: false,
            modalMode: 'create',
            targetDocId: null,
            selectedEmp: {},
            formCategory: '{{ $activeTab }}',
            formLevel: 's1',
            formLevelLabel: 'S1 / D4',
            levelLocked: false,
            formTitle: '',
            formGradYear: '',
            formDocNumber: '',
            formDocDate: '',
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
            openCreate(empKey, presetLevel = null, presetLabel = null) {
                this.modalMode = 'create';
                this.targetDocId = null;
                this.selectedEmp = (window.__hrdMobEmpMap || {})[empKey] || {};
                this.formCategory = this.activeTab;
                this.levelLocked = !!presetLevel;
                this.formLevel = presetLevel || 's1';
                this.formLevelLabel = presetLabel || 'S1 / D4';
                this.formTitle = '';
                this.formGradYear = '';
                this.formDocNumber = '';
                this.formDocDate = '';
                this.formNotes = '';
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.submitting = false;
                if (this.$refs.hrdAdmDocFile) this.$refs.hrdAdmDocFile.value = '';
                const info = document.getElementById('hrdMobAdminOptInfo');
                if (info) info.textContent = '';
                this.showSheet = true;
            },
            openEdit(empKey, docKey) {
                const doc = (window.__hrdMobDocMap || {})[docKey] || {};
                this.modalMode = 'edit';
                this.targetDocId = doc.id || null;
                this.selectedEmp = (window.__hrdMobEmpMap || {})[empKey] || {};
                this.formCategory = this.activeTab;
                this.levelLocked = false;
                this.formTitle = doc.title || '';
                this.formDocNumber = doc.document_number || '';
                this.formDocDate = doc.document_date || '';
                this.formNotes = doc.notes || '';
                this.selectedFileName = '';
                this.selectedFileSize = '';
                this.submitting = false;
                if (this.$refs.hrdAdmDocFile) this.$refs.hrdAdmDocFile.value = '';
                const info = document.getElementById('hrdMobAdminOptInfo');
                if (info) info.textContent = '';
                this.showSheet = true;
            }
         }">

        <!-- CATEGORY TABS -->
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

        <!-- SEARCH & UNIT CHIPS -->
        <form method="GET" action="{{ route('employees.documents.index') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" :value="activeTab">
            <span data-ajax-sync="search-hidden">
                @if(request('unit')) <input type="hidden" name="unit" value="{{ request('unit') }}"> @endif
            </span>
            <div class="relative flex-1 min-w-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama pegawai / NIY..."
                       class="w-full h-11 pl-10 pr-3.5 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-xs font-medium text-slate-800 dark:text-white focus:outline-none focus:border-[#009846] focus:ring-2 focus:ring-[#009846]/15">
            </div>
            <button type="submit" class="h-11 px-4 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 active:scale-95 transition">Cari</button>
        </form>

        <div data-ajax-links data-ajax-sync="unit-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
            <a :href="unitFilterUrl('')"
               class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ !request('unit') ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">Semua</a>
            @foreach($schoolUnits as $unit)
                <a :href="unitFilterUrl('{{ $unit->id }}')"
                   class="px-3.5 h-8 rounded-full flex items-center text-[11px] font-extrabold whitespace-nowrap {{ (string) request('unit') === (string) $unit->id ? 'bg-[#009846] text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300' }}">{{ $unit->name }}</a>
            @endforeach
        </div>

        <!-- EMPLOYEE CARDS -->
        <div data-ajax-results class="space-y-2.5">
        <div class="space-y-2.5">
            @forelse($employees as $idx => $emp)
                @php $empKey = (string) ($emp['effective_unit_id'] . '-' . $emp['effective_employee_id'] . '-' . $idx); @endphp
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-2xl p-4 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase">{{ $emp['unit_name'] }}</span>
                            <h3 class="text-sm font-extrabold text-slate-900 dark:text-white mt-1 truncate">{{ $emp['name'] }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                                {{ !empty($emp['niy']) ? 'NIY: ' . $emp['niy'] . ' • ' : '' }}{{ $emp['position'] ?? ($emp['employee_type']['name'] ?? '-') }}
                            </p>
                        </div>
                        <button type="button" @click="openCreate('{{ $empKey }}')"
                                class="h-8 px-3 rounded-xl bg-[#009846] text-white text-[11px] font-extrabold shrink-0"
                                x-text="activeTab === 'sk' ? '+ Tambah SK' : '+ Upload'"></button>
                    </div>

                    <div x-show="activeTab === 'diploma'" @if($activeTab !== 'diploma') style="display: none;" @endif class="flex flex-wrap gap-1.5">
                        @foreach($levels as $code => $label)
                            @php $doc = $emp['merged_diplomas'][$code] ?? null; @endphp
                            @if($doc)
                                <a href="{{ route('employees.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/70 dark:border-emerald-900 text-[#009846] dark:text-emerald-400 text-[11px] font-extrabold">
                                    {{ strtoupper($code) }}
                                </a>
                            @else
                                <button type="button" @click="openCreate('{{ $empKey }}', '{{ $code }}', '{{ addslashes($label) }}')"
                                        class="inline-flex items-center px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-zinc-800 text-slate-500 text-[11px] font-semibold">
                                    + {{ strtoupper($code) }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    <div x-show="activeTab === 'sk'" @if($activeTab !== 'sk') style="display: none;" @endif class="space-y-2">
                        @forelse(($emp['merged_sk'] ?? []) as $doc)
                            @php $docKey = ($doc['source'] ?? 'doc') . '-' . ($doc['id'] ?? ''); @endphp
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 dark:text-white truncate">{{ $doc['title'] }}</div>
                                    <div class="text-[10px] text-slate-400 truncate">
                                        @if(!empty($doc['document_number'])) No. SK: {{ $doc['document_number'] }} • @endif
                                        {{ !empty($doc['file_size']) ? number_format(max(1, $doc['file_size'] / 1024), 0) . ' KB • ' : '' }}{{ $doc['original_filename'] ?? '' }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <a href="{{ route('employees.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank" class="px-2 py-1 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold">Lihat</a>
                                    @if($doc['source'] === 'hrd_doc')
                                        <button type="button" @click="openEdit('{{ $empKey }}', '{{ $docKey }}')" class="px-2 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-[10px] font-bold">Edit</button>
                                    @endif
                                    <form method="POST" action="{{ route('employees.documents.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="source" value="{{ $doc['source'] }}">
                                        <input type="hidden" name="unit_id" value="{{ $doc['unit_id'] }}">
                                        <input type="hidden" name="employee_id" value="{{ $emp['effective_employee_id'] }}">
                                        <input type="hidden" name="sync_uuid" value="{{ $doc['sync_uuid'] ?? '' }}">
                                        <input type="hidden" name="category" value="sk">
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 text-rose-600 text-[10px] font-bold">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-[11px] text-slate-400 italic">Belum ada SK.</p>
                        @endforelse
                    </div>

                    <div x-show="activeTab === 'other'" @if($activeTab !== 'other') style="display: none;" @endif class="space-y-2">
                        @forelse(($emp['merged_other'] ?? []) as $doc)
                            @php $docKey = ($doc['source'] ?? 'doc') . '-' . ($doc['id'] ?? ''); @endphp
                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="font-bold text-slate-800 dark:text-white truncate">{{ $doc['title'] }}</div>
                                    <div class="text-[10px] text-slate-400 truncate">
                                        {{ !empty($doc['file_size']) ? number_format(max(1, $doc['file_size'] / 1024), 0) . ' KB • ' : '' }}{{ $doc['original_filename'] ?? '' }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <a href="{{ route('employees.documents.download', [$doc['source'], $doc['unit_id'], $doc['id'], 'preview' => 1]) }}" target="_blank" class="px-2 py-1 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold">Lihat</a>
                                    @if($doc['source'] === 'hrd_doc')
                                        <button type="button" @click="openEdit('{{ $empKey }}', '{{ $docKey }}')" class="px-2 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-[10px] font-bold">Edit</button>
                                    @endif
                                    <form method="POST" action="{{ route('employees.documents.destroy', $doc['id']) }}" onsubmit="return confirm('Hapus dokumen ini?')">
                                        @csrf @method('DELETE')
                                        <input type="hidden" name="source" value="{{ $doc['source'] }}">
                                        <input type="hidden" name="unit_id" value="{{ $doc['unit_id'] }}">
                                        <input type="hidden" name="employee_id" value="{{ $emp['effective_employee_id'] }}">
                                        <input type="hidden" name="sync_uuid" value="{{ $doc['sync_uuid'] ?? '' }}">
                                        <input type="hidden" name="category" value="other">
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 text-rose-600 text-[10px] font-bold">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-[11px] text-slate-400 italic">Belum ada dokumen.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl py-12 text-center text-xs text-slate-400">Tidak ada data pegawai ditemukan.</div>
            @endforelse
        </div>
        </div>

        <!-- BOTTOM SHEET UPLOAD / EDIT -->
        <template x-teleport="body">
            <div x-show="showSheet" x-cloak style="z-index: 9999;" class="fixed inset-0 z-[70] flex items-end justify-center">
                <div @click="showSheet = false" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>
                <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-8 border-t border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
                    <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900 dark:text-white"
                                x-text="(modalMode === 'edit' ? 'Edit ' : 'Unggah ') + (formCategory === 'diploma' ? ('Ijazah PDF' + (levelLocked ? ' (' + formLevelLabel + ')' : '')) : (formCategory === 'sk' ? 'SK Pegawai (PDF)' : 'Dokumen Lainnya'))"></h3>
                            <p class="text-xs text-slate-500" x-text="(selectedEmp.name || '') + ' • ' + (selectedEmp.unit_name || '')"></p>
                        </div>
                        <button type="button" @click="showSheet = false" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-600 dark:text-zinc-300" aria-label="Tutup">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                    <form method="POST" :action="modalMode === 'edit' && targetDocId ? '/employees/documents/' + targetDocId : '{{ route('employees.documents.store') }}'" enctype="multipart/form-data" @submit="submitting = true" class="space-y-3 text-xs">
                        @csrf
                        <template x-if="modalMode === 'edit'">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <input type="hidden" name="school_unit_id" :value="selectedEmp.effective_unit_id">
                        <input type="hidden" name="employee_id" :value="selectedEmp.effective_employee_id">
                        <input type="hidden" name="employee_email" :value="selectedEmp.email">
                        <input type="hidden" name="category" :value="formCategory">
                        <input type="hidden" name="filter_unit" value="{{ request('unit') }}">
                        <input type="hidden" name="filter_search" value="{{ request('search') }}">
                        <template x-if="formCategory === 'diploma'">
                            <div class="space-y-3">
                                <template x-if="levelLocked">
                                    <input type="hidden" name="level" :value="formLevel">
                                </template>
                                <template x-if="!levelLocked">
                                    <select name="level" x-model="formLevel" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                                        @foreach($levels as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                    </select>
                                </template>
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
                        <template x-if="formCategory !== 'diploma'">
                            <div class="space-y-3">
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1" x-text="formCategory === 'sk' ? 'Judul SK *' : 'Judul Dokumen *'"></label>
                                    <input type="text" name="title" x-model="formTitle" required :placeholder="formCategory === 'sk' ? 'Contoh: SK Pengangkatan GTY 2026' : 'Contoh: KTP / KK / Sertifikat Pendidik'" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold">
                                </div>
                                <template x-if="formCategory === 'sk'">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Nomor SK</label>
                                            <input type="text" name="document_number" x-model="formDocNumber" placeholder="Contoh: 800/012/SK/YYS/2026" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tanggal SK (Opsional)</label>
                                            <input type="date" name="document_date" x-model="formDocDate" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                        </div>
                                    </div>
                                </template>
                                <div>
                                    <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Keterangan (Opsional)</label>
                                    <input type="text" name="notes" x-model="formNotes" placeholder="Contoh: Berlaku hingga tahun 2028" class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                                </div>
                            </div>
                        </template>
                        <div>
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">
                                File Dokumen <span x-show="modalMode !== 'edit'" class="text-rose-500">*</span>
                            </label>
                            <label for="hrdMobAdmDocFile"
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
                            <input id="hrdMobAdmDocFile" x-ref="hrdAdmDocFile" type="file" name="file" :required="modalMode !== 'edit'"
                                   :accept="formCategory === 'other' ? 'application/pdf,.pdf,image/*' : 'application/pdf,.pdf'"
                                   onchange="window.compressSelectedFile(this, 'hrdMobAdminOptInfo')"
                                   @change="const f = $event.target.files?.[0]; selectedFileName = f ? f.name : ''; selectedFileSize = f ? formatBytes(f.size) : '';"
                                   class="sr-only">
                            <p id="hrdMobAdminOptInfo" class="text-[11px] font-semibold text-[#009846] mt-1"></p>
                        </div>
                        <button type="submit" :disabled="submitting"
                                :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                                class="w-full h-12 rounded-2xl bg-[#009846] text-white font-extrabold text-sm flex items-center justify-center gap-2 transition">
                            <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Menyimpan &amp; Sinkronkan...' : 'Simpan &amp; Sinkronkan'">Simpan &amp; Sinkronkan</span>
                        </button>
                    </form>
                </div>
            </div>
        </template>
    </div>

    <script>
        window.__hrdMobEmpMap = @json($empJsMap);
        window.__hrdMobDocMap = @json($docJsMap);
    </script>
    @include('employees.partials.client-compress-script')
</x-mobile-layout>
