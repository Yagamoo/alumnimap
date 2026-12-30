# Catatan AlumniMap

Aplikasi Laravel 13 (PHP 8.3), MySQL, Tailwind 4, Alpine, dan Leaflet. Catatan ini mengikuti keadaan akhir Tahap L, 29 Desember 2026.

## Cara pasang

```bash
composer install
npm install
cp .env.example .env           # hanya jika .env belum ada, lalu isi koneksi database
php artisan key:generate       # hanya untuk .env baru
php artisan storage:link
php artisan migrate            # jangan migrate:fresh: perintah itu menghapus semua data
php artisan db:seed            # hanya untuk database baru yang masih kosong
npm run build                  # atau: npm run dev selama mengembangkan
```

## Sebelum dipasang di hosting
Aplikasi ini belum pernah dipasang di hosting. Kerjakan daftar ini berurutan.

**Server**
- [ ] PHP 8.3 dengan ekstensi yang diminta Composer, MySQL 8, dan PHP-FPM atau LiteSpeed. Jangan pakai `php artisan serve`.
- [ ] *Document root* mengarah ke folder `public`, bukan ke folder proyek.
- [ ] HTTPS aktif, dan HTTP dialihkan ke HTTPS di server web.
- [ ] Kompresi gzip atau Brotli dan OPcache aktif. Tanpa kompresi, halaman peta lambat di internet 1 Mbps (lihat `docs/pengujian/BLACKBOX.md`).
- [ ] Batas unggahan PHP sesuai bagian "Batas unggahan PHP".
- [ ] Jika memakai proxy seperti Cloudflare, atur `trustProxies` di `bootstrap/app.php` lebih dulu. Tanpa itu, semua pengunjung dianggap satu alamat IP dan berbagi batas lupa kata sandi.

**Isi `.env`**
- [ ] `APP_ENV=production` dan `APP_DEBUG=false`. Dengan `true`, halaman galat bisa menampilkan isi setelan.
- [ ] `APP_URL=https://alamat-asli`. Tautan email dan WhatsApp memakai nilai ini.
- [ ] `APP_LOCALE=id`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, serta `SESSION_DRIVER` dan `CACHE_STORE` tetap `database`.
- [ ] `APP_KEY`: jika memindahkan data yang sudah ada, pakai kunci yang sama. Jika database baru, buat sekali dengan `php artisan key:generate`.
- [ ] Simpan cadangan `APP_KEY` terpisah dari cadangan database dan berkas. Tanpa kunci itu, ijazah, NIB, bukti transfer, dan nomor rekening tidak bisa dibuka.
- [ ] `MAIL_MAILER=smtp` beserta akunnya, dan `FONNTE_TOKEN`.
- [ ] Midtrans: kunci **produksi**, `MIDTRANS_IS_PRODUCTION=true`, dan Notification URL di dashboard produksi menjadi `https://alamat-asli/midtrans/notifikasi`. Kunci sandbox dan produksi berbeda.

**Data dan akun**
- [ ] Jalankan `php artisan migrate --force`, lalu `php artisan db:seed --class=BusinessCategorySeeder --force` untuk daftar klaster. **Jangan** jalankan `db:seed` tanpa `--class`: perintah itu membuat akun dan pesanan contoh.
- [ ] Jika memindahkan database lama, hapus semua akun contoh beserta usaha dan pesanannya. Daftarnya ada di `database/seeders/`.
- [ ] Ganti kata sandi admin. `Admin@123` tertulis di README, jadi siapa pun mengetahuinya. Pakai email yang bisa menerima surat, supaya Lupa Kata Sandi berfungsi untuk admin.
- [ ] Lengkapi semua `[ISI]` di `resources/views/statis/`, lalu hapus tanda draf setelah disetujui pengelola.

**Menjalankan**
- [ ] `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan storage:link`, lalu `php artisan optimize`. Pastikan `public/hot` tidak ikut terunggah.
- [ ] Cron scheduler menyala tiap menit (lihat "Pesanan kedaluwarsa").
- [ ] Folder `storage` dan `bootstrap/cache` bisa ditulis, dan `storage/app/private` tidak bisa dibuka dari browser.
- [ ] Cadangan database dan `storage/app` terjadwal, dan pemulihannya sudah pernah dicoba.

