<x-mobile-layout :title="'Buat Pengumuman'" :subtitle="'Informasi Terpusat'" :backUrl="route('announcements.index')" :hideBottomNav="true">
    <div class="p-4">
        <form method="POST" action="{{ route('announcements.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs text-xs">
                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Judul Pengumuman *</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: Pembaruan Sistem Kepegawaian"
                           class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-bold">
                    @error('title') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Kategori *</label>
                    <select name="category" required class="w-full h-11 px-3 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 font-bold text-slate-900 dark:text-white">
                        <option value="umum" @selected(old('category') == 'umum')>Umum / Info Sekolah</option>
                        <option value="akademik" @selected(old('category') == 'akademik')>Kurikulum / Akademik</option>
                        <option value="kepegawaian" @selected(old('category') == 'kepegawaian')>Kepegawaian / HRD</option>
                        <option value="penting" @selected(old('category') == 'penting')>Penting / Urgent</option>
                    </select>
                    @error('category') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Isi Pengumuman *</label>
                    <textarea name="content" rows="6" required placeholder="Tulis isi pengumuman..."
                              class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white">{{ old('content') }}</textarea>
                    @error('content') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tanggal Terbit</label>
                        <input type="datetime-local" name="publish_date" value="{{ old('publish_date', now()->format('Y-m-d\TH:i')) }}"
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        @error('publish_date') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Tanggal Berakhir (Opsional)</label>
                        <input type="datetime-local" name="expiry_date" value="{{ old('expiry_date') }}"
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800">
                        @error('expiry_date') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Lampiran (PDF / Gambar / Dokumen, Maks 2MB)</label>
                    <input type="file" name="attachment" class="w-full text-xs text-slate-500">
                    @error('attachment') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2.5 pt-1 text-xs font-bold text-slate-700 dark:text-zinc-200">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="w-4 h-4 rounded text-[#009846]">
                    <span>Langsung Aktifkan &amp; Terbitkan</span>
                </label>
            </div>

            @if(isset($units) && count($units) > 0)
                <div class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 space-y-3 shadow-2xs text-xs">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Distribusi Target Unit</p>
                    <div class="space-y-2.5">
                        @foreach($units as $unit)
                            <div class="rounded-2xl border border-slate-200 dark:border-zinc-800 p-3 space-y-2"
                                 x-data="{ enabled: false, audiences: [], toggle() { this.enabled = !this.enabled; this.audiences = this.enabled ? ['management','teacher','employee','student','parent'] : []; } }">
                                <label class="flex items-center justify-between gap-2 font-bold text-slate-800 dark:text-zinc-100 cursor-pointer" @click.prevent="toggle()">
                                    <span>{{ $unit->name }}</span>
                                    <input type="checkbox" name="units[{{ $unit->id }}][enabled]" value="1" :checked="enabled" class="w-4 h-4 rounded text-[#009846] pointer-events-none">
                                </label>
                                <div x-show="enabled" x-cloak class="pt-2 border-t border-slate-100 dark:border-zinc-800 flex flex-wrap gap-2">
                                    @foreach(['management' => 'Manajemen', 'teacher' => 'Guru', 'employee' => 'Staf', 'student' => 'Siswa', 'parent' => 'Wali Murid'] as $audVal => $audLabel)
                                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-slate-50 dark:bg-zinc-800 text-[11px] font-semibold">
                                            <input type="checkbox" name="units[{{ $unit->id }}][audiences][]" value="{{ $audVal }}" :disabled="!enabled" x-model="audiences" class="w-3.5 h-3.5 rounded text-[#009846]">
                                            <span>{{ $audLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold shadow-sm">
                Terbitkan Pengumuman
            </button>
        </form>
    </div>
</x-mobile-layout>
