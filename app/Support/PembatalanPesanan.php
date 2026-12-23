<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Satu-satunya tempat pesanan dibatalkan dan stoknya dikembalikan. */
class PembatalanPesanan
{
    public const STATUS = ['expire', 'cancel', 'deny'];

    /**
     * Batalkan pesanan yang masih pending. Baris pesanan dikunci dulu, jadi walau dipanggil
     * berulang atau bersamaan, stok hanya kembali sekali.
     *
     * @return bool false jika pesanan sudah tidak pending (tidak ada yang diubah)
     */
    public static function batalkan(Order $order, string $statusPembayaran): bool
    {
        if (! in_array($statusPembayaran, self::STATUS, true)) {
            throw new InvalidArgumentException("Status pembatalan tidak dikenal: {$statusPembayaran}");
        }

        $berhasil = DB::transaction(function () use ($order, $statusPembayaran) {
            $terkunci = Order::lockForUpdate()->findOrFail($order->id);
            if ($terkunci->status_pembayaran !== 'pending') {
                return false;
            }

            $terkunci->update([
                'status_pembayaran' => $statusPembayaran,
                'status_pesanan' => 'dibatalkan',
                'dibatalkan_at' => now(),
            ]);
            // Urut id produk, sama dengan checkout, supaya tidak saling mengunci.
            foreach ($terkunci->items()->orderBy('product_id')->get() as $item) {
                Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->jumlah);
            }

            return true;
        }, 5);

        $order->refresh();

        return $berhasil;
    }

    /** Akhiri pesanan pending yang lewat batas bayar. Dipakai command terjadwal dan halaman yang butuh stok terbaru. */
    public static function akhiriYangLewat(?int $businessId = null): int
    {
        return Order::lewatBatas()
            ->when($businessId, fn ($q) => $q->where('business_id', $businessId))
            ->orderBy('id')->get()
            ->filter(fn (Order $o) => self::batalkan($o, 'expire'))->count();
    }
}
