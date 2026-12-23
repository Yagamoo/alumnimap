<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\PromoVoucher;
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
     * @param  ?string  $kabar  alasan yang diberitahukan ke pembeli, atau null jika pembeli sendiri yang membatalkan
     * @return bool false jika pesanan sudah tidak pending (tidak ada yang diubah)
     */
    public static function batalkan(Order $order, string $statusPembayaran, ?string $kabar = 'Batas bayar sudah lewat.'): bool
    {
        if (! in_array($statusPembayaran, self::STATUS, true)) {
            throw new InvalidArgumentException("Status pembatalan tidak dikenal: {$statusPembayaran}");
        }

        return self::akhiri($order, $statusPembayaran, fn (Order $o) => $o->status_pembayaran === 'pending', $kabar);
    }

    /** Pembayaran yang sudah lunas ternyata ditolak. Hanya berlaku selama penjual belum memprosesnya. */
    public static function batalkanLunasDitolak(Order $order): bool
    {
        $berhasil = self::akhiri($order, 'deny', fn (Order $o) => $o->status_pembayaran === 'settlement' && $o->status_pesanan === 'baru', 'Pembayaran Anda ditolak bank.');
        if ($berhasil) {
            PenangananPesanan::tutupOtomatis($order, ['jenis' => 'permintaan_batal'], 'Pembayaran ditolak bank, jadi pesanan sudah dibatalkan otomatis.');
            Pemberitahuan::penjual($order, "batal:{$order->id}", 'Pesanan dibatalkan', "Pembayaran pesanan {$order->order_number} ditolak bank. Jangan diproses.");
        }

        return $berhasil;
    }

    /**
     * Pembatalan pesanan lunas atas keputusan admin. Uangnya masih di penjual, jadi ditandai perlu refund,
     * kecuali Midtrans sudah menarik atau mengembalikannya. Dipanggil di dalam transaksi.
     */
    public static function batalkanLunas(Order $order, string $alasan): bool
    {
        $bayar = $order->payment()->first();
        $uang = $bayar?->transaction_status;
        $perluRefund = ! in_array($uang, ['deny', 'cancel', 'refund', 'chargeback'], true);
        $berhasil = self::akhiri(
            $order,
            in_array($uang, ['deny', 'cancel'], true) ? $uang : 'settlement',
            fn (Order $o) => $o->status_pembayaran === 'settlement' && in_array($o->status_pesanan, AlurPesanan::BISA_DIBATALKAN, true),
            rtrim($alasan, '. ').'.'.($perluRefund ? ' Dana Anda akan dikembalikan, dan admin akan menghubungi Anda lewat WhatsApp.' : ''),
        );
        if ($berhasil && $perluRefund) {
            PenangananPesanan::buka($order, 'perlu_refund', 'refund:'.($bayar?->transaction_id ?? 'pesanan'), "Pesanan lunas dibatalkan: {$alasan}");
        }

        return $berhasil;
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
    private static function akhiri(Order $order, string $statusPembayaran, callable $boleh, ?string $kabar): bool
    {
        $berhasil = DB::transaction(function () use ($order, $statusPembayaran, $boleh, $kabar) {
            $terkunci = Order::lockForUpdate()->findOrFail($order->id);
            if (! $boleh($terkunci)) {
                return false;
            }

            $lunas = $terkunci->status_pembayaran === 'settlement';
            $terkunci->update([
                'status_pembayaran' => $statusPembayaran,
                'status_pesanan' => 'dibatalkan',
                'dibatalkan_at' => now(),
            ]);
            // Urut id produk, sama dengan checkout, supaya tidak saling mengunci.
            foreach ($terkunci->items()->orderBy('product_id')->get() as $item) {
                Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->jumlah);
            }
            if ($lunas) { // pemakaian voucher baru dihitung saat lunas
                PromoVoucher::whereKey($terkunci->voucher_id)->where('jumlah_terpakai', '>', 0)->decrement('jumlah_terpakai');
            }
            if ($kabar !== null) {
                Pemberitahuan::pembeli($terkunci, "batal:{$terkunci->id}", 'Pesanan dibatalkan', "Pesanan {$terkunci->order_number} dibatalkan. {$kabar}");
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
