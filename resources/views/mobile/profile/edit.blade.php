<x-mobile-layout :title="'Profil Akun'" :subtitle="$user->email" :backUrl="route('mobile.menu')">
    <div class="p-4 space-y-4">
        <!-- HERO AVATAR CARD -->
        <section class="bg-gradient-to-br from-[#009846] to-[#006b31] rounded-3xl p-5 text-white shadow-sm space-y-4">
            <div class="flex items-center gap-3.5">
                <div class="w-16 h-16 rounded-2xl bg-white/15 border border-white/25 overflow-hidden flex items-center justify-center shrink-0">
                    @if($user->photo)
                        <img src="{{ asset('storage/' . $user->photo) }}" alt="Foto Profil" class="w-full h-full object-cover">
                    @else
                        <span class="text-xl font-extrabold">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-extrabold truncate">{{ $user->name }}</h2>
                    <p class="text-xs text-emerald-100 truncate">{{ $user->email }}</p>
                    <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[10px] font-extrabold uppercase tracking-wider">
                        {{ str_replace('_', ' ', $user->role) }}
                    </span>
                </div>
            </div>

            <div class="space-y-2" x-data="{
                uploading: false,
                photoError: '',
                async uploadPhoto(e) {
                    const file = e.target.files && e.target.files[0];
                    if (!file) return;
                    this.uploading = true;
                    this.photoError = '';
                    const fd = new FormData();
                    fd.append('photo', file);
                    try {
                        const res = await fetch('{{ route('profile.photo.update') }}', {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                            body: fd
                        });
                        const data = await res.json();
                        if (res.ok && data.success) { window.location.reload(); return; }
                        this.photoError = (data.errors && data.errors.photo ? data.errors.photo[0] : data.message) || 'Gagal mengunggah foto.';
                    } catch (err) {
                        this.photoError = 'Gagal terhubung ke server.';
                    } finally {
                        this.uploading = false;
                        e.target.value = '';
                    }
                },
                async deletePhoto() {
                    if (!confirm('Hapus foto profil saat ini?')) return;
                    this.uploading = true;
                    this.photoError = '';
                    try {
                        const res = await fetch('{{ route('profile.photo.destroy') }}', {
                            method: 'DELETE',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                        });
                        const data = await res.json();
                        if (res.ok && data.success) { window.location.reload(); return; }
                        this.photoError = data.message || 'Gagal menghapus foto.';
                    } catch (err) {
                        this.photoError = 'Gagal terhubung ke server.';
                    } finally {
                        this.uploading = false;
                    }
                }
            }">
                <div class="flex items-center gap-2">
                    <label class="flex-1 h-10 rounded-xl bg-white text-[#009846] text-xs font-extrabold flex items-center justify-center gap-1.5 cursor-pointer" :class="uploading ? 'opacity-60 pointer-events-none' : ''">
                        <i data-lucide="camera" class="w-4 h-4"></i>
                        <span x-text="uploading ? 'Memproses...' : '{{ $user->photo ? 'Ganti Foto' : 'Unggah Foto' }}'"></span>
                        <input type="file" name="photo" accept="image/*" class="hidden" @change="uploadPhoto($event)">
                    </label>
                    @if($user->photo)
                        <button type="button" @click="deletePhoto()" :disabled="uploading" class="h-10 px-3.5 rounded-xl bg-rose-600/90 text-white text-xs font-extrabold disabled:opacity-50">Hapus</button>
                    @endif
                </div>
                <p x-show="photoError" x-cloak x-text="photoError" class="text-[11px] font-bold text-amber-200"></p>
            </div>
        </section>

        <!-- INFORMASI PROFIL -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Informasi Akun</h3>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-white">
                    @error('name') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-white font-mono">
                    @error('email') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full h-11 rounded-2xl bg-[#009846] text-white text-xs font-extrabold shadow-xs">
                    Simpan Informasi Profil
                </button>
            </form>
        </section>

        <!-- PERBARUI KATA SANDI -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-2xs space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Keamanan Kata Sandi</h3>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-3" x-data="{ s1: false, s2: false, s3: false }">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Kata Sandi Saat Ini</label>
                    <div class="relative">
                        <input :type="s1 ? 'text' : 'password'" name="current_password" required
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-white">
                        <button type="button" @click="s1 = !s1" class="absolute inset-y-0 right-0 px-3 text-slate-400"><i data-lucide="eye" class="w-4 h-4"></i></button>
                    </div>
                    @error('current_password', 'updatePassword') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Kata Sandi Baru</label>
                    <div class="relative">
                        <input :type="s2 ? 'text' : 'password'" name="password" required
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-white">
                        <button type="button" @click="s2 = !s2" class="absolute inset-y-0 right-0 px-3 text-slate-400"><i data-lucide="eye" class="w-4 h-4"></i></button>
                    </div>
                    @error('password', 'updatePassword') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input :type="s3 ? 'text' : 'password'" name="password_confirmation" required
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-slate-900 dark:text-white">
                        <button type="button" @click="s3 = !s3" class="absolute inset-y-0 right-0 px-3 text-slate-400"><i data-lucide="eye" class="w-4 h-4"></i></button>
                    </div>
                </div>
                <button type="submit" class="w-full h-11 rounded-2xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-extrabold">
                    Perbarui Kata Sandi
                </button>
            </form>
        </section>

        <!-- SESI LOGIN -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 text-xs space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 font-bold">IP Klien</span>
                <span class="font-mono font-bold text-slate-700 dark:text-zinc-200">{{ request()->ip() }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400 font-bold">Bergabung</span>
                <span class="font-mono text-slate-700 dark:text-zinc-200">{{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '-' }}</span>
            </div>
        </section>
    </div>
</x-mobile-layout>
