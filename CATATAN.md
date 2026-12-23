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

## Pembayaran Midtrans (sandbox)
Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `MIDTRANS_IS_PRODUCTION=false` di `.env`, lalu jalankan `php artisan config:clear`. Server key tidak boleh dipakai di Blade atau JavaScript.

Tanpa webhook, status tetap bisa disamakan lewat tombol **Cek Status Pembayaran** di detail pesanan.

### Menerima webhook di komputer lokal
Midtrans tidak bisa mengirim ke `localhost`, jadi butuh alamat publik sementara (tunnel):

1. Jalankan aplikasi: `php artisan serve` (port 8000).
2. Di terminal lain, jalankan salah satu tunnel yang sudah dipasang: `cloudflared tunnel --url http://localhost:8000` atau `ngrok http 8000`. Salin alamat `https://...` yang muncul.
3. Buka dashboard Midtrans dan pastikan lingkungannya **Sandbox**. Buka **Settings > Payment > Notification URL** (di tampilan lama: **Settings > Configuration > Payment Notification URL**).
4. Isi `https://alamat-tunnel/midtrans/notifikasi`, lalu simpan.
5. Bayar satu pesanan. Halaman pesanan harus menjadi Lunas setelah dimuat ulang, tanpa menekan Cek Status.

Hal yang perlu diingat:
- Alamat ini berlaku untuk satu akun merchant. Jika akunnya dipakai project lain, catat alamat lamanya dan kembalikan setelah selesai.
- Alamat tunnel gratis biasanya berubah setiap dijalankan, jadi perbarui di dashboard.
- Selama tunnel menyala, aplikasi lokal bisa dibuka siapa pun yang tahu alamatnya. Matikan setelah selesai.
- Balasan 403 berarti signature tidak cocok (biasanya server key berbeda). Balasan 500 berarti gangguan sementara dan Midtrans akan mengirim ulang.
- Nomor pesanan yang sudah pernah dibayar tidak bisa dipakai lagi di akun Midtrans yang sama, misalnya setelah database diisi ulang.

Kartu uji sandbox: `4811 1111 1111 1114` berhasil, `4911 1111 1111 1113` ditolak. CVV `123`, masa berlaku bulan apa pun di masa depan, OTP `112233`.

## Pesanan Masuk, pesanan bermasalah, dan notifikasi

- Penjual hanya melihat pesanan yang sudah lunas. Alurnya baru → diproses → siap diambil (atau dikirim, untuk kurir) → selesai.
- Pembatalan pesanan lunas diajukan penjual dan diputuskan admin di **Pesanan Bermasalah**. Refund dilakukan manual di luar aplikasi, lalu dicatat di sana.
- Usaha dan akun tidak bisa dihapus selama ada pesanan aktif: belum dibayar, lunas tetapi belum selesai, atau masih punya masalah terbuka.
- Suspend membatalkan pesanan yang belum dibayar. Jika Midtrans tidak bisa dihubungi, scheduler mencobanya lagi tiap 5 menit, jadi scheduler harus menyala.
- Tautan di pesan WhatsApp memakai `APP_URL`. Isi dengan alamat aplikasi yang bisa dibuka penerima.
- Akun admin tidak punya nomor WhatsApp, jadi admin hanya menerima notifikasi di aplikasi.
