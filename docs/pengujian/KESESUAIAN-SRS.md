# Kesesuaian Aplikasi dengan SRS

Perbandingan setiap butir bab 2 sampai 6 di `26.22.2590_Dokumen Software Requirement Specification.pdf` dengan aplikasi pada 29 Desember 2026. Diperiksa pertama kali pada commit `8b4b7aa` (L0), lalu butir yang berubah diperbarui setelah perbaikan L1, L2, dan L3. Di L4 semua fitur diuji lagi, dan tidak ada butir yang berubah status. Buktinya diambil dari kode, skema database, dan percobaan langsung. `REVISI-SRS.md` dan `BLACKBOX.md` tidak dipakai sebagai bukti kesesuaian, kecuali BLACKBOX nomor 35 untuk waktu webhook.

## Ringkasan

| Status | Arti | Jumlah butir |
|---|---|---|
| 1 | Sesuai | 124 |
| 2 | Berbeda, disetujui dosen | 8 |
| 3 | Berbeda, sudah diusulkan tetapi belum disetujui | 53 |
| 4 | Berbeda, belum tercatat | 0 |
| 5 | Belum ada | 3 |
| 6 | Belum bisa dibuktikan | 10 |
| 7 | Ada di aplikasi, tetapi tidak ada di SRS | 9 |
| | **Jumlah** | **207** |

Status 2 hanya untuk yang bertanda "Disetujui dosen" di `REVISI-SRS.md`. Satu butir SRS bisa punya beberapa baris jika isinya berbeda status.

## Cara memeriksa

- **Uji batas:** 189 nilai dikirim ke aplikasi, tepat di batas dan satu langkah di luarnya. 171 hasilnya sama dengan SRS, 18 berbeda. Dijalankan di database sementara (SQLite di memori). Di L0, sebelum perbaikan, 162 sama dan 27 berbeda.
- **Peramban:** Chromium di 1280, 768, dan 390 px dengan `db_alumnimap_uji`.
- **Kinerja:** 100 usaha, 1.000 produk, dan 1.000 pesanan lewat Apache di laptop.
- **Skema:** `information_schema` milik `db_alumnimap`, hanya dibaca.
- Skrip, hasil mentah, dan tangkapan layarnya ada di `backup-alumnimap/uji-L0` (sebelum) dan `uji-L1`, `uji-L2`, `uji-L3`, dan `uji-L4` (sesudah), di luar repositori.

## Bab 2. Deskripsi umum

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 2.3 AM-01 | Eksplorasi peta digital | Halaman pertama `/` dengan pin, pop-up, dan daftar usaha | 1 | `PetaController`, `tampilan.mjs` |
| 2.3 AM-02 | Pencarian dan filter usaha | Kata kunci, klaster, provinsi, unggulan, dan jarak dari GPS | 1 | `peta.js`, tes `PetaTest` |
| 2.3 AM-03 | Detail usaha | `/usaha/{id}` | 1 | `UsahaPublikController@show` |
| 2.3 AM-04 | Navigasi rute | Tombol Rute membuka petunjuk arah Google Maps | 1 | Tombol di pop-up dan detail usaha |
| 2.3 AM-05 | Ulasan dan rating | Satu ulasan per akun per usaha, bisa diubah | 1 | `UsahaPublikController@ulasan` |
| 2.3 AM-06 | Laporan usaha | Formulir di detail usaha, ditindaklanjuti admin | 1 | `Admin\LaporanController` |
| 2.3 AM-07 | Pembayaran lewat payment gateway | Midtrans Snap mode sandbox. Mode produksi belum pernah dicoba | 1 | `PembayaranTest` |
| 2.3 AM-08 | Tambah data usaha | Formulir empat langkah | 1 | `Portal\UsahaController@store` |
| 2.3 AM-09 | Edit data usaha | Ada. Perubahan data penting memicu verifikasi ulang | 1 | `Portal\UsahaController@update` |
| 2.3 AM-10 | Hapus data usaha | Ada, tetapi ditolak selama ada pesanan aktif atau saldo (REVISI baris 46) | 3 | tes `hapus_ditolak_di_semua_jalur_selama_ada_pesanan_aktif` |
| 2.3 AM-11 | Status verifikasi usaha | Status dan alasan penolakan tampil di Usaha Saya | 1 | `StatusVerifikasiTest` |
| 2.3 AM-12 | Forum B2B untuk Alumni | Alumni terverifikasi membaca dan menulis; masyarakat yang login hanya membaca (REVISI baris 48) | 2 | `ForumTest` |
| 2.3 AM-12 | Forum B2B: alumni belum terverifikasi dan admin | Alumni belum terverifikasi hanya membaca; admin membaca dan menghapus. Tercatat sebagai keputusan tim | 3 | REVISI bagian AM-12 |
| 2.3 AM-12 dan AM-03 | Tidak menyebut cara menghubungi penulis | Tombol WhatsApp ke kontak bisnis usaha penulis, tanpa nomor pribadi. Keputusan tim, 29 Desember 2026, belum disetujui dosen | 3 | tes `ForumTampilanTest` |
| 2.3 AM-12 (tidak ada) | Penanda status postingan tidak disebut | Penulis bisa menutup dan membuka postingan. Keputusan tim, 29 Desember 2026, belum disetujui dosen | 3 | tes `StatusPostinganTest` |
| 2.3 AM-13 | Dashboard statistik usaha | Ada. SRS hanya menyebut namanya; definisi angkanya masih usulan | 3 | REVISI bagian AM-13, `StatistikUsahaTest` |
| 2.3 AM-14 | Verifikasi data alumni | Setujui atau tolak dengan alasan | 1 | `VerifikasiAlumniController` |
| 2.3 AM-15 | Verifikasi data usaha | Setujui atau tolak dengan alasan | 1 | `VerifikasiUsahaController` |
| 2.3 AM-16 | Manajemen data terpusat | Lihat, ubah, suspend, aktifkan, dan hapus | 1 | `KelolaDataTest` |
| 2.3 AM-17 | Dashboard ringkasan admin | `/admin` | 1 | `Admin\DashboardController` |
| 2.3 (tidak ada) | Pencairan dana ke penjual tidak disebut | AM-07 (Pencairan Dana). Fiturnya disetujui dosen 23 Desember 2026 dengan kode AM-18, lalu digabung ke AM-07 oleh tim 29 Desember 2026 (REVISI baris 62) | 2 | `PencairanDanaTest` |
| 2.4 Tabel 2.2 | Hak akses Masyarakat, Alumni, dan Admin | Sesuai, dibatasi per peran | 1 | tes `semua_rute_admin_tertutup_untuk_selain_admin` |
| 2.5.a | Fokus pada AM-01 dan AM-07 | Keduanya ada | 1 | Baris AM-01 dan AM-07 |
| 2.5.b | Laravel 12 | Laravel 13.49 (REVISI baris 1) | 3 | `php artisan --version` |
| 2.5.b | Arsitektur MVC | Model, view Blade, dan controller | 1 | Struktur `app/` |
| 2.5.c | MySQL | MySQL 8.4.3 | 1 | `db_alumnimap` |
| 2.5.d | Rute pindah ke Google Maps | Tautan keluar ke Google Maps | 1 | Tombol Rute |
| 2.5.e | Midtrans | Midtrans Snap | 1 | `app/Support/Pembayaran.php` |
| 2.6.a | Panduan format PDF | `docs/PANDUAN-PENGGUNA.pdf` dan versi publik di Pusat Bantuan | 1 | tes `panduan_pdf_bisa_diunduh_dari_pusat_bantuan` |
| 2.6.b | Bantuan online di aplikasi | `/bantuan` | 1 | Rute `bantuan` |

