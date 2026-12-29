/** Leaflet dimuat on-demand supaya halaman lain tidak ikut berat. Satu berkas, supaya unduhannya tidak berurutan. */
let janji = null;

export function muatLeaflet() {
    return (janji ??= import('./leaflet-paket').then((m) => m.default));
}

/**
 * Pin berbentuk tetesan (divIcon, tanpa gambar bawaan Leaflet).
 * `ikon` adalah markup SVG dari komponen x-icon di server, tidak pernah berasal dari isian pengguna.
 */
export function pin(L, warna = '#581C87', aktif = false, ikon = '') {
    return L.divIcon({
        className: 'pin-wrap',
        html: `<span class="pin${aktif ? ' pin-aktif' : ''}" style="--c:${warna}"><i${ikon ? ' class="pin-ikon"' : ''}>${ikon}</i></span>`,
        iconSize: [34, 42],
        iconAnchor: [17, 40],
        popupAnchor: [0, -36],
    });
}

export const OSM = {
    url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    opsi: { maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' },
};

export function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}
