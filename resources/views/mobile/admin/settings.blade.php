<x-mobile-layout :title="'Pengaturan Aplikasi'" :subtitle="'Identitas Yayasan & Branding'" :backUrl="route('mobile.menu')">
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="p-4 space-y-4">
        @csrf
        @method('PUT')

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Identitas Aplikasi</h3>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Nama Aplikasi</label>
                <input type="text" name="app_name" required value="{{ old('app_name', setting('app_name', 'SANS HRD')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Nama Yayasan / Unit</label>
                <input type="text" name="unit_name" value="{{ old('unit_name', setting('unit_name', 'Yayasan Pendidikan Anak Saleh')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Email Instansi</label>
                <input type="email" name="app_email" value="{{ old('app_email', setting('app_email', 'hrd@anaksholeh.sch.id')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Telepon</label>
                <input type="text" name="app_phone" value="{{ old('app_phone', setting('app_phone', '(0341) 717888')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Alamat</label>
                <textarea name="app_address" rows="2" class="w-full p-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">{{ old('app_address', setting('app_address', 'Jl. Danau Ranau, Sawojajar, Kota Malang')) }}</textarea>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">Teks Copyright</label>
                <input type="text" name="app_copyright" value="{{ old('app_copyright', setting('app_copyright', '© ' . date('Y') . ' Yayasan Pendidikan Anak Saleh.')) }}"
                       class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700">
            </div>
        </section>

        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <h3 class="text-[11px] font-extrabold uppercase tracking-wider text-slate-400">Logo & Favicon</h3>
            <div class="flex items-center gap-3">
                @if(setting('app_logo'))
                    <img src="{{ asset('storage/' . setting('app_logo')) }}" alt="Logo" class="w-12 h-12 rounded-xl object-contain border border-slate-200 p-1">
                @endif
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Unggah Logo Baru</label>
                    <input type="file" name="app_logo" accept="image/*" class="text-xs w-full">
                </div>
            </div>
            <div class="flex items-center gap-3">
                @if(setting('app_favicon'))
                    <img src="{{ asset('storage/' . setting('app_favicon')) }}" alt="Favicon" class="w-10 h-10 rounded-xl object-contain border border-slate-200 p-1">
                @endif
                <div class="flex-1">
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Unggah Favicon</label>
                    <input type="file" name="app_favicon" accept="image/*" class="text-xs w-full">
                </div>
            </div>
        </section>

        <button type="submit" class="w-full h-12 rounded-2xl bg-[#009846] text-white text-sm font-extrabold shadow-sm">
            Simpan Pengaturan Aplikasi
        </button>
    </form>
</x-mobile-layout>
