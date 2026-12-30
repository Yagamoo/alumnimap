# Blackbox Testing AlumniMap Amikom

Diuji pada 23 Desember 2026 di branch `sprint-4`. Bagian 7 sampai 10 ditambahkan pada 29 Desember 2026 di branch `tahap-l`.

## Cara menguji

- Skenario dijalankan otomatis lewat peramban Chromium pada lebar 1280 px (desktop) dan 390 px (HP), dari database uji yang diisi ulang untuk setiap kelompok.
- Kolom "Hasil sebenarnya" diambil langsung dari halaman, jawaban server, atau database uji. Nilainya dari desktop. **Lolos** berarti lolos di kedua ukuran layar.
- Hak akses dan serangan juga dikirim langsung ke server, bukan hanya lewat tombol.
- Semua nama, email, dan pesanan adalah data contoh. Pada 390 px dipakai akun dan usaha kembar, misalnya "Kopi Senja HP".
- Bukti adalah nama tangkapan layar di folder `backup-alumnimap/uji-J/foto`, di luar repositori.
- Pembayaran memakai Midtrans **sandbox**. Dalam uji otomatis, email ditulis ke log uji dan WhatsApp dimatikan.

## Ringkasan

| Bagian | Lolos | Gagal | Belum diuji |
|---|:---:|:---:|:---:|
| Fitur AM-01 sampai AM-17 dan lupa kata sandi | 84 | 0 | 0 |
| Validasi formulir (SRS 6.1 dan 6.2) | 35 | 0 | 0 |
| Keamanan | 14 | 0 | 0 |
| Kinerja | 13 | 0 | 0 |
| Tambahan L1: tepat di batas, 768 px, dan tombol | 37 | 0 | 0 |
| Tambahan L2: forum, pesanan kurir, dan ulasan | 16 | 0 | 0 |
| Tambahan L3: detail produk, formulir, dan peta | 25 | 0 | 0 |
| Tambahan L4: skenario baru, alur utuh, dan tampilan | 30 | 0 | 0 |
| Yang belum diuji | 0 | 0 | 8 |
| **Jumlah** | **254** | **0** | **8** |

Jumlah "belum diuji" turun dari 9 menjadi 8 karena lupa kata sandi lewat Gmail sudah diuji manual oleh pengembang (bagian 5). Pengujian itu bukan bagian dari uji otomatis, jadi tidak menambah jumlah lolos (146 pada 23 Desember 2026).

## 1. Skenario tiap fitur

### AM-01: Eksplorasi Peta Digital

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 1 | AM-01 | **Berhasil.** Melihat peta usaha tanpa masuk | Buka menu Peta Usaha | Tamu | Peta, penanda, dan daftar usaha terverifikasi tampil | 16 usaha di daftar, 4 penanda atau kelompok penanda di peta, 16 usaha terverifikasi di database | Lolos | `A01-desktop.png`, `A01-hp.png` |
| 2 | AM-01 | **Isian salah.** Izin lokasi ditolak | Tekan "Gunakan lokasi", lalu tolak izinnya | Izin lokasi: ditolak | Muncul pesan yang jelas dan peta tetap bisa dipakai | Pesan: "Izin lokasi ditolak. Aktifkan GPS atau cari manual.". Daftar tetap berisi 16 usaha | Lolos | `A02-desktop.png`, `A02-hp.png` |
| 3 | AM-01 | **Hak akses.** Usaha yang belum disetujui tidak tampil di peta | Buka data peta sebagai tamu, lalu cari usaha yang masih menunggu | Usaha "Kaos Kampus" (menunggu) | Usaha itu tidak ada di data peta | Usaha tidak ada di data peta | Lolos | `A03-desktop.png`, `A03-hp.png` |

### AM-02: Pencarian dan Filter Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 4 | AM-02 | **Berhasil.** Mencari usaha menurut nama | Ketik nama di kolom cari | Kata kunci "Kopi Senja" | Hanya usaha yang cocok yang tampil | Tampil: Kopi Senja, Kopi Senja HP | Lolos | `A04-desktop.png`, `A04-hp.png` |
| 5 | AM-02 | **Berhasil.** Menyaring menurut klaster dan provinsi | Pilih satu klaster, lalu pilih provinsi | Klaster pertama dan DI Yogyakarta | Semua hasil berasal dari klaster itu | 5 hasil, semuanya klaster Industri Kreatif & Media | Lolos | `A05-desktop.png`, `A05-hp.png` |
| 6 | AM-02 | **Berhasil.** Mencari usaha terdekat dengan radius | Izinkan lokasi, atur radius 5 km, urutkan Terdekat | Lokasi -7.7598, 110.4086 | Hasil dalam radius dan urut dari yang terdekat | Jarak (km): 0, 0, 0.2, 0.2, 0.3, 0.3, 0.5, 0.7, 1.1, 1.2, 1.6, 2.4 | Lolos | `A06-desktop.png`, `A06-hp.png` |
| 7 | AM-02 | **Isian salah.** Kata kunci yang tidak ada | Ketik kata yang tidak cocok | "zzzz tidak ada" | Muncul keterangan tidak ada hasil | Tidak ada usaha yang cocok. Coba ubah filter. | Lolos | `A07-desktop.png`, `A07-hp.png` |
| 8 | AM-02 | **Hak akses.** Tamu bisa mencari, tetapi tidak menemukan usaha yang belum disetujui | Buka direktori sebagai tamu, lalu cari usaha yang menunggu | "Kaos Kampus" | Halaman terbuka tanpa masuk dan usaha itu tidak ditemukan | HTTP 200, usaha tidak ditemukan | Lolos | `A08-desktop.png`, `A08-hp.png` |

### AM-03: Detail Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 9 | AM-03 | **Berhasil.** Membuka detail usaha dari peta | Pilih usaha di daftar, lalu tekan Profil Lengkap | Kopi Senja | Profil, produk, jam buka, lokasi, dan ulasan tampil | Tampil: Kopi Senja, Tentang Usaha, Produk & Layanan, Ulasan Pelanggan, Jam Operasional, Kontak | Lolos | `A09-desktop.png`, `A09-hp.png` |
| 10 | AM-03 | **Isian salah.** Membuka usaha yang tidak ada | Buka alamat usaha dengan nomor asal | /usaha/999999 | HTTP 404 | HTTP 404, halaman bertuliskan "404 Halaman tidak ditemukan" | Lolos | `A10-desktop.png`, `A10-hp.png` |
| 11 | AM-03 | **Hak akses.** Usaha yang belum disetujui hanya bisa dibuka pemiliknya | Buka usaha yang menunggu sebagai tamu, lalu sebagai pemiliknya | Kaos Kampus | Tamu: 404. Pemilik: pratinjau | Tamu: HTTP 404. Pemilik: HTTP 200, bertanda Pratinjau | Lolos | `A11-desktop.png`, `A11-hp.png` |

### AM-04: Navigasi Rute

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 12 | AM-04 | **Berhasil.** Membuka rute ke lokasi usaha | Tekan Rute di detail usaha | Kopi Senja | Tautan petunjuk arah Google Maps ke koordinat usaha terbuka di tab baru | Tujuan -7.7612, 110.4102, tab baru, klik rute tercatat ya | Lolos | `A12-desktop.png`, `A12-hp.png` |
| 13 | AM-04 | **Isian salah.** Jenis klik yang tidak dikenal | Kirim jenis klik buatan sendiri ke server | jenis = "bebas" | Ditolak dan tidak tercatat | HTTP 422, jumlah catatan tetap | Lolos | `A13-desktop.png`, `A13-hp.png` |
| 14 | AM-04 | **Hak akses.** Tamu bisa memakai tombol Rute dari peta | Tanpa masuk, pilih usaha di peta, lalu tekan Rute | Kopi Senja | Petunjuk arah terbuka tanpa diminta masuk | Tab baru: https://www.google.com/maps/dir/ | Lolos | `A14-desktop.png`, `A14-hp.png` |

### AM-05: Ulasan dan Rating Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 15 | AM-05 | **Berhasil.** Menulis ulasan | Masuk, buka usaha, pilih bintang, tulis komentar, kirim | 4 bintang, "Pelayanan ramah dan kopinya enak" | Ulasan tersimpan dan tampil | Terima kasih, ulasan Anda tersimpan. | Lolos | `A15-desktop.png`, `A15-hp.png` |
| 16 | AM-05 | **Berhasil.** Mengubah ulasan sendiri | Kirim ulasan kedua untuk usaha yang sama | 5 bintang | Ulasan lama berubah, tidak bertambah | Jumlah ulasan akun ini 1, rating 5 | Lolos | `A16-desktop.png`, `A16-hp.png` |
| 17 | AM-05 | **Isian salah.** Ulasan tanpa bintang, terlalu pendek, atau berisi tautan | Kirim tiga ulasan yang salah | Tanpa bintang; "bagus"; "Kunjungi www.contoh.com ya" | Ketiganya ditolak dengan pesan | Rating harus 1 sampai 5. Komentar minimal 10 karakter. Komentar tidak boleh memuat tautan. | Lolos | `A17-desktop.png`, `A17-hp.png` |
| 18 | AM-05 | **Hak akses.** Tamu dan pemilik tidak bisa mengulas | Buka usaha sebagai tamu, lalu sebagai pemiliknya | Kopi Senja | Tamu diarahkan masuk, pemilik mendapat keterangan | Tamu: diminta masuk. Pemilik: formulir tidak ada. Kiriman langsung: HTTP 302, tersimpan 0 | Lolos | `A18-desktop.png`, `A18-hp.png` |

### AM-06: Laporan Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 19 | AM-06 | **Isian salah.** Laporan tanpa penjelasan yang cukup | Pilih alasan, isi penjelasan terlalu pendek | "palsu" | Ditolak dengan pesan | Penjelasan minimal 10 karakter. | Lolos | `A19-desktop.png`, `A19-hp.png` |
| 20 | AM-06 | **Berhasil.** Melaporkan usaha | Masuk, tekan Laporkan usaha ini, pilih alasan, jelaskan, kirim | Alamat fiktif, "Alamatnya tidak ditemukan saat didatangi" | Laporan terkirim dan tidak bisa dikirim ganda | Laporan terkirim. Tim DAK akan meninjaunya. Setelah itu: "Laporan Anda sedang diproses admin." | Lolos | `A20-desktop.png`, `A20-hp.png` |
| 21 | AM-06 | **Hak akses.** Tamu dan pemilik tidak bisa melapor | Kirim laporan sebagai tamu dan sebagai pemilik | Cetak Kilat | Tamu diarahkan ke halaman masuk, laporan pemilik ditolak | Tamu: HTTP 302 ke /masuk. Pemilik: tombol 0, laporan tersimpan 0 | Lolos | `A21-desktop.png`, `A21-hp.png` |

