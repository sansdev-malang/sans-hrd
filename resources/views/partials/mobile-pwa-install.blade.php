@php
    $pwaAppName = setting('app_name', $pwaFallbackName ?? 'SAANS');
    $pwaIcon = asset('icons/icon-192x192.png');
@endphp

<div id="saans-pwa-install-sheet" class="hidden fixed inset-0 z-[99990] flex items-end justify-center px-2 sm:px-4 pb-0" role="dialog" aria-modal="true" aria-labelledby="saans-pwa-title">
    <div id="saans-pwa-backdrop" class="fixed inset-0 bg-slate-950/55 backdrop-blur-xs"></div>

    <div class="relative w-full max-w-xl bg-white dark:bg-zinc-900 rounded-t-3xl p-5 pb-7 border-t border-x border-slate-200 dark:border-zinc-800 shadow-2xl space-y-4">
        <div class="w-10 h-1 rounded-full bg-slate-300 dark:bg-zinc-700 mx-auto"></div>

        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <img src="{{ $pwaIcon }}" alt="{{ $pwaAppName }}" class="w-12 h-12 rounded-2xl border border-slate-200 dark:border-zinc-700 bg-white object-contain shrink-0 p-1 shadow-xs">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#009846]/12 text-[#009846] dark:text-emerald-400 text-[10px] font-extrabold uppercase tracking-wide">
                        Aplikasi HP (PWA)
                    </span>
                    <h4 id="saans-pwa-title" class="text-sm font-extrabold text-slate-900 dark:text-white truncate mt-1">
                        Pasang {{ $pwaAppName }}
                    </h4>
                </div>
            </div>
            <button type="button" id="saans-pwa-close-btn" class="w-8 h-8 rounded-full bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 flex items-center justify-center shrink-0" aria-label="Tutup">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Body per mode -->
        <div id="saans-pwa-body" class="text-xs text-slate-600 dark:text-zinc-300 leading-relaxed space-y-2.5"></div>

        <!-- Actions per mode -->
        <div id="saans-pwa-actions" class="pt-1 flex flex-col gap-2"></div>
    </div>
</div>

