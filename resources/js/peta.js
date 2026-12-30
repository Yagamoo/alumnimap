import { muatLeaflet, pin, lingkaran, OSM, csrf } from './leaflet-loader';
import { aturNama } from './peta-nama';

const INDONESIA = { lat: [-11, 6], lng: [95, 141] };
const kurangiGerak = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
const dalamIndonesia = (lat, lng) => lat >= INDONESIA.lat[0] && lat <= INDONESIA.lat[1] && lng >= INDONESIA.lng[0] && lng <= INDONESIA.lng[1];

/** Peta mini tampil-saja (halaman admin & detail usaha). */
export function petaTampil({ lat, lng, warna = '#581C87', ikon = '', zoom = 15 }) {
    return {
        async init() {
            const L = await muatLeaflet();
            const peta = L.map(this.$refs.peta, { scrollWheelZoom: false, zoomControl: true }).setView([lat, lng], zoom);
            L.tileLayer(OSM.url, OSM.opsi).addTo(peta);
            L.marker([lat, lng], { icon: pin(L, warna, false, ikon), interactive: false, keyboard: false }).addTo(peta);
            setTimeout(() => peta.invalidateSize(), 200);
        },
    };
}

/** Form usaha 4 langkah: tag, jadwal, peta pemilih titik, meter kelengkapan. */
export function usahaForm(cfg) {
    return {
        langkah: cfg.langkah ?? 1,
        nama: cfg.nama ?? '',
        deskripsi: cfg.deskripsi ?? '',
        tags: cfg.tags ?? [],
        tagBaru: '',
        jadwal: cfg.jadwal,
        lat: cfg.lat ?? '',
        lng: cfg.lng ?? '',
        radius: cfg.radius ?? 25,
        gpsPesan: '',
        persen: 0,
        kurang: [],
        _peta: null,
        _marker: null,
        _lingkaran: null,
        _L: null,

        init() {
            this.hitung();
            this.$el.addEventListener('input', () => this.hitung());
            this.$el.addEventListener('change', () => this.hitung());
            this.$watch('tags', () => this.hitung());
            this.$watch('lat', () => this.hitung());
            // Peta hanya dibuat saat langkah 2 terlihat (Leaflet butuh kontainer berukuran).
            this.$watch('langkah', (v) => v === 2 && this.$nextTick(() => this.mulaiPeta()));
            if (this.langkah === 2) this.$nextTick(() => this.mulaiPeta());
            this.$watch('radius', () => this.gambarRadius());
        },

        /** Isian wajib bisa berada di langkah yang tersembunyi: buka langkahnya supaya pesan browser terlihat. */
        keIsianSalah(e) {
            const n = Number(e.target.closest('[data-langkah]')?.dataset.langkah);
            if (!n || n === this.langkah) return;
            this.langkah = n;
            this.$nextTick(() => e.target.reportValidity());
        },

        tambahTag() {
            const t = this.tagBaru.replace(/^#+/, '').replace(/,/g, '').trim().slice(0, 30);
            if (t && !this.tags.includes(t) && this.tags.length < 8) this.tags.push(t);
            this.tagBaru = '';
        },

        async mulaiPeta() {
            if (this._peta) return this._peta.invalidateSize();
            const L = (this._L = await muatLeaflet());
            const awal = this.lat !== '' && this.lng !== '' ? [Number(this.lat), Number(this.lng)] : [cfg.kampus.lat, cfg.kampus.lng];
            this._peta = L.map(this.$refs.peta).setView(awal, this.lat !== '' ? 16 : 12);
            L.tileLayer(OSM.url, OSM.opsi).addTo(this._peta);
            this._peta.on('click', (e) => this.taruh(e.latlng.lat, e.latlng.lng));
            if (this.lat !== '' && this.lng !== '') this.taruh(awal[0], awal[1], false);
            setTimeout(() => this._peta.invalidateSize(), 150);
        },

        taruh(lat, lng, pusat = true) {
            if (!dalamIndonesia(lat, lng)) {
                this.gpsPesan = 'Titik di luar wilayah Indonesia.';
                return;
            }
            this.gpsPesan = '';
            this.lat = lat.toFixed(7);
            this.lng = lng.toFixed(7);
            const L = this._L;
            if (!L || !this._peta) return;
            if (!this._marker) {
                this._marker = L.marker([lat, lng], { icon: pin(L), draggable: true, title: 'Geser untuk mengatur titik usaha' }).addTo(this._peta);
                this._marker.on('dragend', () => {
                    const p = this._marker.getLatLng();
                    this.taruh(p.lat, p.lng, false);
                });
            } else {
                this._marker.setLatLng([lat, lng]);
            }
            if (pusat) this._peta.setView([lat, lng], Math.max(this._peta.getZoom(), 16));
            this.gambarRadius();
        },

        gambarRadius() {
            const L = this._L;
            if (!L || !this._peta || this.lat === '') return;
            const pusat = [Number(this.lat), Number(this.lng)];
            if (!this._lingkaran) {
                this._lingkaran = lingkaran(L, pusat, this.radius, '#581C87').addTo(this._peta);
            } else {
                this._lingkaran.setLatLng(pusat).setRadius(this.radius * 1000);
            }
        },

        /** Setelah lat/lng diketik manual. */
        geser() {
            const lat = parseFloat(this.lat), lng = parseFloat(this.lng);
            if (!isNaN(lat) && !isNaN(lng)) this.taruh(lat, lng);
        },

        gps() {
            this.gpsPesan = '';
            if (!navigator.geolocation) {
                this.gpsPesan = 'Browser tidak mendukung GPS.';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                async (p) => {
                    await this.mulaiPeta();
                    this.taruh(p.coords.latitude, p.coords.longitude);
                },
                () => (this.gpsPesan = 'Izin lokasi ditolak atau tidak tersedia.'),
                { enableHighAccuracy: true, timeout: 10000 },
            );
        },

        /** Perkiraan kelengkapan di sisi klien (angka final dihitung server). */
        hitung() {
            const f = this.$el;
            const isi = (n) => (f.elements[n]?.value ?? '').toString().trim() !== '';
            const cek = {
                'Nama usaha': isi('nama_usaha'),
                'Bentuk usaha': isi('bentuk_usaha'),
                'Klaster industri': isi('category_id'),
                'Tahun berdiri': isi('tahun_berdiri'),
                'Jumlah karyawan': isi('jumlah_karyawan'),
                'Deskripsi (minimal 100 karakter)': this.deskripsi.length >= 100,
                'Alamat lengkap': isi('alamat_lengkap'),
                'Provinsi': isi('provinsi'),
                'Kota/Kabupaten': isi('kota_kabupaten'),
                'Titik koordinat peta': this.lat !== '' && this.lng !== '',
                'Nomor WhatsApp bisnis': isi('kontak_bisnis'),
                'Email bisnis': isi('email_bisnis'),
            };
            const kunci = Object.keys(cek);
            this.kurang = kunci.filter((k) => !cek[k]);
            this.persen = Math.round(((kunci.length - this.kurang.length) / kunci.length) * 100);
        },
    };
}

/** Buat elemen DOM. Teks selalu lewat textContent supaya isian pengguna tidak pernah dibaca sebagai HTML. */
function el(tag, kelas = '', teks = null) {
    const e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (teks !== null) e.textContent = teks;
    return e;
}

/** Kartu pop-up ringkas untuk satu usaha. */
function kartuUsaha(b, ikon, saatRute) {
    const kartu = el('div');

    const foto = el('div', 'kartu-foto');
    foto.style.background = b.warna;
    if (b.cover || b.logo) {
        const img = el('img');
        img.src = b.cover || b.logo;
        img.alt = '';
        foto.append(img);
    } else {
        foto.innerHTML = ikon; // SVG dari komponen x-icon, bukan isian pengguna
    }

    const isi = el('div', 'kartu-isi');
    isi.append(
        el('h3', '', b.nama),
        el('p', '', b.klaster ?? 'Tanpa kategori'),
        el('p', 'kartu-rating', b.rating ? `★ ${b.rating} (${b.ulasan} ulasan)` : 'Belum ada ulasan'),
    );

    const aksi = el('div', 'kartu-aksi');
    const profil = el('a', '', 'Profil Lengkap');
    profil.href = b.url;
    const rute = el('button', '', 'Rute');
    rute.type = 'button';
    rute.addEventListener('click', saatRute);
    aksi.append(profil, rute);
    isi.append(aksi);

    kartu.append(foto, isi);
    return kartu;
}

/** Halaman peta publik: filter, pencarian, jarak GPS, marker cluster. */
export function petaPublik(cfg) {
    return {
        q: cfg.awal.q ?? '',
        klaster: cfg.awal.klaster ?? '',
        provinsi: cfg.awal.provinsi ?? '',
        unggulan: false,
        urut: 'relevan',
        radius: 25,
        lokasi: null,
        hasil: [],
        total: 0,
        loading: false,
        galat: '',
        gpsPesan: '',
        terpilih: null,
        panel: '', // 'filter' atau 'daftar'; hanya berlaku di HP dan tablet
        _peta: null,
        _cluster: null,
        _marker: {},
        _L: null,
        _tunda: null,
        _siap: null,
        _ke: 0,
        _bingkaiNama: 0,

        async init() {
            // Data usaha dan Leaflet diunduh bersamaan.
            const data = this.ambil();
            this._siap = muatLeaflet().then((L) => {
                this._L = L;
                this._peta = L.map(this.$refs.peta, {
                    zoomControl: false,
                    maxZoom: OSM.opsi.maxZoom,
                    ...(kurangiGerak() && { zoomAnimation: false, fadeAnimation: false, markerZoomAnimation: false, inertia: false }),
                });
                // Di atas pin dan namanya, di bawah pop-up. Tidak menghalangi klik ke pin di bawahnya.
                Object.assign(this._peta.createPane('lokasi').style, { zIndex: 640, pointerEvents: 'none' });
                this._peta.on('moveend zoomend', () => this.nama());
                L.control.zoom({ position: 'bottomright' }).addTo(this._peta);
            });
            for (const k of ['q', 'klaster', 'provinsi', 'unggulan', 'urut']) this.$watch(k, () => this.cariTunda());
            this.$watch('radius', (km) => {
                if (!this.lokasi) return;
                this._radiusLingkar?.setRadius(km * 1000); // langsung mengikuti penggeser
                this.cariTunda();
            });
            await this.cari(true, data);
        },

        /** Ubin baru diminta setelah posisi usaha diketahui, supaya tidak mengunduh dua tampilan. */
        tampilkanPeta(titik) {
            if (this._cluster) return;
            const L = this._L;
            titik.length ? this._peta.fitBounds(titik, { padding: [60, 60], maxZoom: 12, animate: false }) : this._peta.setView([-2.5, 118], 5);
            L.tileLayer(OSM.url, OSM.opsi).addTo(this._peta);
            this._cluster = L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 50, animate: !kurangiGerak() });
            this._cluster.on('animationend spiderfied unspiderfied', () => this.nama());
            this._peta.addLayer(this._cluster);
        },

        bukaPanel(nama) {
            this.panel = this.panel === nama ? '' : nama;
        },

        get jumlahFilter() {
            return [this.klaster, this.provinsi, this.unggulan, this.lokasi].filter(Boolean).length;
        },

        cariTunda() {
            clearTimeout(this._tunda);
            this._tunda = setTimeout(() => this.cari(), 350);
        },

        params() {
            const p = new URLSearchParams();
            if (this.q) p.set('q', this.q);
            if (this.klaster) p.set('klaster', this.klaster);
            if (this.provinsi) p.set('provinsi', this.provinsi);
            if (this.unggulan) p.set('unggulan', '1');
            if (this.lokasi) {
                p.set('lat', this.lokasi.lat);
                p.set('lng', this.lokasi.lng);
                p.set('radius', this.radius);
            }
            p.set('urut', this.lokasi || this.urut !== 'jarak' ? this.urut : 'relevan');
            return p;
        },

        async ambil() {
            const r = await fetch(`${cfg.url}?${this.params()}`, { headers: { Accept: 'application/json' } });
            if (!r.ok) throw new Error();
            return r.json();
        },

        async cari(pertama = false, janji = this.ambil()) {
            const ke = ++this._ke;
            this.loading = true;
            this.galat = '';
            try {
                const [j] = await Promise.all([janji, this._siap]);
                if (ke !== this._ke) return; // jawaban pencarian lama
                this.hasil = j.data;
                this.total = j.total;
                this.gambar(pertama);
            } catch {
                if (ke !== this._ke) return;
                this.galat = 'Gagal memuat data usaha. Coba lagi.';
                if (this._peta) this.tampilkanPeta([]);
                if (this._peta && this.lokasi) this.gambarLokasi();
            } finally {
                if (ke === this._ke) this.loading = false;
            }
        },

        gambar(pertama) {
            const L = this._L;
            const titik = this.hasil.map((b) => [b.lat, b.lng]);
            const baru = !this._cluster;
            this.tampilkanPeta(titik);
            this._cluster.clearLayers();
            this._marker = {};
            for (const b of this.hasil) {
                const m = L.marker([b.lat, b.lng], { icon: this.ikonPin(b, this.terpilih?.id === b.id), title: b.nama });
                m.bindPopup(() => kartuUsaha(b, cfg.ikon[b.ikon] ?? '', () => this.rute(b)), { minWidth: 240, maxWidth: 240 });
                m.on('click', () => this.pilih(b, false));
                this._marker[b.id] = m;
            }
            this._cluster.addLayers(Object.values(this._marker));
            if (this.lokasi) this.gambarLokasi();
            else if (titik.length && !baru) this._peta.fitBounds(titik, { padding: [60, 60], maxZoom: pertama ? 12 : 15 });
            this.nama();
        },

        /** Posisi pengguna, lingkaran radius, dan tampilan peta yang memuat seluruh lingkaran. */
        gambarLokasi() {
            const L = this._L;
            const pusat = [this.lokasi.lat, this.lokasi.lng];
            this._radiusLingkar?.remove();
            this._radiusLingkar = lingkaran(L, pusat, this.radius, '#2563EB').addTo(this._peta);
            this._lokasiMarker?.remove();
            this._lokasiMarker = L.marker(pusat, {
                pane: 'lokasi', interactive: false, keyboard: false,
                icon: L.divIcon({ className: 'lokasi-saya', html: '<span class="lokasi-titik"></span><span class="lokasi-nama">Lokasi Anda</span>', iconSize: [28, 28] }),
            }).addTo(this._peta);
            this._peta.fitBounds(this._radiusLingkar.getBounds(), { padding: [20, 20] });
        },

        /** Atur ulang nama di samping pin, paling banyak sekali tiap gambar layar. */
        nama() {
            cancelAnimationFrame(this._bingkaiNama);
            this._bingkaiNama = requestAnimationFrame(() => {
                const penting = (b) => (this.terpilih?.id === b.id ? 2 : b.unggulan ? 1 : 0);
                const urut = [...this.hasil].sort((a, b) => penting(b) - penting(a)).map((b) => ({ marker: this._marker[b.id], nama: b.nama }));
                aturNama(this._L, this._peta, urut.filter((p) => p.marker), this.lokasi && this._lokasiMarker);
            });
        },

        ikonPin(b, aktif) {
            return pin(this._L, b.warna, aktif, cfg.ikon[b.ikon] ?? '', b.nama);
        },

        /** Pilih usaha dari pin (pop-up dibuka Leaflet) atau dari daftar (peta digeser, lalu pop-up dibuka). */
        pilih(b, dariDaftar = true) {
            const lama = this.terpilih;
            this.terpilih = b;
            if (lama && lama.id !== b.id) this._marker[lama.id]?.setIcon(this.ikonPin(lama, false));
            const m = this._marker[b.id];
            m?.setIcon(this.ikonPin(b, true));
            this.nama();
            if (dariDaftar && m) {
                if (this.panel) {
                    this.panel = '';
                    this.$nextTick(() => this.$refs.bingkai.scrollIntoView({ block: 'nearest' }));
                }
                this._peta.once('moveend', () => this._cluster.zoomToShowLayer(m, () => m.openPopup()));
                this._peta.setView([b.lat, b.lng], Math.max(this._peta.getZoom(), 16));
            }
            this.$nextTick(() => document.getElementById(`usaha-${b.id}`)?.scrollIntoView({ block: 'nearest', behavior: kurangiGerak() ? 'auto' : 'smooth' }));
        },

        gps() {
            this.gpsPesan = '';
            if (!navigator.geolocation) {
                this.gpsPesan = 'Browser tidak mendukung GPS.';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (p) => {
                    this.lokasi = { lat: p.coords.latitude, lng: p.coords.longitude };
                    this.urut = 'jarak';
                    this.cari();
                },
                () => (this.gpsPesan = 'Izin lokasi ditolak. Aktifkan GPS atau cari manual.'),
                { enableHighAccuracy: true, timeout: 10000 },
            );
        },

        hapusLokasi() {
            this.lokasi = null;
            this._lokasiMarker?.remove();
            this._radiusLingkar?.remove();
            if (this.urut === 'jarak') this.urut = 'relevan';
            this.cari();
        },

        resetFilter() {
            this.q = this.klaster = this.provinsi = '';
            this.unggulan = false;
            this.hapusLokasi();
        },

        /** Catat klik rute lalu buka Google Maps (tanpa API key). */
        rute(b) {
            fetch(cfg.interaksi.replace('__ID__', b.id), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                body: JSON.stringify({ jenis: 'click_route' }),
                keepalive: true,
            }).catch(() => {});
            window.open(b.rute, '_blank', 'noopener');
        },
    };
}

/** Catat klik kontak/rute dari halaman detail. */
export function interaksi(url) {
    return {
        kirim(jenis) {
            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                body: JSON.stringify({ jenis }),
                keepalive: true,
            }).catch(() => {});
        },
    };
}
