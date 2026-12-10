@php
    $isEdit = isset($announcement) && $announcement;
    $initCat = old('category', $isEdit ? ($announcement->category ?? 'umum') : 'umum');
    $initActive = old('is_active', $isEdit ? (bool) $announcement->is_active : true);
    $initPublish = old('publish_date', $isEdit ? ($announcement->publish_date ? $announcement->publish_date->format('Y-m-d\TH:i') : '') : now()->format('Y-m-d\TH:i'));
    $initExpiry = old('expiry_date', $isEdit && $announcement->expiry_date ? $announcement->expiry_date->format('Y-m-d\TH:i') : '');
    $initContent = old('content', $isEdit ? html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", (string) $announcement->content)), ENT_QUOTES, 'UTF-8') : '');
    $existingAttachment = $isEdit && $announcement->attachment ? basename((string) $announcement->attachment) : '';

    $targetUnits = $isEdit ? ($announcement->target_units ?? []) : [];
    $targetUnitIds = collect($targetUnits)->pluck('school_unit_id')->toArray();

    $catOptions = [
        'umum' => ['label' => 'Umum', 'icon' => 'megaphone', 'active' => 'border-indigo-500 bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300'],
        'kepegawaian' => ['label' => 'Kepegawaian', 'icon' => 'briefcase', 'active' => 'border-[#009846] bg-[#009846]/10 dark:bg-emerald-950/50 text-[#007a38] dark:text-emerald-300'],
        'akademik' => ['label' => 'Akademik', 'icon' => 'book-open', 'active' => 'border-sky-500 bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300'],
        'penting' => ['label' => 'Penting', 'icon' => 'alert-triangle', 'active' => 'border-rose-500 bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300'],
    ];
@endphp

<form method="POST"
      action="{{ $isEdit ? route('announcements.update', $announcement) : route('announcements.store') }}"
      enctype="multipart/form-data"
      x-data="{
          category: '{{ $initCat }}',
          isActive: {{ $initActive ? 'true' : 'false' }},
          existingFile: @js($existingAttachment),
          fileName: '',
          fileSize: '',
          fileError: '',
          submitting: false,
          onFileChange(e) {
              const f = e.target.files?.[0];
              this.fileError = '';
              if (!f) { this.fileName = ''; this.fileSize = ''; return; }
              if (f.size > 2 * 1024 * 1024) {
                  this.fileError = 'Ukuran lampiran melebihi batas maksimal 2 MB.';
                  e.target.value = '';
                  this.fileName = ''; this.fileSize = '';
                  return;
              }
              this.fileName = f.name;
              this.fileSize = f.size < 1024 ? (f.size + ' B') : (f.size < 1048576 ? Math.max(1, Math.round(f.size / 1024)) + ' KB' : (f.size / 1048576).toFixed(2) + ' MB');
          },
          submitForm(e) {
              if (this.submitting) return;
              this.submitting = true;
              window.showMobileSavingOverlay?.('{{ $isEdit ? 'Menyimpan perubahan & menyinkronkan...' : 'Menerbitkan & menyinkronkan pengumuman...' }}');
              e.target.submit();
          }
      }"
      @submit.prevent="submitForm($event)"
      class="space-y-4">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <!-- INFORMASI UTAMA -->
    <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4.5 shadow-2xs space-y-4 text-xs">
        <div class="space-y-1.5">
            <label for="hrd-ann-title" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                Judul Pengumuman <span class="text-rose-500">*</span>
            </label>
            <input id="hrd-ann-title" type="text" name="title" value="{{ old('title', $isEdit ? $announcement->title : '') }}" required
                   placeholder="Contoh: Pembaruan Kebijakan Kepegawaian"
                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
            @error('title') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                Kategori <span class="text-rose-500">*</span>
            </label>
            <input type="hidden" name="category" :value="category">
            <div class="grid grid-cols-2 gap-2">
                @foreach($catOptions as $cKey => $cMeta)
                    <button type="button" @click="category = '{{ $cKey }}'"
                            :class="category === '{{ $cKey }}' ? '{{ $cMeta['active'] }} ring-1 ring-current/20' : 'border-slate-200 dark:border-zinc-800 bg-slate-50/80 dark:bg-zinc-950 text-slate-600 dark:text-zinc-300'"
                            class="h-10 px-3 rounded-2xl border text-xs font-extrabold flex items-center gap-2 transition-all active:scale-[0.98]">
                        <i data-lucide="{{ $cMeta['icon'] }}" class="w-3.5 h-3.5 shrink-0"></i>
                        <span>{{ $cMeta['label'] }}</span>
                    </button>
                @endforeach
            </div>
            @error('category') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
        </div>

        <div class="space-y-1.5">
            <label for="hrd-ann-content" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                Isi Pengumuman <span class="text-rose-500">*</span>
            </label>
            <textarea id="hrd-ann-content" name="content" rows="6" required placeholder="Tulis isi pengumuman secara lengkap..."
                      class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-900 dark:text-white leading-relaxed focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">{{ $initContent }}</textarea>
            @error('content') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
        </div>
    </section>

    <!-- JADWAL, LAMPIRAN & STATUS -->
    <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4.5 shadow-2xs space-y-3.5 text-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div class="space-y-1">
                <label class="block text-[10px] font-bold uppercase text-slate-400">Tanggal Terbit</label>
                <input type="datetime-local" name="publish_date" value="{{ $initPublish }}"
                       class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-zinc-100">
                @error('publish_date') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-1">
                <label class="block text-[10px] font-bold uppercase text-slate-400">Tanggal Berakhir (Opsional)</label>
                <input type="datetime-local" name="expiry_date" value="{{ $initExpiry }}"
                       class="w-full h-10 px-3 rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-xs text-slate-800 dark:text-zinc-100">
                @error('expiry_date') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="space-y-1.5">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400">
                Lampiran <span class="font-normal lowercase text-slate-400">(opsional &bull; maks 2 MB)</span>
            </label>
            <label for="hrd-ann-file"
                   :class="fileError ? 'border-rose-400 bg-rose-50/60 dark:bg-rose-950/30' : (fileName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60')"
                   class="flex items-center gap-3 p-3.5 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                      :class="fileName ? 'bg-[#009846] text-white' : 'bg-[#009846]/12 text-[#009846] dark:text-emerald-400'">
                    <i data-lucide="paperclip" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate"
                       x-text="fileName || (existingFile ? ('File saat ini: ' + existingFile) : 'Ketuk untuk pilih lampiran')"></p>
                    <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate"
                       x-text="fileName ? ('Siap diunggah • ' + fileSize) : 'PDF / Gambar / Dokumen • Maksimal 2 MB'"></p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0"
                      x-text="fileName || existingFile ? 'Ganti' : 'Pilih'"></span>
            </label>
            <input id="hrd-ann-file" type="file" name="attachment" @change="onFileChange($event)" class="sr-only">
            @error('attachment') <p class="text-[11px] text-rose-500 font-semibold">{{ $message }}</p> @enderror
            <p x-show="fileError" x-text="fileError" class="text-[11px] font-semibold text-rose-500"></p>
        </div>

        <label class="flex items-center gap-2.5 pt-2 border-t border-slate-100 dark:border-zinc-800 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" x-model="isActive"
                   class="w-4 h-4 rounded text-[#009846] border-slate-300 dark:border-zinc-700 focus:ring-[#009846]">
            <span class="font-bold text-slate-700 dark:text-zinc-200">Aktifkan &amp; Terbitkan Sekarang</span>
        </label>
    </section>

    @if(isset($units) && count($units) > 0)
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4.5 space-y-3 shadow-2xs text-xs">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-zinc-400">Distribusi Target Unit</p>
                <span class="text-[10px] text-slate-400">Opsional</span>
            </div>
            <div class="space-y-2.5">
                @foreach($units as $unit)
                    @php
                        $isUnitEnabled = $isEdit && in_array($unit->id, $targetUnitIds);
                        $targetInfo = $isEdit ? collect($targetUnits)->firstWhere('school_unit_id', $unit->id) : null;
                        $unitAudience = $targetInfo['target_audience'] ?? 'global';
                        $audArr = explode(',', $unitAudience);
                        $checkedAudiences = [];
                        if ($isUnitEnabled) {
                            foreach (['management', 'teacher', 'employee', 'student', 'parent'] as $aKey) {
                                if (in_array($aKey, $audArr) || in_array('global', $audArr)) {
                                    $checkedAudiences[] = $aKey;
                                }
                            }
                        }
                    @endphp
                    <div class="rounded-2xl border border-slate-200 dark:border-zinc-800 bg-slate-50/50 dark:bg-zinc-950 p-3 space-y-2.5"
                         x-data="{ enabled: {{ $isUnitEnabled ? 'true' : 'false' }}, audiences: @js($checkedAudiences), toggle() { this.enabled = !this.enabled; this.audiences = this.enabled ? ['management','teacher','employee','student','parent'] : []; } }">
                        <label class="flex items-center justify-between gap-2 font-bold text-slate-800 dark:text-zinc-100 cursor-pointer" @click.prevent="toggle()">
                            <span>{{ $unit->name }}</span>
                            <input type="checkbox" name="units[{{ $unit->id }}][enabled]" value="1" :checked="enabled" class="w-4 h-4 rounded text-[#009846] pointer-events-none">
                        </label>
                        <div x-show="enabled" x-cloak class="pt-2 border-t border-slate-200/70 dark:border-zinc-800 flex flex-wrap gap-1.5">
                            @foreach(['management' => 'Manajemen', 'teacher' => 'Guru', 'employee' => 'Staf', 'student' => 'Siswa', 'parent' => 'Wali Murid'] as $audVal => $audLabel)
                                <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 text-[11px] font-semibold text-slate-700 dark:text-zinc-200">
                                    <input type="checkbox" name="units[{{ $unit->id }}][audiences][]" value="{{ $audVal }}" :disabled="!enabled" x-model="audiences" class="w-3.5 h-3.5 rounded text-[#009846]">
                                    <span>{{ $audLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <button type="submit" :disabled="submitting"
            class="w-full h-12 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-sm font-extrabold flex items-center justify-center gap-2 shadow-sm disabled:opacity-60 active:scale-[0.99] transition-all">
        <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="submitting" x-cloak></i>
        <span x-text="submitting ? '{{ $isEdit ? 'Menyimpan...' : 'Menerbitkan...' }}' : '{{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Pengumuman' }}'">
            {{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Pengumuman' }}
        </span>
    </button>
</form>
