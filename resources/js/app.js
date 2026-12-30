// import './bootstrap';
import Alpine from 'alpinejs';
import { petaTampil, usahaForm, petaPublik, interaksi } from './peta';
import { unggahFoto } from './foto';
import { keranjang, tombolJumlah } from './jumlah';
import { pasangKirim } from './kirim';
import { pasangUang, titik } from './uang';

/** Toggle lihat sandi + indikator kekuatan + cek konfirmasi. */
// Email dan token dari tautan email ada setelah "#". Isian dari server dipakai saat formulir ditampilkan lagi.
Alpine.data('tautanReset', (email, token) => {
    const alamat = new URLSearchParams(location.hash.slice(1));
    return { email: email || alamat.get('email') || '', token: token || alamat.get('token') || '' };
});

Alpine.data('passwordStrength', () => ({
    password: '',
    confirm: '',
    show: false,
    showConfirm: false,
    get score() {
        const p = this.password;
        if (!p) return 0;
        let s = 0;
        if (p.length >= 8) s++;
        if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
        if (/\d/.test(p)) s++;
        if (/[^\p{L}\p{N}\s]/u.test(p)) s++;
        return s;
    },
    get label() {
        return ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat Kuat (Aman)'][this.score];
    },
    get labelClass() {
        return this.score <= 1 ? 'text-red-600' : this.score === 2 ? 'text-amber-700' : 'text-emerald-700';
    },
    barClass(i) {
        if (this.score < i) return 'bg-slate-200';
        if (this.score <= 1) return 'bg-red-400';
        if (this.score === 2) return 'bg-amber-400';
        return i <= 2 ? 'bg-emerald-400' : 'bg-emerald-700';
    },
    get matches() {
        return this.confirm.length > 0 && this.confirm === this.password;
    },
    get mismatch() {
        return this.confirm.length > 0 && this.confirm !== this.password;
    },
}));

/** Formulir pendaftaran: tombol kirim aktif setelah semua isian wajib terisi. Pemeriksaan sebenarnya ada di server. */
Alpine.data('formDaftar', () => ({
    bisaKirim: false,
    emailSalah: false,
    init() {
        this.tunda();
        addEventListener('pageshow', () => this.tunda()); // isian yang dipulihkan browser
    },
    /** Menunggu isian berkas dan x-model selesai diperbarui. */
    tunda() {
        setTimeout(() => this.cek());
    },
    cek() {
        const isian = [...this.$root.elements].filter((el) => el.type !== 'submit');
        const email = this.$root.elements.email;
        const emailSah = email.validity.valid && /@[^@\s]+\.[^@\s.]{2,}$/.test(email.value);
        this.bisaKirim = emailSah && isian.every((el) => el.validity.valid);
        this.emailSalah = !emailSah && isian.every((el) => (el === email ? el.value !== '' : el.validity.valid));
    },
}));

/** Drag & drop unggah ijazah dengan validasi di sisi klien. */
Alpine.data('ijazahUpload', () => ({
    file: null,
    url: null,
    error: '',
    dragging: false,
    pick() {
        this.$refs.input.click();
    },
    drop(e) {
        this.dragging = false;
        const f = e.dataTransfer.files[0];
        if (!f) return;
        this.$refs.input.files = e.dataTransfer.files;
        this.set(f);
    },
    change(e) {
        this.set(e.target.files[0]);
    },
    set(f) {
        this.error = '';
        if (!f) return;
        if (!['application/pdf', 'image/jpeg', 'image/png'].includes(f.type)) {
            this.error = 'Format berkas harus PDF, JPG, atau PNG.';
            return this.reset();
        }
        if (f.size > 2 * 1024 * 1024) {
            this.error = 'Ukuran berkas maksimal 2 MB.';
            return this.reset();
        }
        if (this.url) URL.revokeObjectURL(this.url);
        this.file = f;
        this.url = URL.createObjectURL(f);
    },
    reset() {
        this.file = null;
        this.$refs.input.value = '';
    },
    get size() {
        return this.file ? (this.file.size / 1024 / 1024).toFixed(1) + ' MB' : '';
    },
    get isPdf() {
        return this.file?.type === 'application/pdf';
    },
}));

/** Status alumni dihitung dari jenjang (dropdown prodi) + tahun lulus. */
Alpine.data('akademik', (prodi = '', lulus = '') => ({
    prodi,
    lulus,
    get jenjang() {
        return this.prodi ? this.prodi.split('|')[0] : '';
    },
    get lengkap() {
        return this.jenjang !== '' && this.lulus !== '';
    },
    get status() {
        return this.lengkap ? `Alumni Lulus ${this.jenjang}` : 'Lengkapi data akademik';
    },
}));

/** Carousel horizontal sederhana. */
Alpine.data('carousel', () => ({
    geser(arah) {
        const el = this.$refs.track;
        const lebar = (el.firstElementChild?.offsetWidth ?? 280) + 24;
        el.scrollBy({ left: arah * lebar, behavior: 'smooth' });
    },
}));

Alpine.data('petaTampil', petaTampil);
Alpine.data('usahaForm', usahaForm);
Alpine.data('petaPublik', petaPublik);
Alpine.data('interaksi', interaksi);
Alpine.data('unggahFoto', unggahFoto);
Alpine.data('tombolJumlah', tombolJumlah);
Alpine.data('keranjang', keranjang);

/** Formulir pencairan: isian, lalu ringkasan. Jumlah disimpan seperti yang tampil di layar. */
Alpine.data('formPencairan', (awal) => ({ ...awal, rp: (n) => `Rp ${titik(n) || '0'}` }));

pasangUang(Alpine);
pasangKirim();

window.Alpine = Alpine;
Alpine.start();
