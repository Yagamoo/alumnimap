/**
 * Keadaan "memproses" untuk semua formulir. Pencegahan data ganda yang sebenarnya tetap ada di server.
 * Tombol baru dimatikan setelah browser menyusun isi formulir, supaya name dan value tombolnya ikut terkirim.
 */
const berjalan = new Map();

function mulai(form, tombol) {
    const semua = [...form.elements].filter((el) => el.type === 'submit' && !el.disabled);
    const catatan = { semua, tombol, isi: null, jam: setTimeout(() => selesai(form), 30000) };
    berjalan.set(form, catatan);
    setTimeout(() => {
        if (berjalan.get(form) !== catatan) return;
        for (const el of semua) {
            el.disabled = true;
            el.setAttribute('autocomplete', 'off'); // tanpa ini Firefox mengingat tombol yang mati
        }
        if (!tombol) return;
        tombol.setAttribute('aria-busy', 'true');
        if (tombol.tagName === 'BUTTON' && tombol.innerText.trim()) {
            tombol.style.minWidth = `${tombol.offsetWidth}px`;
            catatan.isi = [...tombol.childNodes];
            tombol.replaceChildren('Memproses…');
        }
    });
}

function selesai(form) {
    const { semua, tombol, isi, jam } = berjalan.get(form);
    clearTimeout(jam);
    berjalan.delete(form);
    for (const el of semua) el.disabled = false;
    if (!tombol) return;
    tombol.removeAttribute('aria-busy');
    tombol.style.minWidth = '';
    if (isi) tombol.replaceChildren(...isi);
}

export function pasangKirim() {
    // Dipasang di document, jadi konfirmasi dan pemeriksaan milik formulir sudah selesai lebih dulu.
    document.addEventListener('submit', (e) => {
        if (berjalan.has(e.target)) return e.preventDefault();
        if (e.defaultPrevented || e.target.getAttribute('target') === '_blank') return;
        mulai(e.target, e.submitter);
    });
    // Tombol Kembali di browser menampilkan halaman yang tersimpan, termasuk tombol yang tadi dimatikan.
    addEventListener('pageshow', () => [...berjalan.keys()].forEach(selesai));
}
