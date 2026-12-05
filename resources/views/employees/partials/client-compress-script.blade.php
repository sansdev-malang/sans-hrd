<script>
window.compressSelectedFile = async function(inputEl, infoElId = null) {
    const file = inputEl.files && inputEl.files[0];
    if (!file) return;

    const infoEl = infoElId ? document.getElementById(infoElId) : null;
    const isImage = file.type && file.type.startsWith('image/') && !file.type.includes('svg');

    if (!isImage) {
        if (infoEl) {
            const kb = Math.max(1, Math.round(file.size / 1024));
            infoEl.textContent = `Ukuran file: ${kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : kb + ' KB'} (siap diunggah)`;
        }
        return;
    }

    if (file.size < 250 * 1024) {
        if (infoEl) {
            infoEl.textContent = `Ukuran gambar: ${Math.max(1, Math.round(file.size / 1024))} KB (dioptimasi ke WebP di server)`;
        }
        return;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const maxDim = 1600;
        let width = bitmap.width;
        let height = bitmap.height;
        if (width > maxDim || height > maxDim) {
            const scale = Math.min(maxDim / width, maxDim / height);
            width = Math.max(1, Math.round(width * scale));
            height = Math.max(1, Math.round(height * scale));
        }
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(bitmap, 0, 0, width, height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.82))
            || await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));

        if (blob && blob.size < file.size) {
            const base = file.name.replace(/\.[^.]+$/, '');
            const compressedFile = new File([blob], base + '.webp', { type: blob.type });
            const dt = new DataTransfer();
            dt.items.add(compressedFile);
            inputEl.files = dt.files;

            if (infoEl) {
                const oldKb = Math.round(file.size / 1024);
                const newKb = Math.max(1, Math.round(compressedFile.size / 1024));
                infoEl.textContent = `Diperkecil otomatis: ${oldKb} KB -> ${newKb} KB`;
            }
        }
    } catch (e) {
        // Fallback smoothly to original file + server-side GD compression
    }
};
</script>
