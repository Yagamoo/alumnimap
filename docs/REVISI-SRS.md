# Usulan Revisi SRS AlumniMap

Dokumen ini membandingkan SRS (`26.22.2590_Dokumen Software Requirement Specification.pdf`) dengan aplikasi pada akhir Tahap L, 29 Desember 2026. PDF asli tidak diubah. Setiap baris sudah dicocokkan dengan teks atau gambar di PDF dan dengan kode.

Baris bertanda **Disetujui dosen, 23 Desember 2026** sudah final. Baris lain masih usulan, dan tim yang memutuskan mana yang diterima. Setelah itu, catat di halaman **Riwayat Revisi** SRS yang saat ini masih kosong. Nomor gambar, tabel, dan bagian mengikuti penomoran SRS.

## A. Teknologi

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 1 | 2.5 butir b | "framework Laravel versi 12" | Laravel 13 (terpasang 13.49) dengan PHP 8.3 | Versi yang dipakai proyek. Dokumen Perencanaan Sprint juga sudah menulis Laravel 13. |
| 2 | 3.3 butir a | Peramban harus kompatibel dengan "Google Maps" | **Disetujui dosen, 23 Desember 2026.** Peramban harus kompatibel dengan Leaflet dan peta OpenStreetMap | Peta memakai Leaflet dengan ubin OpenStreetMap, tanpa kunci API dan tanpa biaya. |
| 3 | 4.4.1 (teks dan Gambar 4.2), Gambar 4.4, 4.6.1 (teks dan Gambar 4.7) | Aplikasi mengambil data dari "API Maps"; Controller memanggil `getApiMaps()` | **Disetujui dosen, 23 Desember 2026.** Server mengirim data usaha dalam bentuk JSON (`/peta/data`), sedangkan ubin peta dimuat peramban langsung dari OpenStreetMap | Controller tidak memanggil API peta. |
| 4 | 5.1.2.3 butir b | Pertukaran data dengan "Google Maps API" memakai HTTPS | **Disetujui dosen, 23 Desember 2026.** Ganti dengan "server ubin OpenStreetMap" | Sama dengan baris 2. |
| 5 | 2.5 butir d | Navigasi rute berpindah ke Google Maps | **Tetap.** Tegaskan bahwa Google Maps hanya dibuka sebagai tautan keluar, bukan API | Tombol Rute membuka tautan petunjuk arah Google Maps. Tanpa penjelasan ini, baris 2 dan butir d tampak bertentangan. |

## B. Data dan validasi

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 6 | 6.1.a butir 4 | Nama lengkap "hanya bisa terdiri dari huruf dan spasi", maksimal 150 karakter | Huruf, spasi, titik, koma, apostrof, dan tanda hubung; minimal satu huruf; maksimal 150 karakter | Nama sah sering memuat gelar atau tanda baca, misalnya "Budi Santoso, S.Kom., M.Cs.". |
| 7 | 6.1.e butir 3 | Nama pembeli "huruf dan spasi" maksimal 100 karakter | Aturan sama dengan baris 6, maksimal 100 karakter | Nama di checkout terisi dari nama akun, jadi aturannya harus sama. |
| 8 | 6.1.a butir 6, 6.2.a butir 3, 5.1.2.3 butir d | Bukti alumni berupa "KTP, Ijazah, KTM" | Hanya ijazah atau Surat Keterangan Lulus (SKL), format PDF/JPG/JPEG/PNG, maksimal 2 MB | KTP dan KTM tidak membuktikan kelulusan, dan menyimpan KTP menambah risiko data pribadi. |
| 9 | 5.1.2.3 butir d | Bukti kelulusan disimpan di direktori pribadi yang hanya bisa diakses admin | Tambahkan: berkas ijazah dan NIB **dienkripsi** (AES-256) sebelum disimpan. Ijazah hanya bisa dibuka admin, NIB hanya bisa dibuka pemilik usaha dan admin | Berkas tetap tidak terbaca jika folder penyimpanan atau cadangannya bocor, selama kuncinya disimpan terpisah. |
| 10 | 6.1.b butir 1, 6.2.b butir 1 | Login hanya dengan alamat email | Satu kolom menerima email atau NIM | Alumni bisa masuk dengan NIM. Lima kegagalan dari email dan NIM milik akun yang sama dihitung bersama. |
| 11 | 6.1.c butir 4, 6.2.c butir 3 | Latitude -90 sampai 90, longitude -180 sampai 180 | Latitude -11 sampai 6, longitude 95 sampai 141 | Usaha yang didaftarkan berada di Indonesia. Rentang sempit juga menangkap latitude dan longitude yang tertukar. |
| 12 | 6.2.c butir 1 | Semua kolom wajib diisi lengkap "sebelum mengirimkan data ke dalam database" | Usaha bisa disimpan sebagai **draft** dengan nama dan kategori saja. Bentuk usaha, deskripsi, provinsi, kota, alamat, koordinat, dan nomor WhatsApp baru wajib saat diajukan, dan tetap wajib untuk usaha yang sudah disetujui | Formulirnya panjang, jadi alumni bisa mengisinya bertahap. Status `draft` ditambahkan. |
| 13 | 6.1.c (belum ada) | NIB tidak disebut | **Disetujui dosen, 23 Desember 2026.** Tambahkan: NIB **opsional**, 13 digit, disertai berkas PDF/JPG/JPEG/PNG maksimal 4 MB. Jika salah satunya diisi, keduanya wajib | Usaha mikro belum tentu punya NIB. Admin tetap melihat kelengkapannya saat verifikasi. |
| 14 | 6.1.a butir 3 | NIM angka dan titik, 8 sampai 15 karakter | Format tetap `NN.NN.NNNN`, contoh 26.22.2589 | Contoh di SRS sudah berformat ini, dan aplikasi memeriksanya secara tepat. |
| 15 | 6.1.a butir 7, 6.1.e butir 3 | Nomor WhatsApp diawali 08 atau 62, 10 sampai 15 digit | Tambahkan: nomor disimpan dalam bentuk `62…` | Satu bentuk dibutuhkan untuk tautan dan pengiriman WhatsApp. |