## Bab 3. Kebutuhan eksternal

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 3.1.a | Responsif untuk desktop, tablet, dan HP | Ada. Halaman yang diperiksa tidak bergeser ke samping di 1280, 768, dan 390 px. Menu atas diperiksa dari 360 sampai 1280 px. Diperbaiki di L1 | 1 | `uji-L1/tampilan.mjs` |
| 3.1.b | Antarmuka utama: peta menutup seluruh layar, dengan panel samping | Di 1280 px peta memenuhi layar di samping panel. Di 768 dan 390 px peta langsung terlihat (68% layar), sedangkan filter dan daftar usaha ada di panel buka-tutup. Diperbaiki di L1 | 1 | `uji-L1/panel.mjs`, `foto/sesudah-peta-390.png` |
| 3.1.c | Pin dikategorikan dengan simbol khusus | Enam klaster, masing-masing punya ikon dan warna | 1 | `/peta/data`, `business_categories.icon_marker` |
| 3.1.d | Peta mini dengan penunjuk yang bisa digeser | Ada. Koordinat berubah setelah pin digeser | 1 | `pin.mjs`: -7.7603000 menjadi -7.7611283 |
| 3.2.a | Perangkat klien dengan GPS dan internet | Aplikasi memakai GPS peramban. Belum diuji di HP sungguhan | 6 | Hanya diuji dengan lokasi tiruan di Chromium |
| 3.2.b | Server dual-core, RAM 2 GB, SSD | Belum ada hosting | 6 | - |
| 3.3.a | Kompatibel dengan Google Maps | Leaflet dan OpenStreetMap (REVISI baris 2) | 2 | `resources/js/leaflet-loader.js` |
| 3.3.a | Berjalan di Chrome, Firefox, Edge, dan Safari | Hanya Chromium yang diuji | 6 | Semua skrip uji memakai Chromium |
| 3.3.b | Laravel, git, dan MySQL | Sesuai | 1 | Repositori |
| 3.4.a | HTTPS setelah masuk hosting | Belum ada hosting | 6 | - |
| 3.4.b | Pertukaran data asinkron berupa JSON | `/peta/data` dan pencatatan interaksi memakai JSON | 1 | `PetaController@data` |
| 3.4.c | Kredensial di-hash | Bcrypt | 1 | `users.password` |

## 4.1 dan 4.2. Kebutuhan fungsional dan use case

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 4.1.a | Tujuh kebutuhan Masyarakat (AM-01 sampai AM-07) | Semua ada | 1 | Baris 2.3 |
| 4.1.b | Enam kebutuhan Alumni (AM-08 sampai AM-13) | Semua ada | 1 | Baris 2.3 |
| 4.1.c | Empat kebutuhan Admin (AM-14 sampai AM-17) | Semua ada. Judul "Hapus data barang" salah ketik (REVISI baris 51) | 1 | Baris 2.3 |
| 4.2 | "16 use case" | Gambar 4.1 memuat 20 use case (REVISI baris 49) | 3 | Gambar 4.1 |
| 4.2 Katalog Produk | Masyarakat melihat katalog produk | Katalog tampil di halaman usaha, dan tiap produk punya halaman detail (`/produk/{id}`). SRS tidak menyebut halaman detail secara tegas; ini keputusan tim di REVISI bagian G. Ditambahkan di L3 | 1 | tes `halaman_usaha_menampilkan_semua_produk_aktif_saja`, `TahapL/DetailProdukTest` |
| 4.2 Forum dan List Forum | Masyarakat memakai forum | Hanya membaca, wajib login (REVISI baris 48) | 2 | `ForumTest` |
| 4.2 Menghapus atau Suspend Data | Teks menulis Menghapus, gambar menulis Suspend | Keduanya ada dan terpisah (REVISI baris 44) | 3 | `ManajemenDataController` |
| 4.2 Melihat Data | Admin melihat data alumni dan usaha | `/admin/data` | 1 | `KelolaDataTest` |
| 4.2 Login | Use case Login | `/masuk` | 1 | `KunciLoginTest` |

