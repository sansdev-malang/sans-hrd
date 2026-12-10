@php
    $rawName = trim((string) ($employee['raw_name'] ?? $employee['name'] ?? $user->name));
    $parts = preg_split('/\s+/', $rawName, -1, PREG_SPLIT_NO_EMPTY);
    $initials = count($parts) >= 2
        ? strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1))
        : strtoupper(mb_substr($rawName ?: 'PG', 0, 2));
    $birthDateValue = old('birth_date', !empty($employee['birth_date']) ? \Carbon\Carbon::parse($employee['birth_date'])->format('Y-m-d') : '');
    $currentGender = old('gender', $employee['gender'] ?? 'Male');
    $photoUrl = $employee['photo_url'] ?? (!empty($employee['photo']) ? (str_starts_with((string) $employee['photo'], 'http') ? $employee['photo'] : asset('storage/' . ltrim((string) $employee['photo'], '/'))) : null);
    $subTitle = !empty($employee['niy']) ? ('NIY ' . $employee['niy']) : ($employee['name'] ?? $user->name);
@endphp

<x-mobile-layout :title="'Biodata Kepegawaian'" :subtitle="$subTitle" :backUrl="route('pimpinan.profile')">
    <div class="p-4 space-y-4">

        @if ($errors->any())
            <div class="rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-4 py-3 text-xs text-rose-700 dark:text-rose-300 space-y-1">
                <div class="font-bold">Periksa kembali data yang dimasukkan:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('pimpinan.biodata.update') }}" enctype="multipart/form-data"
              x-data="{ saving: false }" @submit="saving = true" data-loading-text="Menyimpan biodata kepegawaian..." class="space-y-4">
            @csrf
            @method('PUT')

            <!-- FOTO PROFIL -->
            <section
                x-data="{
                    photoPreview: @js($photoUrl),
                    onFileChange(event) {
                        const file = event.target.files?.[0];
                        if (!file) return;
                        const reader = new FileReader();
                        reader.onload = (e) => { this.photoPreview = e.target.result; };
                        reader.readAsDataURL(file);
                    }
                }"
                class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs"
            >
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400 mb-3">Foto Profil</h2>
                <div class="flex items-center gap-4">
                    <div class="relative shrink-0">
                        <template x-if="photoPreview">
                            <img :src="photoPreview" alt="Foto Profil"
                                 data-photo-popup data-photo-name="{{ $rawName }}" data-photo-meta="{{ $employee['position'] ?? 'Foto Profil' }}"
                                 @click="window.openSaansPhotoPopup?.(photoPreview, @js($rawName), @js($employee['position'] ?? 'Foto Profil'))"
                                 class="h-16 w-16 rounded-2xl object-cover ring-2 ring-emerald-500/20 bg-slate-100 dark:bg-zinc-800 cursor-pointer">
                        </template>
                        <template x-if="!photoPreview">
                            <div class="h-16 w-16 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 font-black text-lg flex items-center justify-center ring-2 ring-emerald-500/20">
                                {{ $initials }}
                            </div>
                        </template>
                    </div>
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <label for="employee-photo-input" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:hover:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-xs font-bold cursor-pointer transition active:scale-95">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                            </svg>
                            <span>Pilih Foto</span>
                        </label>
                        <input id="employee-photo-input" type="file" name="photo" accept="image/*" @change="onFileChange($event)" class="sr-only">
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 leading-snug">
                            Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                        </p>
                    </div>
                </div>
            </section>

            <!-- IDENTITAS & KEPEGAWAIAN -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3.5">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Identitas &amp; Kepegawaian</h2>

                <div>
                    <label for="emp-name" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Nama Lengkap</label>
                    <input id="emp-name" type="text" name="name" value="{{ old('name', $rawName) }}" required
                        class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="emp-front-title" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Gelar Depan</label>
                        <input id="emp-front-title" type="text" name="front_title" value="{{ old('front_title', $employee['front_title'] ?? '') }}" placeholder="Contoh: Drs."
                            class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                    <div>
                        <label for="emp-back-title" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Gelar Belakang</label>
                        <input id="emp-back-title" type="text" name="back_title" value="{{ old('back_title', $employee['back_title'] ?? '') }}" placeholder="Contoh: M.Psi."
                            class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                </div>

                <div>
                    <label for="emp-gender" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Jenis Kelamin</label>
                    <select id="emp-gender" name="gender" required
                        class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                        <option value="Female" @selected(in_array($currentGender, ['Female', 'P'], true))>Perempuan</option>
                        <option value="Male" @selected(in_array($currentGender, ['Male', 'L'], true))>Laki-laki</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="emp-niy" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">NIY</label>
                        <input id="emp-niy" type="text" name="niy" value="{{ old('niy', $employee['niy'] ?? '') }}" placeholder="-"
                            class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                    <div>
                        <label for="emp-nuptk" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">NUPTK</label>
                        <input id="emp-nuptk" type="text" name="nuptk" value="{{ old('nuptk', $employee['nuptk'] ?? '') }}" placeholder="-"
                            class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                </div>

                <div>
                    <label for="emp-nik" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">NIK (KTP)</label>
                    <input id="emp-nik" type="text" name="nik" value="{{ old('nik', $employee['nik'] ?? '') }}" placeholder="16 digit NIK"
                        class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>

                <div>
                    <label for="emp-birth-place" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Tempat Lahir</label>
                    <input id="emp-birth-place" type="text" name="birth_place" value="{{ old('birth_place', $employee['birth_place'] ?? '') }}" placeholder="Kota / Kabupaten"
                        class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>

                <div>
                    <label for="emp-birth-date" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Tanggal Lahir</label>
                    <input id="emp-birth-date" type="date" name="birth_date" value="{{ $birthDateValue }}"
                        class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="emp-last-edu" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Pendidikan Terakhir</label>
                        <input id="emp-last-edu" type="text" name="last_education" value="{{ old('last_education', $employee['last_education'] ?? '') }}" placeholder="Contoh: S2"
                            class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                    <div>
                        <label for="emp-major" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Jurusan</label>
                        <input id="emp-major" type="text" name="major" value="{{ old('major', $employee['major'] ?? '') }}" placeholder="Bidang studi"
                            class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                    </div>
                </div>
            </section>

            <!-- KONTAK & ALAMAT -->
            <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3.5">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-400">Kontak &amp; Alamat</h2>

                <div>
                    <label for="emp-phone" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">No. HP / WhatsApp</label>
                    <input id="emp-phone" type="tel" name="phone" value="{{ old('phone', $employee['phone'] ?? '') }}" placeholder="08xxxxxxxxxx"
                        class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>

                <div>
                    <label for="emp-email" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Email</label>
                    <input id="emp-email" type="email" name="email" value="{{ old('email', $employee['email'] ?? '') }}" placeholder="nama@sekolahanaksaleh.sch.id"
                        class="w-full h-11 px-3.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">
                </div>

                <div>
                    <label for="emp-address" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1.5">Alamat Domisili</label>
                    <textarea id="emp-address" name="address" rows="3" placeholder="Alamat lengkap sesuai domisili saat ini"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200 dark:border-zinc-700 text-slate-800 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500">{{ old('address', $employee['address'] ?? '') }}</textarea>
                </div>
            </section>

            <div class="grid grid-cols-2 gap-2.5 pt-1">
                <a href="{{ route('pimpinan.profile') }}"
                   class="h-12 rounded-2xl bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300 text-xs font-extrabold flex items-center justify-center active:scale-[0.98] transition-transform">
                    Batal
                </a>
                <button type="submit" :disabled="saving"
                        :class="saving ? 'opacity-85 cursor-wait' : 'hover:bg-[#007d3a] active:scale-[0.98]'"
                        class="h-12 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shadow-lg shadow-[#009846]/25 transition flex items-center justify-center gap-2">
                    <svg x-show="saving" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                    </svg>
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan Biodata'">Simpan Biodata</span>
                </button>
            </div>
        </form>

    </div>
</x-mobile-layout>
