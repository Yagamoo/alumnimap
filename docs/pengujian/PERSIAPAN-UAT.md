# Persiapan UAT

UAT memakai salinan aplikasi dan database sendiri di `backup-alumnimap/uat`, di luar repositori. Data asli tidak tersentuh. Aturan pendamping dan lembar hasil ada di [UAT.md](UAT.md).

## Isi kunci lebih dulu
Buka `uat/aplikasi/.env`. Tanpa ini, M4, M5, M6, dan M10 tidak bisa diselesaikan. Setelah mengisi, nyalakan ulang aplikasinya.

| Untuk | Baris |
|---|---|
| Pembayaran (kunci **sandbox**) | `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`. Biarkan `MIDTRANS_IS_PRODUCTION=false` |
| Email lupa kata sandi | `MAIL_MAILER=smtp`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` |

## Menyalakan dan memulihkan
1. Nyalakan MySQL di Laragon.
2. Pada hari UAT, sebelum sesi pertama, buka `uat/segarkan.cmd`. Data diisi ulang dengan tanggal hari itu.
3. Buka `uat/mulai.cmd`, lalu buka `http://localhost:8200` di laptop yang sama. Halaman pertamanya adalah peta (menu **Eksplor Peta**). Alamat ini tidak bisa dibuka dari HP.
4. Untuk mengulang dari awal, tutup aplikasinya, lalu buka `uat/pulihkan.cmd`. **Semua yang dibuat peserta terhapus**, jadi jangan dijalankan di antara sesi.

Kedua perintah itu hanya bekerja pada `db_alumnimap_uat` dan berhenti jika setelannya menunjuk database lain.

## Akun
Kata sandi dan kartu data peserta ada di `uat/AKUN-UAT.md`.

| Peserta | Akun |
|---|---|
| Masyarakat 1 dan 2 | Mendaftar sendiri di M3, dengan email yang bisa mereka buka (dibutuhkan di M10) |
| Alumni 1 | A1 dan A2: mendaftar dengan data di kartu. A3 sampai A11: `alumni1@uat.test` (Batik Kampus) |
| Alumni 2 | Sama, dengan `alumni2@uat.test` (Camilan Kos) |
| Admin | `admin@uat.test` |

## Urutan sesi
Masyarakat 1, Masyarakat 2, Alumni 1, Alumni 2, lalu Admin. Keluar dari akun setiap ganti peserta.

| Tugas | Arahan untuk pendamping |
|---|---|
| M1 | "Terdekat" dihitung dari lokasi laptop, jadi lakukan di kampus. Izinkan akses lokasi. Filter dan daftar usaha ada di samping peta. Jika jendela browser lebih sempit dari 1024 px, keduanya dibuka lewat tombol **Filter** dan **Daftar usaha** |
| M4 dan M5 | Usaha contohnya Warung Bu Tini. Keterangan produk dibuka dengan menekan nama atau foto produknya. Jumlah di keranjang tersimpan otomatis, jadi tidak ada tombol simpan |
| M5 | Tombol untuk menanyakan ongkir ke penjual baru muncul setelah pesanan lunas |
| M4 sampai M6 | Notifikasi Midtrans tidak sampai ke laptop, jadi status baru berubah lewat **Cek Status Pembayaran**. Catat jika peserta tidak menemukannya |
| M7 | Peserta membuat satu pesanan baru tanpa membayarnya |
| A2 ke A3 | Akun yang baru didaftarkan memang belum disetujui. Setelah A2, masuk dengan akun siap pakai |
| A6 dan A7 | A6 memakai pesanan Rina Kartika, A7 memakai pesanan Yoga Saputra |
| A10 | Postingan Bima Nugraha atau Sinta Maheswari. Keduanya masih terbuka dan punya kontak bisnis contoh |
| A11 | Peserta menulis postingannya sendiri, lalu menandainya |
| D1 dan D2 | Eko Prasetyo dan Jasa Ketik Kilat |
| D3 | Pesanan Studio Foto Cahaya |
| D4 dan D5 | D4: Servis Laptop Mandiri. D5: Cetak Cepat Jaya, yang sudah berstatus Diproses |
| D6 sampai D9 | Promo Grosir Murah, postingan "PINJAMAN CEPAT CAIR", akun Tono Hartono, dan Kopi Pojok Utara |
| D10 | Ulasan Yoga Saputra di halaman usaha Studio Foto Cahaya |