## 4.3 dan 4.4. Deskripsi use case dan activity diagram

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 4.3.1 langkah 1, 4.4.1, Gambar 4.2 dan 4.4 | Halaman pertama adalah peta | `/` membuka peta. Beranda pindah ke `/beranda`, dan `/peta` dialihkan ke `/`. Diperbaiki di L1 | 1 | Tes `TahapL/HalamanPertamaTest` |
| 4.3.1 langkah 2 dan 3 | Cari menurut kategori, kata kunci, atau jarak, lalu tampil daftar | Sesuai | 1 | `tampilan.mjs`: "Kopi Senja" memberi 2 hasil |
| 4.3.1 langkah 4 dan 5 | Detail usaha, lalu beli atau rute | Sesuai | 1 | `usaha/show.blade.php` |
| 4.4.1 dan Gambar 4.2 | Data diambil dari API Maps | Dari server sendiri, `/peta/data` (REVISI baris 3) | 2 | `PetaController@data` |
| 4.3.2 alumni langkah 1 | Setelah login tampil dashboard | Sesuai | 1 | `LoginController`: `dashboardUrl()` |
| 4.3.2 alumni langkah 2 dan 3 | Menu usaha, daftar, lalu formulir tambah | Usaha Saya, lalu Tambah Usaha | 1 | `Portal\UsahaController` |
| 4.3.2 alumni langkah 4 dan 5 | Tersimpan dengan status Menunggu Verifikasi dan masuk antrean admin | Sesuai saat memilih Ajukan Verifikasi | 1 | `FormUsahaTest` |
| 4.3.2 admin | Periksa, setujui, atau tolak. Status tampil di akun alumni | Sesuai | 1 | `StatusVerifikasiTest` |
| 4.3.3 Pre-condition | Cukup membuka website | Keranjang dan checkout wajib login (REVISI baris 43) | 3 | `routes/web.php` |
| 4.3.3 langkah 1 sampai 6 | Cari usaha, lihat katalog, masukkan keranjang | Sesuai, dengan batas satu usaha per keranjang (REVISI baris 34) | 3 | `KeranjangTest` |
| 4.3.3 langkah 7 | Checkout dengan isian kode promo | Sesuai | 1 | `CheckoutTest` |
| 4.3.3 langkah 8 | Pembayaran diproses dan penjual diberi notifikasi | Notifikasi aplikasi dan WhatsApp dibuat setelah lunas. Untuk kurir, isinya nomor pesanan, barang, total, dan permintaan membahas ongkir, tanpa alamat. Diuji dengan Fonnte tiruan, WhatsApp sungguhan belum pernah dikirim | 1 | tes `PesananKurirTest`, `NotifikasiTest` |
| 4.3.3 penjual langkah 2 | Status "sedang disiapkan" | Baru, Diproses, Siap Diambil atau Dikirim, Selesai, Dibatalkan (REVISI baris 38) | 3 | `AlurPesanan` |
| 4.3.3 penjual langkah 3 | Konfirmasi pesanan ke pembeli | Pembeli mendapat notifikasi di setiap perubahan status | 1 | tes `setiap_perubahan_status_memberi_tahu_pembeli_dan_whatsapp` |
| 4.3.3 pembeli langkah 2 | Pickup atau jasa antar dipilih setelah penjual mengonfirmasi | Dipilih saat checkout (REVISI baris 32) | 3 | `CheckoutRequest` |
| 4.3.3 (tidak ada) | Ongkir tidak disebut | Disepakati lewat WhatsApp, di luar total (REVISI baris 33) | 3 | tes `halaman_menjelaskan_ongkir` |
| 4.3.3 (tidak ada) | Pembatalan, refund, dan pembayaran terlambat tidak diatur | Ada alurnya (REVISI baris 39, 40, 41) | 3 | `MasalahPesananTest` |
| 4.4.2, Gambar 4.3 | Alur tambah data usaha | Sama dengan 4.3.2 | 1 | Baris 4.3.2 |
| 4.4.3, Gambar 4.4 | Total dihitung dengan promo, pilih metode bayar, tampil hasil berhasil atau gagal | Sesuai. Metode dipilih di jendela Snap | 1 | `PembayaranTest`, `pesanan/show.blade.php` |

