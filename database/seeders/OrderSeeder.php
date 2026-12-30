<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\MidtransPayment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\PromoVoucher;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $pembeli = User::where('email', 'budi@gmail.com')->firstOrFail();
        $business = Business::where('nama_usaha', 'Kopi Ringroad Amikom')->firstOrFail();
        $product = Product::where('nama_produk', 'Es Kopi Susu Gula Aren 1L')->firstOrFail();
        $voucher = PromoVoucher::where('kode_promo', 'AMIKOM2026')->first();

        $totalHarga = $product->harga * 2; // 130.000
        $diskonNominal = 13000;            // 10%
        $totalBayar = $totalHarga - $diskonNominal; // 117.000

        // Nomor tetap (bukan tanggal hari ini) supaya seeder aman dijalankan berulang.
        $order = Order::updateOrCreate(
            ['order_number' => 'INV-20261207-0001'],
            [
                'user_id' => $pembeli->id,
                'business_id' => $business->id,
                'voucher_id' => $voucher?->id,
                'nama_pembeli' => 'Budi Santoso',
                'no_wa_pembeli' => '6285612345678',
                'diskon_nominal' => $diskonNominal,
                'total_harga' => $totalHarga,
                'total_bayar' => $totalBayar,
                'status_pembayaran' => 'settlement',
                'status_pesanan' => 'selesai',
                'metode_penyerahan' => 'pickup',
            ]
        );
        // Tanpa tanggal selesai, pesanan tidak masuk saldo penjual. Tanggal yang sudah ada tidak diubah.
        $order->selesai_at ??= $order->created_at->addDay();
        $order->save();

        OrderItem::updateOrCreate(
            ['order_id' => $order->id, 'product_id' => $product->id],
            [
                'nama_produk' => $product->nama_produk,
                'jumlah' => 2,
                'harga_satuan' => $product->harga,
                'subtotal' => $totalHarga,
            ]
        );

        MidtransPayment::updateOrCreate(
            ['order_id' => $order->id],
            [
                'midtrans_order_id' => $order->order_number,
                'snap_token' => 'sample-snap-token-alumnimap',
                'transaction_id' => 'MID-TRX-20261207-0001',
                'payment_type' => 'qris',
                'pdf_url' => 'https://app.sandbox.midtrans.com/snap/v1/transactions/sample/pdf',
                'gross_amount' => $totalBayar,
                'transaction_status' => 'settlement',
                'raw_response' => ['status_code' => '200', 'transaction_status' => 'settlement'],
            ]
        );
    }
}
