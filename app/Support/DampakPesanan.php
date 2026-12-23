<?php

namespace App\Support;

use App\Models\Business;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Pesanan yang terkena suspend atau penghapusan usaha dan akun. */
class DampakPesanan
{
    /** Semua pesanan usaha ini, atau semua pembelian dan penjualan akun ini. */
    public static function pesanan(Business|User $target): Builder
    {
        if ($target instanceof Business) {
            return Order::where('business_id', $target->id);
        }

        return Order::where(fn ($q) => $q->where('user_id', $target->id)
            ->when($target->alumniProfile, fn ($q, $p) => $q->orWhereIn('business_id', $p->businesses()->withTrashed()->select('id'))));
    }

    /** Ditampilkan sebelum admin mengonfirmasi suspend. */
    public static function teks(Business|User $target): string
    {
        $pending = self::pesanan($target)->where('status_pembayaran', 'pending')->count();
        $lunas = self::pesanan($target)->berjalan()->count();

        return $pending + $lunas
            ? "Pesanan terdampak: {$pending} belum dibayar akan dibatalkan, {$lunas} sudah lunas tetap harus diselesaikan."
            : 'Tidak ada pesanan yang terdampak.';
    }

    /** Alasan $target belum boleh dihapus, atau null jika boleh. */
    public static function penghalangHapus(Business|User $target, string $nama): ?string
    {
        $nomor = self::pesanan($target)->aktif()->orderBy('id')->pluck('order_number');
        if ($nomor->isEmpty()) {
            return null;
        }
        $lain = $nomor->count() - 20;

        return "{$nama} belum bisa dihapus karena masih ada {$nomor->count()} pesanan aktif: ".$nomor->take(20)->implode(', ').($lain > 0 ? ", dan {$lain} lainnya" : '').'.';
    }

    /**
     * Batalkan pesanan yang belum dibayar setelah suspend tersimpan. Yang gagal dicoba lagi oleh scheduler.
     *
     * @return string kalimat hasil untuk pesan dan audit log
     */
    public static function batalkanPending(Business|User $target): string
    {
        $jumlah = self::pesanan($target)->where('status_pembayaran', 'pending')->count();
        if (! $jumlah) {
            return '';
        }
        Pembayaran::batalkanYangDisuspend(self::pesanan($target), 10);
        $sisa = self::pesanan($target)->where('status_pembayaran', 'pending')->count();

        return ' '.($jumlah - $sisa).' pesanan belum dibayar dibatalkan.'.($sisa ? " {$sisa} pesanan lagi akan dicoba otomatis." : '');
    }
}