## 4.5.1. ERD (Gambar 4.5) terhadap skema `db_alumnimap`

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| ERD Users | email, password, role, status_akun, status_verifikasi | Semua ada. Ditambah `suspended_at`, `alasan_suspend`, `deleted_at` (REVISI baris 29) | 3 | information_schema |
| ERD Masyarakat | nama, no_telp, gender; 1:1 dengan Users | Sesuai | 1 | information_schema |
| ERD Alumni_Profiles | nim, nama_lengkap, prodi, tahun_lulus, file_ijazah, no_wa; 1:1 dengan Users | Semua ada, ditambah 7 kolom (REVISI baris 29) | 3 | information_schema |
| ERD Alumni_Profiles ke Businesses | 1:M | Sesuai | 1 | FK `businesses.alumni_id` |
| ERD B2B_Forums | judul_post, isi_post; Alumni_Profiles 1:M | Ada, ditambah `deleted_at` yang tercatat. Kolom `kategori_post` ada di class diagram dan 6.1.g, tetapi tidak di ERD (REVISI baris 63) | 3 | information_schema |
| ERD dan class b2b_forums | Tidak memuat status postingan | Ditambah `status_post`: terbuka, bermitra, selesai. Keputusan tim, 29 Desember 2026, belum disetujui dosen (REVISI bagian G) | 3 | information_schema, tes `StatusPostinganTest` |
| ERD Business_Categories | nama_kategori, icon_marker | Ditambah `slug` dan `deskripsi` (REVISI baris 64) | 3 | information_schema |
| ERD Business_Categories ke Businesses | Gambar 1:1, teks 1:M | 1:M (REVISI baris 23) | 3 | FK `businesses.category_id` |
| ERD Businesses | Data usaha, logo, is_featured | Semua ada, ditambah kolom di daftar REVISI baris 29 | 3 | information_schema |
| ERD Business_Analytics | jenis_interaksi; Businesses 1:M | Sesuai | 1 | FK `business_analytics.business_id` |
| ERD Business_Report | Laporan; Businesses 1:M | Sesuai, ditambah status investigasi dan 3 kolom (REVISI baris 29) | 3 | information_schema |
| ERD Promo_Voucher | Kolom voucher; Businesses 1:M | Sesuai | 1 | information_schema |
| ERD Promo_Voucher ke Orders | ID_Voucher ada, garis relasi tidak ada | 1:M (REVISI baris 25) | 3 | FK `orders.voucher_id` |
| ERD Products | Kolom produk; Businesses 1:M | Ditambah `is_active` dan `deleted_at` (REVISI baris 29) | 3 | information_schema |
| ERD Foto_Products | Products 1:M | Sesuai | 1 | FK `foto_products.product_id` |
| ERD Reviews | Terhubung ke Products, tanpa garis ke Users | Terhubung ke Businesses dan Users (REVISI baris 26 dan 27) | 3 | FK `reviews.business_id`, `reviews.user_id` |
| ERD Orders | Tanpa ID_Business | Ditambah `business_id` dan kolom alur pesanan (REVISI baris 18 dan 19) | 3 | FK `orders.business_id` |
| ERD Order_Items | Orders 1:M; Products 1:1 | Products 1:M, ditambah `nama_produk` (REVISI baris 21 dan 24) | 3 | FK `order_items.product_id` |
| ERD Midtrans_Payments | Orders 1:1 | 1:1, ditambah `midtrans_order_id` (REVISI baris 20) | 3 | FK `midtrans_payments.order_id` |
| ERD (tidak ada) | - | Tabel `cart_items`, `audit_logs`, `masalah_pesanan`, `notifikasi`, `nomor_invoice`, `password_reset_tokens` (REVISI baris 16 dan bagian lupa kata sandi) | 3 | information_schema |
| ERD (tidak ada) | - | Tabel `pencairan_dana`, bagian dari AM-07 (Pencairan Dana) | 2 | information_schema |

## 4.5.2. Class diagram (Gambar 4.6) terhadap skema dan kode

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| Class, semua tabel | id dan kunci tamu bertipe INT | `bigint unsigned` (REVISI baris 65) | 3 | information_schema |
| Class users dan businesses | Tidak memuat `status_verifikasi` dan `logo_bisnis` | Kolomnya ada di ERD dan di database (REVISI baris 66) | 3 | information_schema |
| Class users | register, login, logout | Ada | 1 | `Auth\*Controller` |
| Class users | `updateProfile()` | Tidak ada halaman untuk mengubah profil akun sendiri. Hanya admin yang bisa mengubah data alumni. Tidak dibuat; ditanyakan ke dosen (REVISI bagian G) | 5 | `route:list`, 121 rute |
| Class users | `resetPassword()` | Lupa kata sandi lewat email. Alurnya masih usulan | 3 | `LupaKataSandiTest` |
| Class alumni_profiles | Panjang nim 20, nama 150, prodi 100, tahun YEAR | Sama. Nama kolom `no_whatsapp` menjadi `no_wa` (REVISI baris 31) | 3 | information_schema |
| Class alumni_profiles | submitVerification, getVerificationStatus, getOwnedBusinesses | Ada | 1 | `VerifikasiUlangController`, `Portal\UsahaController` |
| Class business_categories | `addCategory()`, `updateCategory()`, `deleteCategory()` | Tidak ada halaman kelola kategori. Enam kategori diisi oleh seeder. Tidak dibuat; ditanyakan ke dosen (REVISI bagian G) | 5 | `route:list` |
| Class business_categories | getAllCategories | Dipakai di peta dan formulir | 1 | `PetaController` |
| Class businesses | DECIMAL(10,8), DECIMAL(11,8), nama 150, kontak 50, link 255 | Sama | 1 | information_schema |
| Class businesses | status pending, approved, rejected | Ditambah `draft` dan `suspended` (REVISI baris 29) | 3 | information_schema |
| Class businesses | create, update, delete, search, getDetail, calculateDistance, getDirectionsLink | Ada. Jarak dihitung di peramban | 1 | `peta.js`, `Portal\UsahaController` |
| Class products | Kolom `stok` dan `foto_produk` | `stock` dan tabel `foto_products` (REVISI baris 17 dan 31) | 3 | information_schema |
| Class products | add, update, delete, checkStock, getProductsByBusiness | Ada | 1 | `ProdukTest`, `CheckoutTest` |
| Class reviews | komentar TEXT | `varchar(500)`. Batas isinya tetap 500 seperti di 6.1.f (REVISI baris 67) | 3 | information_schema |
| Class reviews | addReview, getReviewsByBusiness, calculateAverageRating | Ada | 1 | `UsahaPublikController` |
| Class reviews | `deleteReview()` | Ada, untuk admin saja, dengan alasan, Audit Log, dan notifikasi. Keputusan tim, 29 Desember 2026, belum disetujui dosen | 1 | tes `HapusUlasanTest` |
| Class business_reports | alasan: tutup, pindah_lokasi, penipuan, lainnya | Ditambah `klaim_palsu`, `alamat_fiktif`, `konten_melanggar` (REVISI baris 68) | 3 | information_schema |
| Class business_reports | submitReport, getAllReports, resolveReport | Ada | 1 | `Admin\LaporanController` |
| Class midtrans_payments | Kolom dan generateSnapToken, handleWebhookCallback, checkPaymentStatus | Ada | 1 | `Pembayaran.php`, `MidtransController` |
| Class b2b_forums | judul 200, kategori 4 nilai, isi TEXT; create, list, filter, delete | Ada | 1 | `ForumController` |
| Class business_analytics | logInteraction, getAnalyticsSummary | Ada | 1 | `StatistikController`, `UsahaPublikController@interaksi` |
| Class business_analytics | `getGlobalHeatmapData()` | Tidak ada peta panas. Dashboard admin hanya menampilkan sebaran klaster. Tidak dibuat; ditanyakan ke dosen (REVISI bagian G) | 5 | Tidak ada kata "heatmap" di `app`, `routes`, `resources` |
| Class orders | order_number 50, nama 100, wa 20, status pembayaran 5 nilai | Sama. Kolom tambahannya sudah dihitung di ERD Orders | 1 | information_schema |
| Class orders dan order_items | getOrderDetail, cancelDetail | Ada | 1 | `PesananController` |
| Class promo_vouchers | `tipe_diskon` DECIMAL, `max_potongan`, tanpa `nilai_diskon` | ENUM, `maks_potongan`, dan ada `nilai_diskon` (REVISI baris 30 dan 31) | 3 | information_schema |
| Class promo_vouchers | create, validate, apply, update, deactivate | Ada | 1 | `VoucherTest` |
| Class (tidak ada) | masyarakat dan foto_products | Ada di ERD dan database (REVISI baris 17) | 3 | information_schema |

