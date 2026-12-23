<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\PromoVoucher;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PromoVoucherSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $business = Business::where('nama_usaha', 'Kopi Ringroad Amikom')->firstOrFail();

        PromoVoucher::updateOrCreate(
            ['kode_promo' => 'AMIKOM2026'],
            [
                'business_id' => $business->id,
                'deskripsi_promo' => 'Diskon khusus civitas & alumni Amikom sebesar 10%',
                'tipe_diskon' => 'persentase',
                'nilai_diskon' => 10,
                'min_pembelian' => 50000,
                'maks_potongan' => 25000,
                'kuota_penggunaan' => 100,
                'jumlah_terpakai' => 1,
                'tanggal_mulai' => now()->subDay(),
                'tanggal_berakhir' => now()->addMonths(3),
                'is_active' => true,
            ]
        );
    }
}