**Periksa setelah menyala**
- [ ] Buka alamat yang tidak ada: yang tampil halaman 404 biasa, tanpa kode program.
- [ ] Bayar satu pesanan bernilai kecil, dan pastikan statusnya lunas tanpa menekan Cek Status. Setelah itu coba refund-nya.
- [ ] Kirim satu email lupa kata sandi dan satu notifikasi WhatsApp ke nomor sendiri.
- [ ] Ukur lagi kecepatan beranda dan peta dari HP, dan lama jawaban lupa kata sandi untuk email terdaftar dan tidak.

## Dokumen dan panduan
Panduan PDF dicetak dari `docs/panduan/panduan.html` dengan `bash docs/panduan/cetak.sh` (Git Bash, butuh Chrome atau Edge). Hasilnya `docs/PANDUAN-PENGGUNA.pdf` dan versi tanpa bagian Admin di `public/panduan/`, yang bisa diunduh dari Pusat Bantuan. Cetak ulang keduanya jika tampilan atau aturannya berubah.

## Halaman statis
Syarat & Ketentuan (`/syarat-ketentuan`), Kebijakan Privasi (`/kebijakan-privasi`), dan Pusat Bantuan (`/bantuan`) ada di `resources/views/statis/`. Dua yang pertama masih draf dan menunggu persetujuan pengelola. Cari `[ISI]` di folder itu untuk bagian yang harus dilengkapi pengelola: nama pengelola, tanggal berlaku, lama penyimpanan data, dan kontak. Setelah disetujui, hapus `['draf' => true]` di baris pertama berkasnya.

## Perilaku

- Halaman pertama (`/`) adalah peta. Beranda ada di `/beranda`, dan alamat lama `/peta` dialihkan ke `/` beserta parameternya.
- Keadaan "memproses" pada tombol formulir diatur di `resources/js/kirim.js` untuk semua halaman. Gaya tombol bersama ada di `resources/css/app.css`.
- Login satu input: email → `users.email`, selain itu → `alumni_profiles.nim`. Gagal 5 kali berurutan mengunci akun 15 menit (hitungan email dan NIM digabung). Akun `suspended` ditolak; akun `pending` boleh masuk.
- Registrasi alumni: user (`pending`) + profil dibuat dalam satu transaksi; ijazah disimpan terenkripsi di disk privat `storage/app/private/ijazah/`. Berkas dari versi lama ada di `storage/app/private/private/ijazah/` dan masih dipakai, jadi jangan dihapus. No. WA dinormalisasi ke `62…`.
- Registrasi masyarakat: akun langsung `active` + `approved`. Nomor telepon dan jenis kelamin wajib diisi.
- Foto sampul usaha yang filenya belum ada diganti placeholder berwarna klaster.

## Enkripsi berkas ijazah dan NIB
Ijazah dan NIB dienkripsi dengan Crypt bawaan Laravel (AES-256-CBC, kunci `APP_KEY`) sebelum disimpan, dan didekripsi hanya di memori saat dibuka. Kodenya di `app/Support/BerkasPrivat.php`.

- **Jika `APP_KEY` hilang, berkas yang sudah terenkripsi tidak bisa dibuka lagi.** Jangan jalankan `php artisan key:generate` pada `.env` yang sudah dipakai.
- Cadangkan `APP_KEY` di tempat terpisah dari cadangan berkas. Jika keduanya disimpan bersama, enkripsinya tidak melindungi apa pun.
- Saat mengganti kunci, pindahkan kunci lama ke `APP_PREVIOUS_KEYS` di `.env` (pisahkan dengan koma jika lebih dari satu), lalu jalankan `php artisan config:clear`. Jangan hapus kunci lama selama masih ada berkas yang memakainya.

Berkas lama di laptop pengembangan sudah dienkripsi pada 23 Desember 2026. Salinan `storage/app/private` yang dibuat sebelum itu belum terenkripsi, jadi simpan di tempat aman atau hapus jika tidak diperlukan lagi.

