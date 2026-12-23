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

        return self::akhiri($order, $statusPembayaran, fn (Order $o) => $o->status_pembayaran === 'pending');
    }

    /** Pembayaran yang sudah lunas ternyata ditolak. Hanya berlaku selama penjual belum memprosesnya. */
    public static function batalkanLunasDitolak(Order $order): bool
    {
        return self::akhiri($order, 'deny', fn (Order $o) => $o->status_pembayaran === 'settlement' && $o->status_pesanan === 'baru');
    }

    /**
     * Kebalikan pembatalan: kurangi lagi stok semua barang, atau tidak sama sekali.
     * Dipanggil di dalam transaksi yang sudah mengunci baris pesanannya.
     */
    public static function ambilStokLagi(Order $order): bool
    {
        $items = $order->items()->orderBy('product_id')->get();
        $produk = Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        if ($items->contains(fn ($i) => ($produk[$i->product_id]->stock ?? 0) < $i->jumlah)) {
            return false;
        }
        $items->each(fn ($i) => $produk[$i->product_id]->decrement('stock', $i->jumlah));

        return true;
    }

    /** @param  callable(Order): bool  $boleh  diperiksa setelah baris pesanan terkunci */
    private static function akhiri(Order $order, string $statusPembayaran, callable $boleh): bool
    {
        $berhasil = DB::transaction(function () use ($order, $statusPembayaran, $boleh) {
            $terkunci = Order::lockForUpdate()->findOrFail($order->id);
            if (! $boleh($terkunci)) {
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

    /**
     * Akhiri pesanan lewat batas yang pembayarannya belum pernah dibuka. Aman dipakai halaman mana pun karena
     * tidak memanggil Midtrans. Pesanan yang sudah punya token ditangani Pembayaran::segarkan().
     */
    public static function akhiriYangLewat(?int $businessId = null, ?int $userId = null): int
    {
        return Order::lewatBatas()
            ->whereDoesntHave('payment', fn ($q) => $q->whereNotNull('snap_token'))
            ->when($businessId, fn ($q) => $q->where('business_id', $businessId))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->orderBy('id')->get()
            ->filter(fn (Order $o) => self::batalkan($o, 'expire'))->count();
    }
}
