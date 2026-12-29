import * as modul from 'leaflet';

// markercluster membutuhkan window.L, jadi berkas ini harus diimpor sebelum plugin itu.
const L = modul.default ?? modul;
window.L = L;

export default L;
