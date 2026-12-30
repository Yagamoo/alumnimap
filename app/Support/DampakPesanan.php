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
        $lain = $nomor->count() - 20;
        $sebab = array_filter([
            $nomor->isEmpty() ? null : "masih ada {$nomor->count()} pesanan aktif: ".$nomor->take(20)->implode(', ').($lain > 0 ? ", dan {$lain} lainnya" : ''),
            ...self::danaTersisa($target),
        ]);

        return $sebab ? "{$nama} belum bisa dihapus karena ".implode('; ', $sebab).'.' : null;
    }

    /**
     * Uang yang masih harus dibereskan. Dana yang ditarik bank dan pesanan tanpa tanggal selesai tidak menghalangi,
     * karena keduanya tidak akan pernah bisa dicairkan.
     *
     * @return string[]
     */
    private static function danaTersisa(Business|User $target): array
    {
        $usaha = $target instanceof Business ? collect([$target->id => $target->nama_usaha])
            : ($target->alumniProfile?->businesses()->withTrashed()->orderBy('id')->pluck('nama_usaha', 'id') ?? collect());

        return SaldoUsaha::hitungBanyak($usaha->keys()->all())->map(function (SaldoUsaha $s, int $id) use ($usaha) {
            $tertahan = $s->totalTertahan() - $s->tertahan['dana_ditarik']['nilai'];
            $sisa = array_filter([
                $s->tersedia > 0 ? 'saldo tersedia '.Rupiah::format($s->tersedia) : null,
                $s->tersedia < 0 ? 'saldo negatif '.Rupiah::format($s->tersedia) : null,
                $tertahan > 0 ? 'dana tertahan '.Rupiah::format($tertahan) : null,
                $s->aktif() > 0 ? 'pencairan '.Rupiah::format($s->aktif()).' belum selesai' : null,
            ]);

            return $sisa ? "dana usaha {$usaha[$id]} belum beres (".implode(', ', $sisa).')' : null;
        })->filter()->values()->all();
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