## C. Basis data dan diagram

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 16 | 4.5.1 Gambar 4.5 (ERD) | Belum memuat keranjang, audit, masalah pesanan, notifikasi, dan penghitung invoice | Tambahkan `cart_items`, `audit_logs`, `masalah_pesanan`, `notifikasi`, `pencairan_dana`, dan `nomor_invoice` (rincian di bawah) | Tabel ini ada di basis data. `masyarakat` dan `foto_products` sudah ada di ERD. |
| 17 | 4.5.2 Gambar 4.6 (Class Diagram) dan teksnya | Tidak memuat `masyarakat` dan `foto_products`; foto produk ditulis sebagai kolom di `products` | Tambahkan `masyarakat`, `foto_products`, dan semua tabel pada baris 16; hapus kolom foto dari `products` | ERD dan class diagram belum sama. Satu produk bisa punya sampai 5 foto. |
| 18 | 4.5.1 Gambar 4.5, entitas Orders | Tidak punya `ID_Business` | Tambahkan `business_id` beserta relasi Businesses 1:M Orders | Setiap pesanan milik satu usaha. Class diagram sudah memuat kolom ini, ERD belum. |
| 19 | Gambar 4.5 dan 4.6, tabel `orders` | Hanya status pembayaran, nominal, dan data pembeli | Tambahkan `status_pesanan`, `metode_penyerahan`, `alamat_pengiriman`, `catatan_pembeli`, `batas_bayar_at`, `kunci_checkout`, `diproses_at`, `siap_diambil_at`, `dikirim_at`, `selesai_at`, `dibatalkan_at` | Dibutuhkan untuk alur pesanan, batas bayar, dan pencegahan pesanan ganda. |
| 20 | Gambar 4.5 dan 4.6, tabel `midtrans_payments` | Tidak ada nomor pesanan versi Midtrans | Tambahkan `midtrans_order_id` (unik): nomor invoice ditambah akhiran acak | Midtrans menolak nomor yang pernah dipakai, sedangkan nomor invoice harus tetap mudah dibaca. |
| 21 | Gambar 4.5 dan 4.6, tabel `order_items` | Hanya mengacu ke produk | Tambahkan `nama_produk` sebagai salinan saat pesanan dibuat | Riwayat pesanan tidak berubah saat produk diganti nama atau dihapus. |
| 22 | 4.5.1 Gambar 4.5, Alumni_Profiles dan Businesses | Gambar dan teks sudah 1:M | **Tetap 1:M.** Samakan semua bagian lain dengan ini | Satu alumni boleh punya banyak usaha, dan aplikasi mendukungnya. |
| 23 | 4.5.1 Gambar 4.5, Business_Categories dan Businesses | Gambar menulis 1:1, teks menulis 1:M | Ubah gambar menjadi 1:M | Satu kategori dipakai banyak usaha. |
| 24 | 4.5.1 Gambar 4.5, Products dan Order_Items | Gambar menulis 1:1 | Ubah menjadi 1:M | Satu produk bisa dipesan berkali-kali. |
| 25 | 4.5.1 Gambar 4.5, Promo_Voucher dan Orders | Orders sudah memuat `ID_Voucher`, tetapi tidak ada garis relasinya | Tambahkan relasi Promo_Voucher 1:M Orders | Satu voucher bisa dipakai di banyak pesanan, dan satu pesanan memakai paling banyak satu voucher. |
| 26 | 4.5.1 Gambar 4.5 dan teks "Usaha, Produk & Statistik" | Reviews dihubungkan ke Products | Hubungkan Reviews ke Businesses (1:M) | Fiturnya "Ulasan & Rating Usaha" (AM-05), entitas Reviews di ERD sudah memuat `ID_Business`, dan class diagram memakai `business_id`. Satu akun hanya punya satu ulasan per usaha dan bisa mengubahnya. |
| 27 | 4.5.1 Gambar 4.5, Users dan Reviews | Reviews sudah memuat `ID_User`, tetapi tidak ada garis relasinya | Tambahkan relasi Users 1:M Reviews | Satu akun bisa mengulas banyak usaha. |
| 28 | 4.5.1 teks "Usaha, Produk & Statistik" | Kalimatnya menghubungkan Business_Report, Business_Analytics, dan Promo_Voucher dengan produk | Tulis bahwa ketiganya terhubung ke Businesses | Gambar 4.5 sudah menghubungkannya ke Businesses; hanya kalimatnya yang keliru. |
| 29 | Gambar 4.5 dan 4.6, tabel `businesses`, `alumni_profiles`, `users` | Belum memuat kolom yang ditambahkan selama pengembangan | Tambahkan kolom pada daftar di bawah, serta status `draft` dan `suspended` untuk usaha | Skema terbaru harus terbaca dari SRS. |
| 30 | 4.5.2 Gambar 4.6, tabel `promo_vouchers` | Tidak ada `nilai_diskon`; `tipe_diskon` bertipe DECIMAL; nama kolom tertulis "atnggal_berakhir" | Tambahkan `nilai_diskon` DECIMAL(12,2); ubah `tipe_diskon` menjadi ENUM('persentase', 'nominal'); perbaiki menjadi `tanggal_berakhir` | Tipe menentukan cara menghitung, nilai menentukan besarnya. ERD sudah memuat `nilai_diskon`. |
| 31 | 4.5.2 Gambar 4.6, tabel `products`, `promo_vouchers`, dan `alumni_profiles` | Nama kolom `stok`, `max_potongan`, dan `no_whatsapp` | `stock`, `maks_potongan`, dan `no_wa` | Nama ini dipakai di basis data dan sudah benar di ERD. |

**Tabel tambahan**