## 4.6. Sequence diagram

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 4.6.1, Gambar 4.7 | `getApiMaps()` | Data dari `/peta/data` (REVISI baris 3) | 2 | `PetaController@data` |
| 4.6.1, Gambar 4.7 | getUsaha() dan addKeranjang() dengan konfirmasi | Ada | 1 | `KeranjangTest` |
| 4.6.2, Gambar 4.8 | getDataUsaha, saveDataUsaha, statusWaiting, waitingAdminApprove | Ada | 1 | `Portal\UsahaController` |
| 4.6.3, Gambar 4.9 | Promo divalidasi, data dikirim ke Midtrans, hasil sukses atau gagal diberitahukan | Ada | 1 | `PembayaranTest` |
| 4.6.3, Gambar 4.9 | Pilihan jasa kirim atau pickup di tahap akhir | Dipilih saat checkout (REVISI baris 32). Pickup berakhir di status Selesai | 3 | `PesananMasukTest` |

## Bab 5. Kebutuhan non-fungsional

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 5.1.1.a | Pin per kategori dan kartu pop-up saat diklik | Sesuai | 1 | `foto/popup-1280.png` |
| 5.1.1.b | Tata letak menyesuaikan layar tanpa elemen terpotong | Tidak ada elemen keluar layar di 1280, 768, dan 390 px. Diperbaiki di L1 | 1 | `uji-L1/tampilan.mjs` |
| 5.1.1.c | Menu: Eksplor Peta, Katalog Produk, Forum B2B, Voucher Promo, Dashboard Usaha | Nama menu sama dengan SRS. Diperbaiki di L1 | 1 | Tes `TahapL/MenuDanFormTest` |
| 5.1.1.d | Titik lokasi lewat GPS tanpa mengetik koordinat | Tombol "Gunakan lokasi saya" mengisi keduanya | 1 | `pin.mjs` |
| 5.1.1.e | Huruf mudah dibaca dan kontras cukup | Semua teks yang diperiksa minimal 4,5 : 1, dan teks besar 3 : 1 (WCAG AA). Teks di atas gambar atau gradasi tidak ikut diukur. Diperbaiki di L1 | 1 | `uji-L1/tampilan-*.json` |
| 5.1.1.f | Pesan kesalahan jelas untuk formulir, stok, voucher, dan alasan penolakan | Sesuai | 1 | uji batas L1, `TampilanTest` |
| 5.1.2.1.a | Halaman utama dan peta maksimal 3 detik dengan internet standar | Di laptop, 100 usaha: beranda 0,56 detik, peta 1,05 detik (terlama 2,37). Pada 1 Mbps tanpa kompresi: 3,1 dan 5,6 detik. Belum diukur di hosting | 6 | `kinerja.json`, `kinerja-lambat.json` |
| 5.1.2.1.b | Pencarian, filter, dan jarak maksimal 1,5 detik | 0,40 sampai 0,79 detik di laptop dengan 100 usaha | 1 | `kinerja.json` |
| 5.1.2.1.c | Lima kali gagal, akun dikunci 15 menit | Ditolak pada 14 menit 59 detik, diterima pada 15 menit 1 detik | 1 | uji batas L1 |
| 5.1.2.1.d | Ketersediaan 99% | Belum ada hosting | 6 | - |
| 5.1.2.1.e | Peta bisa dibuka kapan saja, login sesuai kebutuhan | Sesuai | 1 | Rute `/` tanpa login |
| 5.1.2.1.f | Status bayar berubah maksimal 5 detik setelah transaksi | Webhook tiruan 0,37 detik. Webhook sandbox asli pernah berhasil, tetapi waktunya tidak diukur | 6 | BLACKBOX nomor 35 |
| 5.1.2.2.a | RAM 2 GB, peramban terbaru, cache 50 MB, dan 1 Mbps | Belum diuji di perangkat dengan spesifikasi itu | 6 | - |
| 5.1.2.2.b | Server SSD 20 GB dengan auto-scaling | Belum ada hosting | 6 | - |
| 5.1.2.3.a | Kata sandi di-hash satu arah | Bcrypt | 1 | `users.password` |
| 5.1.2.3.b | Semua pertukaran data lewat HTTPS | Belum ada hosting | 6 | - |
| 5.1.2.3.b | Google Maps API | Server ubin OpenStreetMap (REVISI baris 4) | 2 | `resources/js/peta.js` |
| 5.1.2.3.c | Hak akses berbasis peran | Masyarakat dan alumni ditolak dari halaman admin, masyarakat ditolak dari portal | 1 | tes `hak_akses_semua_rute`, uji batas L1 |
| 5.1.2.3.d | Bukti kelulusan hanya bisa diakses admin | Sesuai, dan ditambah enkripsi (REVISI baris 9) | 3 | `BerkasPrivatTest` |
| 5.1.2.3.e | Signature SHA-512 webhook diperiksa | Signature salah dibalas 403 tanpa mengubah data | 1 | tes `signature_salah_dibalas_403_tanpa_mengubah_data` |
| 5.1.2.3.f | Perlindungan SQL injection, XSS, dan CSRF | Eloquent, escape Blade, dan token CSRF. Belum diuji pihak luar | 1 | tes `html_dan_skrip_tidak_jalan` |

