<?php

namespace App\Support;

use App\Exceptions\AksiPesananDitolak;
use App\Models\AuditLog;
use App\Models\MasalahPesanan;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/** Membuka masalah pesanan dan menerapkan keputusan admin. Baris pesanan selalu dikunci lebih dulu. */
class PenangananPesanan
{
    /**
     * Buka masalah sekali untuk tiap $kunci. Yang sudah pernah ada tidak dibuka lagi, walau webhook-nya diulang.
     * Dipanggil di dalam transaksi yang sudah mengunci baris pesanannya.
     */
    public static function buka(Order $order, string $jenis, string $kunci, string $alasan): void
    {
        $m = $order->masalah()->firstOrCreate(['kunci' => $kunci], ['jenis' => $jenis, 'alasan' => $alasan]);
        if ($m->wasRecentlyCreated) {
            Pemberitahuan::admin($jenis, "masalah:{$m->id}", $jenis === 'perlu_refund' ? 'Pesanan perlu refund' : 'Pesanan perlu ditinjau', "{$order->order_number}: {$alasan}");
        }
    }

    /** Tutup masalah tanpa keputusan admin, karena keadaannya sudah berubah sendiri. */
    public static function tutupOtomatis(Order $order, array $syarat, string $catatan): void
    {
        $order->masalahTerbuka()->where($syarat)->update([
            'status' => 'selesai', 'keputusan' => 'otomatis', 'catatan' => $catatan, 'diselesaikan_at' => now(),
        ]);
    }

    /**
     * @param  array{catatan: string, tanggal_refund?: ?string}  $data
     *
     * @throws AksiPesananDitolak
     */
    public static function putuskan(MasalahPesanan $masalah, string $keputusan, array $data): void
    {
        DB::transaction(function () use ($masalah, $keputusan, $data) {
            $order = Order::lockForUpdate()->findOrFail($masalah->order_id);
            $m = MasalahPesanan::lockForUpdate()->findOrFail($masalah->id);
            if ($m->status !== 'terbuka') {
                throw new AksiPesananDitolak('Masalah pesanan ini sudah diputuskan sebelumnya.');
            }
            if (! in_array($keputusan, $m->pilihan(), true)) {
                throw new AksiPesananDitolak('Keputusan ini tidak berlaku untuk masalah tersebut.');
            }

            self::selesaikan($m, $keputusan, $data['catatan'], $keputusan === 'refund' ? $data['tanggal_refund'] : null);
            $no = $order->order_number;
            [$aksi, $keterangan] = match ($keputusan) {
                'setuju' => ['pesanan.setujui_batal', "Menyetujui pembatalan pesanan {$no}"],
                'tolak' => ['pesanan.tolak_batal', "Menolak pembatalan pesanan {$no}"],
                'refund' => ['pesanan.refund', "Mencatat refund pesanan {$no} tanggal {$data['tanggal_refund']}"],
                'batalkan' => ['pesanan.batalkan', "Membatalkan pesanan {$no}"],
                'perlu_refund' => ['pesanan.tinjau', "Meneruskan pembayaran pesanan {$no} ke refund"],
                'lanjut' => ['pesanan.tinjau', "Selesai meninjau pesanan {$no}, pesanan dilanjutkan"],
            };

            if ($m->soalNominal() && in_array($keputusan, ['perlu_refund', 'batalkan'], true)) {
                self::buka($order, 'perlu_refund', 'refund:'.substr($m->kunci, strlen('nominal:')), $m->alasan);
            }
            match ($keputusan) {
                'setuju', 'batalkan' => self::batalkanLunas($order, $data['catatan']),
                'refund' => Pemberitahuan::pembeli($order, "refund:{$m->id}", 'Dana dikembalikan', "Dana untuk pesanan {$no} sudah dikembalikan. Catatan: {$data['catatan']}"),
                default => null,
            };
            if ($m->jenis === 'permintaan_batal') {
                $hasil = $keputusan === 'setuju' ? 'disetujui' : 'ditolak';
                Pemberitahuan::penjual($order, "putusan:{$m->id}", "Pembatalan {$hasil}", "Permintaan pembatalan pesanan {$no} {$hasil}. Catatan admin: {$data['catatan']}");
            }
            AuditLog::catat($aksi, $order, "{$keterangan}: {$data['catatan']}");
        }, 5);
    }

    /** Pembatalan langsung oleh admin, hanya untuk pesanan milik penjual yang disuspend. @throws AksiPesananDitolak */
    public static function batalkanOlehAdmin(Order $order, string $alasan): void
    {
        DB::transaction(function () use ($order, $alasan) {
            $o = Order::lockForUpdate()->findOrFail($order->id);
            if (! $o->penjualDisuspend()) {
                throw new AksiPesananDitolak('Penjual pesanan ini masih aktif. Pembatalannya harus diajukan penjual.');
            }
            // Masalah nominal tetap terbuka: uang lebihnya masih harus dibereskan.
            $o->masalahTerbuka()->whereIn('jenis', MasalahPesanan::MENAHAN)->get()
                ->reject(fn (MasalahPesanan $m) => $m->soalNominal())
                ->each(fn (MasalahPesanan $m) => self::selesaikan($m, 'batalkan', $alasan));
            self::batalkanLunas($o, $alasan);
            AuditLog::catat('pesanan.batalkan', $o, "Membatalkan pesanan {$o->order_number}: {$alasan}");
        }, 5);
    }

    private static function batalkanLunas(Order $order, string $alasan): void
    {
        if (! PembatalanPesanan::batalkanLunas($order, $alasan)) {
            throw new AksiPesananDitolak('Pesanan ini tidak bisa dibatalkan karena belum lunas, sudah dikirim, sudah selesai, atau sudah dibatalkan.');
        }
    }

    private static function selesaikan(MasalahPesanan $m, string $keputusan, string $catatan, ?string $tanggalRefund = null): void
    {
        $m->update([
            'status' => 'selesai', 'keputusan' => $keputusan, 'catatan' => $catatan, 'tanggal_refund' => $tanggalRefund,
            'diselesaikan_oleh' => auth()->id(), 'diselesaikan_at' => now(),
        ]);
    }
}
