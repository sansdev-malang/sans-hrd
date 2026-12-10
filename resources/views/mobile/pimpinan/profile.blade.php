@php
    $emp = $context['employee'];
@endphp

<x-mobile-layout :title="'Profil Saya'" :subtitle="$user->email">
    <div class="p-4 space-y-4">

        @include('mobile.pimpinan.partials.unit-switcher')

        @if($errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- DIGITAL ID HERO CARD -->
        <section class="rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 overflow-hidden shadow-2xs">
            <div class="h-16 bg-gradient-to-r from-[#009846] to-teal-600"></div>
            <div class="px-5 pb-5 -mt-8">
                @php
                    $empPhotoUrl = $emp['photo_url'] ?? (!empty($emp['photo']) ? (str_starts_with((string) $emp['photo'], 'http') ? $emp['photo'] : asset('storage/' . ltrim((string) $emp['photo'], '/'))) : null);
                @endphp
                <div class="w-16 h-16 rounded-2xl bg-white dark:bg-zinc-900 border-4 border-white dark:border-zinc-900 shadow-md overflow-hidden flex items-center justify-center font-extrabold text-lg text-[#009846]">
                    @if($empPhotoUrl)
                        <img src="{{ $empPhotoUrl }}" alt="{{ $emp['name'] ?? $user->name }}"
                             data-photo-popup data-photo-name="{{ $emp['name'] ?? $user->name }}" data-photo-meta="{{ $emp['position'] ?? 'Pimpinan' }}"
                             onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden');"
                             class="w-full h-full object-cover cursor-pointer">
                        <span class="hidden">{{ strtoupper(substr($emp['name'] ?? $user->name, 0, 2)) }}</span>
                    @else
                        {{ strtoupper(substr($emp['name'] ?? $user->name, 0, 2)) }}
                    @endif
                </div>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white mt-2">{{ $emp['name'] ?? $user->name }}</h2>
                <p class="text-xs text-slate-500 dark:text-zinc-400">
                    {{ $emp['position'] ?? 'Pimpinan' }} • {{ $context['target_unit']?->name ?? ($emp['unit_name'] ?? 'YAYASAN') }}
                </p>

                @if($emp)
                    <div class="grid grid-cols-2 gap-2.5 mt-4 pt-3.5 border-t border-slate-100 dark:border-zinc-800 text-xs">
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-slate-400">NIK / NUPTK / NIY</span>
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $emp['nik'] ?? $emp['nuptk'] ?? $emp['niy'] ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase text-slate-400">PIN Mesin</span>
                            <span class="font-mono font-bold text-slate-800 dark:text-slate-100">{{ $emp['zkteco_uid'] ?? '-' }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        @if($emp)
            <a href="{{ route('pimpinan.documents') }}"
               class="flex items-center justify-between gap-3 p-4 rounded-3xl bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 shadow-2xs active:scale-[0.99] transition-transform">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-2xl bg-[#009846]/12 text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i data-lucide="folder-open" class="w-5 h-5"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="text-xs font-extrabold text-slate-900 dark:text-white">Dokumen Pegawai</h3>
                        <p class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">Ijazah PDF, SK Unit, &amp; Dokumen Lainnya</p>
                    </div>
                </div>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
            </a>
        @endif

        <!-- APP PREFERENCES & LOGOUT -->
        <section class="bg-white dark:bg-zinc-900 border border-slate-200/80 dark:border-zinc-800 rounded-3xl overflow-hidden shadow-2xs divide-y divide-slate-100 dark:divide-zinc-800">
            <a href="{{ route('profile.edit') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50">
                <span class="flex items-center gap-3"><i data-lucide="key-round" class="w-4 h-4 text-[#009846]"></i> Ubah Password &amp; Akun</span>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
            </a>
            <a href="{{ route('ui-mode.switch', 'desktop') }}" class="flex items-center justify-between px-4 py-3.5 text-xs font-bold text-slate-700 dark:text-slate-200 active:bg-slate-50">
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
