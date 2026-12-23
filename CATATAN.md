# AlumniMap Sprint 1: cara pasang

Isi ZIP ini mengikuti struktur proyek Laravel. Salin ke root proyek (timpa file yang sama), lalu:

```bash
npm install            # menambah alpinejs
php artisan storage:link
php artisan migrate            # jangan migrate:fresh: perintah itu menghapus semua data
php artisan db:seed            # hanya untuk database baru yang masih kosong
npm run dev            # atau: npm run build
```

Opsional di `.env`:

```
AMIKOM_STAT_MODE=demo   # tampilkan angka desain (1.850+ usaha, 34 provinsi, 18.400+ alumni)
                        # default "db": semua angka dihitung dari database
```

## Yang berubah
- **Model**: `User`, `AlumniProfile`, `Business`, `BusinessCategory`, `BusinessAnalytic` memakai versi perbaikan. Model lain tidak berubah.
- **Migrasi / seeder**: versi perbaikan (kolom jenjang, tahun_masuk, provinsi, tags, slug, dst.). `LandingDemoSeeder` ikut dijalankan dari `DatabaseSeeder`.
- **Rute** (`routes/web.php`): `/`, `/masuk`, `/daftar/alumni`, `/daftar/masyarakat`, `/keluar`, `/dashboard`.
  `/peta`, `/forum-b2b`, `/usaha/{id}`, `/lupa-sandi`, `/syarat-ketentuan`, `/kebijakan-privasi`, `/bantuan` masih halaman "segera hadir".
- **Font**: Plus Jakarta Sans dimuat lewat `<link>` di layout; opsi `fonts` Instrument Sans di `vite.config.js` dihapus.
- `resources/css/app.css` dan `resources/js/app.js` ditimpa.

## Perilaku
- Login satu input: email → `users.email`, selain itu → `alumni_profiles.nim`. Gagal 5 kali berurutan mengunci akun 15 menit (hitungan email dan NIM digabung). Akun `suspended` ditolak; akun `pending` boleh masuk.
- Registrasi alumni: user (`pending`) + profil dibuat dalam satu transaksi; ijazah disimpan di disk privat `storage/app/private/private/ijazah/`. No. WA dinormalisasi ke `62…`.
- Registrasi masyarakat: akun langsung `active` + `approved`. No. telepon dan gender opsional (sesuai kolom nullable).
- Foto sampul usaha yang filenya belum ada diganti placeholder berwarna klaster.

## Batas unggahan PHP
Form usaha dapat memuat logo, foto sampul, 4 foto galeri, dan berkas NIB sekaligus (sekitar 17 MB). Batas minimal di `php.ini`:

```
upload_max_filesize = 4M
post_max_size = 20M
```

Laragon di laptop pengembangan (dicek 23 Desember 2026): keduanya `2G` di `C:\laragon\bin\php\php-8.3.16-Win32-vs16-x64\php.ini`, dipakai Apache maupun CLI, jadi tidak perlu diubah. Cek ulang nilai ini setelah mengganti versi PHP atau saat memasang di server hosting.

## Pesanan kedaluwarsa
Pesanan yang belum dibayar 24 jam dibatalkan dan stoknya dikembalikan oleh `php artisan pesanan:kedaluwarsa`, terjadwal tiap 5 menit. Scheduler hanya berjalan jika dinyalakan:

```bash
php artisan schedule:work      # di komputer lokal, biarkan terminalnya terbuka
* * * * * cd /path/alumnimap && php artisan schedule:run   # cron di server hosting
```

Tanpa scheduler, batas bayar tetap diperiksa saat halaman usaha, keranjang, checkout, atau pesanan dibuka.

## Bahasa tanggal
`.env` harus berisi `APP_LOCALE=id`. Nilai `en` membuat tanggal tampil dalam bahasa Inggris.