### AM-07: Keranjang, Checkout, dan Pembayaran

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 22 | AM-07 | **Berhasil.** Menambah produk ke keranjang | Buka usaha, isi jumlah, tekan Tambah ke Keranjang | 2 Kopi Susu Gula Aren | Barang masuk keranjang dengan subtotal yang benar | Keranjang memuat Kopi Susu Gula Aren, total Rp 36.000 | Lolos | `B01-desktop.png`, `B01-hp.png` |
| 23 | AM-07 | **Isian salah.** Jumlah melebihi stok | Tambahkan lebih banyak dari stok | 999 Kopi Susu Gula Aren (stok 50) | Ditolak dengan pesan dan keranjang tidak berubah | Kopi Susu Gula Aren tidak bisa ditambahkan. Stok tersisa 50. Di keranjang Anda sudah ada 2. Jumlah di keranjang: 2 | Lolos | `B02-desktop.png`, `B02-hp.png` |
| 24 | AM-07 | **Berhasil.** Satu keranjang untuk satu usaha | Tambahkan produk dari usaha lain | Kartu Nama 1 Boks | Muncul pertanyaan sebelum keranjang diganti | Pertanyaan "Kosongkan dan Tambahkan" tampil | Lolos | `B03-desktop.png`, `B03-hp.png` |
| 25 | AM-07 | **Isian salah.** Voucher kedaluwarsa dan tidak dikenal | Di checkout, terapkan dua kode yang salah | LEWAT10; TIDAKADA | Ditolak dengan pesan, tanpa potongan | Voucher ini sudah kedaluwarsa. Kode voucher tidak ditemukan. | Lolos | `B04-desktop.png`, `B04-hp.png` |
| 26 | AM-07 | **Berhasil.** Memakai voucher | Isi kode voucher, tekan Terapkan | SENJA10 (10 persen) | Potongan Rp 3.600 dari Rp 36.000 | Diskon -Rp 3.600 Total Rp 32.400 | Lolos | `B05-desktop.png`, `B05-hp.png` |
| 27 | AM-07 | **Isian salah.** Kirim lewat kurir tanpa alamat | Pilih kurir, kosongkan alamat, buat pesanan | Alamat kosong | Ditolak dengan pesan | Alamat pengiriman wajib diisi untuk pengiriman kurir. | Lolos | `B06-desktop.png`, `B06-hp.png` |
| 28 | AM-07 | **Berhasil.** Membuat pesanan | Pilih Ambil di tempat, tekan Buat Pesanan | Voucher SENJA10 | Pesanan dibuat dengan nomor INV-YYYYMMDD-XXXX, total Rp 32.400, dan stok berkurang 2 | INV-20261223-0002, total Rp 32400, stok 50 menjadi 48 | Lolos | `B07-desktop.png`, `B07-hp.png` |
| 29 | AM-07 | **Berhasil.** Membayar lewat Midtrans sandbox | Tekan Bayar Sekarang, bayar dengan kartu uji, masukkan OTP | Kartu uji sandbox Midtrans | Status pesanan menjadi Lunas | Status pembayaran Lunas Status pesanan Baru Batas bayar 24 Des 2026 21:37 WIB (database: settlement; status disamakan lewat Cek Status) | Lolos | `B08-desktop.png`, `B08-hp.png` |
| 30 | AM-07 | **Hak akses.** Pesanan orang lain tidak bisa dibuka | Masuk sebagai pembeli lain, buka nomor pesanan ini | Akun Joko | HTTP 403 | HTTP 403 | Lolos | `B09-desktop.png`, `B09-hp.png` |
| 31 | AM-07 | **Hak akses.** Tamu dan admin tidak bisa belanja | Buka keranjang dan checkout sebagai tamu, lalu admin | /keranjang, /checkout | Tamu diarahkan masuk, admin 403 | Tamu: 302 ke masuk, 302 ke masuk. Admin: 403, 403 | Lolos | `B10-desktop.png`, `B10-hp.png` |
| 32 | AM-07 | **Hak akses.** Pemilik tidak bisa membeli dari usahanya sendiri | Masuk sebagai pemilik, buka usaha, kirim langsung ke keranjang | Kopi Senja | Tombol tidak ada dan kiriman langsung ditolak | Tombol beli: 0, isi keranjang setelah kiriman langsung: 0 | Lolos | `B11-desktop.png`, `B11-hp.png` |
| 33 | AM-07 | **Berhasil.** Membatalkan pesanan yang belum dibayar | Buat pesanan, tekan Batalkan Pesanan | 1 Teh Melati | Pesanan batal dan stok kembali | Pesanan INV-20261223-0004 dibatalkan. Stok 60, 59, lalu 60 | Lolos | `B12-desktop.png`, `B12-hp.png` |
| 34 | AM-07 | **Isian salah.** Notifikasi pembayaran palsu | Kirim webhook tiruan dengan signature tebakan | Signature salah | HTTP 403 dan pesanan tetap belum dibayar | HTTP 403, status tetap pending | Lolos | `B13-desktop.png`, `B13-hp.png` |
| 35 | AM-07 | **Berhasil.** Notifikasi pembayaran yang sah | Kirim webhook tiruan dengan signature benar | Signature benar, dibuat skrip uji | Pesanan menjadi lunas dalam 5 detik | HTTP 200, status settlement, 0,37 detik | Lolos | `B14-desktop.png`, `B14-hp.png` |
| 36 | AM-07 | **Berhasil.** Penjual memproses pesanan sampai selesai | Buka Pesanan Masuk, proses, siap diambil, selesaikan | Pesanan lunas di atas | Status berubah berurutan dan pembeli melihatnya | Status: diproses, siap_diambil, selesai. Pembeli melihat: Status pembayaran Lunas Status pesanan Selesai Batas bayar 24 Des 2026 21:37 WIB | Lolos | `B15-desktop.png`, `B15-hp.png` |
| 37 | AM-07 | **Berhasil.** Webhook asli Midtrans | Bayar satu pesanan, tunggu notifikasi dari Midtrans | Pembayaran sandbox | Status menjadi Lunas tanpa menekan Cek Status | Diuji pengembang lewat tunnel pada mode sandbox, 23 Desember 2026, berhasil. | Lolos | Laporan pengembang |

### AM-08: Tambah Data Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 38 | AM-08 | **Hak akses.** Alumni yang belum disetujui dan masyarakat tidak bisa menambah usaha | Buka formulir tambah usaha sebagai keduanya | /portal/usaha/tambah | Ditolak | alumni menunggu: 302, masyarakat: 403, tamu: 302 ke masuk | Lolos | `C02-desktop.png`, `C02-hp.png` |
| 39 | AM-08 | **Isian salah.** Titik peta di luar Indonesia | Isi semua data, titik peta di Tokyo, ajukan | Latitude 35.6, longitude 139.7 | Ditolak dengan pesan | an Usaha Baru Periksa kembali isian Anda: Titik peta (latitude) di luar wilayah Indonesia. | Lolos | `C06-desktop.png`, `C06-hp.png` |
| 40 | AM-08 | **Berhasil.** Menyimpan draft | Isi nama dan klaster saja, tekan Simpan Draft | Draft Uji | Tersimpan sebagai draft | Draft usaha Draft Uji tersimpan. Status: draft | Lolos | `C07-desktop.png`, `C07-hp.png` |
| 41 | AM-08 | **Berhasil.** Menambah usaha dan mengajukan verifikasi | Isi empat langkah formulir, tekan Ajukan Verifikasi | Warung Uji | Usaha tersimpan dengan status menunggu | Usaha Warung Uji dikirim untuk diverifikasi admin DAK. Status: pending | Lolos | `C08-desktop.png`, `C08-hp.png` |

### AM-09: Edit Data Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 42 | AM-09 | **Berhasil.** Mengubah usaha | Buka Ubah, ganti slogan, simpan | Slogan "Buka sampai malam" | Perubahan tampil di halaman publik | Perubahan Kopi Senja tersimpan. Halaman publik berubah | Lolos | `C16-desktop.png`, `C16-hp.png` |
| 43 | AM-09 | **Isian salah.** Nama terlalu pendek dan deskripsi kosong | Ubah usaha yang sudah disetujui dengan data tidak lengkap | Nama "AB", deskripsi kosong | Ditolak dan data lama tetap | Nama usaha minimal 3 karakter. Deskripsi wajib diisi. Nama di database: Kopi Senja | Lolos | `C17-desktop.png`, `C17-hp.png` |
| 44 | AM-09 | **Hak akses.** Usaha orang lain tidak bisa diubah | Buka alamat ubah dan kirim perubahan ke usaha alumni lain | Kopi Senja oleh alumni lain | HTTP 403 | Buka: 403, kirim: 403, nama tetap Kopi Senja | Lolos | `C18-desktop.png`, `C18-hp.png` |

### AM-10: Hapus Data Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 45 | AM-10 | **Hak akses.** Usaha orang lain tidak bisa dihapus | Kirim permintaan hapus ke usaha alumni lain | Kopi Senja oleh alumni lain | HTTP 403 | HTTP 403, usaha masih ada | Lolos | `C19-desktop.png`, `C19-hp.png` |
| 46 | AM-10 | **Isian salah.** Menghapus usaha yang masih punya pesanan aktif | Tekan Hapus, lalu konfirmasi | Kopi Senja dengan pesanan berjalan dan saldo | Ditolak dengan alasan | Usaha Kopi Senja belum bisa dihapus karena masih ada 3 pesanan aktif: INV-20261223-9007, INV-20261223-9008, INV-20261222-9009; dana usaha Kopi Senja belum beres (saldo tersedia Rp 378.000, dana tertahan Rp 120.000). | Lolos | `C20-desktop.png`, `C20-hp.png` |
| 47 | AM-10 | **Berhasil.** Menghapus usaha tanpa pesanan | Tekan Hapus, lalu konfirmasi | Teh Pagi | Usaha hilang dari daftar dan peta | Usaha Teh Pagi dihapus. Masih di peta: tidak | Lolos | `C21-desktop.png`, `C21-hp.png` |

### AM-11: Status Verifikasi Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 48 | AM-11 | **Berhasil.** Melihat status usaha sendiri | Buka Usaha Saya | Warung Uji, Draft Uji | Status setiap usaha tampil | Status tampil: Menunggu, Draft | Lolos | `C09-desktop.png`, `C09-hp.png` |
| 49 | AM-11 | **Isian salah.** Mengajukan ulang draft yang belum lengkap | Tekan Ajukan pada draft tanpa alamat | Draft Uji | Ditolak dengan keterangan yang kurang | Lengkapi dulu: bentuk usaha, deskripsi (minimal 30 karakter), provinsi, kota/kabupaten, alamat lengkap (minimal 10 karakter), titik peta, nomor WhatsApp. Status: draft | Lolos | `C14-desktop.png`, `C14-hp.png` |
| 50 | AM-11 | **Hak akses.** Alasan penolakan hanya terlihat oleh pemilik | Buka Usaha Saya sebagai pemilik, lalu sebagai alumni lain | Kaos Kampus | Pemilik melihat alasannya, alumni lain tidak | Pemilik: terlihat. Alumni lain: tidak terlihat | Lolos | `C15-desktop.png`, `C15-hp.png` |