| Tabel | Kolom utama | Relasi |
|---|---|---|
| `cart_items` | `user_id`, `product_id`, `jumlah` | users 1:M, products 1:M |
| `audit_logs` | `user_id`, `aksi`, `target_tipe`, `target_id`, `keterangan`, `ip_address` | users 1:M |
| `masalah_pesanan` | `order_id`, `jenis` (`perlu_refund`, `perlu_admin`, `permintaan_batal`), `status` (`terbuka`, `selesai`), `kunci`, `alasan`, `diajukan_oleh`, `keputusan`, `catatan`, `tanggal_refund`, `diselesaikan_oleh`, `diselesaikan_at` | orders 1:M, users 1:M (pengaju dan admin) |
| `notifikasi` | `user_id`, `kunci`, `judul`, `pesan`, `tautan`, `dibaca_at` | users 1:M |
| `pencairan_dana` (AM-07 (Pencairan Dana), disetujui dosen, 23 Desember 2026) | `business_id`, `diajukan_oleh`, `jumlah`, `nama_bank`, `nomor_rekening` (terenkripsi), `nama_pemilik`, `status` (`diajukan`, `diproses`, `ditransfer`, `ditolak`, `dibatalkan`), `alasan_penolakan`, `tanggal_transfer`, `nomor_referensi`, `bukti_transfer`, `catatan_admin`, `diproses_oleh`, `diselesaikan_oleh`, dan waktu tiap status | businesses 1:M, users 1:M (pengaju dan admin) |
| `nomor_invoice` | `tanggal`, `terakhir` | tidak ada (penghitung nomor per hari) |
| `masyarakat` (hanya kurang di class diagram) | `user_id`, `nama`, `no_telp`, `gender` | users 1:1 |
| `foto_products` (hanya kurang di class diagram) | `product_id`, `foto_produk` | products 1:M |

**Kolom tambahan pada tabel lama**

- `users`: `suspended_at`, `alasan_suspend`, `deleted_at`.
- `alumni_profiles`: `jenjang`, `tahun_masuk`, `alasan_penolakan`, `catatan_internal`, `agreed_at`, `verified_at`, `verified_by`.
- `businesses`: `bentuk_usaha`, `tahun_berdiri`, `jumlah_karyawan`, `slogan`, `provinsi`, `kota_kabupaten`, `kecamatan`, `kode_pos`, `email_bisnis`, `instagram`, `radius_layanan_km`, `nomor_nib`, `file_nib`, `galeri`, `tags`, `foto_sampul`, `jadwal_operasional`, `alasan_penolakan`, `catatan_internal`, `verified_at`, `verified_by`, `suspended_at`, `alasan_suspend`, `deleted_at`.
- `products`: `is_active`, `deleted_at`.
- `business_reports`: `catatan_admin`, `handled_by`, `handled_at`, dan status `investigasi`.

## D. Pesanan dan pembayaran

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 32 | 4.3.3 Tabel 4.3 (langkah "Menerima Pesanan" dan "Pengambilan atau Pengiriman"), 4.6.3 dan Gambar 4.9 | Pickup atau jasa kirim dipilih **setelah** membayar dan menunggu konfirmasi alumni | Pembeli memilih **ambil di tempat** atau **kurir** saat checkout. Alamat 10 sampai 500 karakter wajib untuk kurir | Penjual langsung tahu cara menyerahkan barang, tanpa menunggu balasan. |
| 33 | 4.3.3, 6.1.e, 6.2.e (belum ada) | Ongkos kirim tidak disebut | Ongkir disepakati pembeli dan penjual lewat WhatsApp, dan **tidak termasuk** `total_bayar`. Keterangan ini tampil di checkout dan detail pesanan | Aplikasi tidak terhubung dengan jasa kirim. |
| 34 | 4.3.3, 4.4.3 (belum ada) | Keranjang tidak punya batasan usaha | Satu keranjang hanya untuk satu usaha. Jika pembeli menambah produk usaha lain, aplikasi menawarkan mengganti isi keranjang | Satu pembayaran harus menuju satu penjual dan satu pesanan. |
| 35 | 6.1.e, 6.2.e (belum ada) | Tidak ada batas waktu bayar | Batas bayar 24 jam sejak pesanan dibuat. Setelah itu pesanan kedaluwarsa | Stok tidak boleh tertahan oleh pesanan yang tidak dibayar. |
| 36 | 6.2.e butir 1 | Hanya memeriksa ketersediaan produk | Stok berkurang saat pesanan dibuat, dan kembali saat pesanan kedaluwarsa atau dibatalkan | Mencegah dua pembeli memesan stok terakhir yang sama. |
| 37 | 6.2.e butir 2 | `jumlah_terpakai` voucher bertambah saat settlement | **Tetap**, tambahkan: pesanan yang masih menunggu pembayaran ikut memesan kuota voucher | Tanpa ini, kuota bisa terpakai melebihi batas. |
| 38 | 4.3.3 Tabel 4.3, 4.6.3 | Status hanya "sedang disiapkan" dan "selesai (Done)" | Baru, Diproses, Siap Diambil (pickup) atau Dikirim (kurir), Selesai, dan Dibatalkan. Penjual hanya melihat pesanan yang sudah lunas | Alur lengkap yang dipakai penjual dan pembeli. |
| 39 | 4.3.3, 4.6.3, 6.2.e (belum ada) | Pembatalan pesanan lunas tidak diatur | Penjual mengajukan pembatalan beserta alasannya, admin menyetujui atau menolak. Jika disetujui, stok kembali dan pesanan masuk daftar Perlu Refund. Selama menunggu keputusan, pesanan tidak bisa diproses | Uang sudah diterima, jadi keputusan sepihak penjual tidak cukup. |
| 40 | Sama dengan baris 39 | Refund tidak diatur | Admin mengembalikan dana secara manual di luar aplikasi, lalu mencatat tanggal dan catatannya. Pembeli melihat catatan itu | Refund otomatis tidak termasuk lingkup Sprint 3. |
| 41 | Sama dengan baris 39 | Pembayaran yang masuk terlambat tidak diatur | Pembayaran setelah kedaluwarsa diterima jika usaha masih aktif dan stok masih ada. Jika tidak, atau jika pesanan sudah dibatalkan, masuk daftar Perlu Refund. Nominal yang berbeda ditandai untuk diperiksa admin | Uang yang sudah masuk tidak boleh hilang tanpa catatan. |
| 42 | 5.1.2.1 butir f | Status diperbarui lewat webhook, maksimal 5 detik | Tambahkan tombol **Cek Status Pembayaran** sebagai cadangan | Webhook bisa terlambat atau gagal. Target 5 detik belum pernah diukur dengan webhook asli. |
| 43 | 4.3.3 Tabel 4.3, Pre-condition | Pengguna terhubung internet dan membuka website | Tambahkan: pengguna sudah login | Keranjang dan pesanan terikat pada akun. Gambar 4.1 juga sudah menghubungkan Pembayaran dengan Login. |

