// Tab sederhana & konfirmasi
document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-tab]');
    if (t) {
        const group = t.closest('[data-tabs]');
        group.querySelectorAll('[data-tab]').forEach((b) => b.classList.toggle('tab-active', b === t));
        document.querySelectorAll(`[data-panel-group="${group.dataset.tabs}"]`).forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== t.dataset.tab));
        history.replaceState(null, '', '#' + t.dataset.tab);
    }
    const m = e.target.closest('[data-toggle]');
    if (m) { document.getElementById(m.dataset.toggle)?.classList.toggle('hidden'); }
});
window.addEventListener('DOMContentLoaded', () => {
    const h = location.hash.slice(1);
    if (h) document.querySelector(`[data-tab="${h}"]`)?.click();
});

// Panel bantuan per layar (tombol "?" di kanan atas)
const helpPanel = () => document.getElementById('help-panel');
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-help-open]')) { helpPanel()?.classList.remove('hidden'); }
    if (e.target.closest('[data-help-close]')) { helpPanel()?.classList.add('hidden'); }
});
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') helpPanel()?.classList.add('hidden'); });
window.addEventListener('hashchange', () => {
    const h = location.hash.slice(1);
    if (h) document.querySelector(`[data-tab="${h}"]`)?.click();
});

// Pas foto: kompres di browser menjadi JPG < 200 KB (maks. 600×800 px) lalu kirim otomatis
const MAX_PHOTO = 200 * 1024;
async function compressPhoto(file) {
    const img = await createImageBitmap(file, { imageOrientation: 'from-image' }).catch(() => null);
    if (!img) throw new Error('Berkas bukan gambar yang dapat dibaca.');
    let scale = Math.min(1, 600 / img.width, 800 / img.height);
    for (let attempt = 0; attempt < 12; attempt++) {
        const c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(img.width * scale));
        c.height = Math.max(1, Math.round(img.height * scale));
        const g = c.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
        g.drawImage(img, 0, 0, c.width, c.height);
        for (const q of [0.85, 0.75, 0.65, 0.55]) {
            const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', q));
            if (blob && blob.size < MAX_PHOTO) return blob;
        }
        scale *= 0.8;
    }
    throw new Error('Foto tidak dapat dikompres di bawah 200 KB.');
}
document.addEventListener('change', async (e) => {
    const input = e.target.closest('[data-compress-photo]');
    if (!input || !input.files.length) return;
    const form = input.closest('form');
    const status = form.querySelector('[data-photo-status]');
    const orig = input.files[0];
    try {
        if (status) status.textContent = 'Mengompres foto…';
        const blob = await compressPhoto(orig);
        const dt = new DataTransfer();
        dt.items.add(new File([blob], 'pas-foto.jpg', { type: 'image/jpeg' }));
        input.files = dt.files;
        if (status) status.textContent = `Dikompres ${Math.round(orig.size / 1024)} KB → ${Math.round(blob.size / 1024)} KB. Mengunggah…`;
        form.submit();
    } catch (err) {
        if (status) status.textContent = err.message;
        input.value = '';
    }
});
