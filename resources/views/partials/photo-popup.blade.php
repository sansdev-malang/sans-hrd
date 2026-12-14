<style>
    img[data-photo-popup],
    img[src*="/photos/"]:not([data-no-photo-popup]),
    img[src*="/avatars/"]:not([data-no-photo-popup]),
    img[src*="/profile-photos/"]:not([data-no-photo-popup]),
    img[src*="/student-photos/"]:not([data-no-photo-popup]),
    img[src*="/student_photos/"]:not([data-no-photo-popup]),
    img[alt*="Foto Profil" i]:not([data-no-photo-popup]),
    img[alt*="Foto Pegawai" i]:not([data-no-photo-popup]),
    img[alt*="Foto Siswa" i]:not([data-no-photo-popup]),
    img[alt*="Foto Murid" i]:not([data-no-photo-popup]),
    img[alt^="Foto " i]:not([data-no-photo-popup]),
    img[alt="Avatar"]:not([data-no-photo-popup]) {
        cursor: zoom-in;
    }
</style>

<div id="saans-photo-popup-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="saans-photo-popup-title"
     class="fixed inset-0 z-[100000] hidden items-center justify-center p-4 bg-slate-950/85 backdrop-blur-xs">
    <div class="relative w-full max-w-md bg-zinc-900 border border-zinc-800 rounded-3xl overflow-hidden shadow-2xl text-white">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-zinc-800">
            <div class="min-w-0">
                <h3 id="saans-photo-popup-title" class="text-sm font-extrabold text-white truncate">Foto Profil</h3>
                <p id="saans-photo-popup-meta" class="text-[11px] text-zinc-400 truncate hidden"></p>
            </div>
            <button type="button"
                    id="saans-photo-popup-close"
                    class="w-8 h-8 rounded-full bg-zinc-800 hover:bg-zinc-700 text-zinc-300 flex items-center justify-center shrink-0 transition-colors"
                    aria-label="Tutup popup foto">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
        <div class="bg-black flex items-center justify-center p-2">
            <img id="saans-photo-popup-img" src="" alt="Foto Profil" data-no-photo-popup class="w-full max-h-[72vh] object-contain rounded-2xl">
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__saansPhotoPopupReady) return;
        window.__saansPhotoPopupReady = true;

        const modal = document.getElementById('saans-photo-popup-modal');
        const imgEl = document.getElementById('saans-photo-popup-img');
        const titleEl = document.getElementById('saans-photo-popup-title');
        const metaEl = document.getElementById('saans-photo-popup-meta');
        const closeBtn = document.getElementById('saans-photo-popup-close');
        let prevOverflow = '';

        window.openSaansPhotoPopup = function (url, name = 'Foto Profil', meta = '') {
            if (!url || !modal || !imgEl) return;
            imgEl.src = url;
            titleEl.textContent = name || 'Foto Profil';
            if (meta && String(meta).trim() !== '') {
                metaEl.textContent = meta;
                metaEl.classList.remove('hidden');
            } else {
                metaEl.textContent = '';
                metaEl.classList.add('hidden');
            }
            prevOverflow = document.body.style.overflow || '';
            document.body.style.overflow = 'hidden';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.closeSaansPhotoPopup = function () {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            imgEl.src = '';
            document.body.style.overflow = prevOverflow;
        };

        closeBtn?.addEventListener('click', window.closeSaansPhotoPopup);
        modal?.addEventListener('click', function (e) {
            if (e.target === modal) window.closeSaansPhotoPopup();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                window.closeSaansPhotoPopup();
            }
        });

        function isProfilePhotoImg(img) {
            if (!img || img.tagName !== 'IMG') return false;
            if (img.hasAttribute('data-no-photo-popup') || img.closest('[data-no-photo-popup], #saans-photo-popup-modal')) return false;
            if (img.naturalWidth === 0 || getComputedStyle(img).display === 'none') return false;
            if (img.hasAttribute('data-photo-popup')) return true;

            const src = (img.currentSrc || img.getAttribute('src') || '').toLowerCase();
            const alt = (img.getAttribute('alt') || '').trim().toLowerCase();
            if (!src || src.startsWith('data:image/svg')) return false;

            const isNonProfilePath = ['/announcements/', '/leaves/', '/documents/', '/logos/', '/settings/', '/temp/']
                .some(p => src.includes(p));
            if (isNonProfilePath) return false;

            const isProfileSrc = ['/photos/', '/avatars/', '/profile-photos/', '/student-photos/', '/student_photos/']
                .some(p => src.includes(p));
            const isProfileAlt = ['foto profil', 'foto pegawai', 'foto siswa', 'foto murid'].some(a => alt.includes(a))
                || alt.startsWith('foto ')
                || alt === 'avatar';

            return isProfileSrc || isProfileAlt;
        }

        function hasOwnPreviewHandler(img) {
            let cur = img;
            while (cur && cur.getAttribute) {
                const atClick = (cur.getAttribute('@click') || cur.getAttribute('@click.stop') || cur.getAttribute('x-on:click') || cur.getAttribute('x-on:click.stop') || '');
                const xShow = (cur.getAttribute('x-show') || '');
                if (atClick.includes('openSaansPhotoPopup') || atClick.includes('openPhotoPreview') || atClick.includes('previewPhoto') || xShow === 'previewPhoto') {
                    return true;
                }
                cur = cur.parentElement;
            }
            return false;
        }

        document.addEventListener('click', function (e) {
            const img = e.target.closest?.('img');
            if (!isProfilePhotoImg(img)) return;
            if (hasOwnPreviewHandler(img)) return;
            if (!img.hasAttribute('data-photo-popup') && img.closest('label[for]')) return;

            const src = img.currentSrc || img.getAttribute('src');
            if (!src) return;

            e.preventDefault();
            e.stopPropagation();

            const rawAlt = (img.getAttribute('alt') || '').trim();
            const fallbackName = ['foto profil', 'foto pegawai', 'avatar', ''].includes(rawAlt.toLowerCase()) ? 'Foto Profil' : rawAlt;
            const name = img.getAttribute('data-photo-name') || fallbackName;
            const meta = img.getAttribute('data-photo-meta') || '';

            window.openSaansPhotoPopup(src, name, meta);
        }, true);
    })();
</script>
