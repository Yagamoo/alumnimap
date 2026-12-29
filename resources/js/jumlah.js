import { csrf } from './leaflet-loader';

/**
 * Tombol − dan + di isian jumlah. Batasnya dibaca dari atribut min dan max isian itu sendiri.
 * Angkanya tetap bisa diketik, dan server tetap memeriksa stok terbaru.
 */
export function tombolJumlah(sebab) {
    return {
        nilai: null,
        pesan: '',
        kabar: '',

        init() {
            this.baca();
            addEventListener('pageshow', () => this.baca());
        },
        baca() {
            const el = this.$refs.angka;
            this.nilai = el.value === '' ? null : Number(el.value);
            this.min = Number(el.min);
            this.maks = Number(el.max);
        },
        min: 0,
        maks: 0,
        get diMin() {
            return this.nilai !== null && this.nilai <= this.min;
        },
        get diMaks() {
            return this.nilai !== null && this.nilai >= this.maks;
        },
        tulis(n) {
            const jepit = Math.min(this.maks, Math.max(this.min, Math.trunc(n)));
            this.pesan = n > this.maks ? `Maksimal ${this.maks.toLocaleString('id-ID')}${sebab ? `, ${sebab}` : ''}.` : n < this.min ? `Minimal ${this.min}.` : '';
            this.$refs.angka.value = jepit;
            this.nilai = jepit;
        },
        /** Pesan batas hilang begitu angka yang diketik sudah sesuai. */
        ketik() {
            this.baca();
            if (this.nilai === null || (this.nilai >= this.min && this.nilai <= this.maks)) this.pesan = '';
        },
        geser(d) {
            this.baca();
            this.tulis((this.nilai ?? 0) + d);
            this.kabar = `Jumlah ${this.nilai.toLocaleString('id-ID')}`;
            this.$refs.angka.dispatchEvent(new Event('change', { bubbles: true }));
        },
        /** Selesai mengetik. Isian kosong dibiarkan, supaya browser yang memintanya diisi. */
        selesai(e) {
            if (!e.isTrusted) return; // berasal dari tombol, sudah dijepit
            this.baca();
            if (this.nilai !== null) this.tulis(this.nilai);
        },
    };
}

/**
 * Keranjang: perubahan jumlah disimpan otomatis. Semua harga dan total datang dari jawaban server.
 * Penyimpanan berjalan satu per satu, jadi jumlah terakhir yang dipilih selalu yang tersimpan terakhir.
 */
export function keranjang(awal) {
    const mau = new Map(); // id barang -> jumlah yang belum tersimpan
    let jam = null;
    let jalan = null;

    return {
        ...awal, // barang: { id: { jumlah, subtotal, masalah, maks } }, subtotal, penghalang, tautan, jumlah_barang
        pesan: {},
        menunggu: false,
        gagal: false,
        kabar: '',

        init() {
            // Setelah tombol Kembali, halaman bisa berisi angka lama.
            const kembali = performance.getEntriesByType('navigation')[0]?.type === 'back_forward';
            addEventListener('pageshow', (e) => (e.persisted || kembali) && location.reload());
            // Meninggalkan halaman sebelum jeda simpan habis.
            addEventListener('pagehide', () => {
                for (const [id, n] of mau) this.kirim(id, n).catch(() => {});
                mau.clear();
            });
        },

        ubah(id, input) {
            if (input.value === '') return this.tampilkan(id);
            mau.set(id, Number(input.value));
            this.menunggu = true;
            clearTimeout(jam);
            jam = setTimeout(() => this.simpan(), 400);
        },

        simpan() {
            clearTimeout(jam);
            jalan ??= this.antre().finally(() => {
                jalan = null;
                this.menunggu = mau.size > 0;
            });
            return jalan;
        },

        /** Mengembalikan true jika semua perubahan diterima server. */
        async antre() {
            let diterima = true;
            this.gagal = false;
            while (mau.size) {
                const [id, n] = mau.entries().next().value;
                mau.delete(id);
                let jawab, isi;
                try {
                    jawab = await this.kirim(id, n);
                    isi = await jawab.json();
                } catch {
                    jawab = null;
                }
                if ([401, 403, 404, 419].includes(jawab?.status)) {
                    location.reload(); // sesi berakhir, atau barangnya sudah dihapus di tab lain
                    return false;
                }
                if (!jawab || (!jawab.ok && jawab.status !== 422)) {
                    if (!mau.has(id)) mau.set(id, n);
                    this.gagal = true;
                    this.kabar = 'Perubahan jumlah belum tersimpan.';
                    return false;
                }
                this.pesan[id] = jawab.ok ? '' : isi.pesan ?? isi.message;
                if (!jawab.ok) diterima = false;
                if (isi.barang) this.terapkan(isi);
                if (jawab.ok) this.kabar = `Tersimpan. Subtotal ${this.subtotal}.`;
            }
            return diterima;
        },

        kirim(id, jumlah) {
            return fetch(`${awal.url}/${id}`, {
                method: 'PATCH',
                keepalive: true, // tetap terkirim walau halamannya ditinggalkan
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                body: JSON.stringify({ jumlah }),
            });
        },

        terapkan(isi) {
            Object.assign(this, { barang: isi.barang, subtotal: isi.subtotal, penghalang: isi.penghalang, tautan: isi.tautan, jumlah_barang: isi.jumlah_barang });
            for (const id of Object.keys(isi.barang)) if (!mau.has(Number(id))) this.tampilkan(Number(id));
            for (const a of document.querySelectorAll('[data-jumlah-keranjang]')) {
                a.dataset.jumlahKeranjang = isi.jumlah_barang;
                a.setAttribute('aria-label', `Keranjang, ${isi.jumlah_barang} barang`);
                const angka = a.querySelector('span');
                if (angka) angka.textContent = isi.jumlah_barang > 99 ? '99+' : isi.jumlah_barang;
            }
        },

        /** Samakan isian dengan yang tersimpan. Isian yang sedang diketik tidak diganggu. */
        tampilkan(id) {
            const input = document.getElementById(`jumlah-${id}`);
            const b = this.barang[id];
            if (!input || !b) return;
            input.max = Math.max(1, b.maks);
            if (input !== document.activeElement || input.value === '' || this.pesan[id]) input.value = b.jumlah;
            input.dispatchEvent(new Event('disamakan', { bubbles: true }));
        },

        /** Checkout menunggu semua perubahan tersimpan, lalu server menghitung ulang totalnya. */
        async checkout(e) {
            if (!this.menunggu && !jalan) return;
            e.preventDefault();
            let beres = await this.simpan();
            if (mau.size) beres = (await this.simpan()) && beres;
            if (beres && !this.gagal && this.tautan) location.href = this.tautan;
        },
    };
}
