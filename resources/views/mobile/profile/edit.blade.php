@php
    $canEditEmail = method_exists($user, 'canEditAccountEmail') && $user->canEditAccountEmail();
    $isLinkedEmp = !empty($user->central_employee_id);
@endphp

<x-mobile-layout :title="'Profil Saya'" :subtitle="$user->email">
    <div class="p-4 pb-6 space-y-4">
        @if (session('status') === 'profile-updated' || session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-[#009846]/30 text-[#007a38] dark:text-emerald-300 text-xs font-bold flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>{{ session('success') ?? 'Informasi akun berhasil diperbarui.' }}</span>
            </div>
        @elseif (session('status') === 'password-updated')
            <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-[#009846]/30 text-[#007a38] dark:text-emerald-300 text-xs font-bold flex items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 shrink-0"></i>
                <span>Kata sandi berhasil diperbarui.</span>
            </div>
        @endif
        <!-- HERO AVATAR CARD -->
        <section class="bg-gradient-to-br from-[#009846] to-[#006b31] rounded-3xl p-5 text-white shadow-sm space-y-4">
            <div class="flex items-center gap-3.5">
                <div class="w-16 h-16 rounded-2xl bg-white/15 border border-white/25 overflow-hidden flex items-center justify-center shrink-0">
                    @if($user->photo)
                        <img src="{{ asset('storage/' . $user->photo) }}" alt="Foto Profil"
                             data-photo-popup data-photo-name="{{ $user->name }}" data-photo-meta="{{ $user->email }}"
                             onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden');"
                             class="w-full h-full object-cover cursor-pointer">
                        <span class="hidden text-xl font-extrabold">{{ strtoupper(substr($user->name, 0, 2)) }}</span>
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
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm space-y-4 text-xs">
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                <span class="w-9 h-9 rounded-xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="{{ $canEditEmail ? 'user-cog' : 'user-check' }}" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-slate-900 dark:text-white">Informasi Akun</h3>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">
                        {{ $canEditEmail ? 'Kelola email login & informasi akun' : 'Identitas akun yang terdaftar di sistem' }}
                    </p>
                </div>
            </div>

            @if($canEditEmail)
                <form method="POST" action="{{ route('profile.update') }}" x-data="{ saving: false }" @submit="saving = true" class="space-y-3.5">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1">
                            Nama Lengkap @unless($isLinkedEmp)<span class="text-rose-500">*</span>@endunless
                        </label>
                        @if($isLinkedEmp)
                            <div class="px-3.5 py-2.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 text-slate-700 dark:text-zinc-200 font-bold">
                                {{ $user->name }}
                            </div>
                            <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-1">Nama akun disinkronkan otomatis dari data pegawai.</p>
                        @else
                            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                   class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
                        @endif
                        @error('name') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-zinc-400 mb-1">
                            Alamat Email <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full h-11 px-3.5 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white font-mono focus:outline-none focus:ring-2 focus:ring-emerald-500/25 focus:border-[#009846]">
                        @error('email') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" :disabled="saving"
                            class="w-full h-11 rounded-2xl bg-[#009846] hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm flex items-center justify-center gap-2 disabled:opacity-60 active:scale-[0.99] transition-all">
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="saving" x-cloak></i>
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Informasi Profil'">Simpan Informasi Profil</span>
                    </button>
                </form>
            @else
                <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200/70 dark:border-zinc-800 divide-y divide-slate-200/70 dark:divide-zinc-800 text-xs">
                    <div class="px-3.5 py-3 flex flex-col gap-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Nama Lengkap</span>
                        <span class="font-bold text-slate-800 dark:text-zinc-100">{{ $user->name }}</span>
                    </div>
                    <div class="px-3.5 py-3 flex flex-col gap-0.5">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Alamat Email</span>
                        <span class="font-mono font-semibold text-slate-800 dark:text-zinc-100 break-all">{{ $user->email }}</span>
                    </div>
                    <div class="px-3.5 py-3 flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Peran Akun</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 font-bold text-[11px] uppercase">
                            {{ str_replace('_', ' ', $user->role) }}
                        </span>
                    </div>
                </div>
                <div class="flex items-start gap-2 rounded-2xl bg-slate-50 dark:bg-zinc-950/70 border border-slate-200/60 dark:border-zinc-800 px-3 py-2.5 text-[11px] text-slate-500 dark:text-zinc-400 leading-relaxed">
                    <i data-lucide="info" class="w-3.5 h-3.5 text-[#009846] shrink-0 mt-0.5"></i>
                    <span>Nama lengkap dan alamat email hanya dapat diubah oleh Super Admin atau Admin HRD.</span>
                </div>
            @endif
        </section>

        <!-- PERBARUI KATA SANDI -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 shadow-sm space-y-4 text-xs">
            <div class="flex items-center gap-3 pb-3 border-b border-slate-100 dark:border-zinc-800">
                <span class="w-9 h-9 rounded-xl bg-[#009846]/10 dark:bg-emerald-500/15 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <i data-lucide="key-round" class="w-4 h-4"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="text-xs font-extrabold text-slate-900 dark:text-white">Keamanan Kata Sandi</h3>
                    <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">Gunakan kata sandi yang kuat untuk menjaga akun</p>
                </div>
            </div>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-3.5" x-data="{ s1: false, s2: false, s3: false, savingPw: false }" @submit="savingPw = true">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Kata Sandi Saat Ini</label>
                    <div class="relative">
                        <input :type="s1 ? 'text' : 'password'" name="current_password" required placeholder="Masukkan kata sandi saat ini"
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                        <button type="button" @click="s1 = !s1" class="absolute inset-y-0 right-0 px-3 text-slate-400 flex items-center">
                            <svg x-show="!s1" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="s1" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                    @error('current_password', 'updatePassword') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Kata Sandi Baru</label>
                    <div class="relative">
                        <input :type="s2 ? 'text' : 'password'" name="password" required placeholder="Minimal 8 karakter"
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                        <button type="button" @click="s2 = !s2" class="absolute inset-y-0 right-0 px-3 text-slate-400 flex items-center">
                            <svg x-show="!s2" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="s2" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                    @error('password', 'updatePassword') <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">Konfirmasi Kata Sandi Baru</label>
                    <div class="relative">
                        <input :type="s3 ? 'text' : 'password'" name="password_confirmation" required placeholder="Ulangi kata sandi baru"
                               class="w-full h-11 px-3.5 pr-11 rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 text-slate-900 dark:text-white focus:outline-none focus:border-[#009846]">
                        <button type="button" @click="s3 = !s3" class="absolute inset-y-0 right-0 px-3 text-slate-400 flex items-center">
                            <svg x-show="!s3" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="s3" x-cloak class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" :disabled="savingPw"
                        class="w-full h-11 rounded-2xl {{ $canEditEmail ? 'bg-slate-900 dark:bg-[#009846] hover:bg-slate-800 dark:hover:bg-emerald-700' : 'bg-[#009846] hover:bg-emerald-700' }} text-white text-xs font-extrabold shadow-sm flex items-center justify-center gap-2 disabled:opacity-60 active:scale-[0.99] transition-all">
                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="savingPw" x-cloak></i>
                    <span x-text="savingPw ? 'Memperbarui...' : 'Perbarui Kata Sandi'">Perbarui Kata Sandi</span>
                </button>
            </form>
        </section>

        <!-- SESI LOGIN -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl p-4 text-xs space-y-2 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-slate-400 font-bold">IP Klien</span>
                <span class="font-mono font-bold text-slate-700 dark:text-zinc-200">{{ request()->ip() }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="text-slate-400 font-bold">Bergabung</span>
                <span class="font-mono text-slate-700 dark:text-zinc-200">{{ $user->created_at ? $user->created_at->translatedFormat('d M Y') : '-' }}</span>
            </div>
        </section>

        <!-- PREFERENSI APLIKASI & KELUAR -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <button type="button" data-pwa-install-trigger onclick="window.saansShowInstallSheet?.()"
                    class="hidden w-full flex items-center justify-between px-4 py-3.5 text-xs font-bold text-[#009846] dark:text-emerald-400 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3"><i data-lucide="smartphone" class="w-4 h-4"></i> Pasang Aplikasi di HP</span>
                <i data-lucide="chevron-right" class="w-4 h-4 opacity-70"></i>
            </button>
            <a href="{{ route('ui-mode.switch', 'desktop') }}"
               class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3"><i data-lucide="monitor" class="w-4 h-4 text-slate-500"></i> Beralih ke Mode Desktop</span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-between px-4 py-3.5 text-xs font-extrabold text-rose-600 active:bg-rose-50/40">
                    <span class="flex items-center gap-3"><i data-lucide="log-out" class="w-4 h-4"></i> Keluar Aplikasi</span>
                </button>
            </form>
        </section>
    </div>
    @if (session('status') === 'profile-updated')
        <script>document.addEventListener('DOMContentLoaded', () => window.showMobileToast?.('Berhasil!', 'Informasi akun berhasil diperbarui.', 'success'));</script>
    @elseif (session('status') === 'password-updated')
        <script>document.addEventListener('DOMContentLoaded', () => window.showMobileToast?.('Berhasil!', 'Kata sandi berhasil diperbarui.', 'success'));</script>
    @endif
</x-mobile-layout>