<script>
(function () {
    const INSTALLED_KEY = 'saans_pwa_installed_v1';
    const SNOOZE_KEY = 'saans_pwa_snooze_until_v1';
    const SNOOZE_MS = 7 * 24 * 60 * 60 * 1000;
    const APP_NAME = @json($pwaAppName);

    @if(file_exists(public_path('sw.js')))
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {});
        });
    }
    @endif

    const sheet = document.getElementById('saans-pwa-install-sheet');
    const backdrop = document.getElementById('saans-pwa-backdrop');
    const closeBtn = document.getElementById('saans-pwa-close-btn');
    const titleEl = document.getElementById('saans-pwa-title');
    const bodyEl = document.getElementById('saans-pwa-body');
    const actionsEl = document.getElementById('saans-pwa-actions');

    let deferredPrompt = null;
    let currentOpenedManually = false;

    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches
            || window.matchMedia('(display-mode: fullscreen)').matches
            || window.matchMedia('(display-mode: minimal-ui)').matches
            || window.navigator.standalone === true
            || document.referrer.startsWith('android-app://');
    }

    const ua = navigator.userAgent || '';
    const isAndroid = /Android/i.test(ua);
    const isIOS = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isInAppBrowser = /FBAN|FBAV|Instagram|Line\/|MicroMessenger|BytedanceWebview|TikTok|Musical_ly|Twitter/i.test(ua)
        || (/; wv\)/i.test(ua) && isAndroid);

    function syncTriggerVisibility(installedNow) {
        const hide = installedNow || isStandalone();
        document.querySelectorAll('[data-pwa-install-trigger]').forEach(function (el) {
            el.classList.toggle('hidden', hide);
        });
    }

    function markInstalled() {
        try { localStorage.setItem(INSTALLED_KEY, '1'); } catch (e) {}
        syncTriggerVisibility(true);
    }

    function snoozePrompt() {
        try { localStorage.setItem(SNOOZE_KEY, String(Date.now() + SNOOZE_MS)); } catch (e) {}
    }

    function isSnoozed() {
        try {
            const until = Number(localStorage.getItem(SNOOZE_KEY) || 0);
            return until > Date.now();
        } catch (e) {
            return false;
        }
    }

    function isMarkedInstalled() {
        try {
            return localStorage.getItem(INSTALLED_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    function closeSheet(snoozeIfAuto) {
        if (!sheet) return;
        sheet.classList.add('hidden');
        if (snoozeIfAuto && !currentOpenedManually) {
            snoozePrompt();
        }
    }

    function copyAppUrl(feedbackBtn) {
        const url = window.location.origin + '/';
        const onCopied = function () {
            if (feedbackBtn) {
                const orig = feedbackBtn.dataset.origText || feedbackBtn.textContent;
                feedbackBtn.dataset.origText = orig;
                feedbackBtn.textContent = 'Link Disalin! Tempel di Chrome';
                setTimeout(function () { feedbackBtn.textContent = orig; }, 2600);
            }
            if (typeof window.showMobileToast === 'function') {
                window.showMobileToast('Link Disalin', 'Buka aplikasi Google Chrome lalu tempel link ini.', 'success');
            }
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(onCopied).catch(function () {
                fallbackCopy(url, onCopied);
            });
        } else {
            fallbackCopy(url, onCopied);
        }
    }

    function fallbackCopy(text, cb) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch (e) {}
        ta.remove();
        if (cb) cb();
    }

    function buildChromeIntentUrl() {
        const loc = window.location;
        const scheme = loc.protocol.replace(':', '') || 'https';
        return 'intent://' + loc.host + loc.pathname + loc.search + '#Intent;scheme=' + scheme + ';package=com.android.chrome;end';
    }

    function renderMode(mode) {
        if (!sheet || !bodyEl || !actionsEl || !titleEl) return;
        bodyEl.innerHTML = '';
        actionsEl.innerHTML = '';

        if (mode === 'native') {
            titleEl.textContent = 'Pasang Aplikasi ' + APP_NAME;
            bodyEl.innerHTML =
                '<p>Aplikasi belum terpasang di HP ini. Install agar lebih cepat dibuka langsung dari layar utama tanpa perlu mengetik alamat web.</p>';

            const btnRow = document.createElement('div');
            btnRow.className = 'grid grid-cols-2 gap-2.5';

            const laterBtn = document.createElement('button');
            laterBtn.type = 'button';
            laterBtn.className = 'h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs text-slate-700 dark:text-slate-200';
            laterBtn.textContent = 'Nanti Saja';
            laterBtn.addEventListener('click', function () {
                snoozePrompt();
                closeSheet(false);
            });

            const installBtn = document.createElement('button');
            installBtn.type = 'button';
            installBtn.className = 'h-11 rounded-2xl bg-[#009846] hover:bg-[#007d3a] text-white font-extrabold text-xs shadow-sm active:scale-[0.98] transition-transform';
            installBtn.textContent = 'Install Sekarang';
            installBtn.addEventListener('click', async function () {
                if (!deferredPrompt) {
                    renderMode('android-help');
                    return;
                }
                deferredPrompt.prompt();
                try {
                    const choice = await deferredPrompt.userChoice;
                    if (choice && choice.outcome === 'accepted') {
                        markInstalled();
                        closeSheet(false);
                    } else {
                        snoozePrompt();
                        closeSheet(false);
                    }
                } catch (e) {
                    closeSheet(false);
                }
                deferredPrompt = null;
            });

            btnRow.appendChild(laterBtn);
            btnRow.appendChild(installBtn);
            actionsEl.appendChild(btnRow);
            return;
        }

        if (mode === 'inapp') {
            titleEl.textContent = 'Buka di Chrome untuk Install';
            bodyEl.innerHTML =
                '<p>Anda membuka link dari browser bawaan aplikasi (WhatsApp/IG/TikTok), sehingga menu <strong>Install</strong> di titik tiga (&#8942;) tidak tersedia.</p>' +
                '<div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200/80 dark:border-zinc-700 space-y-1 text-[11px]">' +
                '<p class="font-bold text-slate-800 dark:text-white">Cara membuka di Chrome:</p>' +
                '<p>1. Ketuk titik tiga (<strong>&#8942;</strong>) di pojok kanan atas &rarr; pilih <strong>Buka di Chrome</strong>.</p>' +
                '<p>2. Atau ketuk tombol <strong>Salin Link</strong> di bawah lalu tempel di Google Chrome.</p>' +
                '</div>';

            if (isAndroid) {
                const openChrome = document.createElement('a');
                openChrome.href = buildChromeIntentUrl();
                openChrome.className = 'h-11 rounded-2xl bg-[#009846] hover:bg-[#007d3a] text-white font-extrabold text-xs flex items-center justify-center shadow-sm';
                openChrome.textContent = 'Buka di Google Chrome';
                actionsEl.appendChild(openChrome);
            }

            const row = document.createElement('div');
            row.className = 'grid grid-cols-2 gap-2.5';

            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'h-11 rounded-2xl border border-[#009846]/40 text-[#009846] dark:text-emerald-400 font-bold text-xs';
            copyBtn.textContent = 'Salin Link';
            copyBtn.addEventListener('click', function () { copyAppUrl(copyBtn); });

            const closeAction = document.createElement('button');
            closeAction.type = 'button';
            closeAction.className = 'h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-slate-600 dark:text-zinc-300 font-bold text-xs';
            closeAction.textContent = 'Nanti Saja';
            closeAction.addEventListener('click', function () {
                snoozePrompt();
                closeSheet(false);
            });

            row.appendChild(copyBtn);
            row.appendChild(closeAction);
            actionsEl.appendChild(row);
            return;
        }

        if (mode === 'ios') {
            titleEl.textContent = 'Pasang di Layar Utama iPhone';
            bodyEl.innerHTML =
                '<p>Di Safari iPhone/iPad, aplikasi dapat dipasang dengan 2 langkah:</p>' +
                '<div class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200/80 dark:border-zinc-700 space-y-1.5 text-[11px]">' +
                '<p>1. Ketuk ikon <strong>Bagikan / Share</strong> (kotak dengan panah ke atas) di bar browser Safari.</p>' +
                '<p>2. Gulir ke bawah lalu pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>.</p>' +
                '</div>';

            const row = document.createElement('div');
            row.className = 'grid grid-cols-2 gap-2.5';

            const laterBtn = document.createElement('button');
            laterBtn.type = 'button';
            laterBtn.className = 'h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 font-bold text-xs text-slate-700 dark:text-slate-200';
            laterBtn.textContent = 'Nanti';
            laterBtn.addEventListener('click', function () {
                snoozePrompt();
                closeSheet(false);
            });

            const doneBtn = document.createElement('button');
            doneBtn.type = 'button';
            doneBtn.className = 'h-11 rounded-2xl bg-[#009846] text-white font-extrabold text-xs';
            doneBtn.textContent = 'Sudah Terpasang';
            doneBtn.addEventListener('click', function () {
                markInstalled();
                closeSheet(false);
            });

            row.appendChild(laterBtn);
            row.appendChild(doneBtn);
            actionsEl.appendChild(row);
            return;
        }

        // 'android-help' (manual trigger when Chrome beforeinstallprompt unavailable)
        titleEl.textContent = 'Panduan Install Aplikasi';
        bodyEl.innerHTML =
            '<p>Jika tombol <strong>Install</strong> belum muncul di titik tiga (<strong>&#8942;</strong>) Chrome HP Anda, periksa hal berikut:</p>' +
            '<ul class="p-3 rounded-2xl bg-slate-50 dark:bg-zinc-800/80 border border-slate-200/80 dark:border-zinc-700 space-y-1.5 text-[11px] list-disc pl-6">' +
            '<li><strong>Sudah terinstall:</strong> jika aplikasi sudah ada di HP, opsi Install di titik tiga otomatis berubah menjadi <em>Buka aplikasi</em>.</li>' +
            '<li><strong>Dibuka lewat WhatsApp / IG / Mi Browser:</strong> klik titik tiga &rarr; pilih <em>Buka di Chrome</em> (atau salin link di bawah).</li>' +
            '<li><strong>Mode Samaran (Incognito):</strong> fitur install aplikasi dinonaktifkan Chrome saat Incognito.</li>' +
            '<li><strong>Baru pertama membuka web:</strong> coba muat ulang (refresh) halaman 1x lalu cek lagi titik tiga (<strong>&#8942;</strong>) &rarr; <em>Tambahkan ke layar utama / Install app</em>.</li>' +
            '</ul>';

        if (isAndroid) {
            const openChrome = document.createElement('a');
            openChrome.href = buildChromeIntentUrl();
            openChrome.className = 'h-11 rounded-2xl bg-[#009846] hover:bg-[#007d3a] text-white font-extrabold text-xs flex items-center justify-center shadow-sm';
            openChrome.textContent = 'Buka Langsung di Google Chrome';
            actionsEl.appendChild(openChrome);
        }

        const row = document.createElement('div');
        row.className = 'grid grid-cols-2 gap-2.5';

        const copyBtn = document.createElement('button');
        copyBtn.type = 'button';
        copyBtn.className = 'h-11 rounded-2xl border border-[#009846]/40 text-[#009846] dark:text-emerald-400 font-bold text-xs';
        copyBtn.textContent = 'Salin Link';
        copyBtn.addEventListener('click', function () { copyAppUrl(copyBtn); });

        const installedBtn = document.createElement('button');
        installedBtn.type = 'button';
        installedBtn.className = 'h-11 rounded-2xl border border-slate-200 dark:border-zinc-700 text-slate-600 dark:text-zinc-300 font-bold text-xs';
        installedBtn.textContent = 'Sudah Terpasang';
        installedBtn.addEventListener('click', function () {
            markInstalled();
            closeSheet(false);
        });

        row.appendChild(copyBtn);
        row.appendChild(installedBtn);
        actionsEl.appendChild(row);
    }

    async function showSheet(manual) {
        currentOpenedManually = Boolean(manual);

        if (isStandalone()) {
            markInstalled();
            return;
        }

        if (!manual && (isMarkedInstalled() || isSnoozed())) {
            return;
        }

        if (!manual && typeof navigator.getInstalledRelatedApps === 'function') {
            try {
                const related = await navigator.getInstalledRelatedApps();
                if (related && related.length > 0) {
                    markInstalled();
                    return;
                }
            } catch (e) {}
        }

        if (deferredPrompt) {
            renderMode('native');
        } else if (isInAppBrowser) {
            renderMode('inapp');
        } else if (isIOS) {
            renderMode('ios');
        } else if (manual) {
            renderMode('android-help');
        } else {
            return;
        }

        sheet?.classList.remove('hidden');
    }

    window.saansShowInstallSheet = function () {
        showSheet(true);
    };

    backdrop?.addEventListener('click', function () { closeSheet(true); });
    closeBtn?.addEventListener('click', function () { closeSheet(true); });

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        syncTriggerVisibility(false);
        setTimeout(function () {
            if (!isStandalone() && !isMarkedInstalled() && !isSnoozed() && deferredPrompt) {
                showSheet(false);
            }
        }, 900);
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        markInstalled();
        closeSheet(false);
    });

    document.addEventListener('DOMContentLoaded', async function () {
        if (isStandalone()) {
            markInstalled();
            return;
        }

        if (typeof navigator.getInstalledRelatedApps === 'function') {
            try {
                const related = await navigator.getInstalledRelatedApps();
                if (related && related.length > 0) {
                    markInstalled();
                    return;
                }
            } catch (e) {}
        }

        syncTriggerVisibility(false);

        if (!isMarkedInstalled() && !isSnoozed() && (isInAppBrowser || isIOS)) {
            setTimeout(function () { showSheet(false); }, 1500);
        }
    });
})();
</script>
