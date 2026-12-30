# Riwayat Revisi SRS

Isi untuk halaman **Riwayat Revisi** di SRS, dengan kolom yang sama seperti tabel aslinya. Kolom Tanggal berisi tanggal perubahan dicatat, bukan tanggal persetujuan. Kolom Penanggungjawab Revisi diisi oleh tim. Rinciannya ada di [REVISI-SRS.md](REVISI-SRS.md).

## Sudah disetujui dosen pada 23 Desember 2026

| Keterangan Revisi | Tanggal | Alasan Perubahan | Penanggungjawab Revisi |
|---|---|---|---|
| Google Maps API diganti Leaflet dan peta OpenStreetMap (3.3.a, 4.4.1, 4.6.1, 5.1.2.3.b, Gambar 4.2, 4.4, 4.7) | 23 Desember 2026 | Tidak butuh kunci API dan tanpa biaya | |
| NIB opsional. Jika diisi, nomor dan berkasnya wajib lengkap (6.1.c) | 23 Desember 2026 | Usaha mikro belum tentu punya NIB | |
| Forum B2B: alumni terverifikasi membaca dan menulis, masyarakat yang sudah login hanya membaca (Tabel 2.1, Tabel 2.2, 4.1, 4.2, Gambar 4.1) | 23 Desember 2026 | Use case dan tabel fitur memberi hak akses yang berbeda | |
| Fitur Pencairan Dana ditambahkan, saat itu dengan kode AM-18 (Tabel 2.1, Tabel 2.2, 4.1, 4.2, 4.5) | 23 Desember 2026 | Pembayaran masuk ke satu akun Midtrans pengelola, jadi penjual butuh cara menerima uangnya | |

## Usulan yang belum disetujui dosen

Baris yang ditolak dosen dihapus sebelum tabel ini disalin ke SRS.

| Keterangan Revisi | Tanggal | Alasan Perubahan | Penanggungjawab Revisi |
|---|---|---|---|
| Laravel 12 menjadi Laravel 13 (2.5.b) | 23 Desember 2026 | Versi yang dipakai aplikasi | |
| Aturan nama, NIM, dan nomor WhatsApp diperjelas (6.1.a, 6.1.e) | 23 Desember 2026 | Nama bisa memuat gelar, dan nomor butuh satu bentuk untuk tautan WhatsApp | |
| Bukti alumni hanya ijazah atau SKL, dan berkasnya dienkripsi (6.1.a, 6.2.a, 5.1.2.3.d) | 23 Desember 2026 | KTP dan KTM tidak membuktikan kelulusan | |
| Login dengan email atau NIM (6.1.b, 6.2.b) | 23 Desember 2026 | Memudahkan alumni masuk | |
| Titik usaha dibatasi di Indonesia, dan usaha bisa disimpan sebagai draft (6.1.c, 6.2.c) | 23 Desember 2026 | Mencegah koordinat tertukar, dan formulirnya panjang | |
| ERD dan class diagram disamakan dengan basis data (4.5, Gambar 4.5 dan 4.6) | 23 Desember 2026 | Ada tabel, kolom, dan relasi yang belum tergambar atau berbeda antargambar | |
| Alur keranjang, checkout, kurir, batas bayar 24 jam, status pesanan, pembatalan, dan refund (4.3.3, 4.4.3, 4.6.3, 6.1.e, 6.2.e) | 23 Desember 2026 | SRS belum mengatur alur setelah pembayaran | |
| Suspend dan Hapus menjadi dua use case, beserta syarat dan akibatnya (4.1, 4.2, 6.2.g) | 23 Desember 2026 | Akibatnya berbeda, dan pesanan yang sudah dibayar harus aman | |
| Rincian aturan Forum B2B, statistik usaha, dan lupa kata sandi (4.1, 6.1, 6.2) | 23 Desember 2026 | SRS hanya menyebut nama fiturnya | |
| Jumlah use case dan salah ketik diperbaiki (4.2 dan bagian F di REVISI-SRS.md) | 23 Desember 2026 | Teks dan gambar tidak sama | |
| Kode AM-18 digabung menjadi AM-07 (Pencairan Dana) (Tabel 2.1, Tabel 2.2, 4.1, 4.2) | 29 Desember 2026 | Pencairan adalah lanjutan pembayaran. Cara kerja aplikasi tidak berubah | |
| Selisih kecil dari audit: tipe data, kategori, dan batas isian (4.5, 6.1, 6.2) | 29 Desember 2026 | Menyamakan SRS dengan aplikasi | |
| Direktori, verifikasi ulang, unggah ulang ijazah, persetujuan sekaligus, pesan WhatsApp hasil verifikasi, Audit Log, serta halaman ketentuan dan privasi (4.1, 6.2) | 29 Desember 2026 | Sudah ada di aplikasi, belum disebut di SRS | |
| Aturan kontak bisnis usaha (6.1.c) | 29 Desember 2026 | Dipakai tombol WhatsApp, jadi nomornya harus bisa dihubungi | |
| Halaman detail produk (4.2, 4.3.3) | 29 Desember 2026 | Pembeli bisa membaca keterangan produk sebelum membeli | |
| Tombol WhatsApp di forum (AM-12, AM-03) | 29 Desember 2026 | Forum tidak punya kolom balasan | |
| Penanda status postingan forum dan kolom `status_post` (4.5, 4.1.b) | 29 Desember 2026 | Pembaca tahu apakah penulis masih mencari mitra. Tidak ada dasarnya di SRS | |
| Admin bisa menghapus ulasan yang melanggar (4.1.c) | 29 Desember 2026 | `deleteReview()` sudah ada di class diagram, tetapi belum ada di kebutuhan fungsional | |

Tanggal persetujuan dosen: ______________________