## E. Admin, hak akses, dan kode fitur

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 44 | 4.2 (teks) dan Gambar 4.1 | Teks menyebut "Menghapus Data Alumni atau Usaha", gambar menyebut "Suspend Data Alumni/Usaha" | Tulis dua use case terpisah: **Suspend** (sementara, bisa diaktifkan lagi) dan **Hapus** (permanen bagi pengguna, tidak ada tombol untuk mengembalikan) | Keduanya berbeda akibatnya. Dokumen Konsep juga membedakannya pada fitur Manajemen Data Terpusat. |
| 45 | 4.1.c butir 3, 6.2.g (belum ada) | Akibat suspend pada pesanan tidak diatur | Suspend membatalkan pesanan yang belum dibayar. Pesanan yang sudah lunas tetap harus diselesaikan, dan admin yang memprosesnya | Pembeli yang sudah membayar tidak boleh dirugikan. |
| 46 | 4.1.b butir 3, 4.1.c butir 3, 6.2.c, 6.2.g (belum ada) | Syarat hapus tidak diatur | Usaha atau akun tidak bisa dihapus selama ada pesanan aktif: belum dibayar, lunas tetapi belum selesai, atau masih punya masalah terbuka | Menjaga pembayaran dan riwayat pesanan. |
| 47 | 2.3 Tabel 2.1 dan 4.1, dibandingkan dengan dokumen Konsep | Kode AM berbeda antardokumen (lihat tabel di bawah) | Pakai kode SRS sebagai acuan, lalu perbarui dokumen Konsep | SRS dan Perencanaan Sprint sudah sama. Hanya Konsep yang berbeda. |
| 48 | 4.2 (teks), Gambar 4.1, Tabel 2.1, Tabel 2.2, 4.1.a, dan 4.1.b | Use case memberi akses Forum B2B kepada Masyarakat, bagian lain hanya kepada Alumni | **Disetujui dosen, 23 Desember 2026.** Alumni terverifikasi bisa membaca dan menulis. Masyarakat yang sudah login hanya bisa membaca. Tamu tidak bisa membuka forum. Garis Masyarakat ke Forum pada Gambar 4.1 **tetap ada**, tetapi hanya untuk membaca (rincian di bawah) | Forum tetap menjadi ruang diskusi antar-alumni, dan akses Masyarakat di use case tetap berlaku. |
| 49 | 4.2 (teks) | "memiliki 16 use case" | 20 use case sesuai Gambar 4.1 saat ini (termasuk Login), lalu sesuaikan setelah baris 44 | Jumlah di teks tidak sama dengan gambar. |
| 50 | 4.1.a, 4.1.b, Tabel 2.1 (belum ada) | Pengelolaan produk, voucher, dan pesanan masuk tidak punya kode AM | Masukkan Katalog Produk dan Voucher ke AM-09, serta Pesanan Masuk ke AM-07 (penjual menyiapkan pesanan yang sudah dibayar), atau beri kode baru | Perencanaan Sprint 3 mengerjakannya, tetapi tabel fitur tidak menyebut produk dan voucher. |
| 62 | Tabel 2.1, Tabel 2.2, 4.1.b, 4.1.c (belum ada) | Penerusan dana ke penjual tidak disebut | **Disetujui dosen, 23 Desember 2026**, dengan kode AM-18. Digabung ke **AM-07 (Pencairan Dana)** oleh tim, 29 Desember 2026 (riwayat dan rincian di bawah) | Semua pembayaran masuk ke satu akun Midtrans pengelola, jadi harus ada cara penjual menerima uangnya. |

**AM-12 Forum B2B (sudah dibuat di Sprint 4, akses utamanya disetujui dosen, 23 Desember 2026)**

| Bagian SRS | Isi yang disesuaikan |
|---|---|
| Tabel 2.1 | AM-12 tetap di Alumni Amikom sebagai "Forum Jejaring B2B Alumni (membaca dan menulis)". Tambahkan baris Masyarakat Umum: AM-12, "Forum Jejaring B2B Alumni (hanya membaca, wajib login)" |
| Tabel 2.2 | Hak akses Masyarakat Umum: tambahkan "membaca forum jejaring B2B setelah login". Hak akses Alumni Amikom: "forum jejaring B2B" menjadi "membaca dan menulis di forum jejaring B2B setelah terverifikasi" |
| 4.1.a | Tambahkan butir 8: "Membaca forum B2B setelah login, tanpa menulis (AM-12)" |
| 4.1.b butir 5 | "Berdiskusi di forum B2B (AM-12)" menjadi "Membaca dan menulis di forum B2B setelah terverifikasi (AM-12)" |
| 4.2 (teks) dan Gambar 4.1 | Garis Masyarakat ke Forum tetap ada. Tegaskan bahwa Masyarakat hanya membaca, dan hanya Alumni terverifikasi yang menulis |
| Alumni belum terverifikasi | **Keputusan tim, 23 Desember 2026.** Alumni yang belum disetujui atau ditolak hanya bisa membaca, sama seperti Masyarakat |
| Use case Admin, 4.1.c | **Keputusan tim, 23 Desember 2026.** Admin bisa membaca forum dan menghapus postingan dengan alasan wajib, tetapi tidak bisa menulis atau mengubah. Penghapusan masuk audit log, dan penulis mendapat notifikasi beserta alasannya |
| Validasi 6.1.g | Batas SRS dipakai apa adanya: judul 5 sampai 200 karakter, kategori dari daftar, isi 20 sampai 5.000 karakter. Tambahkan: panjang dihitung setelah spasi di awal dan akhir dibuang, dan kata terlarang ditolak seperti di ulasan |
| Anti-spam (6.2, belum ada) | Maksimal 5 postingan per jam per akun. Postingan dengan judul dan isi yang sama persis dari akun yang sama ditolak selama 24 jam. Postingan yang sudah dihapus tetap dihitung |
| Data penulis | Tampil: nama, prodi, tahun masuk, dan usaha yang sudah disetujui. Tidak tampil: NIM, email, dan nomor WhatsApp pribadi |
| Suspend dan hapus akun | Postingan akun yang disuspend atau dihapus hanya dilihat admin, dan tampil lagi jika akunnya diaktifkan |
| ERD dan class diagram | `b2b_forums` mendapat kolom `deleted_at` (*soft delete*) |