### AM-12: Forum B2B

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 51 | AM-12 | **Berhasil.** Menulis postingan | Masuk sebagai alumni terverifikasi, buka Forum B2B, tulis, terbitkan | "Cari pemasok biji kopi", kategori Supplier | Postingan terbit dan bisa dicari | Postingan diterbitkan. Ditemukan lewat pencarian: ya | Lolos | `D01-desktop.png`, `D01-hp.png` |
| 52 | AM-12 | **Isian salah.** Judul dan isi terlalu pendek | Isi judul 3 huruf dan isi 5 huruf | "Abc", "Pendek" | Ditolak dengan pesan | Judul minimal 5 karakter. Isi minimal 20 karakter. | Lolos | `D02-desktop.png`, `D02-hp.png` |
| 53 | AM-12 | **Hak akses.** Masyarakat hanya bisa membaca, dan postingan orang lain tidak bisa diubah | Buka forum sebagai masyarakat, lalu coba mengubah sebagai alumni lain | /forum/5 | Tulis: 403. Ubah dan hapus: 403 | Masyarakat membaca 200, menulis 403. Alumni lain mengubah 403, menghapus 403 | Lolos | `D03-desktop.png`, `D03-hp.png` |
| 54 | AM-12 | **Berhasil.** Admin menghapus postingan dengan alasan | Admin membuka postingan, tekan Hapus postingan, tulis alasan | "Promosi berulang" | Postingan hilang, penulis diberi tahu | Postingan dihapus. Penulis mendapat notifikasi. Postingan: HTTP 404. Notifikasi penulis: ada | Lolos | `D04-desktop.png`, `D04-hp.png` |

### AM-13: Statistik Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 55 | AM-13 | **Berhasil.** Melihat statistik usaha | Buka Statistik, pilih usaha dan rentang 30 hari | Kopi Senja | Jumlah kunjungan dan penjualan sama dengan database | Database: 120 kunjungan, Rp 498.000. Di halaman: 120, Rp 498.000 | Lolos | `D05-desktop.png`, `D05-hp.png` |
| 56 | AM-13 | **Isian salah.** Rentang yang tidak dikenal | Ubah alamat halaman dengan rentang buatan | rentang=seabad | Halaman tetap terbuka dengan rentang bawaan 30 hari | HTTP 200, rentang terpilih 30-hari | Lolos | `D06-desktop.png`, `D06-hp.png` |
| 57 | AM-13 | **Hak akses.** Statistik usaha orang lain tidak bisa dibuka | Ganti nomor usaha di alamat, lalu buka sebagai masyarakat | Cetak Kilat | HTTP 403 | Alumni lain: 403, masyarakat: 403 | Lolos | `D07-desktop.png`, `D07-hp.png` |

### AM-14: Verifikasi Data Alumni

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 58 | AM-14 | **Berhasil.** Alumni mendaftar dengan ijazah | Isi formulir alumni, unggah ijazah, kirim | Raka Saputra, NIM 18.14.9001, ijazah contoh PNG | Akun dibuat dengan status menunggu verifikasi | Pendaftaran terkirim. Admin DAK akan memeriksa berkas Anda. Status akun dan verifikasi: pending, pending | Lolos | `C01-desktop.png`, `C01-hp.png` |
| 59 | AM-14 | **Isian salah.** Menolak alumni tanpa alasan | Admin membuka pengajuan, tekan Tolak, kosongkan alasan | Alasan kosong | Penolakan tidak tersimpan | Alasan penolakan wajib diisi. Status tetap pending | Lolos | `C03-desktop.png`, `C03-hp.png` |
| 60 | AM-14 | **Berhasil.** Admin melihat ijazah dan menyetujui alumni | Buka pengajuan, buka berkas ijazah, tekan Setujui | Raka Saputra | Berkas terbaca, status menjadi disetujui | Ijazah HTTP 200 (image/png). Alumni Raka Saputra disetujui. Status: approved | Lolos | `C04-desktop.png`, `C04-hp.png` |
| 61 | AM-14 | **Hak akses.** Verifikasi alumni hanya untuk admin | Buka halaman verifikasi sebagai peran lain | /admin/alumni | 403 untuk alumni dan masyarakat, tamu diarahkan masuk | alumni: 403, masyarakat: 403, tamu: 302 ke masuk | Lolos | `C05-desktop.png`, `C05-hp.png` |

### AM-15: Verifikasi Data Usaha

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 62 | AM-15 | **Isian salah.** Menolak usaha tanpa alasan | Admin membuka pengajuan, tekan Tolak, kosongkan alasan | Alasan kosong | Penolakan tidak tersimpan | Alasan penolakan wajib diisi. Status tetap pending | Lolos | `C10-desktop.png`, `C10-hp.png` |
| 63 | AM-15 | **Berhasil.** Menyetujui usaha | Buka pengajuan, periksa data, tekan Setujui | Warung Uji | Usaha tampil di peta | Usaha Warung Uji disetujui dan tampil di peta. Status: approved, tampil di peta: ya | Lolos | `C11-desktop.png`, `C11-hp.png` |
| 64 | AM-15 | **Berhasil.** Menolak usaha dengan alasan | Pilih pengajuan lain, tulis alasan, konfirmasi | Kaos Kampus: "Foto usaha tidak sesuai" | Status ditolak dan alasannya tersimpan | rejected: Foto usaha tidak sesuai | Lolos | `C12-desktop.png`, `C12-hp.png` |
| 65 | AM-15 | **Hak akses.** Verifikasi usaha hanya untuk admin | Kirim persetujuan langsung sebagai alumni | Kaos Kampus | HTTP 403 dan status tidak berubah | Alumni: 403, masyarakat: 403, tamu: 302 ke masuk. Status tetap rejected | Lolos | `C13-desktop.png`, `C13-hp.png` |

### AM-16: Manajemen Data Terpusat

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 66 | AM-16 | **Isian salah.** Suspend tanpa alasan | Cari akun, tekan Suspend, kosongkan alasan | kunci@contoh.test | Ditolak dan akun tetap aktif | Alasan suspend wajib diisi. Status akun: active | Lolos | `D08-desktop.png`, `D08-hp.png` |
| 67 | AM-16 | **Berhasil.** Suspend lalu mengaktifkan akun | Tulis alasan, konfirmasi, coba masuk, lalu aktifkan lagi | kunci@contoh.test | Akun tidak bisa masuk selama disuspend, dan bisa lagi setelah diaktifkan | Akun kunci@contoh.test disuspend. Saat masuk: "Akun Anda dinonaktifkan." Setelah diaktifkan: berhasil masuk | Lolos | `D09-desktop.png`, `D09-hp.png` |
| 68 | AM-16 | **Berhasil.** Menjadikan usaha unggulan | Cari usaha, tekan Jadikan Unggulan | Cetak Kilat | Tanda unggulan tersimpan | Usaha Cetak Kilat menjadi usaha unggulan. | Lolos | `D10-desktop.png`, `D10-hp.png` |
| 69 | AM-16 | **Berhasil.** Menghapus akun | Cari akun, tekan Hapus, tulis alasan | tono@contoh.test | Akun hilang dari daftar dan tidak bisa masuk | Akun tono@contoh.test dihapus. Ditandai terhapus: ya | Lolos | `D11-desktop.png`, `D11-hp.png` |
| 70 | AM-16 | **Hak akses.** Manajemen data hanya untuk admin, dan admin tidak bisa disuspend | Kirim permintaan suspend sebagai alumni, lalu sebagai admin ke akun admin | Akun admin | Alumni: 403. Akun admin tetap aktif | Alumni membuka 403, mengirim 403. Admin ke akun admin: 302, status tetap active | Lolos | `D12-desktop.png`, `D12-hp.png` |

### AM-17: Dashboard Ringkasan

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 71 | AM-17 | **Berhasil.** Angka dashboard sama dengan database | Masuk sebagai admin, buka Pusat Kendali | Empat kartu ringkasan | Semua angka cocok | Alumni Terverifikasi 13 (database 13), Usaha Aktif 16 (database 16), Laporan Aktif 0 (database 0), Total Pengguna 32 (database 32) | Lolos | `D13-desktop.png`, `D13-hp.png` |
| 72 | AM-17 | **Isian salah.** Jenis aksi yang tidak dikenal di audit log | Buka Audit log dari dashboard, ubah jenis aksi di alamat | aksi=ngawur | Halaman tetap terbuka tanpa galat | HTTP 200, 1 baris tampil | Lolos | `D14-desktop.png`, `D14-hp.png` |
| 73 | AM-17 | **Hak akses.** Dashboard admin hanya untuk admin | Buka /admin sebagai alumni, masyarakat, dan tamu | /admin | 403, 403, dan diarahkan masuk | Alumni 403, masyarakat 403, tamu 302 ke masuk | Lolos | `D15-desktop.png`, `D15-hp.png` |

### AM-07 (Pencairan Dana)

Kode AM-18 digabung ke AM-07 pada 29 Desember 2026. Hanya kodenya yang diganti, hasil ujinya tetap.

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 74 | AM-07 (Pencairan Dana) | **Isian salah.** Jumlah melebihi saldo | Isi jumlah di atas saldo, isi rekening, kirim | Rp 99.000.000 | Ditolak dengan pesan | Jumlah melebihi saldo tersedia, yaitu Rp 378.000. | Lolos | `E01-desktop.png`, `E01-hp.png` |
| 75 | AM-07 (Pencairan Dana) | **Isian salah.** Kata sandi salah | Isi data benar, masukkan kata sandi yang salah | Rp 100.000, kata sandi "Salah@123" | Ditolak dan pengajuan tidak dibuat | Kata sandi tidak sesuai. Demi keamanan, nomor rekening baru dan kata sandi harus diisi lagi. | Lolos | `E02-desktop.png`, `E02-hp.png` |
| 76 | AM-07 (Pencairan Dana) | **Berhasil.** Mengajukan pencairan | Isi jumlah dan rekening, periksa ringkasan, masukkan kata sandi, kirim | Rp 100.000 | Pengajuan tersimpan, saldo berkurang, nomor rekening disamarkan | Pengajuan pencairan Rp 100.000 dikirim ke admin. Saldo Rp 378.000 menjadi Rp 278.000. Nomor lengkap di halaman: tidak ada | Lolos | `E03-desktop.png`, `E03-hp.png` |
| 77 | AM-07 (Pencairan Dana) | **Hak akses.** Pencairan usaha orang lain | Kirim pengajuan ke usaha alumni lain, dan buka halaman admin sebagai alumni | Kopi Senja | HTTP 403 | Alumni lain mengajukan: 403, membuka halaman admin: 403. Masyarakat: 403 | Lolos | `E04-desktop.png`, `E04-hp.png` |
| 78 | AM-07 (Pencairan Dana) | **Berhasil.** Admin memproses dan mencatat transfer | Tandai Diproses, isi referensi dan bukti, Catat Sudah Ditransfer | Referensi REF-CONTOH-01, bukti contoh PNG | Status menjadi ditransfer dan penjual bisa membuka buktinya | Penolakan tanpa centang "belum ditransfer" tertahan (diproses). Transfer Rp 100.000 dicatat. Status: ditransfer. Bukti dibuka penjual: HTTP 200 | Lolos | `E05-desktop.png`, `E05-hp.png` |
| 79 | AM-07 (Pencairan Dana) | **Berhasil.** Admin menolak pengajuan yang belum ditransfer | Ajukan lagi, lalu admin menolak dengan alasan | Rp 50.000 | Saldo kembali dan penjual melihat alasannya | Status: ditolak. Saldo Rp 278.000, setelah ditolak Rp 278.000. Alasan tampil | Lolos | `E06-desktop.png`, `E06-hp.png` |