Jika ada berkas polos lain, misalnya setelah memulihkan cadangan lama, aplikasi tetap bisa membukanya. Untuk mengenkripsinya, cadangkan dulu `storage/app/private`, lalu:

```bash
php artisan berkas:enkripsi --dry-run   # hanya menghitung
php artisan berkas:enkripsi             # aman diulang
```

Berkas asli baru diganti setelah salinannya terbukti bisa didekripsi menjadi isi yang sama. Perintah berakhir dengan kode galat jika ada berkas yang tidak dikenali, tidak bisa dibuka, atau gagal.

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

Kartu uji sandbox: `4811 1111 1111 1114` berhasil, `4911 1111 1111 1113` ditolak. CVV `123`, masa berlaku bulan apa pun di masa depan, OTP `112233`.

## Notifikasi WhatsApp (Fonnte)
Isi `FONNTE_TOKEN` di `.env`, lalu jalankan `php artisan config:clear`. Jika kosong, pesan WhatsApp dilewati tanpa error dan notifikasi di aplikasi tetap masuk.

## Email (lupa kata sandi)
Aplikasi mengirim dua email: tautan atur ulang, dan pemberitahuan setelah kata sandi diubah. Kodenya di `app/Support/ResetKataSandi.php`.

Pengiriman lewat Gmail sudah diuji manual oleh pengembang pada 23 Desember 2026: email masuk dan kata sandi berhasil diganti. Dari hosting belum diuji.

### Mengisi akun Gmail
1. Aktifkan Verifikasi 2 Langkah di akun Google, lalu buat **Sandi Aplikasi** di https://myaccount.google.com/apppasswords. Sandi Gmail biasa tidak bisa dipakai.
2. Isi di `.env`:
   ```
   MAIL_MAILER=smtp
   MAIL_SCHEME=null
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=alamat-anda@gmail.com
   MAIL_PASSWORD="16 huruf sandi aplikasi"
   MAIL_FROM_ADDRESS=alamat-anda@gmail.com
   ```
3. Jalankan `php artisan config:clear`, lalu nyalakan ulang `php artisan serve`.

### Mencobanya
1. Daftarkan akun dengan email yang bisa Anda buka.
2. Buka `/lupa-kata-sandi`, kirim, lalu buka tautan di email **dari laptop yang sama**. Tautan memakai `APP_URL`. Jika isinya `http://localhost:8000`, tautan itu tidak bisa dibuka dari HP atau komputer lain.
3. Jika email tidak masuk, periksa folder spam, lalu cari "Email kata sandi gagal dikirim" di `storage/logs/laravel.log`. Halamannya sengaja selalu menampilkan pesan yang sama.

### Hal yang perlu diingat
- `MAIL_MAILER=log` menulis isi email, termasuk tautannya, ke `storage/logs`. Pakai hanya di komputer sendiri.
- Satu akun hanya dikirimi satu tautan per menit. Satu alamat IP dibatasi 10 permintaan per 15 menit, jadi beberapa orang di jaringan yang sama berbagi jatah itu.
- `SESSION_DRIVER` harus tetap `database`. Dengan driver lain, perangkat yang sedang masuk tidak ikut keluar saat kata sandi diubah.
- Email dikirim setelah respons selesai, tanpa antrean. `app/Http/Middleware/TuntaskanRespons.php` membuat browser tidak ikut menunggu; tanpa itu, lama jawaban membocorkan email mana yang terdaftar. `php artisan serve` hanya melayani satu permintaan sekaligus, jadi halaman berikutnya tetap tertahan sampai email terkirim. Jangan pakai `artisan serve` di hosting. Ukur ulang jika mengganti server atau memasang proxy.

## Pesanan Masuk, pesanan bermasalah, dan notifikasi

