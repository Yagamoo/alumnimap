/**
 * Kotak unggah foto: tarik-lepas, Pilih File, pratinjau, dan batal per foto.
 * Isi input berkas selalu disamakan dengan daftar pratinjau, jadi urutan dan jumlah yang dikirim sama dengan yang tampil.
 * Pemeriksaan di sini hanya untuk pesan yang cepat. Server tetap memeriksa semuanya.
 */
const JENIS = { jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp' };

/** Jenis gambar dari isi berkas, bukan dari namanya. */
async function jenisAsli(berkas) {
    const b = new Uint8Array(await berkas.slice(0, 12).arrayBuffer());
    const huruf = (dari, sampai) => String.fromCharCode(...b.slice(dari, sampai));
    if (b[0] === 0xff && b[1] === 0xd8 && b[2] === 0xff) return 'image/jpeg';
    if (b[0] === 0x89 && huruf(1, 4) === 'PNG') return 'image/png';
    if (huruf(0, 4) === 'RIFF' && huruf(8, 12) === 'WEBP') return 'image/webp';
    return null;
}

const bisaTampil = (url) => new Promise((ya) => {
    const img = new Image();
    img.onload = () => ya(true);
    img.onerror = () => ya(false);
    img.src = url;
});

/**
 * @param cfg.maks       jumlah foto terbanyak, termasuk yang sudah tersimpan
 * @param cfg.tersimpan  jumlah foto yang sudah tersimpan
 * @param cfg.mb         ukuran terbesar tiap foto
 * @param cfg.format     ekstensi yang diterima
 * @param cfg.ganti      true jika foto baru menggantikan foto lama (logo dan sampul)
 * @param cfg.hapus      nama kotak centang penghapus foto tersimpan (galeri)
 */
export function unggahFoto(cfg) {
    let nomor = 0;
    let giliran = Promise.resolve();
    return {
        daftar: [], // { id, berkas, url }
        galat: [],
        kabar: '',
        seret: false,
        dihapus: 0,
        periksa: false,

        init() {
            const input = this.$refs.input;
            input.classList.add('sr-only');
            input.tabIndex = -1; // papan ketik memakai tombol Pilih File
            if (cfg.hapus) {
                input.form.addEventListener('change', (e) => e.target.name === cfg.hapus && this.hitungHapus());
                this.hitungHapus();
            }
            // Browser bisa memulihkan berkas yang dipilih setelah tombol Kembali.
            const pulih = () => !this.daftar.length && !this.periksa && input.files.length && this.tambah(input.files);
            setTimeout(pulih);
            addEventListener('pageshow', () => setTimeout(pulih));
        },

        get sisa() {
            return cfg.maks - (cfg.ganti ? 0 : cfg.tersimpan - this.dihapus);
        },

        hitungHapus() {
            this.dihapus = this.$refs.input.form.querySelectorAll(`[name="${cfg.hapus}"]:checked`).length;
            this.samakan();
        },

        /** Pilihan yang datang saat yang sebelumnya masih diperiksa menunggu giliran. */
        tambah(berkas) {
            const baru = [...berkas]; // disalin dulu, karena isi input diganti di bawah
            if (!baru.length) return this.samakan();
            giliran = giliran.then(() => this.proses(baru));
        },

        async proses(baru) {
            this.galat = [];
            this.periksa = true;
            this.samakan(); // formulir belum bisa dikirim selama berkas diperiksa
            let lebih = 0;
            for (const f of cfg.ganti ? baru.slice(0, 1) : baru) {
                if (!cfg.ganti && this.daftar.length >= this.sisa) {
                    lebih++;
                    continue;
                }
                if (this.daftar.some(({ berkas: x }) => x.name === f.name && x.size === f.size && x.lastModified === f.lastModified)) {
                    this.galat.push(`${f.name} sudah dipilih.`);
                    continue;
                }
                const url = URL.createObjectURL(f);
                const masalah = await this.masalah(f, url);
                if (masalah) {
                    URL.revokeObjectURL(url);
                    this.galat.push(`${f.name}: ${masalah}`);
                    continue;
                }
                if (cfg.ganti) this.daftar.splice(0).forEach((x) => URL.revokeObjectURL(x.url));
                this.daftar.push({ id: ++nomor, berkas: f, url });
            }
            if (cfg.ganti && baru.length > 1) this.galat.push('Hanya satu foto yang bisa dipakai. Foto pertama yang diambil.');
            if (lebih) this.galat.push(`${lebih} foto tidak ditambahkan. Maksimal ${cfg.maks} foto${cfg.tersimpan ? ', termasuk yang sudah tersimpan' : ''}.`);
            this.periksa = false;
            this.samakan();
            this.kabar = `${this.daftar.length} foto siap diunggah.`;
        },

        async masalah(f, url) {
            const nama = cfg.format.filter((x) => x !== 'jpeg').join(', ').toUpperCase();
            const diterima = cfg.format.map((x) => JENIS[x]);
            const jenis = cfg.format.includes(f.name.split('.').pop().toLowerCase()) ? await jenisAsli(f).catch(() => null) : null;
            if (!diterima.includes(jenis)) return `bukan foto ${nama}.`;
            if (f.size > cfg.mb * 1024 * 1024) return `ukurannya ${this.ukuran(f)}, maksimal ${cfg.mb} MB.`;
            return (await bisaTampil(url)) ? null : 'fotonya rusak atau tidak bisa dibaca.';
        },

        batal(id) {
            const i = this.daftar.findIndex((x) => x.id === id);
            URL.revokeObjectURL(this.daftar[i].url);
            const [{ berkas }] = this.daftar.splice(i, 1);
            this.galat = [];
            this.samakan();
            this.kabar = `${berkas.name} dibatalkan. ${this.daftar.length} foto siap diunggah.`;
            // Fokus pindah ke foto berikutnya, supaya pengguna papan ketik tidak terlempar ke awal halaman.
            this.$nextTick(() => (this.$refs.pratinjau.querySelectorAll('button')[Math.min(i, this.daftar.length - 1)] ?? this.$refs.pilih).focus());
        },

        /** Isi input = daftar pratinjau. */
        samakan() {
            const dt = new DataTransfer();
            for (const { berkas } of this.daftar) dt.items.add(berkas);
            const input = this.$refs.input;
            input.files = dt.files;
            const lebih = this.daftar.length - this.sisa;
            input.setCustomValidity(this.periksa ? 'Foto masih diperiksa. Tunggu sebentar.' : lebih > 0 ? `Kelebihan ${lebih} foto. Batalkan dulu, maksimal ${cfg.maks} foto.` : '');
        },

        /** Dibulatkan ke atas, supaya foto yang sedikit melebihi 2 MB tidak tertulis "2 MB". */
        ukuran: (f) => (f.size <= 1024 * 1024 ? `${Math.ceil(f.size / 1024)} KB` : `${(Math.ceil((f.size / 1024 / 1024) * 10) / 10).toLocaleString('id-ID')} MB`),
    };
}
