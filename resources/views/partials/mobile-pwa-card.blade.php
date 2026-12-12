@php
    $pwaAppName = setting('app_name', $pwaFallbackName ?? 'SAANS');
    $pwaVer = substr(md5((string) $pwaAppName . '|' . (string) (setting('app_favicon') ?: setting('app_logo'))), 0, 10);
    $pwaIcon = file_exists(app_path('Http/Controllers/PwaController.php'))
        ? url('/pwa-icon/192?v=' . $pwaVer)
        : asset('icons/icon-192x192.png?v=' . $pwaVer);
    $isCompactCard = !empty($compact);
@endphp

@if($isCompactCard)
    <div data-pwa-install-trigger class="hidden pt-1">
        <button type="button"
                onclick="window.saansShowInstallSheet?.()"
                style="border: 1px dashed rgba(0, 152, 70, 0.38); background-color: rgba(0, 152, 70, 0.06);"
                class="w-full flex items-center justify-between gap-3 px-4 py-2.5 rounded-2xl hover:opacity-95 active:scale-[0.99] transition cursor-pointer text-left">
            <div class="flex items-center gap-2.5 min-w-0">
                <span style="background-color: rgba(0, 152, 70, 0.14);"
                      class="w-8 h-8 rounded-xl text-[#009846] dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <rect x="6" y="2" width="12" height="20" rx="2.5"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v5m0 0-2-2m2 2 2-2"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[11.5px] font-bold text-slate-800 dark:text-zinc-100 truncate">
                        Install Aplikasi <span class="text-[#009846] dark:text-emerald-400">{{ $pwaAppName }}</span>
                    </p>
                    <p class="text-[10px] text-slate-500 dark:text-zinc-400 truncate">
                        Simpan ke layar utama agar lebih praktis
                    </p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#009846] dark:text-emerald-400 shrink-0">
                <span>Pasang</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
            </span>
        </button>
    </div>
@else
    <section data-pwa-install-trigger
             class="hidden flex items-center justify-between gap-3 bg-white dark:bg-zinc-900 border border-emerald-200/80 dark:border-emerald-500/35 rounded-3xl p-3.5 shadow-2xs">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ $pwaIcon }}" alt="{{ $pwaAppName }}"
                 class="w-11 h-11 rounded-2xl object-contain bg-white dark:bg-zinc-950 border border-slate-200/80 dark:border-zinc-800 p-1 shrink-0 shadow-2xs">
            <div class="min-w-0">
                <span class="inline-block px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-[#009846] dark:text-emerald-400 text-[9px] font-extrabold uppercase tracking-wider">
                    Aplikasi HP
                </span>
                <h3 class="text-xs font-extrabold text-slate-900 dark:text-white truncate mt-0.5">
                    Pasang {{ $pwaAppName }}
                </h3>
                <p class="text-[10.5px] text-slate-500 dark:text-zinc-400 truncate">
                    Install di layar utama untuk akses cepat
                </p>
            </div>
        </div>
        <button type="button" onclick="window.saansShowInstallSheet?.()"
                class="h-9 px-3.5 rounded-xl bg-[#009846] hover:bg-emerald-700 active:scale-95 text-white text-xs font-extrabold inline-flex items-center gap-1.5 shrink-0 shadow-xs shadow-[#009846]/25 cursor-pointer transition">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            <span>Install</span>
        </button>
    </section>
@endif