- Penjual hanya melihat pesanan yang sudah lunas. Alurnya baru → diproses → siap diambil (atau dikirim, untuk kurir) → selesai.
- Pembatalan pesanan lunas diajukan penjual dan diputuskan admin di **Pesanan Bermasalah**. Refund dilakukan manual di luar aplikasi, lalu dicatat di sana.
- Usaha dan akun tidak bisa dihapus selama ada pesanan aktif: belum dibayar, lunas tetapi belum selesai, atau masih punya masalah terbuka.
- Suspend membatalkan pesanan yang belum dibayar. Jika Midtrans tidak bisa dihubungi, scheduler mencobanya lagi tiap 5 menit, jadi scheduler harus menyala.
- Tautan di pesan WhatsApp memakai `APP_URL`. Isi dengan alamat aplikasi yang bisa dibuka penerima.
- Akun admin tidak punya nomor WhatsApp, jadi admin hanya menerima notifikasi di aplikasi.
- Saat pesanan kurir lunas, penjual mendapat ringkasan barang, total, dan permintaan membahas ongkir. Alamat pembeli tidak ikut dikirim lewat Fonnte. Teksnya di `Order::pesanLunasUntukPenjual()`, dan tombol ongkir pembeli di `Order::tautanOngkir()`.

## Pencairan dana
Penjual mengajukan di **Pencairan Dana** (portal), admin mentransfer lewat bank, lalu mencatatnya di **Pencairan Dana** (admin). Aplikasi tidak pernah mengirim uang. Kode fiturnya AM-07 (Pencairan Dana), sebelumnya AM-18.

- Masa tunggu, jumlah minimal, dan daftar bank ada di `config/pencairan.php`. Rumus saldo hanya ada di `app/Support/SaldoUsaha.php`, dan perubahan status hanya lewat `app/Support/AlurPencairan.php`.
- **Transfer hanya setelah statusnya Diproses.** Selama Diajukan, penjual masih bisa membatalkannya.
- Jangan menolak pencairan yang uangnya sudah dikirim. Penolakan mengembalikan saldo, jadi uang yang sama bisa ditarik dua kali.
- Nomor rekening dan bukti transfer (`storage/app/private/bukti-transfer/`) dienkripsi dengan `APP_KEY`. Perintah `berkas:enkripsi` juga memeriksa folder bukti itu.
- Usaha dan akun tidak bisa dihapus selama masih punya saldo, dana tertahan yang masih bisa cair, atau pencairan aktif.
- **Pesanan `INV-20261207-0001` (Rp 117.000) adalah data contoh.** Statusnya selesai tanpa tanggal selesai, jadi tidak dihitung ke saldo dan muncul sebagai peringatan di halaman Pencairan Dana admin. Sengaja dibiarkan: jangan diisi tanggalnya dan jangan dihapus (keputusan 29 Desember 2026).

## Forum B2B
Halamannya di `/forum`. Semua akun yang masuk bisa membaca, alumni terverifikasi menulis, dan admin hanya menghapus dengan alasan. Aturannya di `app/Policies/B2bForumPolicy.php`.

- Batas 5 postingan per jam dan larangan salinan 24 jam ada di `app/Http/Controllers/ForumController.php`. Postingan yang sudah dihapus tetap dihitung.
- Kata terlarang memakai daftar yang sama dengan ulasan: `kata_terlarang` di `config/amikom.php`.
- Tombol WhatsApp memakai kontak bisnis usaha yang disetujui, tidak pernah nomor pribadi. Aturan tampilnya di `B2bForum::bisaDihubungi()`. Kliknya sengaja tidak masuk statistik usaha.
- **Penanda status** (`status_post`: terbuka, bermitra, selesai) adalah keputusan tim, 29 Desember 2026, belum disetujui dosen. Diubah tanpa menyentuh `updated_at`, supaya tanda "diubah" dan urutannya tetap. Jika dosen menolak: jalankan `php artisan migrate:rollback --step=1` selama migrasi `2026_12_29_100001` masih yang terakhir, lalu `git revert` commit penanda status. Hapus juga butir "Menutup" dan kata "dan status" di Pusat Bantuan.
- Penghapusan hanya menandai `deleted_at`. Jangan rollback migrasi `100016` di database yang dipakai: penandanya hilang dan postingan yang sudah dihapus tampil lagi.

