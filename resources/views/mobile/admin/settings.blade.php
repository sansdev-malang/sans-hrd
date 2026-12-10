<x-mobile-layout :title="'Pengaturan Aplikasi'" :subtitle="'Identitas Yayasan & Branding'" :backUrl="route('mobile.menu')">
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data"
          x-data="{
            submitting: false,
            logoPreview: @js(setting('app_logo') ? asset('storage/' . setting('app_logo')) : ''),
            logoName: '',
            faviconPreview: @js(setting('app_favicon') ? asset('storage/' . setting('app_favicon')) : ''),
            faviconName: '',
            pickBrandImage(e, kind) {
                const f = e.target.files?.[0];
                if (!f) return;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    if (kind === 'logo') { this.logoPreview = ev.target.result; this.logoName = f.name; }
                    else { this.faviconPreview = ev.target.result; this.faviconName = f.name; }
                };
                reader.readAsDataURL(f);
            }
          }"
          @submit="submitting = true"
          class="p-4 space-y-4 text-xs">
        @csrf
        @method('PUT')

        @if ($errors->any())
            <div class="p-3.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 rounded-2xl text-rose-700 dark:text-rose-300 space-y-1">
                <p class="font-extrabold">Kesalahan validasi:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-zinc-800">
                <span class="w-7 h-7 rounded-xl bg-[#009846]/12 text-[#009846] flex items-center justify-center"><i data-lucide="building-2" class="w-3.5 h-3.5"></i></span>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">Identitas Aplikasi &amp; Yayasan</h3>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Nama Aplikasi <span class="text-rose-500">*</span></label>
                <input type="text" name="app_name" required value="{{ old('app_name', setting('app_name', 'SANS HRD')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-semibold focus:outline-none focus:border-[#009846]">
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Nama Yayasan / Unit</label>
                <input type="text" name="unit_name" value="{{ old('unit_name', setting('unit_name', 'Yayasan Pendidikan Anak Saleh')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-semibold focus:outline-none focus:border-[#009846]">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Email Instansi</label>
                    <input type="email" name="app_email" value="{{ old('app_email', setting('app_email', 'hrd@anaksholeh.sch.id')) }}"
                           class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-mono focus:outline-none focus:border-[#009846]">
                </div>
                <div>
                    <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Telepon</label>
                    <input type="text" name="app_phone" value="{{ old('app_phone', setting('app_phone', '(0341) 717888')) }}"
                           class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                </div>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Alamat Lengkap</label>
                <textarea name="app_address" rows="2"
                          class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">{{ old('app_address', setting('app_address', 'Jl. Danau Ranau, Sawojajar, Kota Malang')) }}</textarea>
            </div>
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Teks Copyright</label>
                <input type="text" name="app_copyright" value="{{ old('app_copyright', setting('app_copyright', '© ' . date('Y') . ' Yayasan Pendidikan Anak Saleh.')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
            </div>
        </section>

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3.5">
            <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-zinc-800">
                <span class="w-7 h-7 rounded-xl bg-[#009846]/12 text-[#009846] flex items-center justify-center"><i data-lucide="image" class="w-3.5 h-3.5"></i></span>
                <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600 dark:text-zinc-300">Logo &amp; Favicon</h3>
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Unggah Logo Baru</label>
                <label for="hrd_set_logo"
                       :class="logoName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                       class="flex items-center gap-3 p-3 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                    <div class="w-12 h-12 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 flex items-center justify-center overflow-hidden shrink-0">
                        <img x-show="logoPreview" :src="logoPreview" alt="Logo" class="w-full h-full object-contain p-1">
                        <i x-show="!logoPreview" data-lucide="image-plus" class="w-5 h-5 text-[#009846]"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="logoName || 'Ketuk untuk unggah logo baru'"></p>
                        <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="logoName ? 'Siap disimpan saat tekan Simpan' : 'PNG, JPG, WEBP atau SVG'"></p>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="logoName || logoPreview ? 'Ganti' : 'Pilih'"></span>
                </label>
                <input id="hrd_set_logo" type="file" name="app_logo" accept="image/*" @change="pickBrandImage($event, 'logo')" class="sr-only">
            </div>

            <div>
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Unggah Favicon</label>
                <label for="hrd_set_favicon"
                       :class="faviconName ? 'border-[#009846]/50 bg-[#009846]/5 dark:bg-emerald-950/20' : 'border-slate-300 dark:border-zinc-700 bg-slate-50/80 dark:bg-zinc-950/60'"
                       class="flex items-center gap-3 p-3 rounded-2xl border-2 border-dashed cursor-pointer active:scale-[0.99] transition">
                    <div class="w-12 h-12 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 flex items-center justify-center overflow-hidden shrink-0">
                        <img x-show="faviconPreview" :src="faviconPreview" alt="Favicon" class="w-8 h-8 object-contain">
                        <i x-show="!faviconPreview" data-lucide="sparkles" class="w-5 h-5 text-[#009846]"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-extrabold text-slate-800 dark:text-slate-100 truncate" x-text="faviconName || 'Ketuk untuk pilih ikon favicon'"></p>
                        <p class="text-[10px] text-slate-500 dark:text-zinc-400 mt-0.5 truncate" x-text="faviconName ? 'Siap disimpan saat tekan Simpan' : 'PNG atau ICO (Disarankan 1:1)'"></p>
                    </div>
                    <span class="px-2.5 py-1 rounded-xl bg-white dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-[10px] font-bold text-slate-600 dark:text-zinc-300 shrink-0" x-text="faviconName || faviconPreview ? 'Ganti' : 'Pilih'"></span>
                </label>
                <input id="hrd_set_favicon" type="file" name="app_favicon" accept="image/*" @change="pickBrandImage($event, 'favicon')" class="sr-only">
            </div>
        </section>

        <button type="submit" :disabled="submitting"
                :class="submitting ? 'opacity-85 cursor-wait' : 'hover:bg-emerald-700 active:scale-[0.99]'"
                class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold shadow-lg shadow-[#009846]/20 inline-flex items-center justify-center gap-2 transition cursor-pointer">
            <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
            </svg>
            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengaturan Aplikasi'">Simpan Pengaturan Aplikasi</span>
        </button>
    </form>
</x-mobile-layout>
