import Alpine from 'alpinejs';

window.Alpine = Alpine;

/** Skor kekuatan kata sandi 0–4 (panjang, huruf besar+kecil, angka, simbol). */
Alpine.data('kataSandi', () => ({
    sandi: '',
    konfirmasi: '',
    lihat: false,
    lihat2: false,
    get skor() {
        const s = this.sandi;
        if (!s) return 0;
        let n = 0;
        if (s.length >= 8) n++;
        if (/[a-z]/.test(s) && /[A-Z]/.test(s)) n++;
        if (/\d/.test(s)) n++;
        if (/[^A-Za-z0-9]/.test(s) && s.length >= 10) n++;
        return Math.max(n, 1);
    },
    get label() {
        return ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat (Aman)'][this.skor];
    },
    get warna() {
        return ['', 'text-red-600', 'text-amber-600', 'text-emerald-600', 'text-emerald-700'][this.skor];
    },
    get cocok() {
        return this.konfirmasi.length > 0 && this.sandi === this.konfirmasi;
    },
    get beda() {
        return this.konfirmasi.length > 0 && this.sandi !== this.konfirmasi;
    },
}));

/** Unggah ijazah: klik/seret berkas, validasi tipe & ukuran, pratinjau. */
Alpine.data('unggahIjazah', () => ({
    berkas: null,
    galat: '',
    seret: false,
    url: null,
    pilih(file) {
        this.galat = '';
        if (!file) return;
        const ok = ['application/pdf', 'image/jpeg', 'image/png'];
        if (!ok.includes(file.type)) {
            this.galat = 'Format berkas harus PDF, JPG, atau PNG.';
            this.$refs.input.value = '';
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            this.galat = 'Ukuran berkas maksimal 5 MB.';
            this.$refs.input.value = '';
            return;
        }
        if (this.url) URL.revokeObjectURL(this.url);
        this.berkas = file;
        this.url = URL.createObjectURL(file);
    },
    lepas(e) {
        this.seret = false;
        const file = e.dataTransfer.files[0];
        if (!file) return;
        const dt = new DataTransfer();
        dt.items.add(file);
        this.$refs.input.files = dt.files;
        this.pilih(file);
    },
    get ukuran() {
        if (!this.berkas) return '';
        const mb = this.berkas.size / 1048576;
        return mb >= 1 ? mb.toFixed(1) + ' MB' : Math.max(1, Math.round(this.berkas.size / 1024)) + ' KB';
    },
}));

/** Status alumni otomatis dari jenjang + tahun lulus. */
Alpine.data('statusAlumni', (awal = {}) => ({
    program: awal.program || '',
    lulus: awal.lulus || '',
    get jenjang() {
        return this.program ? this.program.split('|')[0] : '';
    },
    get aktif() {
        return this.jenjang !== '' && this.lulus !== '';
    },
}));

Alpine.start();