**Lupa kata sandi (sudah dibuat di Sprint 4, 23 Desember 2026)**

Class diagram sudah memuat `resetPassword()` di `users`, tetapi SRS tidak mengatur alurnya. Tambahkan ke 4.1, 6.1.b, dan 6.2.b:

| Bagian | Aturan |
|---|---|
| Alur | Pengguna mengisi email, membuka tautan dari email, membuat kata sandi baru, lalu masuk lagi. Tidak masuk otomatis |
| Kerahasiaan akun | Jawabannya selalu sama, baik email terdaftar maupun tidak. Akun yang disuspend atau dihapus tidak dikirimi email |
| Token | Acak, disimpan sebagai hash, berlaku 60 menit, dan sekali pakai. Permintaan baru membatalkan token lama. Token salah, kedaluwarsa, dan sudah dipakai menampilkan pesan yang sama |
| Batas | Satu email per menit per akun. Per alamat IP, 10 permintaan tautan dan 10 percobaan menyimpan per 15 menit |
| Kata sandi baru | Aturannya sama dengan pendaftaran (6.1.a butir 2), dengan konfirmasi |
| Setelah berhasil | Semua sesi keluar, "ingat saya" tidak berlaku lagi, kunci 15 menit (6.2.b butir 3) dibuka, dan pengguna dikirimi email pemberitahuan tanpa kata sandi |
| Status akun | Diperiksa lagi saat kata sandi disimpan |
| Basis data | Tabel `password_reset_tokens`: `email`, `token` (hash), `created_at` |

**AM-13 Dashboard Statistik Usaha (sudah dibuat di Sprint 4, 23 Desember 2026)**

SRS hanya menyebut nama fiturnya. Definisi berikut perlu ditambahkan ke 4.1.b butir 6 dan 6.2.

| Bagian | Definisi |
|---|---|
| Hak akses | Alumni, hanya untuk usahanya sendiri, termasuk yang disuspend. Bisa memilih satu usaha atau semua usahanya |
| Rentang | 7 hari, 30 hari (bawaan), 6 bulan, dan 12 bulan, termasuk hari ini atau bulan ini. Waktu mengikuti Asia/Jakarta |
| Interaksi | Kunjungan profil, klik rute, dan klik kontak. Masing-masing dihitung sekali per sesi per usaha. Kunjungan dan klik pemilik dan admin tidak dihitung |
| Pembanding | Periode tepat sebelumnya dengan jumlah hari yang sama. Jika nilainya nol, tampil "Belum ada pembanding" |
| Pesanan yang dihitung | Lunas, tidak dibatalkan, dan dananya tidak ditarik bank (sama dengan aturan AM-07 (Pencairan Dana)). Tanggalnya memakai waktu pesanan dibuat |
| Nilai penjualan | Jumlah `total_bayar`, yaitu setelah diskon voucher. Berbeda dari saldo, karena memuat pesanan yang belum selesai atau masih dalam masa tunggu |
| Ringkasan lain | Jumlah pesanan, rata-rata per pesanan, pesanan selesai, pesanan yang masih diproses, dan total diskon voucher |
| Produk terlaris | Lima produk dengan jumlah barang terbanyak, dengan nama saat dipesan. Produk yang sudah dihapus tetap terhitung |
| Ulasan | Rata-rata, jumlah, dan sebaran bintang 1 sampai 5 dari semua ulasan, tanpa batas rentang |
| Privasi | Nama dan kontak pembeli tidak ditampilkan |

**AM-07 (Pencairan Dana) (sudah dibuat, disetujui dosen, 23 Desember 2026)**

Riwayat kode:

| Tanggal | Kejadian |
|---|---|
| 23 Desember 2026 | Dosen menyetujui fitur Pencairan Dana dengan kode **AM-18** |
| 29 Desember 2026 | Tim menggabungkan AM-18 ke **AM-07**, karena pencairan adalah lanjutan pembayaran: pembeli membayar lewat Midtrans, lalu dananya diteruskan ke penjual. Penggabungan kode ini belum disetujui dosen. Cara kerja aplikasi, tabel `pencairan_dana`, dan alamat halaman tidak berubah |

Usulan penyesuaian tabel dan use case (belum disetujui dosen):

| Bagian SRS | Isi sekarang | Usulan |
|---|---|---|
| Tabel 2.1, Masyarakat Umum | AM-07 "Integrasi Pembayaran API Gateway" | Tetap: AM-07 "Integrasi Pembayaran API Gateway", yaitu membayar pesanan |
| Tabel 2.1, Alumni Amikom | AM-07 tidak ada | Tambahkan AM-07 "Pencairan Dana: melihat saldo dan mengajukan pencairan" |
| Tabel 2.1, Admin | AM-07 tidak ada | Tambahkan AM-07 "Pencairan Dana: memproses pencairan" |
| Tabel 2.2, Masyarakat Umum | "Akses peta interaktif, fitur pencarian, detail usaha, rating, report, dan pembayaran." | Kata "pembayaran" tetap |
| Tabel 2.2, Alumni Amikom | "Akses CRUD data usaha milik pribadi, dashboard statistik, dan forum jejaring B2B." | Tambahkan "melihat saldo dan mengajukan pencairan dana usahanya sendiri" |
| Tabel 2.2, Admin | "Akses penuh ke panel verifikasi, laporan, suspen akun, dan statistik global." | Tambahkan "memproses pencairan dana" |
| 4.1.b | Butir 1 sampai 6 | Tambahkan butir 7: "Melihat saldo dan mengajukan pencairan dana (AM-07)" |
| 4.1.c | Butir 1 sampai 4 | Tambahkan butir 5: "Memproses pencairan dana (AM-07)" |
| 4.2 dan Gambar 4.1 | Use case Pembayaran hanya untuk pembeli | Use case Pembayaran tetap. Tambahkan use case pencairan di baris Alumni dan Admin di bawah, dan hubungkan semuanya dengan Login. Jumlah use case di baris 49 ikut disesuaikan |

