<?php

namespace Tests;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoVoucher;
use App\Models\User;

/** Pembuat data contoh untuk feature test. */
trait BuatData
{
    private int $urut = 0;

    protected function buatAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status_verifikasi' => 'approved']);
    }

    protected function buatMasyarakat(string $nama = 'Budi Santoso'): User
    {
        $user = User::factory()->create(['status_verifikasi' => 'approved']);
        $user->masyarakat()->create(['nama' => $nama, 'no_telp' => '6285612345678', 'gender' => 'L']);

        return $user;
    }

    protected function buatAlumni(string $verifikasi = 'approved', string $akun = 'active'): AlumniProfile
    {
        $user = User::factory()->create(['role' => 'alumni', 'status_akun' => $akun, 'status_verifikasi' => $verifikasi]);

        return $user->alumniProfile()->create([
            'nim' => sprintf('26.22.%04d', ++$this->urut),
            'nama_lengkap' => 'Andi Prasetyo, S.Kom.',
            'jenjang' => 'S1', 'prodi' => 'Informatika', 'tahun_masuk' => 2016, 'tahun_lulus' => 2020,
            'file_ijazah' => 'ijazah/contoh.pdf', 'no_wa' => '6281234567890', 'status_verifikasi' => $verifikasi,
        ]);
    }

    protected function buatKategori(): BusinessCategory
    {
        return BusinessCategory::firstOrCreate(['slug' => 'kuliner-kafe'], ['nama_kategori' => 'Kuliner & Kafe']);
    }

    protected function buatUsaha(AlumniProfile $pemilik, string $status = 'approved', array $atribut = []): Business
    {
        return Business::create([
            'alumni_id' => $pemilik->id,
            'category_id' => $this->buatKategori()->id,
            ...collect($this->isianUsaha())->except(['aksi', 'category_id'])->all(),
            'status_verifikasi' => $status,
            ...$atribut,
        ]);
    }

    /** Isian form usaha yang lengkap dan sah (tanpa NIB, karena NIB opsional). */
    protected function isianUsaha(array $ubah = []): array
    {
        return [
            'aksi' => 'ajukan',
            'nama_usaha' => 'Kopi Uji Coba',
            'bentuk_usaha' => 'CV',
            'category_id' => $this->buatKategori()->id,
            'deskripsi' => 'Kedai kopi milik alumni dengan biji kopi lokal pilihan terbaik.',
            'provinsi' => 'DI Yogyakarta',
            'kota_kabupaten' => 'Sleman',
            'alamat_lengkap' => 'Jl. Ring Road Utara, Condongcatur, Sleman',
            'latitude' => -7.7599,
            'longitude' => 110.4083,
            'radius_layanan_km' => 25,
            'kontak_bisnis' => '6281234567890',
            ...$ubah,
        ];
    }

    protected function buatProduk(Business $usaha, array $atribut = []): Product
    {
        return $usaha->products()->create(['nama_produk' => 'Kopi Susu', 'harga' => 20000, 'stock' => 10, ...$atribut]);
    }

    protected function buatVoucher(Business $usaha, array $atribut = []): PromoVoucher
    {
        return $usaha->promoVouchers()->create([
            'kode_promo' => 'UJI'.++$this->urut, 'tipe_diskon' => 'persentase', 'nilai_diskon' => 10, 'kuota_penggunaan' => 5,
            'jumlah_terpakai' => 0, 'tanggal_mulai' => now()->subDay(), 'tanggal_berakhir' => now()->addDay(), 'is_active' => true, ...$atribut,
        ]);
    }

    /** Pesanan lunas berisi satu produk. */
    protected function buatPesanan(User $pembeli, Product $produk, array $atribut = []): Order
    {
        $pesanan = Order::create([
            'order_number' => 'INV-UJI-'.++$this->urut, 'user_id' => $pembeli->id, 'business_id' => $produk->business_id,
            'nama_pembeli' => 'Budi', 'no_wa_pembeli' => '6285612345678', 'total_harga' => $produk->harga, 'total_bayar' => $produk->harga,
            'status_pembayaran' => 'settlement', ...$atribut,
        ]);
        $pesanan->items()->create([
            'product_id' => $produk->id, 'nama_produk' => $produk->nama_produk, 'jumlah' => 1,
            'harga_satuan' => $produk->harga, 'subtotal' => $produk->harga,
        ]);

        return $pesanan;
    }
}
