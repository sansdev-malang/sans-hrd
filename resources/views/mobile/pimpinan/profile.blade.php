@php
    $emp = $context['employee'];
    $empPhotoUrl = $emp['photo_url'] ?? (!empty($emp['photo']) ? (str_starts_with((string) $emp['photo'], 'http') ? $emp['photo'] : asset('storage/' . ltrim((string) $emp['photo'], '/'))) : null);
    $displayName = trim((string) preg_replace('/\s*,?\s*\bSans\.?$/i', '', (string) ($emp['name'] ?? $user->name))) ?: ($emp['raw_name'] ?? $user->name);
    $initials = collect(preg_split('/\s+/', trim($displayName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: strtoupper(substr($user->name, 0, 2));
    $positionLabel = $emp['position'] ?? ($emp['employee_type']['name'] ?? 'Pimpinan');
@endphp

<x-mobile-layout :title="'Profil Saya'" :subtitle="$emp ? 'Biodata & Akun Pegawai' : 'Pengaturan Akun'">
    <div class="p-4 space-y-4">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- DIGITAL ID HERO CARD (SERAGAM DENGAN UNIT) -->
        <section class="rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 overflow-hidden shadow-2xs">
            <div class="bg-gradient-to-r from-[#009846] to-teal-600 pr-5 pl-[98px] pt-3.5 pb-2 min-h-[56px] flex items-end"
                 style="padding-left: 98px; padding-right: 20px; padding-top: 14px; padding-bottom: 8px; min-height: 56px;">
                <h2 class="text-[15px] font-extrabold text-white leading-tight drop-shadow-2xs">{{ $displayName }}</h2>
            </div>
            <div class="px-5 pb-4">
                <div class="flex items-start gap-3.5">
                    <div class="-mt-9 shrink-0" style="margin-top: -36px;">
                        @if($emp)
                            <form method="POST" action="{{ route('pimpinan.profile.photo') }}" enctype="multipart/form-data">
                                @csrf
                                <div class="relative w-16 h-16">
                                    @if($empPhotoUrl)
                                        <span class="w-16 h-16 rounded-2xl bg-white dark:bg-zinc-900 border-4 border-white dark:border-zinc-900 shadow-md overflow-hidden flex items-center justify-center font-extrabold text-lg text-[#009846]">
                                            <img src="{{ $empPhotoUrl }}" alt="{{ $displayName }}"
                                                 data-photo-popup data-photo-name="{{ $displayName }}" data-photo-meta="{{ $positionLabel }}"
                                                 onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden');"
                                                 class="w-full h-full object-cover cursor-pointer">
                                            <label for="mobile-quick-photo-input" class="hidden w-full h-full flex items-center justify-center cursor-pointer">{{ $initials }}</label>
                                        </span>
                                    @else
                                        <label for="mobile-quick-photo-input" class="w-16 h-16 rounded-2xl bg-white dark:bg-zinc-900 border-4 border-white dark:border-zinc-900 shadow-md overflow-hidden flex items-center justify-center font-extrabold text-lg text-[#009846] cursor-pointer" title="Ketuk untuk unggah foto profil">
                                            {{ $initials }}
                                        </label>
                                    @endif
                                    <label for="mobile-quick-photo-input" class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-[#009846] text-white border-2 border-white dark:border-zinc-900 shadow-sm flex items-center justify-center cursor-pointer active:scale-90 transition-transform" title="Ganti foto profil">
                                        <i data-lucide="camera" class="w-3 h-3"></i>
                                    </label>
                                </div>
                                <input id="mobile-quick-photo-input" type="file" name="photo" accept="image/*" class="hidden"
                                       onchange="if (this.files.length) { window.showMobileSavingOverlay?.('Mengunggah foto profil...'); this.form.submit(); }">
                            </form>
                        @else
                            <div class="w-16 h-16 rounded-2xl bg-white dark:bg-zinc-900 border-4 border-white dark:border-zinc-900 shadow-md overflow-hidden flex items-center justify-center font-extrabold text-lg text-[#009846]">
                                {{ $initials }}
                            </div>
                        @endif
                    </div>

                    <div class="pt-1.5 min-w-0 flex-1">
                        <p class="text-xs font-semibold text-slate-600 dark:text-zinc-300 leading-snug">
                            {{ $positionLabel }}
                        </p>
                    </div>
                </div>

                @if($emp)
                    <div class="mt-2.5 pt-2.5 border-t border-slate-100 dark:border-zinc-800 space-y-2 text-xs">
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-slate-400">NIY</span>
                                <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $emp['niy'] ?: ($emp['nip'] ?? ($emp['nuptk'] ?? '-')) }}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-bold uppercase text-slate-400">No. HP / WA</span>
                                <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $emp['phone'] ?: '-' }}</span>
                            </div>
                        </div>
                        <div class="pt-1.5 border-t border-slate-100/80 dark:border-zinc-800/70">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Email</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200 break-all">{{ $emp['email'] ?: $user->email }}</span>
                        </div>
                    </div>
                @else
                    <div class="mt-2.5 pt-2.5 border-t border-slate-100 dark:border-zinc-800 text-xs">
                        <span class="block text-[10px] font-bold uppercase text-slate-400">Email Akun</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-200 break-all">{{ $user->email }}</span>
                    </div>
                @endif
            </div>
        </section>

        @if($emp)
            <a href="{{ route('pimpinan.biodata.edit') }}"
               class="flex items-center justify-between gap-3 p-4 rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 shadow-2xs active:scale-[0.99] transition-transform">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="id-card" class="w-5 h-5"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-xs font-extrabold text-slate-900 dark:text-white">Biodata Kepegawaian</h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">Lengkapi identitas, NIK, NUPTK, &amp; kontak</p>
                    </div>
                </div>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
            </a>
        @endif

        <!-- APP PREFERENCES & LOGOUT -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            @if($emp)
                <a href="{{ route('pimpinan.documents') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800">
                    <span class="flex items-center gap-3"><i data-lucide="folder-open" class="w-4 h-4 text-[#009846]"></i> Dokumen Pegawai</span>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                </a>
            @endif
            <a href="{{ route('profile.edit') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3"><i data-lucide="key-round" class="w-4 h-4 text-[#009846]"></i> Ubah Password &amp; Akun</span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <button type="button" data-pwa-install-trigger onclick="window.saansShowInstallSheet?.()"
                    class="hidden w-full flex items-center justify-between px-4 py-3.5 text-xs font-bold text-[#009846] dark:text-emerald-400 active:bg-slate-50 dark:active:bg-zinc-800">
                <span class="flex items-center gap-3"><i data-lucide="smartphone" class="w-4 h-4"></i> Pasang Aplikasi di HP</span>
                <i data-lucide="chevron-right" class="w-4 h-4 opacity-70"></i>
            </button>
            <a href="{{ route('ui-mode.switch', 'desktop') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50 dark:active:bg-zinc-800">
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
</x-mobile-layout>