### Lupa Kata Sandi

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 80 | Lupa sandi | **Isian salah.** Format email salah | Buka Lupa Kata Sandi, isi email yang salah | "bukan-email" | Ditolak dengan pesan | Format email tidak valid. | Lolos | `E07-desktop.png`, `E07-hp.png` |
| 81 | Lupa sandi | **Hak akses.** Pesan sama untuk email yang tidak terdaftar dan akun yang disuspend | Kirim dua permintaan, bandingkan pesan dan surat | tidak-ada@contoh.test, akun disuspend | Pesan sama dan tidak ada surat yang dikirim | Pesan sama, surat terkirim 0 | Lolos | `E08-desktop.png`, `E08-hp.png` |
| 82 | Lupa sandi | **Berhasil.** Mengatur ulang kata sandi | Minta tautan, buka tautan dari surat, isi kata sandi baru, masuk | lupa@contoh.test (surat ditulis ke log uji) | Kata sandi berganti, sandi lama ditolak | Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru. Sandi lama ditolak, sandi baru diterima, surat terkirim 2 | Lolos | `E09-desktop.png`, `E09-hp.png` |
| 83 | Lupa sandi | **Isian salah.** Tautan dipakai dua kali | Buka lagi tautan yang sama dan simpan | Tautan yang sudah dipakai | Ditolak dengan tautan untuk meminta lagi | Atur Ulang Kata Sandi Tautan ini tidak berlaku lagi. Tautan hanya bisa dipakai sekali dan berlaku 60 menit. Minta Tautan Baru | Lolos | `E10-desktop.png`, `E10-hp.png` |
| 84 | Lupa sandi | **Isian salah.** Tautan sudah lewat 60 menit | Minta tautan, majukan umurnya 61 menit di database uji, lalu simpan kata sandi | joko@contoh.test | Ditolak dengan pesan yang sama | Atur Ulang Kata Sandi Tautan ini tidak berlaku lagi. Tautan hanya bisa dipakai sekali dan berlaku 60 menit. Minta Tautan Baru | Lolos | `E11-desktop.png`, `E11-hp.png` |

## 2. Validasi formulir (SRS 6.1 dan 6.2)

Pemeriksaan bawaan peramban dimatikan, supaya yang diuji adalah pemeriksaan di server.