Rincian:

| Bagian SRS | Isi yang ditambahkan |
|---|---|
| Use case Alumni | Melihat Saldo, Mengajukan Pencairan, Membatalkan Pencairan, dan Melihat Riwayat Pencairan |
| Use case Admin | Memproses Pencairan, Menolak Pencairan, dan Mencatat Transfer |
| Alur | Diajukan, lalu Diproses, lalu Ditransfer. Admin bisa menolak dari Diajukan atau Diproses. Alumni hanya bisa membatalkan dari Diajukan. Ditransfer, Ditolak, dan Dibatalkan adalah status akhir |
| Pesanan yang masuk saldo | Lunas, selesai lebih dari 3 hari, tidak sedang ditinjau admin atau diajukan pembatalannya, dan dananya tidak ditarik bank. Nilainya `total_bayar` |
| Saldo tersedia | Nilai pesanan di atas dikurangi pencairan yang diajukan, diproses, dan ditransfer. Dihitung dari data setiap kali, tidak disimpan |
| Aturan pengajuan | Minimal Rp 50.000 kecuali menarik seluruh saldo; satu pengajuan aktif per usaha; tidak bisa jika usaha atau akun disuspend, atau saldo negatif |
| Validasi pengajuan (6.1) | Jumlah berupa rupiah bulat; bank dipilih dari daftar atau diketik; nomor rekening 5 sampai 30 digit angka; nama pemilik tanpa angka; kata sandi akun wajib benar, dan 5 kali salah mengunci pengajuan selama 15 menit |
| Validasi admin (6.2) | Alasan penolakan wajib. Menolak yang sudah Diproses wajib disertai pernyataan bahwa uangnya belum ditransfer. Tanggal transfer tidak di masa depan dan tidak sebelum pengajuan. Nomor referensi wajib dan tidak boleh berisi nomor rekening tujuan. Nomor rekening yang diketik di alasan atau catatan disamarkan sebelum disimpan. Bukti opsional PDF/JPG/JPEG/PNG maksimal 2 MB |
| Biaya | Biaya Midtrans dan biaya transfer ditanggung pengelola. Penjual menerima jumlah yang diajukan secara utuh, dan pembeli tidak dikenai biaya tambahan |
| Setelah Diproses | Jika saldo turun atau usaha disuspend, transfer tetap bisa dicatat, tetapi admin harus mengonfirmasi peringatannya |
| Syarat hapus (melengkapi baris 46) | Usaha dan akun tidak bisa dihapus selama saldo belum nol, ada dana belum selesai, dalam masa tunggu, atau ditinjau admin, atau ada pencairan aktif. Dana yang ditarik bank dan pesanan tanpa tanggal selesai tidak menghalangi |
| Keamanan | Nomor rekening dan bukti transfer dienkripsi (AES-256). Nomor lengkap hanya dilihat admin selama Diajukan dan Diproses. Semua tindakan masuk audit log tanpa nomor rekening |

**Kode fitur di SRS dan Konsep**

| Fitur | SRS dan Perencanaan | Konsep |
|---|---|---|
| Eksplorasi peta, pencarian, detail, rute, ulasan, laporan | AM-01 sampai AM-06 | AM-01 sampai AM-06 |
| Integrasi pembayaran, termasuk Pencairan Dana | AM-07 | AM-17 (tanpa Pencairan Dana) |
| Tambah, edit, hapus usaha, status verifikasi | AM-08 sampai AM-11 | AM-07 sampai AM-10 |
| Forum B2B | AM-12 | AM-11 |
| Statistik usaha | AM-13 | AM-12 |
| Verifikasi alumni, verifikasi usaha, manajemen data, dashboard admin | AM-14 sampai AM-17 | AM-13 sampai AM-16 |

## F. Salah ketik

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 51 | 4.1 butir c | "Hapus data barang" | "Admin" | Isinya adalah kebutuhan fungsional admin (AM-14 sampai AM-17). |
| 52 | 2.5 butir b | "arsitektur MVS (Model-View-Controller)" | "MVC" | Singkatan salah. |
| 53 | 5.1.1 butir c | "Eksplor Beta" | "Eksplor Peta" | Salah ketik nama menu. |
| 54 | 6.1.e butir 1 | "INV-YYYMMDD-XXXX" | "INV-YYYYMMDD-XXXX" | Tahun empat digit, contoh INV-20261223-0001. |
| 55 | 6.2.d butir 2 | "is_aktif = true" | "is_active = true" | Nama kolom di ERD dan basis data adalah `is_active`. |
| 56 | 4.3.2 (judul), Tabel 4.2, Daftar Isi, Daftar Tabel | "Tambah Data Alumni" | "Tambah Data Usaha Alumni" | Nama use case di tabelnya sudah "Tambah Data Usaha Alumni". |
| 57 | 5.1.2.1 butir f | "rela-time" | "real-time" | Salah ketik. |
| 58 | 5.1.2.3 butir f | "(CRSF)" | "(CSRF)" | Singkatan dari Cross-Site Request Forgery. |
| 59 | 6.2.b butir 3 | "penguncian semetar", "5 kalo" | "penguncian sementara", "5 kali" | Salah ketik. |
| 60 | 6.2.e butir 1 | "sever-side calculation" | "server-side calculation" | Salah ketik. |
| 61 | 2.5 butir c | "Baris data yang digunakan adalah MySQL" | "Basis data" | Salah ketik. |

## G. Selisih dari audit 29 Desember 2026

Ditemukan saat setiap butir SRS dibandingkan dengan aplikasi (`docs/pengujian/KESESUAIAN-SRS.md`). Semua baris di bagian ini masih usulan dan belum disetujui dosen.

