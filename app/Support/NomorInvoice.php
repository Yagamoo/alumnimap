<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\DB;

class NomorInvoice
{
    /**
     * Nomor INV-YYYYMMDD-XXXX berikutnya. Harus dipanggil di dalam transaksi: baris penghitung hari itu
     * tetap terkunci sampai transaksi selesai, jadi dua pesanan bersamaan tidak mendapat nomor yang sama.
     */
    public static function berikutnya(): string
    {
        $tanggal = now()->toDateString();

        do {
            DB::table('nomor_invoice')->upsert(
                [['tanggal' => $tanggal, 'terakhir' => 1]],
                ['tanggal'],
                ['terakhir' => DB::raw('nomor_invoice.terakhir + 1')],
            );
            $urut = DB::table('nomor_invoice')->where('tanggal', $tanggal)->value('terakhir');
            $nomor = sprintf('INV-%s-%04d', now()->format('Ymd'), $urut);
        } while (Order::where('order_number', $nomor)->exists()); // pesanan yang dibuat tanpa penghitung, misalnya dari seeder

        return $nomor;
    }
}
