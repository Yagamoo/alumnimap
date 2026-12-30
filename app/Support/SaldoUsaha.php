<?php

namespace App\Support;

use App\Models\MasalahPesanan;
use App\Models\Order;
use App\Models\PencairanDana;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
        return self::hitungBanyak([$businessId])[$businessId];
    }

    /**
     * Selalu dua kueri, berapa pun jumlah usahanya.
     *
     * @param  int[]  $businessIds
     * @return Collection<int, self> kuncinya id usaha
     */
    public static function hitungBanyak(array $businessIds): Collection
    {
        $ada = self::susun(self::pesanan()->whereIn('orders.business_id', $businessIds), PencairanDana::whereIn('business_id', $businessIds));

        return collect($businessIds)->mapWithKeys(fn (int $id) => [$id => $ada[$id] ?? self::dari([], [])]);
    }

    /** @return Collection<int, self> semua usaha yang pernah punya pesanan lunas atau pencairan, termasuk yang sudah dihapus */
    public static function semua(): Collection
    {
        return self::susun(self::pesanan(), PencairanDana::query());
    }

    /**
     * Pesanan yang membentuk nilaiDihitung.
     *
     * @param  int[]  $businessIds
     * @return Collection<int, Collection<int, Order>> kuncinya id usaha
     */
    public static function pesananDihitung(array $businessIds): Collection
    {
        [$kelompok, $isi] = self::kelompok();

        return self::pesanan()->whereIn('orders.business_id', $businessIds)->whereRaw("{$kelompok} = 'dihitung'", $isi)
            ->latest('selesai_at')->latest('id')->get(['id', 'order_number', 'business_id', 'total_bayar', 'selesai_at'])->groupBy('business_id');
    }

    /** Pesanan lunas berstatus selesai tanpa tanggal selesai. Tidak masuk saldo sampai tanggalnya diperiksa. */
    public static function pesananTanpaTanggal(): Collection
    {
        [$kelompok, $isi] = self::kelompok();

        return self::pesanan()->with('business:id,nama_usaha')->whereRaw("{$kelompok} = 'tanpa_tanggal'", $isi)
            ->oldest('id')->get(['id', 'order_number', 'business_id', 'total_bayar', 'created_at']);
    }

    public function totalTertahan(): int
    {
        return array_sum(array_column($this->tertahan, 'nilai'));
    }

    /** Pencairan yang belum ditransfer. */
    public function aktif(): int
    {
        return $this->nilaiDihitung - $this->tersedia - $this->ditransfer;
    }

    /** Pesanan yang benar-benar terjual: lunas, tidak dibatalkan, dan dananya tidak ditarik bank. Dipakai juga oleh StatistikUsaha. */
    public static function terjual(): Builder
    {
        [$ditarik, $isi] = self::danaDitarik();

        return self::pesanan()->whereRaw("not {$ditarik}", $isi);
    }

    /** @return array{string, array} */
    private static function danaDitarik(): array
    {
        return ['exists (select 1 from midtrans_payments mp where mp.order_id = orders.id and mp.transaction_status in ('
            .implode(', ', array_fill(0, count(self::DANA_DITARIK), '?')).'))', self::DANA_DITARIK];
    }

    /** Pesanan lunas yang uangnya untuk penjual. */
    private static function pesanan(): Builder
    {
        return Order::where('orders.status_pembayaran', 'settlement')->where('orders.status_pesanan', '!=', 'dibatalkan');
    }

    /** @return Collection<int, self> */
    private static function susun(Builder $pesanan, Builder $pencairan): Collection
    {
        [$kelompok, $isi] = self::kelompok();
        $nilai = $pesanan->selectRaw("business_id, {$kelompok} as kelompok, count(*) as jumlah, sum(total_bayar) as nilai", $isi)
            ->groupBy('business_id', 'kelompok')->toBase()->get()->groupBy('business_id');
        $cair = $pencairan->whereIn('status', [...PencairanDana::AKTIF, 'ditransfer'])
            ->selectRaw('business_id, status, sum(jumlah) as nilai')->groupBy('business_id', 'status')->toBase()->get()->groupBy('business_id');

        return $nilai->keys()->merge($cair->keys())->unique()->mapWithKeys(fn (int $id) => [$id => self::dari(
            ($nilai[$id] ?? collect())->mapWithKeys(fn ($r) => [$r->kelompok => ['jumlah' => (int) $r->jumlah, 'nilai' => (int) $r->nilai]])->all(),
            ($cair[$id] ?? collect())->mapWithKeys(fn ($r) => [$r->status => (int) $r->nilai])->all(),
        )]);
    }

    /**
     * @param  array<string, array{jumlah: int, nilai: int}>  $kelompok
     * @param  array<string, int>  $cair
     */
    private static function dari(array $kelompok, array $cair): self
    {
        $kosong = ['jumlah' => 0, 'nilai' => 0];
        $dihitung = ($kelompok['dihitung'] ?? $kosong)['nilai'];

        return new self(
            $dihitung,
            $dihitung - array_sum($cair),
            $cair['ditransfer'] ?? 0,
            [...array_fill_keys(array_keys(self::ALASAN), $kosong), ...array_intersect_key($kelompok, self::ALASAN)],
            $kelompok['tanpa_tanggal'] ?? $kosong,
        );
    }

    /**
     * Ekspresi SQL yang memasukkan tiap pesanan ke satu kelompok. Alasan terberat didahulukan.
     *
     * @return array{string, array}
     */
    private static function kelompok(): array
    {
        [$ditarik, $isiDitarik] = self::danaDitarik();
        $menahan = implode(', ', array_fill(0, count(MasalahPesanan::MENAHAN), '?'));

        return [
            "case when {$ditarik} then 'dana_ditarik'"
            ." when exists (select 1 from masalah_pesanan ms where ms.order_id = orders.id and ms.status = 'terbuka' and ms.jenis in ({$menahan})) then 'ditinjau_admin'"
            ." when orders.status_pesanan <> 'selesai' then 'belum_selesai'"
            ." when orders.selesai_at is null then 'tanpa_tanggal'"
            ." when orders.selesai_at > ? then 'masa_tunggu' else 'dihitung' end",
            [...$isiDitarik, ...MasalahPesanan::MENAHAN, now()->subDays(config('pencairan.masa_tunggu_hari'))->toDateTimeString()],
        ];
    }
}
