/** Nama usaha di samping pin. Baru tampil mulai tingkat zoom ini, dan hanya jika tidak menumpuk apa pun. */
export const ZOOM_NAMA = 13;
const LEBAR_MAKS = 150; // sama dengan max-width .pin-nama di app.css
const TINGGI = 22;

let kuas = null;
const lebar = new Map();

/** Lebar teks dihitung di canvas, jadi browser tidak perlu menata ulang halaman untuk mengukurnya. */
function lebarNama(nama) {
    if (!lebar.has(nama)) {
        kuas ??= document.createElement('canvas').getContext('2d');
        kuas.font = `700 12px ${getComputedStyle(document.body).fontFamily}`;
        lebar.set(nama, Math.min(LEBAR_MAKS, Math.ceil(kuas.measureText(nama).width) + 14));
    }
    return lebar.get(nama);
}

const kotak = (x, y, w, h) => ({ x, y, w, h });
const tabrakan = (a, b) => a.x < b.x + b.w && b.x < a.x + a.w && a.y < b.y + b.h && b.y < a.y + a.h;

/**
 * @param pin    [{ marker, nama }] berurutan dari yang paling penting
 * @param lokasi penanda "Lokasi Anda", atau null
 */
export function aturNama(L, peta, pin, lokasi) {
    const tampil = peta.getZoom() >= ZOOM_NAMA;
    const layar = peta.getSize();
    const asal = peta.containerPointToLayerPoint([0, 0]);
    // Pin di dalam kelompok tidak punya elemen, jadi namanya memang tidak tampil.
    const ada = pin.map((p) => ({ ...p, el: p.marker.getElement() })).filter((p) => p.el?.isConnected);
    if (!tampil) return ada.forEach((p) => p.el.querySelector('.pin-nama').classList.remove('tampil'));

    const isi = ada.map((p) => ({ ...p, titik: L.DomUtil.getPosition(p.el) }))
        .filter(({ titik: t }) => t.x > asal.x - 40 && t.y > asal.y - 40 && t.x < asal.x + layar.x + 40 && t.y < asal.y + layar.y + 40);
    const terisi = isi.map(({ titik: t }) => kotak(t.x - 17, t.y - 40, 34, 42));
    for (const el of peta.getPane('markerPane').querySelectorAll('.marker-cluster')) {
        const t = L.DomUtil.getPosition(el);
        terisi.push(kotak(t.x - 20, t.y - 20, 40, 40));
    }
    if (lokasi?.getElement()) {
        const t = L.DomUtil.getPosition(lokasi.getElement());
        terisi.push(kotak(t.x - 14, t.y - 14, 28, 28), kotak(t.x - 48, t.y + 12, 96, 24));
    }

    for (const { el, nama, titik: t } of isi) {
        const w = lebarNama(nama);
        const kanan = kotak(t.x + 17, t.y - 33, w, TINGGI);
        const kiri = kotak(t.x - 17 - w, t.y - 33, w, TINGGI);
        const pilihan = [kanan, kiri].find((k) => !terisi.some((x) => tabrakan(k, x)));
        const label = el.querySelector('.pin-nama');
        label.classList.toggle('tampil', !!pilihan);
        label.classList.toggle('kiri', pilihan === kiri);
        if (pilihan) terisi.push(pilihan);
    }
}
