/**
 * Titik pemisah pada isian uang: x-uang="{ min: 100, max: 999999999 }".
 * Yang tampil "25.000", yang dikirim ke server "25000". Semuanya diolah sebagai teks, jadi tidak ada digit yang dibulatkan.
 * Tanpa JavaScript, isiannya tetap menerima angka biasa.
 */
const digit = (teks) => String(teks ?? '').replace(/\D/g, '').replace(/^0+(?=\d)/, '');

export const titik = (teks) => digit(teks).replace(/\B(?=(\d{3})+$)/g, '.');

/** Teks utuh seperti "Rp 25.000,00" atau "25000.00". Mengembalikan null jika bukan jumlah uang. */
export function bacaUang(teks) {
    const t = String(teks ?? '').trim();
    if (!/^(rp\.?|idr)?\s*\d[\d.,\s]*(,-)?$/i.test(t)) return null;
    return digit(t.replace(/^\D+/, '').replace(/,-$/, '').replace(/[.,]\d{1,2}$/, ''));
}

/** Membandingkan dua teks angka tanpa mengubahnya menjadi Number. */
const lebihBesar = (a, b) => a.length > b.length || (a.length === b.length && a > b);

export function pasangUang(Alpine) {
    Alpine.directive('uang', (el, { expression }, { evaluateLater, effect, cleanup }) => {
        const baca = evaluateLater(expression || '{}');
        let atur = {};

        el.removeAttribute('pattern'); // hanya untuk browser tanpa JavaScript
        el.removeAttribute('title');

        const periksa = () => {
            const n = digit(el.value);
            const rp = (x) => (atur.rupiah === false ? titik(x) : `Rp ${titik(x)}`);
            let pesan = '';
            if (n !== '' && atur.min != null && lebihBesar(digit(atur.min), n)) pesan = `Minimal ${rp(atur.min)}.`;
            if (n !== '' && atur.max != null && lebihBesar(n, digit(atur.max))) pesan = `Maksimal ${rp(atur.max)}.`;
            el.setCustomValidity(pesan);
        };

        /** Menulis ulang isian. Kursor tetap berada setelah digit yang sama. */
        const tulis = (nilai, digitKiri = null) => {
            const baru = titik(nilai);
            if (el.value !== baru) el.value = baru;
            if (digitKiri !== null && document.activeElement === el) {
                let i = 0;
                for (let n = digitKiri; i < baru.length && n > 0; i++) if (baru[i] !== '.') n--;
                el.setSelectionRange(i, i);
            }
            periksa();
        };

        const kiri = (posisi) => el.value.slice(0, posisi).replace(/\D/g, '').length;

        // Tahap capture, supaya x-model di isian yang sama membaca nilai yang sudah rapi.
        const saatKetik = () => {
            const mentah = el.value;
            const nolDepan = mentah.replace(/\D/g, '').length - digit(mentah).length;
            tulis(mentah, Math.max(0, kiri(el.selectionStart) - nolDepan));
        };

        /** Menghapus tepat di titik pemisah ikut menghapus digit di sebelahnya, bukan hanya titiknya. */
        const sebelumHapus = (e) => {
            const p = el.selectionStart;
            if (p !== el.selectionEnd) return;
            if (e.inputType === 'deleteContentBackward' && el.value[p - 1] === '.') el.setSelectionRange(p - 1, p - 1);
            if (e.inputType === 'deleteContentForward' && el.value[p] === '.') el.setSelectionRange(p + 1, p + 1);
        };

        const saatTempel = (e) => {
            e.preventDefault();
            const n = bacaUang(e.clipboardData.getData('text'));
            if (n === null) {
                el.setCustomValidity('Teks yang ditempel bukan jumlah uang.');
                el.reportValidity();
                return;
            }
            el.setRangeText(n, el.selectionStart, el.selectionEnd, 'end');
            el.dispatchEvent(new Event('input', { bubbles: true }));
        };

        // Dipakai semua cara pengiriman, dan isian di layar tidak ikut berubah.
        const saatKirim = (e) => e.formData.has(el.name) && e.formData.set(el.name, digit(el.value));

        const rapikan = () => tulis(bacaUang(el.value) ?? el.value);

        el.addEventListener('input', saatKetik, true);
        el.addEventListener('beforeinput', sebelumHapus);
        el.addEventListener('paste', saatTempel);
        el.addEventListener('blur', periksa); // galat tempelan tidak ikut tertinggal di isian
        el.form?.addEventListener('formdata', saatKirim);
        addEventListener('pageshow', rapikan); // isian yang dipulihkan browser setelah tombol Kembali

        effect(() => baca((hasil) => {
            atur = hasil ?? {};
            queueMicrotask(rapikan); // setelah x-model menulis nilai awalnya
        }));
        cleanup(() => {
            el.form?.removeEventListener('formdata', saatKirim);
            removeEventListener('pageshow', rapikan);
        });
    });
}