## 6.1. Ketentuan data

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 6.1.a.1 | Email berformat nama@domain.com | `nama@domain` ditolak, domain harus lengkap. Berlaku juga untuk email bisnis. Diperbaiki di L1 | 1 | tes `TahapL/ValidasiTest` |
| 6.1.a.1 | Email unik dan huruf kecil | Email kembar ditolak. Huruf besar diubah menjadi kecil | 1 | uji batas L1 |
| 6.1.a.2 | Kata sandi 8 sampai 64, empat jenis karakter | 7 ditolak, 8 dan 64 diterima, 65 ditolak. Tanpa salah satu jenis ditolak | 1 | uji batas L1 |
| 6.1.a.3 | NIM 8 sampai 15 karakter, unik | Hanya `NN.NN.NNNN`, 10 karakter (REVISI baris 14). NIM kembar ditolak | 3 | uji batas L1 |
| 6.1.a.4 | Nama huruf dan spasi, maksimal 150 | 150 diterima, 151 ditolak. Titik, koma, apostrof, dan tanda hubung diterima (REVISI baris 6) | 3 | uji batas L1 |
| 6.1.a.5 | Tahun lulus 4 digit, tidak melebihi tahun ini | 2026 diterima, 2027 dan 202 ditolak | 1 | uji batas L1 |
| 6.1.a.6 | Bukti berupa KTP, Ijazah, atau KTM | Hanya ijazah atau SKL (REVISI baris 8) | 3 | `auth/register-alumni.blade.php` |
| 6.1.a.6 | jpg, jpeg, png, pdf, maksimal 2 MB | 2.048 KB diterima, 2.049 KB ditolak. docx dan gif ditolak | 1 | uji batas L1 |
| 6.1.a.7 | WhatsApp diawali 08 atau 62, 10 sampai 15 digit | Diperiksa sebelum diubah ke `62`: hanya angka, awalan 08 atau 62, 10 sampai 15 digit. Huruf ditolak. Diperbaiki di L1. Kemudahan mengetik `+62` dan `8…` diusulkan di REVISI baris 71 | 1 | tes `TahapL/ValidasiTest` |
| 6.1.b.1 | Login dengan email | Email atau NIM (REVISI baris 10) | 3 | uji batas L1 |
| 6.1.b.2 | Kata sandi sesuai yang didaftarkan | Sesuai | 1 | uji batas L1 |
| 6.1.c.1 | Nama usaha 3 sampai 150 karakter | 2 ditolak, 3 dan 150 diterima, 151 ditolak | 1 | uji batas L1 |
| 6.1.c.1 | Nama usaha hanya huruf, angka, spasi, dan tanda baca standar | Emoji serta tanda &lt; dan &gt; ditolak. Diperbaiki di L1 | 1 | tes `TahapL/ValidasiTest` |
| 6.1.c.2 | Kategori dari tabel | Kategori yang tidak ada ditolak | 1 | uji batas L1 |
| 6.1.c.3 | Alamat 10 sampai 500 karakter | 9 ditolak, 10 dan 500 diterima, 501 ditolak | 1 | uji batas L1 |
| 6.1.c.4 | Latitude -90 sampai 90, longitude -180 sampai 180 | Latitude -11 sampai 6, longitude 95 sampai 141 (REVISI baris 11) | 3 | uji batas L1 |
| 6.1.c.5 | Foto sampul jpg, jpeg, png, maksimal 3 MB | 3.072 KB diterima, 3.073 KB, webp, dan pdf ditolak | 1 | uji batas L1 |
| 6.1.d.1 | Nama produk huruf, angka, spasi, maksimal 150 | 150 diterima, 151 dan tanda baca ditolak | 1 | uji batas L1 |
| 6.1.d.2 | Harga minimal 100 | 99 ditolak, 100 diterima | 1 | uji batas L1 |
| 6.1.d.3 | Kode voucher kapital dan angka, 4 sampai 20, unik | 3 dan 21 ditolak, 4 dan 20 diterima. Spasi, tanda hubung, dan kode kembar ditolak. Huruf kecil diubah menjadi kapital | 1 | uji batas L1 |
| 6.1.d.4 | Diskon 1 sampai 100 persen, atau minimal 1.000 | 0 dan 101 ditolak, 1 dan 100 diterima. 999 ditolak, 1.000 diterima | 1 | uji batas L1 |
| 6.1.d.5 | Tanggal berakhir lebih besar dari tanggal mulai | Waktu yang sama ditolak, selisih satu menit diterima | 1 | uji batas L1 |
| 6.1.e.1 | INV-YYYYMMDD-XXXX, unik | Sesuai | 1 | uji batas L1 |
| 6.1.e.2 | Jumlah bilangan bulat, minimal 1 | 0, -1, dan 1,5 ditolak, 1 diterima | 1 | uji batas L1 |
| 6.1.e.3 | Nama pembeli huruf dan spasi, maksimal 100 | 100 diterima, 101 ditolak. Tanda baca nama diterima (REVISI baris 7) | 3 | uji batas L1 |
| 6.1.e.3 | WhatsApp pembeli 10 sampai 15 digit | Aturannya sama dengan 6.1.a.7. Diperbaiki di L1 | 1 | tes `TahapL/ValidasiTest` |
| 6.1.f.1 | Rating bilangan bulat 1 sampai 5 | 0, 6, dan 4,5 ditolak, 1 dan 5 diterima | 1 | uji batas L1 |
| 6.1.f.2 | Komentar maksimal 500 karakter | 500 diterima, 501 ditolak | 1 | uji batas L1 |
| 6.1.f.2 | Tidak ada batas minimal | Komentar di bawah 10 karakter dan yang memuat tautan ditolak (REVISI baris 69) | 3 | uji batas L1, `UsahaPublikController.php:71` |
| 6.1.g.1 | Judul 5 sampai 200 karakter | 4 dan 201 ditolak, 5 dan 200 diterima | 1 | uji batas L1 |
| 6.1.g.2 | Kategori kemitraan, supplier, investasi, diskusi | Sesuai, nilai lain ditolak | 1 | uji batas L1 |
| 6.1.g.3 | Isi 20 sampai 5.000 karakter | 19 dan 5.001 ditolak, 20 dan 5.000 diterima | 1 | uji batas L1 |

