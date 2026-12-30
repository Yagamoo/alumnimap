# Pertanyaan untuk Dosen

AlumniMap Amikom, 29 Desember 2026. Semuanya belum disetujui. Rincian: `REVISI-SRS.md`.

## A. Sudah dibuat, mohon disetujui atau ditolak

| No | Hal | Jika ditolak |
|---|---|---|
| 1 | **Penanda status postingan forum:** Terbuka, Sudah Bermitra, atau Selesai. Tidak ada di SRS dan menambah satu kolom di database | Penanda dan kolomnya dilepas |
| 2 | **Tombol WhatsApp di forum** untuk menghubungi usaha penulis. Memakai nomor bisnis, bukan nomor pribadi | Tombol dihapus |
| 3 | **Halaman detail produk.** SRS menyebut katalog produk, tetapi tidak menyebut halaman detailnya | Kembali ke daftar produk di halaman usaha |
| 4 | **Admin menghapus ulasan** yang melanggar, dengan alasan. Hanya ada di class diagram | Tombol hapus dilepas |

## B. Ada di class diagram, belum dibuat. Apakah perlu?

| No | Metode | Keadaan sekarang |
|---|---|---|
| 5 | `updateProfile()` | Pengguna belum bisa mengubah profilnya sendiri |
| 6 | `addCategory()`, `updateCategory()`, `deleteCategory()` | Ada enam kategori tetap. Admin belum bisa mengubahnya |
| 7 | `getGlobalHeatmapData()` | Dashboard admin menampilkan jumlah usaha per kategori, belum berupa peta panas |

## C. Perubahan isi SRS, mohon persetujuan

| No | Usulan |
|---|---|
| 8 | Pencairan Dana (disetujui 23 Desember 2026 sebagai AM-18) digabung ke **AM-07**. Fiturnya tidak berubah |
| 9 | Aturan pesanan yang belum ada di SRS: batas bayar 24 jam, ongkir disepakati lewat WhatsApp, pembatalan diputuskan admin, dan refund dilakukan manual |
| 10 | Bukti alumni hanya ijazah atau SKL, bukan KTP atau KTM. Alumni bisa login dengan NIM |
| 11 | Aturan isian, ERD, dan class diagram disamakan dengan aplikasi, termasuk memakai Laravel 13 |
| 12 | Fitur kecil yang belum disebut di SRS, misalnya Direktori dan Audit Log |
| 13 | Suspend dan Hapus menjadi dua use case, serta rincian forum, statistik, dan lupa kata sandi |
