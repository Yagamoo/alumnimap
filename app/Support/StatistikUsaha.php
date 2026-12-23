<?php

namespace App\Support;

use App\Models\BusinessAnalytic;
use App\Models\OrderItem;
use App\Models\Review;
use Carbon\CarbonImmutable;

/** Angka untuk halaman Statistik Usaha dan dashboard alumni. Semua dihitung di database, dengan jumlah kueri tetap. */
class StatistikUsaha
{
    /** Pilihan di URL => [label, jumlah titik grafik, satuan] */
    public const RENTANG = [
        '7-hari' => ['7 hari', 7, 'hari'],
        '30-hari' => ['30 hari', 30, 'hari'],
        '6-bulan' => ['6 bulan', 6, 'bulan'],
        '12-bulan' => ['12 bulan', 12, 'bulan'],
    ];

    public const BAWAAN = '30-hari';

    public const JENIS = ['view_profile' => 'Kunjungan profil', 'click_route' => 'Klik rute', 'click_contact' => 'Klik kontak'];

    /**
     * Hari ini atau bulan ini selalu ikut. Pembandingnya adalah hari sebanyak itu tepat sebelumnya.
     * `akhir` adalah besok pukul 00.00 dan tidak ikut dihitung.
     *
     * @return array{satuan: string, titik: CarbonImmutable[], awal: CarbonImmutable, akhir: CarbonImmutable, awalLalu: CarbonImmutable}
     */
    public static function periode(string $rentang): array
    {
        [, $n, $satuan] = self::RENTANG[$rentang];
        $hariIni = CarbonImmutable::today();
        $akhir = $hariIni->addDay();
        $terakhir = $satuan === 'hari' ? $hariIni : $hariIni->startOfMonth();
        $titik = array_map(fn (int $i) => $satuan === 'hari' ? $terakhir->subDays($i) : $terakhir->subMonths($i), range($n - 1, 0));

        return ['satuan' => $satuan, 'titik' => $titik, 'awal' => $titik[0], 'akhir' => $akhir, 'awalLalu' => $titik[0]->subDays((int) $titik[0]->diffInDays($akhir))];
    }

    /**
     * @param  int[]  $ids
     * @return array<string, array{total: int, lalu: int, persen: ?float, titik: array<int, array{label: string, nilai: int}>}> kuncinya sama dengan JENIS
     */
    public static function interaksi(array $ids, array $p): array
    {
        $panjang = $p['satuan'] === 'hari' ? 10 : 7; // 2026-12-23 atau 2026-12
        $dasar = fn () => BusinessAnalytic::whereIn('business_id', $ids)->toBase();

        $kini = $dasar()->where('created_at', '>=', $p['awal'])->where('created_at', '<', $p['akhir'])
            ->selectRaw("jenis_interaksi, substr(created_at, 1, {$panjang}) as waktu, count(*) as n")->groupBy('jenis_interaksi', 'waktu')
            ->get()->groupBy('jenis_interaksi')->map(fn ($g) => $g->pluck('n', 'waktu'));
        $lalu = $dasar()->where('created_at', '>=', $p['awalLalu'])->where('created_at', '<', $p['awal'])
            ->selectRaw('jenis_interaksi, count(*) as n')->groupBy('jenis_interaksi')->pluck('n', 'jenis_interaksi');

        return collect(self::JENIS)->map(function ($_, string $jenis) use ($kini, $lalu, $p, $panjang) {
            $titik = array_map(fn (CarbonImmutable $t) => [
                'label' => $t->translatedFormat($p['satuan'] === 'hari' ? 'j M' : 'M Y'),
                'nilai' => (int) ($kini[$jenis][substr($t->toDateString(), 0, $panjang)] ?? 0),
            ], $p['titik']);
            $total = array_sum(array_column($titik, 'nilai'));
            $dulu = (int) ($lalu[$jenis] ?? 0);

            return ['total' => $total, 'lalu' => $dulu, 'persen' => $dulu ? round(($total - $dulu) / $dulu * 100, 1) : null, 'titik' => $titik];
        })->all();
    }

    /**
     * Pesanan yang dihitung ditentukan SaldoUsaha::terjual(), menurut waktu pesanan dibuat.
     *
     * @param  int[]  $ids
     * @return array{nilai: int, pesanan: int, rata: int, selesai: int, berjalan: int, diskon: int}
     */
    public static function penjualan(array $ids, array $p): array
    {
        $r = self::terjual($ids, $p)->selectRaw("count(*) as pesanan, coalesce(sum(total_bayar), 0) as nilai, coalesce(sum(diskon_nominal), 0) as diskon,
            coalesce(sum(case when status_pesanan = 'selesai' then 1 else 0 end), 0) as selesai")->toBase()->first();
        $n = (int) $r->pesanan;

        return [
            'nilai' => (int) $r->nilai, 'pesanan' => $n, 'rata' => $n ? (int) round($r->nilai / $n) : 0,
            'selesai' => (int) $r->selesai, 'berjalan' => $n - (int) $r->selesai, 'diskon' => (int) $r->diskon,
        ];
    }

    /**
     * Lima produk dengan barang terjual terbanyak. Satu produk dihitung sekali walau pernah diganti nama;
     * yang tampil adalah nama pada pesanan terakhirnya.
     *
     * @param  int[]  $ids
     * @return array<int, array{nama: string, jumlah: int, business_id: int}>
     */
    public static function terlaris(array $ids, array $p): array
    {
        $baris = self::terjual($ids, $p)->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->selectRaw('order_items.product_id, orders.business_id, sum(order_items.jumlah) as terjual, max(order_items.id) as terakhir')
            ->groupBy('order_items.product_id', 'orders.business_id')->orderByDesc('terjual')->orderBy('order_items.product_id')
            ->limit(5)->toBase()->get();
        $nama = OrderItem::whereIn('id', $baris->pluck('terakhir'))->pluck('nama_produk', 'id');

        return $baris->map(fn ($r) => ['nama' => $nama[$r->terakhir], 'jumlah' => (int) $r->terjual, 'business_id' => (int) $r->business_id])->all();
    }

    /**
     * Semua ulasan tanpa batas rentang, sama dengan yang tampil di halaman usaha.
     *
     * @param  int[]  $ids
     * @return array{jumlah: int, rata: ?float, sebaran: array<int, int>}
     */
    public static function ulasan(array $ids): array
    {
        $ada = Review::whereIn('business_id', $ids)->selectRaw('rating, count(*) as n')->groupBy('rating')->pluck('n', 'rating');
        $sebaran = collect([5, 4, 3, 2, 1])->mapWithKeys(fn (int $b) => [$b => (int) ($ada[$b] ?? 0)]);
        $n = $sebaran->sum();

        return ['jumlah' => $n, 'rata' => $n ? round($sebaran->map(fn ($k, $b) => $k * $b)->sum() / $n, 1) : null, 'sebaran' => $sebaran->all()];
    }

    /** @param  int[]  $ids */
    private static function terjual(array $ids, array $p)
    {
        return SaldoUsaha::terjual()->whereIn('orders.business_id', $ids)
            ->where('orders.created_at', '>=', $p['awal'])->where('orders.created_at', '<', $p['akhir']);
    }
}