## 6.2. Validasi

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| 6.2.a.1 | Email dan NIM tidak boleh ganda | Sesuai | 1 | uji batas L1 |
| 6.2.a.2 | Kekuatan dan konfirmasi kata sandi | Sesuai | 1 | uji batas L1 |
| 6.2.a.3 | Jenis dan ukuran berkas diperiksa sebelum disimpan | Sesuai | 1 | tes `berkas_yang_tidak_lolos_validasi_tidak_disimpan` |
| 6.2.a.4 | Alumni pending atau ditolak tidak bisa menambah usaha | Sesuai | 1 | uji batas L1 |
| 6.2.b.1 | Email dan kata sandi wajib diisi | Sesuai | 1 | uji batas L1 |
| 6.2.b.2 | Akun disuspend ditolak dengan pesan | Sesuai | 1 | uji batas L1 |
| 6.2.b.3 | Kunci setelah 5 kegagalan berurutan | 4 kali gagal masih bisa masuk, kegagalan ke-5 mengunci | 1 | uji batas L1 |
| 6.2.c.1 | Semua kolom wajib lengkap sebelum masuk database | Wajib saat diajukan. Draft boleh disimpan tanpa alamat dan koordinat (REVISI baris 12) | 3 | uji batas L1 |
| 6.2.c.2 | Kategori yang "sudah aktif" | Kategori tidak punya status aktif, jadi hanya keberadaannya yang diperiksa (REVISI baris 70) | 3 | `business_categories` |
| 6.2.c.3 | Koordinat dalam rentang yang benar | Rentang Indonesia (REVISI baris 11) | 3 | uji batas L1 |
| 6.2.c.4 | Alumni hanya mengubah dan menghapus usahanya sendiri | Usaha orang lain ditolak | 1 | uji batas L1 |
| 6.2.d.1 | Harga tidak nol atau negatif, format gambar benar | Sesuai | 1 | uji batas L1 |
| 6.2.d.2 | Voucher: aktif, rentang tanggal, kuota, minimal pembelian | Tepat di tanggal mulai dan berakhir diterima, satu detik di luarnya ditolak. Belanja sama dengan minimal diterima, kurang Rp 1 ditolak | 1 | uji batas L1 |
| 6.2.d.2 | Kuota menurut `jumlah_terpakai` | Pesanan yang belum dibayar ikut memakai kuota (REVISI baris 37) | 3 | tes `kuota_menghitung_pesanan_pending_dan_kembali_setelah_batal` |
| 6.2.e.1 | Stok dan total dihitung ulang di server | Sesuai | 1 | tes `harga_dan_total_dari_browser_diabaikan` |
| 6.2.e.1 (tidak ada) | Batas bayar dan pemesanan stok tidak diatur | Batas 24 jam, stok berkurang saat pesanan dibuat (REVISI baris 35 dan 36) | 3 | `PesananPembeliTest` |
| 6.2.e.2 | Signature diperiksa sebelum status dan `jumlah_terpakai` berubah | Sesuai | 1 | tes `webhook_ganda_hanya_menaikkan_voucher_sekali` |
| 6.2.f.1 | Rating 1 sampai 5 dan kata terlarang ditolak | Sesuai | 1 | uji batas L1 |
| 6.2.f.2 | Pembatasan ulasan dan laporan berulang | Ulasan ke-7 dan laporan ke-5 dalam satu menit ditolak. Ulasan kedua mengganti yang lama | 1 | uji batas L1 |
| 6.2.g.1 | Hanya admin yang menyetujui, menolak, menetapkan unggulan, dan mengaktifkan akun | 12 percobaan oleh masyarakat dan alumni ditolak | 1 | uji batas L1 |
| 6.2.g.2 | Alasan penolakan wajib | Sesuai | 1 | uji batas L1 |