| No | Bagian SRS | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 85 | 6.1.a.1 | **Isian salah.** Format email salah | Kirim formulir dengan data uji | "abc@" | Ditolak dengan pesan | Format email tidak valid. | Lolos | `F01-desktop.png`, `F01-hp.png` |
| 86 | 6.1.a.4 | **Isian salah.** Nama memuat angka | Kirim formulir dengan data uji | "Budi 123" | Ditolak dengan pesan | Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung. | Lolos | `F02-desktop.png`, `F02-hp.png` |
| 87 | 6.1.a.3 | **Isian salah.** Format NIM salah | Kirim formulir dengan data uji | "18151" | Ditolak dengan pesan | Format NIM harus seperti 17.11.1402. | Lolos | `F03-desktop.png`, `F03-hp.png` |
| 88 | 6.1.a.7 | **Isian salah.** Nomor WhatsApp salah | Kirim formulir dengan data uji | "12345" | Ditolak dengan pesan | Nomor WhatsApp tidak valid. | Lolos | `F04-desktop.png`, `F04-hp.png` |
| 89 | 6.1.a.2 | **Isian salah.** Kata sandi kurang dari 8 karakter | Kirim formulir dengan data uji | "lemah" | Ditolak dengan pesan | Kata sandi minimal 8 karakter. | Lolos | `F05-desktop.png`, `F05-hp.png` |
| 90 | 6.1.a.5 | **Isian salah.** Tahun lulus sebelum tahun masuk | Kirim formulir dengan data uji | Masuk 2020, lulus 2019 | Ditolak dengan pesan | Tahun lulus tidak boleh sebelum tahun masuk. | Lolos | `F06-desktop.png`, `F06-hp.png` |
| 91 | 6.1.a.2 | **Isian salah.** Kata sandi tanpa huruf besar dan karakter khusus | Kirim formulir dengan data uji | "abcdefg1" | Ditolak dengan pesan | harus memuat huruf besar, huruf kecil, angka, dan karakter khusus (misalnya @, #, $, !). | Lolos | `F07-desktop.png`, `F07-hp.png` |
| 92 | 6.2.a.1 | **Isian salah.** Email sudah terdaftar (huruf besar) | Kirim formulir dengan data uji | SARI@CONTOH.TEST | Ditolak dengan pesan | Email ini sudah terdaftar. | Lolos | `F08-desktop.png`, `F08-hp.png` |
| 93 | 6.2.a.1 | **Isian salah.** NIM sudah terdaftar | Kirim formulir dengan data uji | 18.12.9661 | Ditolak dengan pesan | NIM ini sudah terdaftar. | Lolos | `F09-desktop.png`, `F09-hp.png` |
| 94 | 6.2.a.2 | **Isian salah.** Konfirmasi kata sandi berbeda | Kirim formulir dengan data uji | "Contoh@123" dan "Contoh@124" | Ditolak dengan pesan | Konfirmasi kata sandi tidak cocok. | Lolos | `F10-desktop.png`, `F10-hp.png` |
| 95 | 6.1.a.6 | **Isian salah.** Isi berkas ijazah bukan PDF atau gambar | Kirim formulir dengan data uji | Skrip PHP bernama ijazah.pdf | Ditolak dengan pesan | Berkas harus berformat PDF, JPG, atau PNG. | Lolos | `F11-desktop.png`, `F11-hp.png` |
| 96 | 6.1.a.6 | **Isian salah.** Berkas ijazah lebih dari 2 MB | Pilih berkas 3 MB, lalu kirim juga langsung ke server | PDF 3 MB | Ditolak browser dan server dengan pesan | Browser: "Format: PDF, JPG, PNG Maksimal: 2 MB Ukuran berkas maksimal 2 MB.". Server: HTTP 422 {"ijazah":["Ukuran berkas maksimal 2 MB."]} | Lolos | `F12-desktop.png`, `F12-hp.png` |
| 97 | 6.2.a.4 | **Hak akses.** Alumni yang ditolak belum bisa menambah usaha | Masuk, buka tambah usaha | wulan@contoh.test | Ditolak, dan alasan penolakan verifikasi tampil | HTTP 302, alasan tampil | Lolos | `F13-desktop.png`, `F13-hp.png` |
| 98 | 6.2.b.1 | **Isian salah.** Masuk tanpa isian | Kirim formulir dengan data uji | Email dan sandi kosong | Ditolak dengan pesan | NIM atau email wajib diisi. Kata sandi wajib diisi. | Lolos | `F14-desktop.png`, `F14-hp.png` |
| 99 | 6.2.b.2 | **Hak akses.** Akun yang disuspend tidak bisa masuk | Masuk dengan kata sandi yang benar | tono@contoh.test | Ditolak dengan pesan penangguhan | Akun Anda dinonaktifkan. Silakan hubungi tim pengelola AlumniMap. | Lolos | `F15-desktop.png`, `F15-hp.png` |
| 100 | 6.2.b.3 | **Isian salah.** Lima kali salah kata sandi | Masuk 5 kali dengan sandi salah, lalu sekali dengan sandi benar | kunci@contoh.test | Akun terkunci 15 menit | Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit. | Lolos | `F16-desktop.png`, `F16-hp.png` |
| 101 | 6.1.c.1 | **Isian salah.** Nama usaha lebih dari 150 karakter | Kirim formulir dengan data uji | 151 huruf | Ditolak dengan pesan | Nama usaha maksimal 150 karakter. | Lolos | `F17-desktop.png`, `F17-hp.png` |
| 102 | 6.1.c.3 | **Isian salah.** Alamat kurang dari 10 karakter | Kirim formulir dengan data uji | "Pendek" | Ditolak dengan pesan | Alamat lengkap minimal 10 karakter. | Lolos | `F18-desktop.png`, `F18-hp.png` |
| 103 | 6.1.c.4 | **Isian salah.** Latitude tidak benar | Kirim formulir dengan data uji | 95 | Ditolak dengan pesan | (latitude) di luar wilayah Indonesia. | Lolos | `F19-desktop.png`, `F19-hp.png` |
| 104 | 6.1.c NIB | **Isian salah.** NIB tidak 13 digit dan tanpa berkas | Kirim formulir dengan data uji | "12345" | Ditolak dengan pesan | Nomor NIB harus 13 digit angka. | Lolos | `F20-desktop.png`, `F20-hp.png` |
| 105 | 6.1.c.5 | **Isian salah.** Foto sampul lebih dari 3 MB | Kirim formulir dengan data uji | JPG 4 MB | Ditolak dengan pesan | Ukuran foto sampul maksimal 3 MB. | Lolos | `F21-desktop.png`, `F21-hp.png` |
| 106 | 6.2.c.2 | **Isian salah.** Klaster yang tidak ada di database | Kirim nomor klaster buatan | category_id = 9999 | Ditolak | Klaster industri tidak ditemukan. Jumlah usaha tetap | Lolos | `F22-desktop.png`, `F22-hp.png` |
| 107 | 6.1.d.1 | **Isian salah.** Nama produk memuat tanda baca | Kirim formulir dengan data uji | "Kopi &lt;b&gt;!" | Ditolak dengan pesan | Nama produk hanya boleh berisi huruf, angka, dan spasi. | Lolos | `F23-desktop.png`, `F23-hp.png` |
| 108 | 6.1.d.2 | **Isian salah.** Harga di bawah Rp 100 | Kirim formulir dengan data uji | 99 | Ditolak dengan pesan | Harga harus antara Rp 100 dan Rp 999 | Lolos | `F24-desktop.png`, `F24-hp.png` |
| 109 | 6.2.d.1 | **Isian salah.** Harga nol atau negatif | Kirim formulir dengan data uji | -5000 | Ditolak dengan pesan | Harga harus antara Rp 100 dan Rp 999 | Lolos | `F25-desktop.png`, `F25-hp.png` |
| 110 | 6.1.d.3 | **Isian salah.** Kode voucher memuat spasi | Kirim formulir dengan data uji | "AB 1" | Ditolak dengan pesan | Kode voucher harus 4–20 karakter, hanya huruf dan angka tanpa spasi. | Lolos | `F26-desktop.png`, `F26-hp.png` |
| 111 | 6.1.d.4 | **Isian salah.** Diskon lebih dari 100 persen | Kirim formulir dengan data uji | 101 | Ditolak dengan pesan | Diskon persentase harus antara 1 dan 100. | Lolos | `F27-desktop.png`, `F27-hp.png` |
| 112 | 6.1.d.5 | **Isian salah.** Tanggal berakhir sebelum tanggal mulai | Kirim formulir dengan data uji | Mulai 30 Des, berakhir 29 Des | Ditolak dengan pesan | Tanggal berakhir harus setelah tanggal mulai. | Lolos | `F28-desktop.png`, `F28-hp.png` |
| 113 | 6.1.d.4 | **Isian salah.** Diskon nominal di bawah Rp 1.000 | Kirim formulir dengan data uji | 500 | Ditolak dengan pesan | Diskon nominal harus antara Rp 1.000 | Lolos | `F29-desktop.png`, `F29-hp.png` |
| 114 | 6.1.d.3 | **Isian salah.** Kode voucher sudah dipakai | Kirim formulir dengan data uji | SENJA10 | Ditolak dengan pesan | Kode voucher ini sudah dipakai. | Lolos | `F30-desktop.png`, `F30-hp.png` |
| 115 | 6.1.e.2 | **Isian salah.** Jumlah pesanan nol dan pecahan | Kirim formulir dengan data uji | 0 | Ditolak dengan pesan | Jumlah harus antara 1 dan 1.000.000. | Lolos | `F31-desktop.png`, `F31-hp.png` |
| 116 | 6.1.e.3 | **Isian salah.** Nama dan nomor pembeli salah | Kirim formulir dengan data uji | Nama "Joko 99", nomor "12" | Ditolak dengan pesan | Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung. Nomor WhatsApp tidak valid. | Lolos | `F32-desktop.png`, `F32-hp.png` |
| 117 | 6.2.e.1 | **Isian salah.** Mengubah total dan harga dari browser | Tambahkan total_bayar dan harga palsu ke formulir checkout | total_bayar = 1, harga = 1 | Server menghitung ulang, total tetap harga asli | Total pesanan Rp 8000 (harga Teh Melati Rp 8000) | Lolos | `F33-desktop.png`, `F33-hp.png` |
| 118 | 6.2.f.1 | **Isian salah.** Rating di luar 1-5 dan kata terlarang | Kirim rating 6, lalu komentar dengan kata terlarang | Rating 6; satu kata dari daftar kata terlarang | Keduanya ditolak | Rating harus 1 sampai 5. Komentar memuat kata yang tidak diperbolehkan. | Lolos | `F34-desktop.png`, `F34-hp.png` |
| 119 | 6.2.f.2 | **Isian salah.** Ulasan dikirim berulang dalam waktu singkat | Kirim 8 ulasan berturut-turut | Batas 6 per menit | Permintaan berlebih ditolak | Jawaban: 302, 302, 302, 302, 429, 429, 429, 429. Ulasan tersimpan: 1 | Lolos | `F35-desktop.png`, `F35-hp.png` |

## 3. Keamanan

| No | Jenis | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status | Bukti |
|---|---|---|---|---|---|---|---|---|
| 120 | Hak akses | **Hak akses.** Tamu: 18 halaman terbatas | Buka 18 halaman sebagai tamu | /keranjang, /pesanan, /notifikasi, sampai /admin/audit | Semua diarahkan ke halaman masuk | masuk: 18 halaman. Semua sesuai | Lolos | `K01-desktop.png`, `K01-hp.png` |
| 121 | Hak akses | **Hak akses.** Masyarakat: 18 halaman terbatas | Buka 18 halaman sebagai masyarakat | /keranjang, /pesanan, /notifikasi, sampai /admin/audit | Portal alumni dan admin: 403 | 200: 4 halaman, 302: 1 halaman, 403: 13 halaman. Semua sesuai | Lolos | `K02-desktop.png`, `K02-hp.png` |
| 122 | Hak akses | **Hak akses.** Alumni: 18 halaman terbatas | Buka 18 halaman sebagai alumni | /keranjang, /pesanan, /notifikasi, sampai /admin/audit | Halaman admin: 403 | 200: 9 halaman, 302: 1 halaman, 403: 8 halaman. Semua sesuai | Lolos | `K03-desktop.png`, `K03-hp.png` |
| 123 | Hak akses | **Hak akses.** Admin: 18 halaman terbatas | Buka 18 halaman sebagai admin | /keranjang, /pesanan, /notifikasi, sampai /admin/audit | Portal alumni dan belanja: 403 | 200: 10 halaman, 302: 1 halaman, 403: 7 halaman. Semua sesuai | Lolos | `K04-desktop.png`, `K04-hp.png` |
| 124 | XSS | **Isian salah.** Skrip di ulasan, forum, dan data usaha | Simpan teks berisi skrip, lalu buka halamannya | &lt;script&gt; dan &lt;img onerror&gt; | Tampil sebagai teks biasa dan tidak dijalankan | ulasan: tidak jalan; forum: tidak jalan; slogan: tidak jalan; peta: tidak jalan | Lolos | `K05-desktop.png`, `K05-hp.png` |
| 125 | XSS | **Isian salah.** Skrip di alamat pencarian | Buka direktori dan forum dengan kata kunci berisi skrip | q="&gt;&lt;script&gt; | Tidak dijalankan | 3 halaman dibuka, skrip berjalan: 0 | Lolos | `K06-desktop.png`, `K06-hp.png` |
| 126 | CSRF | **Isian salah.** Kiriman tanpa token CSRF | Kirim ulasan, forum, pencairan, dan keluar tanpa _token | 4 formulir | Semua ditolak dengan HTTP 419 | Jawaban: 419, 419, 419, 419 | Lolos | `K07-desktop.png`, `K07-hp.png` |
| 127 | SQL injection | **Isian salah.** Potongan SQL di pencarian dan halaman masuk | Isi kolom dengan ' OR 1=1 -- | ' OR '1'='1' -- ; ' UNION SELECT password | Tidak ada data tambahan, tidak ada galat, dan tidak bisa masuk | 9 permintaan: 200, kebocoran 0, usaha yang muncul 0. Masuk: ditolak | Lolos | `K08-desktop.png`, `K08-hp.png` |
| 128 | Data orang lain | **Hak akses.** Pesanan, notifikasi, dan keranjang orang lain | Masuk sebagai Sari, buka data milik Joko dan Bagas | Nomor pesanan, id notifikasi, id keranjang | HTTP 403 atau 404 | Pesanan 403, notifikasi 403, ubah keranjang 403, batalkan pesanan 403 | Lolos | `K09-desktop.png`, `K09-hp.png` |
| 129 | Data orang lain | **Hak akses.** Produk, voucher, dan pesanan masuk usaha lain | Masuk sebagai Dina, buka milik usaha Bagas | Kopi Senja | HTTP 403 atau 404 | Produk 403, voucher 403, pesanan 403, ubah status 403, hapus produk 403 | Lolos | `K10-desktop.png`, `K10-hp.png` |
| 130 | Webhook | **Isian salah.** Signature palsu dan isian tidak lengkap | Kirim notifikasi lunas dengan signature tebakan, lalu tanpa signature | Pesanan belum dibayar | HTTP 403 dan status tidak berubah | Signature palsu: 403, tanpa signature: 403, status tetap pending | Lolos | `K11-desktop.png`, `K11-hp.png` |
| 131 | Berkas privat | **Hak akses.** Ijazah dan NIB hanya untuk yang berhak | Buka berkas sebagai tamu, alumni lain, pemilik, dan admin | Berkas contoh | Tamu dan alumni lain ditolak, tidak ada jalan lewat /storage | Tamu masuk, alumni lain 403, NIB usaha lain 403, lewat /storage 404/404/404, admin 200. Isi di penyimpanan terenkripsi | Lolos | `K12-desktop.png`, `K12-hp.png` |
| 132 | Sesi dan sandi | **Hak akses.** Cookie sesi dan penyimpanan kata sandi | Masuk, periksa cookie, keluar, tekan Kembali, periksa kolom password | sari@contoh.test | Cookie HttpOnly dan SameSite, sesi lama tidak berlaku, sandi berupa hash bcrypt | HttpOnly ya, SameSite Lax. Setelah keluar: masuk. Hash bcrypt 36 dari 36 akun | Lolos | `K13-desktop.png`, `K13-hp.png` |
| 133 | Unggahan | **Isian salah.** Berkas berbahaya sebagai foto produk | Unggah skrip PHP bernama foto.jpg dan berkas SVG | foto.jpg (isi PHP), foto.svg | Keduanya ditolak | Format foto harus jpg, jpeg, atau png. Format foto harus jpg, jpeg, atau png. | Lolos | `K14-desktop.png`, `K14-hp.png` |

## 4. Kinerja

**Tempat:** laptop pengembangan (Windows 11), Apache 2.4 dan PHP 8.3 dari Laragon tanpa OPcache, MySQL 8.4, aset hasil `npm run build`, di alamat lokal. **Bukan hosting.**

**Data:** 100 usaha, 1.000 produk, 1.000 pesanan, dan sekitar 10.000 interaksi. Satu usaha memiliki 341 pesanan, dan akunnya dipakai untuk membuka dashboard dan statistik.

**Cara:** setiap halaman dibuka 7 kali di Chromium dengan cache dikosongkan. Waktu dihitung sampai semua berkas selesai dimuat. Untuk peta, ditambah sampai penanda usaha tampil. Gambar peta dan huruf diambil dari internet.

| Halaman | Jawaban server | Selesai dimuat (tengah dari 7) | Paling lama | Target | Status |
|---|---|---|---|---|---|
| Beranda | 0,31 detik | 0,43 detik | 0,53 detik | 3 detik | Lolos |
| Peta | 0,29 detik | 0,86 detik | 1,55 detik | 3 detik | Lolos |
| Detail usaha | 0,42 detik | 0,64 detik | 1,55 detik | 3 detik | Lolos |
| Keranjang | 0,29 detik | 0,38 detik | 1,11 detik | 3 detik | Lolos |
| Checkout | 0,29 detik | 0,39 detik | 1,74 detik | 3 detik | Lolos |
| Dashboard alumni | 0,32 detik | 0,42 detik | 0,45 detik | 3 detik | Lolos |
| Statistik (12 bulan) | 0,32 detik | 0,42 detik | 0,70 detik | 3 detik | Lolos |
| Pencairan dana | 0,28 detik | 0,37 detik | 0,65 detik | 3 detik | Lolos |
| Dashboard admin | 0,30 detik | 0,38 detik | 0,41 detik | 3 detik | Lolos |

| Tindakan di peta | Jumlah hasil | Waktu | Target | Status |
|---|---|---|---|---|
| Cari nama | 95 menjadi 2 | 0,76 detik | 1,5 detik | Lolos |
| Hapus pencarian | 2 menjadi 95 | 0,64 detik | 1,5 detik | Lolos |
| Saring klaster | 95 menjadi 18 | 0,76 detik | 1,5 detik | Lolos |
| Jarak terdekat dari GPS | 95 menjadi 17 | 0,36 detik | 1,5 detik | Lolos |

**Simulasi internet 1 Mbps** (batas minimal di SRS 5.1.2.2), kunjungan pertama tanpa cache, satu kali per halaman:

| Halaman | Tanpa kompresi | Dengan kompresi gzip |
|---|---|---|
| Beranda | 3,21 detik | 1,46 detik |
| Peta | 7,19 detik | 3,42 detik |
| Detail usaha | 5,61 detik | 2,40 detik |
| Keranjang | 2,88 detik | 1,76 detik |
| Checkout | 2,53 detik | 1,33 detik |
| Dashboard alumni | 2,56 detik | 1,39 detik |
| Statistik (12 bulan) | 2,77 detik | 1,47 detik |
| Pencairan dana | 2,48 detik | 1,35 detik |
| Dashboard admin | 2,52 detik | 1,42 detik |

Tanpa kompresi, beranda, peta, dan detail usaha melewati 3 detik. Dengan gzip hanya peta yang masih melewatinya, karena memuat pustaka dan gambar peta. Karena itu kompresi masuk daftar periksa hosting di `CATATAN.md`. Kunjungan berikutnya lebih ringan karena berkasnya tersimpan di peramban. SRS menulis "koneksi internet standar" tanpa angka, jadi hasil ini dicatat sebagai keterbatasan dan tidak dihitung di ringkasan.

## 5. Diuji manual oleh pengembang

| Hal | Tanggal | Hasil |
|---|---|---|
| Lupa kata sandi dengan Gmail sungguhan | 23 Desember 2026 | Email masuk dan kata sandi berhasil diganti |

## 6. Belum diuji

| No | Hal | Keterangan | Status |
|---|---|---|---|
| 1 | Pembayaran produksi (uang sungguhan), refund, dan chargeback asli | Baru memakai sandbox | Belum diuji |
| 2 | WhatsApp sungguhan lewat Fonnte | Token dikosongkan saat uji | Belum diuji |
| 3 | Hosting dan HTTPS (SRS 3.4 dan 5.1.2.3 butir b) | Aplikasi belum dipasang di hosting | Belum diuji |
| 4 | Ketersediaan 99% (SRS 5.1.2.1 butir d) | Butuh pemantauan di hosting | Belum diuji |
| 5 | Waktu webhook asli, target 5 detik (SRS 5.1.2.1 butir f) | Webhook asli berhasil, tetapi waktunya tidak dicatat | Belum diuji |
| 6 | Banyak pengguna bersamaan | Hanya diukur satu pengunjung | Belum diuji |
| 7 | Firefox, Safari, dan HP sungguhan | Hanya Chromium, dengan lebar layar 390 px untuk HP | Belum diuji |
| 8 | UAT bersama pengguna | Formulirnya ada di UAT.md, belum diisi | Belum diuji |

## 7. Tambahan 29 Desember 2026 (perbaikan L1)

Bagian 2 memakai nilai yang jauh di luar batas, dan pengujian lama hanya memakai 1280 dan 390 px. Bagian ini menutup kekurangan itu. Hasil lama di atas tidak diubah.

**Tepat di batas dan satu langkah di luarnya.** Nilai dikirim langsung ke server dengan database sementara (SQLite di memori). Untuk koordinat dan komentar minimal 10 karakter, yang diharapkan adalah aturan aplikasi yang diusulkan di `REVISI-SRS.md` baris 11 dan 69.

| No | Bagian SRS | Isian | Nilai yang diuji | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|---|
| 134 | 6.1.a.1 | Email | nama@domain.com; nama@domain (tanpa akhiran) | diterima, ditolak | diterima, ditolak | Lolos |
| 135 | 6.1.a.2 | Kata sandi | kata sandi 7 karakter; kata sandi 8 karakter; kata sandi 64 karakter; kata sandi 65 karakter | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 136 | 6.1.a.4 | Nama lengkap | nama 150 huruf; nama 151 huruf | diterima, ditolak | diterima, ditolak | Lolos |
| 137 | 6.1.a.5 | Tahun lulus | tahun lulus 2026; tahun lulus 2027 | diterima, ditolak | diterima, ditolak | Lolos |
| 138 | 6.1.a.6 | Ijazah | berkas a.pdf 2048 KB; berkas a.pdf 2049 KB | diterima, ditolak | diterima, ditolak | Lolos |
| 139 | 6.1.a.7 | WhatsApp berawalan 08 | nomor 081234567 (9 karakter); nomor 0812345678 (10 karakter); nomor 081234567890123 (15 karakter); nomor 0812345678901234 (16 karakter) | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 140 | 6.1.a.7 | WhatsApp berawalan 62 | nomor 628123456 (9 karakter); nomor 6281234567 (10 karakter); nomor 628123456789012 (15 karakter); nomor 6281234567890123 (16 karakter) | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 141 | 6.1.a.7 | WhatsApp memuat huruf | nomor 08123abc4567 (12 karakter) | ditolak | ditolak | Lolos |
| 142 | 6.2.b.3 dan 5.1.2.1.c | Kunci masuk | 4 kali salah, lalu benar; 5 kali salah, lalu benar; benar setelah 14 menit 59 detik; benar setelah 15 menit 1 detik | diterima, ditolak, ditolak, diterima | diterima, ditolak, ditolak, diterima | Lolos |
| 143 | 6.1.c.1 | Nama usaha | nama usaha 2 huruf; nama usaha 3 huruf; nama usaha 150 huruf; nama usaha 151 huruf | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 144 | 6.1.c.1 | Karakter nama usaha | nama usaha Kopi & Roti "Pagi", No. 1; nama usaha Kopi 😀😀; nama usaha &lt;script&gt;alert(1)&lt;/script&gt; | diterima, ditolak, ditolak | diterima, ditolak, ditolak | Lolos |
| 145 | 6.1.c.3 | Alamat | alamat 9 karakter; alamat 10 karakter; alamat 500 karakter; alamat 501 karakter | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 146 | 6.1.c.4 | Latitude (batas Indonesia) | latitude -11; latitude -11,1; latitude 6; latitude 6,1 | diterima, ditolak, diterima, ditolak | diterima, ditolak, diterima, ditolak | Lolos |
| 147 | 6.1.c.4 | Longitude (batas Indonesia) | longitude 95; longitude 94,9; longitude 141; longitude 141,1 | diterima, ditolak, diterima, ditolak | diterima, ditolak, diterima, ditolak | Lolos |
| 148 | 6.1.c.5 | Foto sampul | foto sampul a.jpg 3072 KB; foto sampul a.jpg 3073 KB | diterima, ditolak | diterima, ditolak | Lolos |
| 149 | 6.1.d.1 | Nama produk | nama produk 150 karakter; nama produk 151 karakter | diterima, ditolak | diterima, ditolak | Lolos |
| 150 | 6.1.d.2 dan 6.2.d.1 | Harga | harga 99; harga 100 | ditolak, diterima | ditolak, diterima | Lolos |
| 151 | 6.1.d.3 | Kode voucher | kode ABC (3); kode ABC1 (4); kode AAAAAAAAAAAAAAAAAAAA (20); kode AAAAAAAAAAAAAAAAAAAAA (21) | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 152 | 6.1.d.4 | Diskon persen | diskon 0 persen; diskon 1 persen; diskon 100 persen; diskon 101 persen | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 153 | 6.1.d.4 | Diskon nominal | diskon nominal 999; diskon nominal 1000 | ditolak, diterima | ditolak, diterima | Lolos |
| 154 | 6.1.d.5 | Tanggal berakhir voucher | berakhir sama dengan mulai; berakhir satu menit setelah mulai | ditolak, diterima | ditolak, diterima | Lolos |
| 155 | 6.2.d.2 | Waktu voucher | satu detik sebelum mulai; tepat saat mulai; tepat saat berakhir; satu detik setelah berakhir | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 156 | 6.2.d.2 | Kuota voucher | terpakai 4 dari 5; terpakai 5 dari 5 | diterima, ditolak | diterima, ditolak | Lolos |
| 157 | 6.1.e.2 | Jumlah pesanan | jumlah 0; jumlah 1 | ditolak, diterima | ditolak, diterima | Lolos |
| 158 | 6.1.e.3 | WhatsApp pembeli | nomor 081234567 (9 digit); nomor 0812345678 (10 digit); nomor 081234567890123 (15 digit); nomor 0812345678901234 (16 digit) | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 159 | 6.1.f.1 dan 6.2.f.1 | Rating | rating 0; rating 1; rating 5; rating 6 | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 160 | 6.1.f.2 | Komentar ulasan | komentar 9 karakter; komentar 10 karakter; komentar 500 karakter; komentar 501 karakter | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 161 | 6.1.g.1 | Judul forum | judul 4 karakter; judul 5 karakter; judul 200 karakter; judul 201 karakter | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |
| 162 | 6.1.g.3 | Isi forum | isi 19 karakter; isi 20 karakter; isi 5000 karakter; isi 5001 karakter | ditolak, diterima, diterima, ditolak | ditolak, diterima, diterima, ditolak | Lolos |

**Lebar layar dan tombol**, di Chromium dengan database uji:

| No | Yang diperiksa | Lebar | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| 163 | Halaman tidak bergeser ke samping | 1280, 768, 390 px | Lebar isi tidak melebihi layar di halaman tamu, masyarakat, alumni, dan admin | 42 halaman per ukuran, 0 yang bergeser | Lolos |
| 164 | Menu atas | 360 sampai 1280 px, tiap 20 px | Tidak keluar layar dan tidak menumpuk untuk 4 peran | 0 masalah | Lolos |
| 165 | Peta terlihat saat dibuka | 768 dan 390 px | Peta tampil tanpa menggeser halaman | Peta mengisi 68% layar | Lolos |
| 166 | Panel Filter dan Daftar usaha | 768 dan 390 px | Tertutup di awal, hanya satu yang terbuka, dan halaman tetap bisa digeser | Sesuai. Memilih usaha dari daftar menutup panel dan membuka pop-up | Lolos |
| 167 | Kontras teks | 1280, 768, 390 px | Minimal 4,5 : 1, teks besar 3 : 1 | 0 pelanggaran. Sebelum perbaikan ada 16 jenis di 390 px | Lolos |
| 168 | Tombol di Manajemen Data, tab Usaha | 1280 px | Semua tombol aksi satu baris | 10 dari 10 baris data, halaman tidak bergeser | Lolos |
| 169 | Tombol pengirim formulir | 1280 px | Menampilkan "Memproses…", tidak bisa ditekan dua kali, aktif lagi setelah Kembali | Tiga kiriman beruntun hanya mengirim satu. Nilai `aksi=draft` dan `aksi=ajukan` tetap terkirim. Setelah Kembali, tombol forum aktif lagi. Di formulir pendaftaran tulisannya kembali normal, tetapi tombolnya baru aktif setelah kata sandi diisi ulang, karena browser mengosongkannya | Lolos |
| 170 | Semua tombol dan tautan aksi | 1280 px, 4 peran | Tidak ada galat dan semuanya punya tujuan | 338 jenis tombol ditekan, 0 galat. 8 tidak bereaksi karena sudah terpilih atau sudah di ujung | Lolos |

**Waktu muat halaman pertama** dengan 100 usaha, di Apache laptop tanpa OPcache. Cache dikosongkan setiap kali. Nilainya adalah nilai tengah dari 7 kali (laptop) dan 3 kali (1 Mbps). Peta dihitung sampai penanda usaha tampil.

| Halaman | Laptop | 1 Mbps tanpa kompresi | 1 Mbps dengan gzip |
|---|---|---|---|
| Peta (`/`) sebelum perbaikan | 2,94 detik | 8,06 detik | tidak diukur |
| Peta (`/`) sesudah perbaikan | 1,17 detik | 4,79 detik | 2,32 detik |
| Beranda (`/beranda`) sesudah perbaikan | 0,70 detik | 3,45 detik | 1,61 detik |

Isi halaman peta turun dari 760 kB menjadi 489 kB. Di laptop, angka "sebelum" tidak bisa dibandingkan langsung, karena pengukuran lain mendapat 1,0 detik untuk versi yang sama. Selisih di 1 Mbps lebih bisa dipercaya. **Tanpa kompresi, peta di 1 Mbps masih melewati 3 detik.**

## 8. Tambahan 29 Desember 2026 (forum, pesanan kurir, dan ulasan, L2)

Diuji dengan tes otomatis di `tests/Feature/TahapL` dan Chromium dengan database uji. **Fonnte dan Midtrans memakai jawaban tiruan. Pengiriman WhatsApp sungguhan belum diuji.**

| No | Yang diperiksa | Yang diuji | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| 171 | Kontak bisnis usaha | 13 bentuk nomor saat tambah, ubah, draft, pengajuan, dan ubah oleh admin | Sama dengan aturan 6.1.a butir 7 | 9 dan 16 digit, huruf, dan awalan lain ditolak. 10 dan 15 digit diterima | Lolos |
| 172 | Nomor pribadi penulis | HTML daftar, detail, dan formulir forum untuk 5 jenis akun | Tidak ada, termasuk di atribut | Tidak ditemukan dalam bentuk 08, 62, atau berspasi | Lolos |
| 173 | Pesan WhatsApp forum | Judul dengan &, #, kutip, %, +, emoji, dan baris baru | Teks utuh saat dibaca dari alamatnya | Utuh | Lolos |
| 174 | Penulis punya beberapa usaha | Tombol di daftar dan di detail | Daftar mengarah ke detail, tiap usaha punya tombol sendiri | Sesuai. Usaha tanpa kontak tidak punya tombol | Lolos |
| 175 | Klik WhatsApp dari forum | Jumlah catatan statistik sebelum dan sesudah klik | Tidak bertambah | 483 dan 483 | Lolos |
| 176 | Hak mengubah status postingan | Tamu, alumni lain, alumni pending dan ditolak, masyarakat, admin, penulis disuspend, penulis yang verifikasinya dicabut | Semua ditolak | Semua ditolak | Lolos |
| 177 | Menutup dan membuka postingan | Isi, waktu ubah, dan urutan | Tidak berubah, tanpa tanda "diubah" | Hanya `status_post` yang berubah | Lolos |
| 178 | Status tidak sah | Kosong, nilai lain, huruf besar, larik, dan postingan terhapus | Ditolak | Ditolak, postingan terhapus 404 | Lolos |
| 179 | Kabar ke penjual, pesanan kurir | Fonnte tiruan | Nomor pesanan, barang, total, permintaan ongkir, tanpa alamat | Sesuai | Lolos |
| 180 | Webhook dan Cek Status bersamaan | 40 pesanan, dua server, MySQL, Midtrans dan Fonnte tiruan | Satu pesan tiap pesanan | 40 dari 40 bertumpang tindih, masing-masing satu pesan | Lolos |
| 181 | Pesanan belum lunas | Webhook pending dan nominal yang salah | Penjual tidak dikabari | Tidak ada pesan | Lolos |
| 182 | Chat Penjual untuk Ongkir | Nama barang dan alamat dengan tanda khusus | Tampil hanya setelah lunas dan sebelum dikirim, teks utuh | Sesuai | Lolos |
| 183 | Hapus ulasan | Admin, lalu tamu, penulis ulasan, pemilik usaha, dan akun lain | Hanya admin. Rating, Audit Log, dan notifikasi ikut diperbarui | Sesuai. Rating 4,5 menjadi 4,0 | Lolos |
| 184 | Ulasan 500 karakter dihapus | Isi di Audit Log | Tersimpan utuh | Utuh, terbagi beberapa baris | Lolos |
| 185 | Tombol konfirmasi yang baru | Tutup, buka kembali, dan hapus ulasan, ditekan tiga kali | Satu kiriman, "Memproses…" | Sesuai | Lolos |
| 186 | Lebar dan kontras | Forum, detail, pesanan kurir, notifikasi, halaman usaha, Audit Log, dan dialognya di 1280, 768, dan 390 px | Tidak bergeser, kontras minimal 4,5 : 1 | 0 masalah | Lolos |

## 9. Tambahan 29 Desember 2026 (detail produk, formulir, dan peta, L3)

Diuji dengan tes otomatis di `tests/Feature/TahapL` dan Chromium dengan database uji.

| No | Yang diperiksa | Yang diuji | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| 187 | Halaman detail produk | Tamu, pembeli, pemilik, dan admin | Info lengkap. Hanya tamu dan pembeli yang melihat tombol beli, dan tamu diarahkan masuk | Sesuai | Lolos |
| 188 | Produk yang tidak tampil publik | Nonaktif, dihapus, usaha draft, menunggu, ditolak, disuspend, dihapus, dan akun pemilik disuspend | 404 untuk semua akun | 404 | Lolos |
| 189 | Tautan ke detail produk | Dari halaman usaha, keranjang, pesanan pembeli, dan pesanan masuk | Ada selama produk bisa dibuka. Pesanan lama tetap terbuka setelah produk dan usahanya dihapus | Sesuai | Lolos |
| 190 | Teks pilihan filter forum | Semua pilihan di 360 dan 390 px | Terbaca penuh | Terpanjang 104 px, ruangnya 116 px di 360 px | Lolos |
| 191 | Isian uang: ketik dan hapus | Hapus di tengah angka dan tepat di titik | Kursor tetap di tempatnya, digit yang benar terhapus | Sesuai | Lolos |
| 192 | Isian uang: tempel | "Rp 25.000", "Rp25.000,00", "25000.00", "IDR 5,000", dan 4 teks bukan uang | 25.000 dan 5.000, selain itu ditolak dengan pesan | Sesuai | Lolos |
| 193 | Angka terbesar | Harga, nominal, dan minimal pembelian 999.999.999 | Tersimpan tanpa digit yang hilang, juga saat tombol ditekan dua kali | 999999999, satu baris | Lolos |
| 194 | Jumlah pencairan | 99.999.999.999 di isian, "Rp 60.000" ditempel, lalu kata sandi salah | Angka utuh, ringkasan benar, dan isian kembali setelah gagal | Sesuai. Tersimpan 60000 | Lolos |
| 195 | Isian uang setelah gagal atau Kembali | Validasi gagal, tombol Kembali dengan dan tanpa halaman tersimpan di browser | Angka tetap ada dan terkirim benar | Sesuai | Lolos |
| 196 | Isian uang tanpa JavaScript | Produk dan pencairan | Bisa dikirim. Angka bertitik ditahan browser | Sesuai | Lolos |
| 197 | Urutan foto | Pilih dua kali, lalu batalkan foto di tengah | Yang dikirim sama dengan pratinjau | 5 foto tersimpan dengan urutan yang sama | Lolos |
| 198 | Batas foto | 7 foto sekaligus, dan 3 foto saat 3 sudah tersimpan | Maksimal 5, termasuk yang tersimpan | Kelebihannya ditolak dengan pesan | Lolos |
| 199 | Berkas salah | Teks bernama .jpg, JPG rusak, PDF, webp bernama .jpg, dan lebih dari 2 MB | Ditolak di browser. Server juga menolak berkas palsu | Ditolak. Tepat 2 MB diterima | Lolos |
| 200 | Tarik-lepas | Foto dilepas di kotak dan di luar kotak | Masuk ke daftar. Di luar kotak, halaman tidak berpindah | Sesuai | Lolos |
| 201 | Galeri usaha | 3 tersimpan, tambah 5, lalu centang dan batal centang Hapus | Maksimal 4 termasuk yang tersimpan | Sesuai. Kelebihan menahan pengiriman | Lolos |
| 202 | Unggah tanpa JavaScript | 2 foto, lalu berkas palsu | Input biasa tampil dan berfungsi. Berkas palsu ditolak server | Sesuai | Lolos |
| 203 | Tombol jumlah ditekan cepat | + 12 kali, lalu - 5 kali. Diulang dengan jaringan yang dilambatkan | Hanya nilai terakhir yang tersimpan | 2 menjadi 9 dengan satu permintaan | Lolos |
| 204 | Stok berubah saat keranjang terbuka | Stok turun menjadi 3, 2, lalu 1 | Ditolak dengan sisa stok. Checkout tertutup jika jumlah melebihi stok | Sesuai | Lolos |
| 205 | Checkout sebelum tersimpan | Tekan + tiga kali, lalu langsung Checkout | Menunggu simpanan, total dari server | 4 barang, Rp 87.000 | Lolos |
| 206 | Koneksi putus di keranjang | Ubah jumlah saat luring | Pesan jelas, tombol Ubah muncul, tidak pindah ke checkout | Sesuai. Tersimpan setelah tersambung | Lolos |
| 207 | Total kiriman browser | Total palsu dan halaman checkout yang sudah usang | Diabaikan. Pembeli diminta memeriksa lagi | Pesanan memakai hitungan server | Lolos |
| 208 | Nama usaha di peta | 100 usaha, zoom 12 sampai 15. Nama berisi tag HTML dan nama 70 huruf | Tidak menumpuk, tidak untuk kelompok, tag tampil sebagai teks di label, pop-up, dan daftar | 0 yang menumpuk, 0 skrip berjalan, lebar maksimal 150 px | Lolos |
| 209 | Lokasi Anda dan radius | Radius 1, 25, dan 100 km. Browser dengan kurangi animasi | Seluruh lingkaran terlihat, penanda di atas pin, animasi mati jika diminta | Sesuai | Lolos |
| 210 | Papan ketik dan label | Galeri, tombol jumlah, unggah foto, dan penggeser radius | Bisa dipakai tanpa tetikus dan punya nama | Sesuai. Pembaca layar sungguhan belum dicoba | Lolos |
| 211 | Lebar dan kontras | Halaman yang berubah di 1280, 768, dan 390 px | Tidak bergeser, kontras minimal 4,5 : 1 | 0 masalah | Lolos |

**Waktu muat peta dengan 100 usaha**, di Apache laptop tanpa OPcache dan tanpa kompresi. Versi sebelum dan sesudah L3 diukur berselang-seling pada hari yang sama, 7 kali di laptop dan 5 kali di 1 Mbps. Nilainya adalah nilai tengah.

| Versi | Laptop | 1 Mbps |
|---|---|---|
| Hasil di L1 (bagian 7) | 1,17 detik | 4,79 detik |
| Sebelum L3, diukur ulang | 2,72 detik | 5,54 detik |
| Sesudah L3 | 2,77 detik | 5,52 detik |

Nama usaha tidak memperlambat peta. Angkanya lebih tinggi daripada di L1 untuk kode yang sama, karena saat diukur laptop memakai baterai, program lain sedang berjalan, dan server ubin peta lebih lambat. Mengatur ulang semua nama butuh sekitar 2 milidetik. **Tanpa kompresi, peta di 1 Mbps masih melewati 3 detik.**

## 10. Tambahan 29 Desember 2026 (pemeriksaan menyeluruh, L4)

Semua skenario otomatis di bagian 1, 2, dan 3 dijalankan lagi di 1280 dan 390 px dengan database uji yang diisi ulang. **Lolos** berarti lolos di kedua ukuran. Hasil lama di bagian itu tidak diubah. Bukti ada di `backup-alumnimap/uji-L4`, di luar repositori.

| Fitur | Diulang, lolos | Skenario baru, lolos | Gagal |
|---|:---:|:---:|:---:|
| AM-01 | 3 | 0 | 0 |
| AM-02 | 5 | 0 | 0 |
| AM-03 | 3 | 2 | 0 |
| AM-04 | 3 | 0 | 0 |
| AM-05 | 4 | 3 | 0 |
| AM-06 | 3 | 0 | 0 |
| AM-07 | 15 | 1 | 0 |
| AM-07 (Pencairan Dana) | 6 | 0 | 0 |
| AM-08 | 4 | 0 | 0 |
| AM-09 | 3 | 0 | 0 |
| AM-10 | 3 | 0 | 0 |
| AM-11 | 3 | 0 | 0 |
| AM-12 | 4 | 2 | 0 |
| AM-13 | 3 | 0 | 0 |
| AM-14 | 4 | 0 | 0 |
| AM-15 | 4 | 0 | 0 |
| AM-16 | 5 | 0 | 0 |
| AM-17 | 3 | 0 | 0 |
| Alur utuh | 0 | 10 | 0 |
| Keamanan | 14 | 0 | 0 |
| Lupa kata sandi | 5 | 2 | 0 |
| Pendaftaran | 0 | 3 | 0 |
| Validasi 6.1 dan 6.2 | 35 | 0 | 0 |
| **Jumlah** | **132** | **23** | **0** |

Skenario yang diulang tidak dihitung lagi di ringkasan. Webhook asli Midtrans (bagian 1) tidak diulang, karena membutuhkan tunnel. Kinerja (bagian 4) juga tidak diulang.

**Pembayaran sandbox.** Berkas jendela pembayaran Midtrans lambat diunduh di jaringan saat uji, dan Midtrans beberapa kali menjawab "system error". Percobaan yang gagal diulang sampai jendelanya terbuka. Status lunas diambil lewat **Cek Status Pembayaran**.

### Skenario baru

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|---|---|
| 212 | Pendaftaran | **Isian salah.** Masyarakat mendaftar dengan data salah | Isi nama berangka, nomor pendek, dan sandi lemah | "Budi 99", "12", "lemah" | Ditolak dengan pesan untuk setiap isian | Nama hanya boleh berisi huruf, spasi, titik, koma, apostrof, dan tanda hubung. / Nomor WhatsApp harus diawali 08 atau 62. Contoh: 0812 3456 7890. / Kata sandi minimal 8 karakter. / Lengkapi semua isian wajib untuk mengaktifkan tombol. | Lolos |
| 213 | Pendaftaran | **Berhasil.** Masyarakat mendaftar | Isi formulir masyarakat, kirim, lalu masuk | melati@contoh.test | Akun langsung aktif | Peran dan status: masyarakat, active. Setelah masuk: / | Lolos |
| 214 | Pendaftaran | **Hak akses.** Peran tidak bisa dipilih sendiri | Tambahkan role=admin ke formulir pendaftaran | role = admin | Akun tetap masyarakat | Peran tersimpan: masyarakat | Lolos |
| 215 | Lupa kata sandi | **Berhasil.** Mengatur ulang kata sandi sebagai alumni | Minta tautan, buka tautan dari surat, isi kata sandi baru, masuk | fajar@contoh.test (surat ditulis ke log uji) | Sandi lama ditolak dan sandi baru membuka dashboard peran itu | Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru. Sandi lama ditolak. Sandi baru membuka /portal | Lolos |
| 216 | Lupa kata sandi | **Berhasil.** Mengatur ulang kata sandi sebagai admin | Minta tautan, buka tautan dari surat, isi kata sandi baru, masuk | admin@contoh.test (surat ditulis ke log uji) | Sandi lama ditolak dan sandi baru membuka dashboard peran itu | Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru. Sandi lama ditolak. Sandi baru membuka /admin | Lolos |
| 217 | AM-05 | **Isian salah.** Admin menghapus ulasan tanpa alasan | Admin membuka usaha, tekan Hapus ulasan, kosongkan alasan | 12 | Ditolak dan ulasan tetap ada | Alasan penghapusan wajib diisi. Jumlah ulasan 2 menjadi 2 | Lolos |
| 218 | AM-05 | **Hak akses.** Ulasan hanya bisa dihapus admin | Kirim permintaan hapus sebagai pemilik usaha dan masyarakat | Ulasan Joko | HTTP 403 | Pemilik 403, masyarakat 403 | Lolos |
| 219 | AM-05 | **Berhasil.** Admin menghapus ulasan dengan alasan | Tekan Hapus ulasan, tulis alasan, konfirmasi | "Memuat data pribadi" | Ulasan hilang dan penulis diberi tahu | Ulasan dihapus. Penulis mendapat notifikasi. Ulasan 2 menjadi 1. Notifikasi penulis: ada | Lolos |
| 220 | AM-12 | **Berhasil.** Menandai postingan Sudah Bermitra lalu membukanya lagi | Penulis menekan Sudah menemukan mitra, konfirmasi, lalu Buka Kembali | Postingan milik Dina | Status berganti dan tombol WhatsApp mengikuti | Status: bermitra, lalu terbuka. Tautan WhatsApp: 1, 0, 1 | Lolos |
| 221 | AM-12 | **Hak akses.** Status postingan orang lain tidak bisa diubah | Kirim status sebagai alumni lain dan masyarakat | status_post = selesai | HTTP 403 | Alumni lain 403, masyarakat 403 | Lolos |
| 222 | AM-03 | **Berhasil.** Membeli dari halaman detail produk | Buka usaha, pilih produk, tekan tombol tambah dua kali, masukkan keranjang, lalu ubah jumlah di keranjang | 3 Roti Bakar Cokelat, lalu 4 | Isi keranjang mengikuti dan tersimpan tanpa tombol simpan | Halaman /produk/4/roti-bakar-cokelat. Keranjang 3, lalu 4. Total di halaman: Rp 60.000 | Lolos |
| 223 | AM-07 | **Isian salah.** Pesan batas jumlah muncul lalu hilang | Ketik jumlah di atas stok, lalu ketik angka yang sesuai | 999, lalu 5; 0, lalu 2 | Pesan muncul dan hilang begitu angkanya sesuai, tanpa keluar dari isian | Maksimal 50, sesuai stok., hilang, Minimal 1., hilang | Lolos |
| 224 | AM-03 | **Isian salah.** Produk yang tidak aktif atau tidak ada | Buka alamat produk nonaktif dan nomor asal | Produk nonaktif, 999999 | HTTP 404 | Nonaktif 404, tidak ada 404 | Lolos |

### Alur utuh, dari daftar sampai pencairan

Waktu "3 hari setelah selesai" disimulasikan dengan memundurkan tanggal selesai di database uji.

| No | Kode | Skenario | Langkah | Data uji | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|---|---|
| 225 | Alur utuh | **Berhasil.** Alumni dan pembeli mendaftar | Isi kedua formulir pendaftaran | gilang@contoh.test, rani@contoh.test | Alumni menunggu verifikasi, pembeli langsung aktif | Alumni: pending, pembeli: active | Lolos |
| 226 | Alur utuh | **Berhasil.** Admin menyetujui alumni | Buka pengajuan, periksa ijazah, Setujui | 18.17.7001 | Alumni aktif | active, approved | Lolos |
| 227 | Alur utuh | **Berhasil.** Alumni menambah usaha | Isi empat langkah, Ajukan Verifikasi | Kedai Uji | Usaha menunggu verifikasi | Status: pending | Lolos |
| 228 | Alur utuh | **Berhasil.** Admin menyetujui usaha | Buka pengajuan, Setujui | Kedai Uji | Usaha tampil di peta | Status: approved, di peta: ya | Lolos |
| 229 | Alur utuh | **Berhasil.** Alumni menambah produk | Isi nama, harga, stok, dan foto | Paket Nasi Contoh, Rp 75.000, stok 10 | Produk tampil di halaman usaha | Isian harga tampil "75.000". Di database: Rp 75000 | Lolos |
| 230 | Alur utuh | **Berhasil.** Pembeli membeli dan membuat pesanan | Buka detail produk, jumlah 2, keranjang, checkout, Buat Pesanan | 2 Paket Nasi Contoh | Total Rp 150.000 dan stok menjadi 8 | INV-20261229-0001: Rp 150000, stok 8 | Lolos |
| 231 | Alur utuh | **Berhasil.** Pembeli membayar lewat Midtrans sandbox | Bayar Sekarang, kartu uji, OTP | Kartu uji sandbox Midtrans | Pesanan lunas | Status di database: settlement (disamakan lewat Cek Status), percobaan ke-2, sebelumnya: system error dari Midtrans | Lolos |
| 232 | Alur utuh | **Berhasil.** Penjual memproses sampai selesai | Proses, Siap Diambil, Selesaikan | Pesanan di atas | Status selesai dan terlihat pembeli | diproses, siap_diambil, selesai | Lolos |
| 233 | Alur utuh | **Berhasil.** Saldo menunggu 3 hari, lalu penjual mengajukan pencairan | Buka Pencairan Dana, majukan waktu selesai 4 hari di database uji, ajukan | Rp 150.000 ke BCA | Sebelum 3 hari belum bisa, sesudahnya pengajuan tersimpan | Sebelum 3 hari: formulir tidak ada. Setelahnya: diajukan, Rp 150000 | Lolos |
| 234 | Alur utuh | **Berhasil.** Admin mencatat transfer | Tandai Diproses, isi referensi dan bukti, Catat Sudah Ditransfer | REF-UTUH-01, bukti contoh | Pencairan ditransfer dan saldo penjual Rp 0 | Status: ditransfer. Saldo penjual Rp 0 | Lolos |

### Tampilan setiap halaman

| No | Yang diperiksa | Yang diuji | Hasil yang diharapkan | Hasil sebenarnya | Status |
|---|---|---|---|---|---|
| 235 | Halaman bergeser dan elemen keluar layar | 210 kunjungan halaman: tamu 45, masyarakat 36, alumni 57, alumni ditolak 9, admin 63. Lebar 1280, 768, dan 390 px | Tidak ada | 0 halaman | Lolos |
| 236 | Kontras teks | Halaman yang sama | Minimal 4,5:1, atau 3:1 untuk teks besar | 0 teks di bawah batas. Teks di atas gradasi, foto, dan peta tidak dihitung alat, hanya dilihat. Beberapa label kecil di beranda berukuran 10 px | Lolos |
| 237 | Teks terpotong | Halaman yang sama | Hanya ringkasan yang sengaja dipotong dengan titik tiga | Hanya nama usaha di kartu beranda serta judul dan isi ringkas forum, di 390 px | Lolos |
| 238 | Elemen menumpuk | Halaman yang sama | Tidak ada tombol yang saling menutupi | Hanya tombol mata di dalam isian kata sandi, dan itu disengaja | Lolos |
| 239 | Nama isian dan tombol | Halaman yang sama | Semua punya nama untuk pembaca layar | Semua bernama, kecuali isian jebakan bot yang memang disembunyikan | Lolos |
| 240 | Fokus keyboard | Tombol Tab, paling banyak 45 elemen pertama tiap halaman, lebar 1280 dan 390 px | Penanda fokus terlihat | 0 elemen tanpa penanda | Lolos |
| 241 | Error konsol | Halaman yang sama | Tidak ada error dari aplikasi | Hanya 404 dari halaman yang sengaja salah: /tidak-ada dan ubah akun masyarakat oleh admin | Lolos |
