# AlumniMap Amikom

Direktori dan peta digital usaha milik alumni Universitas AMIKOM Yogyakarta. Dibuat dengan Laravel 13, MySQL, Blade, Tailwind CSS 4, Alpine.js, dan Leaflet dengan peta OpenStreetMap.

| Peran | Yang bisa dilakukan |
|---|---|
| Tamu | Mencari usaha di peta, melihat detail, dan membuka rute |
| Masyarakat | Belanja lewat Midtrans, mengulas, melaporkan usaha, dan membaca Forum B2B |
| Alumni | Semua di atas, ditambah mengelola usaha, produk, voucher, pesanan, pencairan dana, statistik, dan menulis di forum setelah diverifikasi |
| Admin | Verifikasi alumni dan usaha, pesanan bermasalah, pencairan dana, moderasi, dan manajemen data |

## Memasang di komputer sendiri

Kebutuhan: PHP 8.3, Composer, Node.js, dan MySQL 8.

```bash
composer install
npm ci
cp .env.example .env           # hanya jika .env belum ada
php artisan key:generate       # hanya untuk .env baru, jangan dijalankan pada .env yang sudah dipakai
```

Buat database kosong, lalu isi `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`. Setelah itu:

```bash
php artisan storage:link
php artisan migrate
php artisan db:seed            # data contoh, hanya untuk database baru di komputer sendiri
npm run build
php artisan serve              # buka http://localhost:8000
```

Jalankan `php artisan schedule:work` di terminal lain supaya pesanan yang lewat batas bayar dibatalkan otomatis.

Pembayaran, WhatsApp, dan email membutuhkan akun Midtrans, Fonnte, dan email sendiri. Cara mengisinya ada di [CATATAN.md](CATATAN.md).

## Setelah menarik kode terbaru

Jalankan keempatnya berurutan, setiap kali setelah `git pull`:

```bash
composer install
npm ci
npm run build
php artisan migrate
```

Tanpa `php artisan migrate`, halaman yang memakai kolom baru akan galat, misalnya Forum B2B. Cadangkan database lebih dulu jika isinya penting.

## Akun contoh

Dibuat oleh `php artisan db:seed`. **Hanya untuk komputer sendiri. Hapus semuanya sebelum aplikasi dipasang di hosting.**

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@alumnimap.test` | `Admin@123` |
| Alumni terverifikasi | `jihan@alumni.amikom.ac.id` | `Alumni@123` |
| Masyarakat | `budi@gmail.com` | `User@123` |

## Menjalankan tes

```bash
php artisan test               # memakai SQLite di memori, database Anda tidak tersentuh
vendor/bin/pint --test         # memeriksa gaya penulisan kode
```

Tunggu satu proses tes selesai sebelum menjalankan yang lain. Alasannya ada di CATATAN.md.

## Dokumen

| Dokumen | Isi |
|---|---|
| [Panduan pengguna](docs/PANDUAN-PENGGUNA.pdf) | Panduan Masyarakat, Alumni, dan Admin |
| [Blackbox testing](docs/pengujian/BLACKBOX.md) | Skenario, hasil, keamanan, dan kinerja |
| [Formulir UAT](docs/pengujian/UAT.md) | Lembar uji bersama pengguna, belum diisi |
| [Kesesuaian dengan SRS](docs/pengujian/KESESUAIAN-SRS.md) | Setiap butir SRS dibandingkan dengan aplikasi |
| [Persiapan UAT](docs/pengujian/PERSIAPAN-UAT.md) | Cara menyiapkan lingkungan uji pengguna |
| [Usulan revisi SRS](docs/REVISI-SRS.md) | Perbedaan SRS dengan aplikasi, dan keterbatasannya |
| [Riwayat revisi SRS](docs/RIWAYAT-REVISI-SRS.md) | Isi halaman Riwayat Revisi, siap disalin ke SRS |
| [Pertanyaan untuk dosen](docs/PERTANYAAN-DOSEN.md) | Hal yang menunggu persetujuan |
| [Catatan teknis](CATATAN.md) | Setelan, cara kerja, dan daftar periksa sebelum hosting |
