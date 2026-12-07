@once
<script>
(function () {
    if (window.__leaveAttachmentOptimizerBound) return;
    window.__leaveAttachmentOptimizerBound = true;

    const MAX_DIM = 1600;
    const DOC_MAX_BYTES = 5 * 1024 * 1024;

    function formatSize(bytes) {
        if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        return Math.max(1, Math.round(bytes / 1024)) + ' KB';
    }

    function getStatusEl(input) {
        const container = input.parentElement;
        if (!container) return null;
        let el = container.querySelector('[data-leave-attachment-status]');
        if (!el) {
            el = document.createElement('span');
            el.setAttribute('data-leave-attachment-status', '1');
            el.className = 'text-[11px] block mt-1 font-medium';
            input.insertAdjacentElement('afterend', el);
        }
        return el;
    }

    function setSubmitDisabled(form, disabled) {
        if (!form) return;
        form.querySelectorAll('button[type="submit"]').forEach(function (btn) {
            btn.disabled = disabled;
            if (disabled) btn.dataset.optimizingWait = '1';
            else delete btn.dataset.optimizingWait;
        });
    }

    function compressImageFile(file) {
        return new Promise(function (resolve, reject) {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = function () {
                try {
                    URL.revokeObjectURL(url);
                    const ratio = Math.min(1, MAX_DIM / Math.max(img.width || 1, img.height || 1));
                    const w = Math.max(1, Math.round(img.width * ratio));
                    const h = Math.max(1, Math.round(img.height * ratio));
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    if (!ctx) return reject(new Error('Canvas context unavailable'));
                    ctx.drawImage(img, 0, 0, w, h);

                    const tryEncode = function (mime, quality, fallbackMime) {
                        canvas.toBlob(function (blob) {
                            if (!blob && fallbackMime) {
                                return tryEncode(fallbackMime, 0.84, null);
                            }
                            if (!blob) return reject(new Error('Failed to encode image'));
                            const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
                            const baseName = (file.name || 'lampiran').replace(/\.[^.]+$/, '');
                            resolve(new File([blob], baseName + '.' + ext, {
                                type: blob.type,
                                lastModified: Date.now(),
                            }));
                        }, mime, quality);
                    };

                    tryEncode('image/webp', 0.82, 'image/jpeg');
                } catch (err) {
                    URL.revokeObjectURL(url);
                    reject(err);
                }
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('Image decode failed'));
            };
            img.src = url;
        });
    }

    document.addEventListener('change', async function (event) {
        const input = event.target;
        if (!(input instanceof HTMLInputElement)) return;
        if (input.type !== 'file' || !input.hasAttribute('data-leave-attachment')) return;

        const file = input.files && input.files[0];
        const statusEl = getStatusEl(input);
        if (!file) {
            if (statusEl) statusEl.textContent = '';
            return;
        }

        const isRasterImage = file.type.startsWith('image/') && !file.type.includes('svg') && !file.type.includes('gif');
        if (!isRasterImage) {
            if (file.size > DOC_MAX_BYTES) {
                if (statusEl) {
                    statusEl.className = 'text-[11px] block mt-1 font-semibold text-rose-600 dark:text-rose-400';
                    statusEl.textContent = 'Ukuran dokumen (' + formatSize(file.size) + ') melebihi batas 5MB.';
                }
            } else if (statusEl) {
                statusEl.className = 'text-[11px] block mt-1 font-medium text-emerald-600 dark:text-emerald-400';
                statusEl.textContent = '✓ Dokumen siap diunggah (' + formatSize(file.size) + ')';
            }
            return;
        }

        const form = input.closest('form');
        if (statusEl) {
            statusEl.className = 'text-[11px] block mt-1 font-medium text-amber-600 dark:text-amber-400';
            statusEl.textContent = 'Mengoptimasi ukuran gambar...';
        }
        setSubmitDisabled(form, true);

        try {
            if (file.size > 300 * 1024 && typeof DataTransfer !== 'undefined') {
                const optimized = await compressImageFile(file);
                if (optimized.size < file.size) {
                    const dt = new DataTransfer();
                    dt.items.add(optimized);
                    input.files = dt.files;
                    if (statusEl) {
                        statusEl.className = 'text-[11px] block mt-1 font-medium text-emerald-600 dark:text-emerald-400';
                        statusEl.textContent = '✓ Gambar dioptimasi otomatis (' + formatSize(file.size) + ' → ' + formatSize(optimized.size) + ')';
                    }
                    return;
                }
            }
            if (statusEl) {
                statusEl.className = 'text-[11px] block mt-1 font-medium text-emerald-600 dark:text-emerald-400';
                statusEl.textContent = '✓ Gambar siap diunggah (' + formatSize(file.size) + ')';
            }
        } catch (err) {
            if (statusEl) {
                statusEl.className = 'text-[11px] block mt-1 font-medium text-slate-500';
                statusEl.textContent = 'File siap diunggah (' + formatSize(file.size) + ')';
            }
        } finally {
            setSubmitDisabled(form, false);
        }
    });
})();
</script>
@endonce