## Hapus ulasan
Hanya admin, dari halaman usaha, dengan alasan wajib (`Admin\UlasanController`). Ulasannya hilang permanen, jadi isinya disimpan di Audit Log. Satu baris Audit Log hanya muat 500 karakter, sehingga ulasan panjang dilanjutkan di baris berikutnya. Setelah dihapus, penulisnya boleh menulis ulasan baru untuk usaha itu (keputusan 29 Desember 2026).

## Detail produk, keranjang, dan peta
- **Detail produk** ada di `/produk/{id}/{nama}`. Aturan siapa yang bisa membukanya hanya di `Product::bisaDibuka()`: produk aktif dan belum dihapus, serta usahanya disetujui. Selain itu 404 untuk semua orang, termasuk pemilik dan admin. Halaman usaha, keranjang, dan pesanan hanya menautkan produk yang lolos aturan itu. Membukanya tidak dihitung sebagai kunjungan profil usaha.
- **Isian uang** (`resources/js/uang.js`, atribut `x-uang`) hanya menampilkan titik pemisah. Yang dikirim selalu angka bulat, dan server tetap menolak titik. Jangan memasang `autocomplete="off"` di isian harga dan voucher: isinya hilang setelah tombol Kembali. Jangan memasang `maxlength`, karena memotong tempelan seperti "Rp 25.000".
- **Unggah foto** (`resources/js/foto.js`, komponen `x-form.foto`): isi input berkas selalu disamakan dengan pratinjaunya. Pemeriksaan di browser hanya untuk pesan yang cepat, server tetap memeriksa semuanya. Setelah validasi gagal, foto harus dipilih lagi.
- **Galeri usaha** maksimal 4 foto, termasuk yang sudah tersimpan. Kelebihannya ditolak dengan pesan. Sebelum 29 Desember 2026 kelebihannya hilang tanpa pesan.
- **Keranjang** menyimpan jumlah otomatis 0,4 detik setelah diubah (`resources/js/jumlah.js`). Semua angka datang dari jawaban server. Checkout menunggu simpanan selesai. Jika isi keranjang berbeda dari yang dilihat pembeli, pesanan tidak dibuat dan pembeli diminta memeriksa lagi.
- **Nama usaha di peta** tampil mulai zoom 13 (`ZOOM_NAMA` di `resources/js/peta-nama.js`), tidak untuk kelompok pin, dan disembunyikan jika akan menumpuk. Nama usaha hanya boleh ditulis lewat `textContent`. Jangan memakai tooltip Leaflet untuk nama, karena isinya dibaca sebagai HTML.

## Statistik usaha
Halamannya di `/portal/statistik`. Rumusnya ada di `app/Support/StatistikUsaha.php`, dan dashboard alumni memakai rumus yang sama.

- **Klik sebelum 23 Desember 2026 bisa lebih tinggi dari sebenarnya.** Dulu setiap klik rute dan kontak dicatat. Sekarang dihitung sekali per sesi per usaha per jenis, sama seperti kunjungan profil. Data lama tidak diubah, jadi perbandingan yang melewati tanggal itu bisa terlihat turun.
- Pesanan yang dihitung sebagai penjualan ditentukan `SaldoUsaha::terjual()`. Ubah syaratnya di sana saja, supaya statistik dan saldo tidak berbeda.
- Rentang selalu memuat hari ini atau bulan ini. Pembandingnya adalah hari sebanyak itu tepat sebelumnya, jadi pembanding 6 dan 12 bulan tidak selalu mulai tanggal 1.
- Usaha yang sudah dihapus tidak ikut di "Semua usaha saya".
- Rute klik dibatasi 60 permintaan per menit. Klik bersamaan dalam satu sesi diantrekan dengan kunci cache, jadi `CACHE_STORE` harus mendukung kunci (`database` mendukung).

## Menjalankan tes
Jalankan tes satu per satu: tunggu `php artisan test` selesai sebelum menjalankannya lagi, termasuk di terminal lain. `Storage::fake` memakai folder yang sama (`storage/framework/testing/disks`), jadi dua proses tes yang berjalan bersamaan saling menghapus berkas. Yang gagal biasanya `BerkasPrivatTest`, dan itu bukan bug aplikasi.
