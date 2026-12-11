@php
    $pwaAppName = setting('app_name', $pwaFallbackName ?? 'SAANS');
    $pwaVer = substr(md5((string) $pwaAppName . '|' . (string) (setting('app_favicon') ?: setting('app_logo'))), 0, 10);
    $pwaIcon = url('/pwa-icon/192?v=' . $pwaVer);
@endphp

<style>
    #saans-pwa-banner {
        position: fixed;
        left: 12px;
        right: 12px;
        top: calc(10px + env(safe-area-inset-top, 0px));
        z-index: 99990;
        display: none;
        justify-content: center;
        pointer-events: none;
    }
    #saans-pwa-banner-card {
        pointer-events: auto;
        width: 100%;
        max-width: 390px;
        background: rgba(255, 255, 255, 0.94);
        -webkit-backdrop-filter: blur(12px);
        backdrop-filter: blur(12px);
        color: #0f172a;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 16px;
        padding: 8px 10px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.14);
    }
    html.dark #saans-pwa-banner-card {
        background: rgba(24, 24, 27, 0.94);
        color: #f8fafc;
        border-color: rgba(39, 39, 42, 0.95);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5);
    }
    #saans-pwa-modal {
        position: fixed;
        inset: 0;
        z-index: 99995;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    #saans-pwa-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(2, 6, 23, 0.62);
        -webkit-backdrop-filter: blur(4px);
        backdrop-filter: blur(4px);
    }
    #saans-pwa-modal-card {
        position: relative;
        z-index: 1;
        width: 100%;
        max-width: 400px;
        max-height: 85vh;
        overflow-y: auto;
        background: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-radius: 22px;
        padding: 18px;
        box-shadow: 0 24px 50px rgba(2, 6, 23, 0.34);
    }
    html.dark #saans-pwa-modal-card {
        background: #18181b;
        color: #f8fafc;
        border-color: #27272a;
    }
    .saans-pwa-btn-primary {
        height: 40px;
        padding: 0 14px;
        border-radius: 12px;
        background: #009846;
        color: #ffffff;
        font-size: 12px;
        font-weight: 800;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
    }
    .saans-pwa-btn-outline {
        height: 40px;
        padding: 0 12px;
        border-radius: 12px;
        background: transparent;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    html.dark .saans-pwa-btn-outline {
        color: #e4e4e7;
        border-color: #3f3f46;
    }
    .saans-pwa-guide-box {
        padding: 11px 12px;
        border-radius: 14px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 11.5px;
        line-height: 1.5;
        color: #334155;
    }
    html.dark .saans-pwa-guide-box {
        background: #27272a;
        border-color: #3f3f46;
        color: #e4e4e7;
    }
</style>

<!-- Compact Top-Floating Banner (non-blocking) -->
<div id="saans-pwa-banner" role="region" aria-label="Install Aplikasi">
    <div id="saans-pwa-banner-card">
        <div style="display: flex; align-items: center; gap: 9px; min-width: 0;">
            <img src="{{ $pwaIcon }}" alt="{{ $pwaAppName }}" style="width: 30px; height: 30px; border-radius: 9px; object-fit: contain; background: #fff; border: 1px solid #e2e8f0; padding: 2px; flex-shrink: 0;">
            <div style="min-width: 0;">
                <div id="saans-pwa-banner-title" style="font-size: 11.5px; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    {{ $pwaAppName }}
                </div>
                <div id="saans-pwa-banner-sub" style="font-size: 10px; opacity: 0.72; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    Install untuk akses cepat
                </div>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 6px; flex-shrink: 0;">
            <button type="button" id="saans-pwa-banner-cta" class="saans-pwa-btn-primary" style="height: 28px; padding: 0 11px; font-size: 11px; border-radius: 10px; display: inline-flex; align-items: center; gap: 4px;">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Install</span>
            </button>
            <button type="button" id="saans-pwa-banner-dismiss" aria-label="Tutup" style="width: 26px; height: 26px; border-radius: 999px; border: none; background: rgba(148,163,184,0.18); color: inherit; cursor: pointer; display: inline-flex; align-items: center; justify-content: center;">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
</div>

<!-- Centered Popup Modal -->
<div id="saans-pwa-modal" role="dialog" aria-modal="true" aria-labelledby="saans-pwa-title">
    <div id="saans-pwa-backdrop"></div>
    <div id="saans-pwa-modal-card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 12px;">
            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                <img src="{{ $pwaIcon }}" alt="{{ $pwaAppName }}" style="width: 44px; height: 44px; border-radius: 12px; object-fit: contain; background: #fff; border: 1px solid #e2e8f0; padding: 3px; flex-shrink: 0;">
                <div style="min-width: 0;">
                    <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; background: rgba(0,152,70,0.12); color: #009846; font-size: 10px; font-weight: 800; text-transform: uppercase;">
                        Aplikasi HP (PWA)
                    </span>
                    <h4 id="saans-pwa-title" style="font-size: 14px; font-weight: 800; margin: 4px 0 0 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        Pasang {{ $pwaAppName }}
                    </h4>
                </div>
            </div>
            <button type="button" id="saans-pwa-close-btn" aria-label="Tutup" style="width: 30px; height: 30px; border-radius: 999px; border: none; background: rgba(148,163,184,0.18); color: inherit; cursor: pointer; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center;">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div id="saans-pwa-body" style="font-size: 12px; line-height: 1.55; margin-bottom: 14px;"></div>
        <div id="saans-pwa-actions" style="display: flex; flex-direction: column; gap: 8px;"></div>
    </div>
</div>

<script>
(function () {
    const INSTALLED_KEY = 'saans_pwa_installed_v1';
    const SNOOZE_KEY = 'saans_pwa_snooze_until_v1';
    const SNOOZE_MS = 6 * 60 * 60 * 1000;
    const APP_NAME = @json($pwaAppName);

    @if(file_exists(public_path('sw.js')))
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(function () {});
        });
    }
    @endif

    const banner = document.getElementById('saans-pwa-banner');
    const bannerTitle = document.getElementById('saans-pwa-banner-title');
    const bannerSub = document.getElementById('saans-pwa-banner-sub');
    const bannerCta = document.getElementById('saans-pwa-banner-cta');
    const bannerDismiss = document.getElementById('saans-pwa-banner-dismiss');

    const modal = document.getElementById('saans-pwa-modal');
    const backdrop = document.getElementById('saans-pwa-backdrop');
    const closeBtn = document.getElementById('saans-pwa-close-btn');
    const titleEl = document.getElementById('saans-pwa-title');
    const bodyEl = document.getElementById('saans-pwa-body');
    const actionsEl = document.getElementById('saans-pwa-actions');

    let deferredPrompt = null;
    let currentOpenedManually = false;
    let activeBannerMode = null;
    let relatedAppsInstalled = false;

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
        const hide = Boolean(installedNow || isStandalone() || relatedAppsInstalled);
        document.querySelectorAll('[data-pwa-install-trigger]').forEach(function (el) {
            el.classList.toggle('hidden', hide);
            el.style.display = hide ? 'none' : '';
        });
    }

    function markInstalled() {
        try { localStorage.setItem(INSTALLED_KEY, '1'); } catch (e) {}
        hideBanner();
        syncTriggerVisibility(true);
    }

    function clearInstalledMark() {
        try { localStorage.removeItem(INSTALLED_KEY); } catch (e) {}
    }

    function snoozePrompt() {
        try { localStorage.setItem(SNOOZE_KEY, String(Date.now() + SNOOZE_MS)); } catch (e) {}
    }

    function isSnoozed() {
        try {
            return Number(localStorage.getItem(SNOOZE_KEY) || 0) > Date.now();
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

    function hideBanner() {
        if (banner) banner.style.display = 'none';
    }

    function closeModal(snoozeIfAuto) {
        if (modal) modal.style.display = 'none';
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
                feedbackBtn.textContent = 'Link Disalin!';
                setTimeout(function () { feedbackBtn.textContent = orig; }, 2500);
            }
            if (typeof window.showMobileToast === 'function') {
                window.showMobileToast('Link Disalin', 'Buka aplikasi Google Chrome lalu tempel link ini.', 'success');
            }
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(onCopied).catch(function () { fallbackCopy(url, onCopied); });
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

    async function triggerNativeInstall() {
        if (!deferredPrompt) {
            openModalMode('android-help');
            return;
        }
        deferredPrompt.prompt();
        try {
            const choice = await deferredPrompt.userChoice;
            if (choice && choice.outcome === 'accepted') {
                markInstalled();
                closeModal(false);
            } else {
                snoozePrompt();
                hideBanner();
                closeModal(false);
            }
        } catch (e) {
            closeModal(false);
        }
        deferredPrompt = null;
    }

    function showBanner(mode) {
        if (!banner || isStandalone() || isMarkedInstalled() || isSnoozed()) return;
        activeBannerMode = mode;

        if (bannerTitle) bannerTitle.textContent = APP_NAME;
        if (bannerSub) bannerSub.textContent = 'Install untuk akses cepat';

        banner.style.display = 'flex';
    }

    function openModalMode(mode) {
        if (!modal || !bodyEl || !actionsEl || !titleEl) return;
        hideBanner();
        bodyEl.innerHTML = '';
        actionsEl.innerHTML = '';

        if (mode === 'native') {
            titleEl.textContent = 'Pasang Aplikasi ' + APP_NAME;
            bodyEl.innerHTML = '<p style="margin:0;">Aplikasi belum terpasang di HP ini. Install agar lebih cepat dibuka langsung dari layar utama.</p>';

            const row = document.createElement('div');
            row.style.cssText = 'display:grid; grid-template-columns:1fr 1fr; gap:8px;';

            const laterBtn = document.createElement('button');
            laterBtn.type = 'button';
            laterBtn.className = 'saans-pwa-btn-outline';
            laterBtn.textContent = 'Nanti Saja';
            laterBtn.addEventListener('click', function () { snoozePrompt(); closeModal(false); });

            const installBtn = document.createElement('button');
            installBtn.type = 'button';
            installBtn.className = 'saans-pwa-btn-primary';
            installBtn.textContent = 'Install Sekarang';
            installBtn.addEventListener('click', triggerNativeInstall);

            row.appendChild(laterBtn);
            row.appendChild(installBtn);
            actionsEl.appendChild(row);
        } else if (mode === 'inapp') {
            titleEl.textContent = 'Buka di Browser Utama';
            bodyEl.innerHTML =
                '<p style="margin:0 0 8px 0;">Anda membuka link dari browser di dalam aplikasi (WhatsApp/IG/TikTok), sehingga menu <strong>Install</strong> di titik tiga (&#8942;) tidak tersedia.</p>' +
                '<div class="saans-pwa-guide-box">' +
                '<strong>Cara membuka di Chrome / Safari:</strong><br>' +
                '1. Ketuk titik tiga (<strong>&#8942;</strong>) di pojok atas &rarr; pilih <strong>Buka di Chrome</strong>.<br>' +
                '2. Atau ketuk <strong>Salin Link</strong> di bawah lalu tempel di Google Chrome / Safari.' +
                '</div>';

            if (isAndroid) {
                const openChrome = document.createElement('a');
                openChrome.href = buildChromeIntentUrl();
                openChrome.className = 'saans-pwa-btn-primary';
                openChrome.textContent = 'Buka di Google Chrome';
                actionsEl.appendChild(openChrome);
            }

            const row = document.createElement('div');
            row.style.cssText = 'display:grid; grid-template-columns:1fr 1fr; gap:8px;';

            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'saans-pwa-btn-outline';
            copyBtn.style.color = '#009846';
            copyBtn.textContent = 'Salin Link';
            copyBtn.addEventListener('click', function () { copyAppUrl(copyBtn); });

            const closeAction = document.createElement('button');
            closeAction.type = 'button';
            closeAction.className = 'saans-pwa-btn-outline';
            closeAction.textContent = 'Nanti Saja';
            closeAction.addEventListener('click', function () { snoozePrompt(); closeModal(false); });

            row.appendChild(copyBtn);
            row.appendChild(closeAction);
            actionsEl.appendChild(row);
        } else if (mode === 'ios') {
            titleEl.textContent = 'Pasang di Layar Utama iPhone';
            bodyEl.innerHTML =
                '<p style="margin:0 0 8px 0;">Di iPhone/iPad (Safari), aplikasi dapat dipasang dalam 2 langkah:</p>' +
                '<div class="saans-pwa-guide-box">' +
                '1. Ketuk ikon <strong>Bagikan / Share</strong> (kotak panah ke atas) di bar browser Safari.<br>' +
                '2. Gulir lalu pilih <strong>Tambah ke Layar Utama (Add to Home Screen)</strong>.' +
                '</div>';

            const row = document.createElement('div');
            row.style.cssText = 'display:grid; grid-template-columns:1fr 1fr; gap:8px;';

            const laterBtn = document.createElement('button');
            laterBtn.type = 'button';
            laterBtn.className = 'saans-pwa-btn-outline';
            laterBtn.textContent = 'Nanti';
            laterBtn.addEventListener('click', function () { snoozePrompt(); closeModal(false); });

            const doneBtn = document.createElement('button');
            doneBtn.type = 'button';
            doneBtn.className = 'saans-pwa-btn-primary';
            doneBtn.textContent = 'Sudah Terpasang';
            doneBtn.addEventListener('click', function () { markInstalled(); closeModal(false); });

            row.appendChild(laterBtn);
            row.appendChild(doneBtn);
            actionsEl.appendChild(row);
        } else {
            titleEl.textContent = 'Panduan Install Aplikasi';
            bodyEl.innerHTML =
                '<p style="margin:0 0 8px 0;">Jika opsi <strong>Install</strong> belum tampil di titik tiga (<strong>&#8942;</strong>) Chrome HP Anda:</p>' +
                '<div class="saans-pwa-guide-box">' +
                '&bull; <strong>Sudah terinstall:</strong> di titik tiga otomatis berubah jadi <em>Buka aplikasi</em>.<br>' +
                '&bull; <strong>Dari WhatsApp/IG/Mi Browser:</strong> ketuk <strong>&#8942;</strong> &rarr; pilih <em>Buka di Chrome</em>.<br>' +
                '&bull; <strong>Mode Samaran (Incognito):</strong> fitur install dimatikan Chrome.<br>' +
                '&bull; <strong>Kunjungan pertama:</strong> muat ulang (refresh) 1x lalu cek titik tiga &rarr; <em>Install app</em>.' +
                '</div>';

            if (isAndroid) {
                const openChrome = document.createElement('a');
                openChrome.href = buildChromeIntentUrl();
                openChrome.className = 'saans-pwa-btn-primary';
                openChrome.textContent = 'Buka di Google Chrome';
                actionsEl.appendChild(openChrome);
            }

            const row = document.createElement('div');
            row.style.cssText = 'display:grid; grid-template-columns:1fr 1fr; gap:8px;';

            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'saans-pwa-btn-outline';
            copyBtn.style.color = '#009846';
            copyBtn.textContent = 'Salin Link';
            copyBtn.addEventListener('click', function () { copyAppUrl(copyBtn); });

            const installedBtn = document.createElement('button');
            installedBtn.type = 'button';
            installedBtn.className = 'saans-pwa-btn-outline';
            installedBtn.textContent = 'Sudah Terpasang';
            installedBtn.addEventListener('click', function () { markInstalled(); closeModal(false); });

            row.appendChild(copyBtn);
            row.appendChild(installedBtn);
            actionsEl.appendChild(row);
        }

        modal.style.display = 'flex';
    }

    window.saansShowInstallSheet = function () {
        currentOpenedManually = true;
        if (isStandalone()) {
            markInstalled();
            return;
        }
        if (deferredPrompt) {
            triggerNativeInstall();
        } else if (isInAppBrowser) {
            openModalMode('inapp');
        } else if (isIOS) {
            openModalMode('ios');
        } else {
            openModalMode('android-help');
        }
    };

    bannerCta?.addEventListener('click', function () {
        currentOpenedManually = true;
        if (activeBannerMode === 'native' && deferredPrompt) {
            triggerNativeInstall();
        } else {
            openModalMode(activeBannerMode || (isIOS ? 'ios' : 'android-help'));
        }
    });

    bannerDismiss?.addEventListener('click', function () {
        snoozePrompt();
        hideBanner();
    });

    backdrop?.addEventListener('click', function () { closeModal(true); });
    closeBtn?.addEventListener('click', function () { closeModal(true); });

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (!isStandalone()) {
            clearInstalledMark();
        }
        syncTriggerVisibility(false);
        setTimeout(function () {
            if (!isStandalone() && !isMarkedInstalled() && !isSnoozed() && deferredPrompt) {
                showBanner('native');
            }
        }, 700);
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        markInstalled();
        closeModal(false);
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
                    relatedAppsInstalled = true;
                    markInstalled();
                    return;
                }
            } catch (e) {}
        }

        syncTriggerVisibility(false);

        if (!isMarkedInstalled() && !isSnoozed()) {
            if (isInAppBrowser || isIOS) {
                setTimeout(function () {
                    if (!isStandalone() && !deferredPrompt) {
                        showBanner(isInAppBrowser ? 'inapp' : 'ios');
                    }
                }, 900);
            } else if (isAndroid) {
                setTimeout(function () {
                    if (!isStandalone() && !isMarkedInstalled() && !isSnoozed() && !deferredPrompt && activeBannerMode === null) {
                        showBanner('android-help');
                    }
                }, 1500);
            }
        }
    });
})();
</script>
