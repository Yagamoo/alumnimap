/** Leaflet dimuat on-demand supaya halaman lain tidak ikut berat. Satu berkas, supaya unduhannya tidak berurutan. */
let janji = null;

export function muatLeaflet() {
    return (janji ??= import('./leaflet-paket').then((m) => m.default));
}

/**
 * Pin berbentuk tetesan (divIcon, tanpa gambar bawaan Leaflet).
 * `ikon` adalah markup SVG dari komponen x-icon di server, tidak pernah berasal dari isian pengguna.
 * `nama` berasal dari pengguna, jadi ditulis lewat textContent dan tidak pernah dibaca sebagai HTML.
 */
export function pin(L, warna = '#581C87', aktif = false, ikon = '', nama = null) {
    const isi = document.createElement('div');
    isi.innerHTML = `<span class="pin${aktif ? ' pin-aktif' : ''}" style="--c:${warna}"><i${ikon ? ' class="pin-ikon"' : ''}>${ikon}</i></span>`;
    if (nama !== null) {
        const label = document.createElement('span');
        label.className = 'pin-nama';
        label.textContent = nama;
        isi.append(label);
    }
    return L.divIcon({
        className: 'pin-wrap',
        html: isi,
        iconSize: [34, 42],
        iconAnchor: [17, 40],
        popupAnchor: [0, -36],
    });
}

/** Lingkaran radius: garisnya tegas, isinya cukup tipis supaya nama jalan tetap terbaca. */
export function lingkaran(L, pusat, km, warna) {
    return L.circle(pusat, { radius: km * 1000, color: warna, weight: 3, opacity: 0.9, fillOpacity: 0.12, interactive: false });
}

export const OSM = {
    url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    opsi: { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' },
};

export function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}
