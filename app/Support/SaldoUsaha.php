<?php

namespace App\Support;

use App\Models\MasalahPesanan;
use App\Models\Order;
use App\Models\PencairanDana;

/**
 * Saldo satu usaha, selalu dihitung dari pesanan dan pencairannya. Semua nilai dalam rupiah bulat.
 *
 * tersedia = nilai pesanan yang dihitung - pencairan diajukan, diproses, dan ditransfer. Bisa negatif.
 */
class SaldoUsaha
{
    /** Alasan dana belum bisa dicairkan => label */
    public const ALASAN = [
        'belum_selesai' => 'Pesanan belum selesai',
        'masa_tunggu' => 'Masih dalam masa tunggu',
        'ditinjau_admin' => 'Sedang ditinjau admin',
        'dana_ditarik' => 'Dana ditarik bank',
    ];

    /** Uangnya sudah tidak, atau tidak lagi seluruhnya, ada di akun Midtrans. */
    private const DANA_DITARIK = ['refund', 'partial_refund', 'chargeback', 'partial_chargeback', 'deny', 'cancel'];

    /**
     * @param  array<string, array{jumlah: int, nilai: int}>  $tertahan  kuncinya sama dengan ALASAN
     * @param  array{jumlah: int, nilai: int}  $tanpaTanggal  pesanan selesai tanpa selesai_at, tidak ikut dihitung
     */
    private function __construct(
        public readonly int $nilaiDihitung,
        public readonly int $tersedia,
        public readonly int $ditransfer,
        public readonly array $tertahan,
        public readonly array $tanpaTanggal,
    ) {}

    public static function hitung(int $businessId): self
    {
        $kelompok = array_fill_keys(['dihitung', 'tanpa_tanggal', ...array_keys(self::ALASAN)], ['jumlah' => 0, 'nilai' => 0]);
        $pesanan = Order::where('business_id', $businessId)->where('status_pembayaran', 'settlement')->where('status_pesanan', '!=', 'dibatalkan')
            ->select(['id', 'total_bayar', 'status_pesanan', 'selesai_at'])
            ->with('payment:id,order_id,transaction_status')
            ->withExists(['masalahTerbuka as ditinjau' => fn ($q) => $q->whereIn('jenis', MasalahPesanan::MENAHAN)])
            ->get();
        foreach ($pesanan as $o) {
            $k = self::kelompok($o);
            $kelompok[$k]['jumlah']++;
            $kelompok[$k]['nilai'] += (int) $o->total_bayar;
        }

        $cair = PencairanDana::where('business_id', $businessId)->whereIn('status', [...PencairanDana::AKTIF, 'ditransfer'])
            ->selectRaw('status, sum(jumlah) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($n) => (int) $n);

        return new self(
            $kelompok['dihitung']['nilai'],
            $kelompok['dihitung']['nilai'] - $cair->sum(),
            $cair['ditransfer'] ?? 0,
            array_intersect_key($kelompok, self::ALASAN),
            $kelompok['tanpa_tanggal'],
        );
    }

    public function totalTertahan(): int
    {
        return array_sum(array_column($this->tertahan, 'nilai'));
    }

    /** Alasan terberat didahulukan, jadi tiap pesanan hanya masuk satu kelompok. */
    private static function kelompok(Order $o): string
    {
        return match (true) {
            in_array($o->payment?->transaction_status, self::DANA_DITARIK, true) => 'dana_ditarik',
            (bool) $o->ditinjau => 'ditinjau_admin',
            $o->status_pesanan !== 'selesai' => 'belum_selesai',
            $o->selesai_at === null => 'tanpa_tanggal',
            $o->selesai_at->gt(now()->subDays(config('pencairan.masa_tunggu_hari'))) => 'masa_tunggu',
            default => 'dihitung',
        };
    }
}