## Ada di aplikasi, tidak ada di SRS

| Bagian SRS | Kebutuhan | Keadaan di aplikasi | Status | Bukti |
|---|---|---|---|---|
| - | - | Halaman Direktori (`/direktori`), daftar usaha tanpa peta (REVISI baris 72) | 7 | `PetaController@direktori` |
| - | - | Usaha terverifikasi kembali menunggu verifikasi jika data pentingnya diubah (REVISI baris 73) | 7 | `Portal\UsahaController@update` |
| - | - | Pesan WhatsApp saat alumni atau usaha disetujui atau ditolak (REVISI baris 74) | 7 | `App\Support\Whatsapp` |
| - | - | Verifikasi massal alumni dan usaha (REVISI baris 75) | 7 | Rute `admin.alumni.massal`, `admin.usaha.massal` |
| - | - | Alumni yang ditolak bisa mengunggah ulang ijazah (REVISI baris 76) | 7 | Rute `portal.verifikasi-ulang` |
| - | - | Halaman Audit Log admin (REVISI baris 77) | 7 | Rute `admin.audit.index` |
| - | - | Batas isian tambahan: deskripsi usaha 30 sampai 2.000 karakter, logo dan galeri 2 MB (termasuk webp), foto produk 2 MB maksimal 5, stok maksimal 1.000.000, isi laporan 10 sampai 1.000 karakter (REVISI baris 78) | 7 | `UsahaRequest`, `ProdukRequest` |
| - | - | Halaman Syarat & Ketentuan dan Kebijakan Privasi (REVISI baris 79) | 7 | Rute `syarat`, `privasi` |
| - | - | Kontak bisnis usaha memakai aturan yang sama dengan 6.1.a.7 (REVISI baris 80) | 7 | tes `KontakBisnisTest` |

## Nilai yang hasilnya berbeda dari SRS

| Butir | Nilai yang diuji | Menurut SRS | Di aplikasi | Status | Penjelasan |
|---|---|---|---|---|---|
| 6.1.a.3 | NIM 26.22.25 (8 karakter) | Diterima | Ditolak | 3 | Format NIM dibuat tepat `NN.NN.NNNN` (REVISI baris 14) |
| 6.1.a.3 | NIM 26.22.25891234 (14 karakter) | Diterima | Ditolak | 3 | Format NIM dibuat tepat `NN.NN.NNNN` (REVISI baris 14) |
| 6.1.a.3 | NIM 26.22.258912345 (15 karakter) | Diterima | Ditolak | 3 | Format NIM dibuat tepat `NN.NN.NNNN` (REVISI baris 14) |
| 6.1.a.3 | NIM 2622258900 (10 karakter) | Diterima | Ditolak | 3 | Format NIM dibuat tepat `NN.NN.NNNN` (REVISI baris 14) |
| 6.1.a.4 | nama memuat gelar "Budi, S.Kom." | Ditolak | Diterima | 3 | Gelar dan tanda baca nama diterima (REVISI baris 6) |
| 6.1.c.4 | latitude -90 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.1.c.4 | latitude 90 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.1.c.4 | latitude -11,1 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.1.c.4 | latitude 6,1 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.1.c.4 | longitude -180 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.1.c.4 | longitude 180 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.1.c.4 | longitude 94,9 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.1.c.4 | longitude 141,1 | Diterima | Ditolak | 3 | Koordinat dibatasi ke wilayah Indonesia (REVISI baris 11) |
| 6.2.c.1 | simpan draft tanpa alamat dan koordinat | Ditolak | Diterima | 3 | Usaha bisa disimpan sebagai draft (REVISI baris 12) |
| 6.1.d.3 | kode huruf kecil "abcd1" (diubah menjadi kapital) | Ditolak | Diterima | 1 | Diubah menjadi kapital sebelum disimpan |
| 6.1.e.3 | nama pembeli "Budi, S.Kom." | Ditolak | Diterima | 3 | Sama dengan nama akun (REVISI baris 7) |
| 6.1.f.2 | komentar 9 karakter | Diterima | Ditolak | 3 | Aturan tambahan ulasan (REVISI baris 69) |
| 6.1.f.2 | komentar memuat tautan | Diterima | Ditolak | 3 | Aturan tambahan ulasan (REVISI baris 69) |

Kode voucher huruf kecil dihitung sesuai, karena yang tersimpan tetap huruf kapital.

## Dokumen yang sudah dibetulkan di L1

- `REVISI-SRS.md`: semua butir yang dulu berstatus 4 dan butir berstatus 7 sekarang tercatat sebagai usulan di bagian G. Belum ada yang disetujui dosen. Versi Laravel di baris 1 menjadi 13.49.
- `BLACKBOX.md`: ditambah uji tepat di batas dan lebar 768 px (bagian 7).