**Berbeda dengan SRS**

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 63 | 4.5.1 Gambar 4.5, B2B_Forums | Tidak memuat kategori | Tambahkan `kategori_post` | Sudah ada di class diagram dan 6.1.g butir 2. |
| 64 | Gambar 4.5 dan 4.6, Business_Categories | Hanya `nama_kategori` dan `icon_marker` | Tambahkan `slug` dan `deskripsi` | `slug` dipakai di alamat dan filter peta. |
| 65 | 4.5.2 Gambar 4.6, semua tabel | `id` dan kunci tamu bertipe INT | BIGINT UNSIGNED | Tipe bawaan Laravel. |
| 66 | 4.5.2 Gambar 4.6, `users` dan `businesses` | Tidak memuat `status_verifikasi` dan `logo_bisnis` | Tambahkan keduanya | Sudah ada di ERD dan basis data. |
| 67 | 4.5.2 Gambar 4.6, `reviews` | `komentar` bertipe TEXT | VARCHAR(500) | Sesuai batas 500 karakter di 6.1.f butir 2. |
| 68 | 4.5.2 Gambar 4.6, `business_reports` | Alasan: tutup, pindah_lokasi, penipuan, lainnya | Tambahkan `klaim_palsu`, `alamat_fiktif`, dan `konten_melanggar` | Admin bisa memilah laporan lebih tepat. |
| 69 | 6.1.f butir 2 | Komentar ulasan maksimal 500 karakter, tanpa batas minimal | Tambahkan: minimal 10 karakter dan tanpa tautan | Mengurangi ulasan kosong dan spam. |
| 70 | 6.2.c butir 2 | Kategori harus "sudah aktif" | Kategori harus ada di basis data | Kategori tidak punya status aktif. |
| 71 | 6.1.a butir 7, 6.1.e butir 3 | Nomor diawali 08 atau 62 | Tambahkan: spasi, tanda hubung, dan `+62` boleh diketik lalu dirapikan. Nomor yang diawali 8 dihitung sebagai 62. Jumlah digit dihitung sebelum diubah ke `62` | Formulir sudah menampilkan +62. Aturan 08/62 dan 10 sampai 15 digit tidak berubah. |

**Ada di aplikasi, tidak ada di SRS**

| No | Bagian SRS | Isi sekarang | Usulan revisi | Alasan |
|---|---|---|---|---|
| 72 | 4.1.a (belum ada) | Tidak disebut | Halaman Direktori, daftar usaha tanpa peta | Pilihan bagi pengguna yang petanya tidak bisa dimuat. |
| 73 | 6.2.c (belum ada) | Tidak disebut | Usaha terverifikasi kembali menunggu jika nama, titik peta, atau NIB diubah | Data yang sudah diperiksa admin tidak bisa diganti diam-diam. |
| 74 | 4.1.c butir 1 dan 2 (belum ada) | Tidak disebut | Pesan WhatsApp saat alumni atau usaha disetujui atau ditolak | Pendaftar tidak perlu terus memeriksa aplikasi. |
| 75 | 4.1.c butir 1 dan 2 (belum ada) | Tidak disebut | Admin bisa menyetujui beberapa alumni atau usaha sekaligus | Mempercepat pemeriksaan. |
| 76 | 6.2.a butir 4 (belum ada) | Tidak disebut | Alumni yang ditolak bisa mengunggah ulang ijazah | Tidak perlu membuat akun baru. |
| 77 | 4.1.c (belum ada) | Tidak disebut | Halaman Audit Log untuk admin | Melengkapi tabel `audit_logs` di baris 16. |
| 78 | 6.1.c, 6.1.d (belum ada) | Tidak disebut | Deskripsi usaha 30 sampai 2.000 karakter; logo dan galeri maksimal 2 MB; galeri maksimal 4 foto; foto produk maksimal 5 berkas, masing-masing 2 MB; stok maksimal 1.000.000; isi laporan 10 sampai 1.000 karakter | Setiap isian butuh batas. |
| 79 | 4.1.a (belum ada) | Tidak disebut | Halaman Syarat & Ketentuan dan Kebijakan Privasi | Disetujui pengguna saat mendaftar. |
| 80 | 6.1.c (belum ada) | Aturan kontak bisnis usaha tidak disebut | Sama dengan nomor WhatsApp di 6.1.a butir 7 dan baris 71: angka, diawali 08 atau 62, 10 sampai 15 digit. Boleh kosong selama masih draft | Kontak ini dipakai tombol WhatsApp, jadi nomornya harus bisa dihubungi. |

**Pertanyaan untuk dosen**

Ketiganya ada di class diagram (Gambar 4.6), tetapi tidak punya kode fitur atau use case. Belum dibuat sampai ada jawaban.

| Metode | Keadaan sekarang | Pertanyaan |
|---|---|---|
| `updateProfile()` di `users` | Pengguna tidak bisa mengubah profilnya sendiri. Admin bisa mengubah data alumni | Apakah halaman ubah profil perlu dibuat? |
| `addCategory()`, `updateCategory()`, `deleteCategory()` di `business_categories` | Enam kategori diisi saat pemasangan | Apakah admin perlu halaman kelola kategori? |
| `getGlobalHeatmapData()` di `business_analytics` | Dashboard admin hanya menampilkan sebaran usaha per klaster | Apakah peta panas diperlukan? |

**Keputusan tim, 29 Desember 2026, belum disetujui dosen**

| Hal | Dasar | Keadaan |
|---|---|---|
| Halaman detail produk, dibuka dari halaman usaha, keranjang, dan pesanan | Use case Katalog Produk (4.2, 4.3.3) | Selesai di L3 |
| Tombol WhatsApp di forum, memakai kontak bisnis usaha. Semua pembaca bisa memakainya, kecuali penulisnya sendiri | AM-12 dan AM-03 | Selesai di L2 |
| Penanda status postingan forum: Terbuka, Sudah Bermitra, atau Selesai. Hanya penulis yang bisa mengubahnya. Menambah kolom `status_post` di `b2b_forums` (ERD dan class diagram) | Tidak ada di SRS | Selesai di L2. Dibuat sebagai commit terpisah supaya mudah dilepas |
| Admin bisa menghapus ulasan (`deleteReview()`) dengan alasan wajib. Isi ulasan disimpan di Audit Log | Class diagram (Gambar 4.6) | Selesai di L2 |

## Keterbatasan sistem

