<?php

namespace App\Support;

use App\Exceptions\AksiPesananDitolak;
use App\Models\AuditLog;
use App\Models\MasalahPesanan;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Langkah pesanan yang sudah lunas, dan pengajuan pembatalan oleh penjual. */
class AlurPesanan
{
    public const LANGKAH = [
        'pickup' => ['baru', 'diproses', 'siap_diambil', 'selesai'],
        'kurir' => ['baru', 'diproses', 'dikirim', 'selesai'],
    ];

    /** Setelah dikirim atau selesai, pesanan tidak bisa dibatalkan lagi. */
    public const BISA_DIBATALKAN = ['baru', 'diproses', 'siap_diambil'];

    private const KABAR = [
        'diproses' => ['Pesanan diproses', 'sedang diproses penjual.'],
        'siap_diambil' => ['Pesanan siap diambil', 'sudah siap diambil.'],
        'dikirim' => ['Pesanan dikirim', 'sudah dikirim penjual.'],
        'selesai' => ['Pesanan selesai', 'sudah selesai. Terima kasih sudah berbelanja.'],
    ];

    /** Status berikutnya, atau null jika tidak ada. */
    public static function berikutnya(Order $order): ?string
    {
        $langkah = self::LANGKAH[$order->metode_penyerahan] ?? self::LANGKAH['pickup'];
        $posisi = array_search($order->status_pesanan, $langkah, true);

        return $posisi === false ? null : ($langkah[$posisi + 1] ?? null);
    }

    /** Alasan pesanan ini tidak bisa diubah penjual, atau null jika bisa. */
    public static function alasanTertahan(Order $order): ?string
    {
        return match (true) {
            $order->status_pembayaran !== 'settlement' => 'Pesanan ini tidak berstatus lunas.',
            $order->penjualDisuspend() => 'Usaha atau akun Anda sedang disuspend, jadi pesanan ini diurus admin DAK.',
            default => self::alasanMenungguAdmin($order),
        };
    }

    /** @throws AksiPesananDitolak */
    public static function lanjutkan(Order $order, string $status): void
    {
        self::ubah($order, $status, fn (Order $o) => self::alasanTertahan($o));
    }

    /** Hanya untuk pesanan milik penjual yang disuspend. @throws AksiPesananDitolak */
    public static function lanjutkanOlehAdmin(Order $order, string $status): void
    {
        self::ubah($order, $status, fn (Order $o) => match (true) {
            $o->status_pembayaran !== 'settlement' => 'Pesanan ini tidak berstatus lunas.',
            ! $o->penjualDisuspend() => 'Penjual pesanan ini masih aktif, jadi penjual sendiri yang memprosesnya.',
            default => self::alasanMenungguAdmin($o),
        }, fn (Order $o) => AuditLog::catat('pesanan.lanjut', $o, "Mengubah pesanan {$o->order_number} menjadi {$status}"));
    }

    /** @throws AksiPesananDitolak */
    public static function ajukanPembatalan(Order $order, User $penjual, string $alasan): void
    {
        DB::transaction(function () use ($order, $penjual, $alasan) {
            $o = Order::lockForUpdate()->findOrFail($order->id);
            if ($tolak = self::alasanTertahan($o)) {
                throw new AksiPesananDitolak($tolak);
            }
            if (! in_array($o->status_pesanan, self::BISA_DIBATALKAN, true)) {
                throw new AksiPesananDitolak('Pesanan yang sudah dikirim, selesai, atau dibatalkan tidak bisa diajukan pembatalannya.');
            }
            $m = $o->masalah()->create(['jenis' => 'permintaan_batal', 'alasan' => $alasan, 'diajukan_oleh' => $penjual->id]);
            Pemberitahuan::admin('permintaan_batal', "masalah:{$m->id}", 'Permintaan pembatalan', "Penjual meminta pesanan {$o->order_number} dibatalkan. Alasan: {$alasan}");
        }, 5);
    }

    private static function alasanMenungguAdmin(Order $order): ?string
    {
        $jenis = $order->masalahTerbuka()->whereIn('jenis', MasalahPesanan::MENAHAN)->pluck('jenis');

        return match (true) {
            $jenis->contains('permintaan_batal') => 'Pembatalan pesanan ini sedang menunggu keputusan admin.',
            $jenis->isNotEmpty() => 'Pesanan ini sedang ditinjau admin, jadi belum bisa dilanjutkan.',
            default => null,
        };
    }

    /**
     * Baris pesanan dikunci sebelum diperiksa, supaya aman jika bersamaan dengan webhook.
     *
     * @param  callable(Order): ?string  $alasanTolak
     */
    private static function ubah(Order $order, string $status, callable $alasanTolak, ?callable $setelah = null): void
    {
        DB::transaction(function () use ($order, $status, $alasanTolak, $setelah) {
            $o = Order::lockForUpdate()->findOrFail($order->id);
            if ($tolak = $alasanTolak($o)) {
                throw new AksiPesananDitolak($tolak);
            }
            if ($status !== self::berikutnya($o)) {
                throw new AksiPesananDitolak('Status pesanan sudah berubah atau langkahnya tidak berurutan. Muat ulang halaman, lalu coba lagi.');
            }

            $o->update(['status_pesanan' => $status, "{$status}_at" => now()]);
            [$judul, $kabar] = self::KABAR[$status];
            Pemberitahuan::pembeli($o, "status:{$o->id}:{$status}", $judul, "Pesanan {$o->order_number} {$kabar}");
            $setelah && $setelah($o);
        }, 5);
        $order->refresh();
    }
}