- **Pencairan dana ditransfer manual.** Admin mentransfer lewat bank di luar aplikasi, lalu mencatatnya. Aplikasi tidak mencocokkannya dengan mutasi bank, jadi catatan yang salah tidak terdeteksi otomatis.
- **Biaya Midtrans dan biaya transfer ditanggung pengelola** untuk versi ini. Biaya itu tidak dibebankan ke pembeli, karena PBI 23/6/PBI/2021 pasal 52 melarang penyedia barang atau jasa mengenakan biaya tambahan (*surcharge*) kepada pengguna jasa.
- **`partial_refund` mengeluarkan seluruh nilai pesanan dari saldo**, termasuk bagian yang tidak dikembalikan ke pembeli.
- **Saldo negatif hanya bisa tertutup oleh penjualan berikutnya.** Ini terjadi jika bank menarik dana yang sudah dicairkan. Penagihan ke penjual dilakukan di luar aplikasi.
- **Pesanan selesai tanpa tanggal selesai tidak bisa dicairkan.** Ini hanya terjadi pada data lama, dan jumlahnya tampil di halaman admin.
- **Refund dilakukan di luar aplikasi.** Aplikasi hanya mencatat keputusan, tanggal, dan catatan refund.
- **Admin hanya menerima notifikasi di aplikasi.** Akun admin tidak menyimpan nomor WhatsApp.
- **WhatsApp sungguhan belum diuji.** Pengiriman lewat Fonnte hanya diuji dengan jawaban tiruan.
- **Webhook asli baru diuji di mode sandbox.** Diuji pengembang lewat tunnel, 23 Desember 2026, berhasil. Refund dan *chargeback* asli dari Midtrans belum diuji.
- **Belum pernah memakai pembayaran sungguhan.** Mode produksi Midtrans belum dicoba.
- **Batas bayar bergantung pada scheduler.** Jika scheduler mati, pesanan kedaluwarsa baru dibatalkan saat halaman terkait dibuka.
- **Kinerja baru diukur di laptop, bukan di hosting.** Dengan 100 usaha, 1.000 produk, dan 1.000 pesanan, semua halaman yang diukur di bawah 3 detik dan pencarian di bawah 1,5 detik. Pada simulasi internet 1 Mbps, kunjungan pertama ke beranda, peta, dan detail usaha melewati 3 detik. Dengan kompresi gzip hanya peta yang masih melewatinya (3,4 detik). Angkanya ada di `docs/pengujian/BLACKBOX.md`. Setelah perbaikan 29 Desember 2026, peta dengan gzip turun menjadi 2,3 detik, dan tanpa kompresi masih 4,8 detik. Webhook 5 detik dan ketersediaan 99% (5.1.2.1) belum diukur.
- **Belum dipasang di hosting.** HTTPS (3.4 butir a dan 5.1.2.3 butir b) baru bisa dipenuhi setelah itu.
- **Verifikasi alumni masih manual.** Admin DAK memeriksa ijazah atau SKL satu per satu. Aplikasi tidak terhubung dengan data kampus.
- **Cadangan lama bisa memuat berkas yang belum terenkripsi.** Semua ijazah di penyimpanan aplikasi sudah terenkripsi sejak 23 Desember 2026, dan unggahan baru langsung dienkripsi. Salinan yang dibuat sebelum itu harus dijaga atau dihapus secara terpisah.
- **Berkas terenkripsi bergantung pada `APP_KEY`.** Jika kunci itu hilang, ijazah, NIB, dan bukti transfer tidak bisa dibuka lagi.
- **Nomor rekening juga bergantung pada `APP_KEY`.** Jika kunci berubah tanpa `APP_PREVIOUS_KEYS`, nomornya tampil sebagai "tidak bisa dibaca". Pengajuan itu hanya bisa ditolak, lalu diajukan ulang.
- **Email sungguhan baru diuji manual oleh pengembang.** Pada 23 Desember 2026, lupa kata sandi dicoba dengan Gmail: email masuk dan kata sandi berhasil diganti. Uji otomatisnya memakai email tiruan, dan pengiriman dari hosting belum diuji.
- **Halaman pendaftaran masih memberi tahu jika email sudah terdaftar** (6.2.a). Halaman lupa kata sandi tidak membocorkannya.
- **UAT belum dilaksanakan.** Formulirnya sudah ada di `docs/pengujian/UAT.md` dan masih kosong.
- **Syarat & Ketentuan dan Kebijakan Privasi masih draf.** Keduanya menunggu persetujuan pengelola, dan kontak, tanggal berlaku, serta lama penyimpanan data masih kosong.

## Hasil Sprint 4

| Bagian | Keadaan |
|---|---|
| Forum B2B (AM-12) | Selesai |
| Dashboard Statistik Usaha (AM-13) | Selesai |
| Lupa kata sandi | Selesai. Gmail sungguhan diuji manual oleh pengembang, 23 Desember 2026 |
| Blackbox testing | Selesai, hasilnya di `docs/pengujian/BLACKBOX.md` |
| Panduan PDF (SRS 2.6 butir a) | Selesai. `docs/PANDUAN-PENGGUNA.pdf` untuk semua peran, dan versi tanpa bagian Admin bisa diunduh dari Pusat Bantuan |
| UAT bersama pengguna | Formulir siap, pelaksanaannya belum |
| Hosting | Belum. Daftar periksanya ada di `CATATAN.md` |

## Yang masih `[ISI]`

Diisi oleh pengelola, di folder `resources/views/statis/`.

| Halaman | Yang kosong |
|---|---|
| Syarat & Ketentuan (`syarat.blade.php`) | Tanggal berlaku, nama pengelola, dan kontak |
| Kebijakan Privasi (`privasi.blade.php`) | Tanggal berlaku, nama pengelola data, lama penyimpanan data, dan kontak permintaan data |
| Pusat Bantuan (`bantuan.blade.php`) | Kontak pengelola |

## Pengembangan lanjutan

- Validasi NIM ke data kampus. Butuh izin DAK, jadi belum dijadwalkan.
- Kolom balasan di Forum B2B. SRS tidak mengaturnya, jadi pembaca menghubungi penulis lewat WhatsApp bisnis atau halaman usahanya.
- Potongan biaya dari penjual saat pencairan. Untuk versi ini semua biaya ditanggung pengelola.
