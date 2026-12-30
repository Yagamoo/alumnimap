<?php

namespace Tests\Feature\TahapH;

use App\Models\Business;
use App\Models\BusinessAnalytic;
use App\Models\Order;
use App\Models\Review;
use App\Support\SaldoUsaha;
use App\Support\StatistikUsaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\TahapF\DataPencairan;
use Tests\TestCase;

/** Angka harapan di sini dihitung manual. "Sekarang" adalah Rabu, 23 Desember 2026, 10.00 WIB. */
class StatistikUsahaTest extends TestCase
{
    use DataPencairan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPencairan();
    }

    private function buka(array $query = []): TestResponse
    {
        return $this->actingAs($this->penjual)->get(route('portal.statistik', $query));
    }

    private function catat(string $jenis, string $waktu, int $kali = 1, ?Business $usaha = null): void
    {
        BusinessAnalytic::insert(array_fill(0, $kali, [
            'business_id' => ($usaha ?? $this->usaha)->id, 'jenis_interaksi' => $jenis, 'created_at' => $waktu, 'updated_at' => $waktu,
        ]));
    }

    private function dipesan(string $waktu, int $total, array $atribut = [], ?string $midtrans = 'settlement', $produk = null): Order
    {
        $o = $this->pesanan($total, $atribut, $midtrans, $produk);
        DB::table('orders')->where('id', $o->id)->update(['created_at' => $waktu]);

        return $o;
    }

    // ------------------------------------------------------------ Hak akses

    public function test_hanya_alumni_yang_bisa_membuka(): void
    {
        $this->get(route('portal.statistik'))->assertRedirect(route('login'));
        $this->actingAs($this->pembeli)->get(route('portal.statistik'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('portal.statistik'))->assertForbidden();
        $this->buka()->assertOk()->assertSee('Statistik Usaha');
    }

    public function test_usaha_orang_lain_yang_dihapus_atau_tidak_ada_ditolak_403(): void
    {
        $lain = $this->buatUsaha($this->buatAlumni());
        $hapus = $this->buatUsaha($this->usaha->alumniProfile);
        $hapus->delete();
        foreach ([$lain->id, $hapus->id, 999999, 'abc', '1 or 1=1', $this->usaha->id.'x'] as $id) {
            $this->buka(['usaha' => $id])->assertForbidden();
        }
        $this->buka(['usaha' => [$lain->id]])->assertForbidden();
        $this->buka(['usaha' => $this->usaha->id])->assertOk();
    }

    public function test_angka_usaha_orang_lain_tidak_ikut_di_semua_usaha_saya(): void
    {
        $lain = $this->buatUsaha($this->buatAlumni());
        $kedua = $this->buatUsaha($this->usaha->alumniProfile, 'approved', ['nama_usaha' => 'Usaha Kedua']);
        $this->catat('view_profile', '2026-12-20 08:00:00', 2);
        $this->catat('view_profile', '2026-12-20 08:00:00', 3, $kedua);
        $this->catat('view_profile', '2026-12-20 08:00:00', 50, $lain);
        $this->dipesan('2026-12-20 08:00:00', 10000);
        $this->dipesan('2026-12-20 08:00:00', 20000, [], 'settlement', $this->buatProduk($kedua));
        $this->dipesan('2026-12-20 08:00:00', 900000, [], 'settlement', $this->buatProduk($lain));

        $semua = $this->buka();
        $this->assertSame(5, $semua->viewData('interaksi')['view_profile']['total']);
        $this->assertSame(30000, $semua->viewData('penjualan')['nilai']);
        $satu = $this->buka(['usaha' => $kedua->id]);
        $this->assertSame(3, $satu->viewData('interaksi')['view_profile']['total']);
        $this->assertSame(20000, $satu->viewData('penjualan')['nilai']);
    }

    public function test_usaha_disuspend_tetap_bisa_dilihat_pemilik(): void
    {
        $this->catat('view_profile', '2026-12-20 08:00:00', 4);
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $r = $this->buka(['usaha' => $this->usaha->id])->assertOk();
        $this->assertSame(4, $r->viewData('interaksi')['view_profile']['total']);
    }

    // ------------------------------------------------------------ Rentang

    public static function rentang(): array
    {
        return [
            // rentang => titik, awal, awal pembanding. Pembanding berakhir tepat sebelum awal.
            ['7-hari', 7, '2026-12-17', '2026-12-10'],
            ['30-hari', 30, '2026-11-24', '2026-10-25'],
            ['6-bulan', 6, '2026-07-01', '2026-01-06'], // 1 Jul-23 Des = 176 hari
            ['12-bulan', 12, '2026-01-01', '2025-01-09'], // 1 Jan-23 Des = 357 hari
        ];
    }

    #[DataProvider('rentang')]
    public function test_batas_rentang_dan_pembandingnya(string $rentang, int $titik, string $awal, string $awalLalu): void
    {
        $sehari = fn (string $t) => date('Y-m-d', strtotime("$t -1 day"));
        $this->catat('view_profile', '2026-12-23 23:59:59', 1);
        $this->catat('view_profile', "$awal 00:00:00", 10);
        $this->catat('view_profile', $sehari($awal).' 23:59:59', 100);
        $this->catat('view_profile', "$awalLalu 00:00:00", 1000);
        $this->catat('view_profile', $sehari($awalLalu).' 23:59:59', 5);
        $this->catat('view_profile', '2026-12-24 00:00:00', 7);

        $i = $this->buka(['rentang' => $rentang])->assertOk()->viewData('interaksi')['view_profile'];
        $this->assertSame([11, 1100], [$i['total'], $i['lalu']]);
        $this->assertCount($titik, $i['titik']);
        $this->assertSame(10, $i['titik'][0]['nilai']);
        $this->assertSame(1, $i['titik'][$titik - 1]['nilai']);
        $this->assertSame(11, array_sum(array_column($i['titik'], 'nilai')));
        $this->assertSame(-99.0, $i['persen']); // (11 - 1100) / 1100
    }

    public function test_default_30_hari_dan_nilai_lain_kembali_ke_default(): void
    {
        foreach ([[], ['rentang' => '90-hari'], ['rentang' => ''], ['rentang' => ['7-hari']], ['rentang' => '<script>']] as $q) {
            $r = $this->buka($q)->assertOk();
            $this->assertSame('30-hari', $r->viewData('rentang'));
            $this->assertCount(30, $r->viewData('interaksi')['view_profile']['titik']);
        }
    }

    public function test_bulan_tidak_terlewat_saat_hari_ini_tanggal_31(): void
    {
        $this->travelTo('2027-03-31 23:30:00');
        $this->assertSame(['Okt 2026', 'Nov 2026', 'Des 2026', 'Jan 2027', 'Feb 2027', 'Mar 2027'],
            array_column(StatistikUsaha::interaksi([$this->usaha->id], StatistikUsaha::periode('6-bulan'))['view_profile']['titik'], 'label'));
    }

    public function test_pergantian_hari_memakai_waktu_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->travelTo('2026-12-31 17:30:00 UTC'); // 1 Januari 2027, 00.30 WIB
        $this->catat('click_route', '2026-12-31 23:59:59', 2);
        $this->catat('click_route', '2027-01-01 00:00:00', 3);
        $titik = $this->buka(['rentang' => '7-hari'])->viewData('interaksi')['click_route']['titik'];
        $this->assertSame([['label' => '31 Des', 'nilai' => 2], ['label' => '1 Jan', 'nilai' => 3]], array_slice($titik, -2));
    }

    // ------------------------------------------------------------ Interaksi

    public function test_perbandingan_naik_turun_tetap_dan_tanpa_pembanding(): void
    {
        $this->catat('view_profile', '2026-12-20 08:00:00', 6);
        $this->catat('view_profile', '2026-12-12 08:00:00', 4); // naik 50%
        $this->catat('click_route', '2026-12-20 08:00:00', 2);
        $this->catat('click_route', '2026-12-12 08:00:00', 3); // turun 33,3%
        $this->catat('click_contact', '2026-12-20 08:00:00', 5); // belum ada pembanding

        $r = $this->buka(['rentang' => '7-hari']);
        $i = $r->viewData('interaksi');
        $this->assertSame([50.0, -33.3, null], [$i['view_profile']['persen'], $i['click_route']['persen'], $i['click_contact']['persen']]);
        $r->assertSee('Naik 50%')->assertSee('Turun 33,3%')->assertSee('Belum ada pembanding');

        $this->catat('view_profile', '2026-12-12 08:00:00', 2);
        $this->buka(['rentang' => '7-hari'])->assertSee('Sama dengan periode sebelumnya');
    }

    public function test_hari_tanpa_data_tetap_nol_dan_grafik_punya_teks_dan_tabel(): void
    {
        $this->catat('view_profile', '2026-12-20 08:00:00', 3);
        $this->catat('click_route', '2026-12-22 08:00:00', 1);
        $r = $this->buka(['rentang' => '7-hari']);
        $this->assertSame([0, 0, 0, 3, 0, 0, 0], array_column($r->viewData('interaksi')['view_profile']['titik'], 'nilai'));
        $r->assertSee('aria-label="Kunjungan profil per hari, 17 Des 2026 sampai 23 Des 2026. Total 3, tertinggi 3 pada 20 Des."', false)
            ->assertSeeInOrder(['<table', '17 Des', '20 Des', '23 Des', '</table>'], false);
    }

    // ------------------------------------------------------------ Penjualan

    public function test_ringkasan_penjualan_sesuai_hitungan_manual(): void
    {
        $this->dipesan('2026-12-23 09:00:00', 45000, ['total_harga' => 50000, 'diskon_nominal' => 5000]);
        $this->dipesan('2026-12-01 09:00:00', 100001, ['status_pesanan' => 'diproses', 'selesai_at' => null]);
        $this->dipesan('2026-11-24 00:00:00', 30000, ['total_harga' => 32500, 'diskon_nominal' => 2500, 'status_pesanan' => 'baru', 'selesai_at' => null]);
        $this->dipesan('2026-11-23 23:59:59', 777777); // sebelum rentang

        // 45.000 + 100.001 + 30.000 = 175.001; 175.001 / 3 = 58.333,67; diskon 5.000 + 2.500
        $r = $this->buka();
        $this->assertSame(['nilai' => 175001, 'pesanan' => 3, 'rata' => 58334, 'selesai' => 1, 'berjalan' => 2, 'diskon' => 7500], $r->viewData('penjualan'));
        $r->assertSee('Rp 175.001')->assertSee('Rp 58.334')->assertSee('Rp 7.500')
            ->assertSee('tanggal pesanan dibuat')->assertSee(route('portal.pencairan.index'), false);
    }

    public function test_pesanan_batal_belum_lunas_refund_dan_chargeback_tidak_dihitung(): void
    {
        $t = '2026-12-20 08:00:00';
        $this->dipesan($t, 10000);
        $this->dipesan($t, 20000, ['status_pesanan' => 'dibatalkan']);
        foreach (['pending', 'expire', 'cancel', 'deny'] as $s) {
            $this->dipesan($t, 30000, ['status_pembayaran' => $s, 'status_pesanan' => 'baru'], $s);
        }
        foreach (['refund', 'partial_refund', 'chargeback', 'partial_chargeback'] as $s) {
            $this->dipesan($t, 40000, [], $s);
        }
        $r = $this->buka();
        $this->assertSame([10000, 1], [$r->viewData('penjualan')['nilai'], $r->viewData('penjualan')['pesanan']]);
        $this->assertSame([1], array_column($r->viewData('terlaris'), 'jumlah'));
    }

    public function test_nilai_penjualan_sama_dengan_dana_yang_dihitung_saldo(): void
    {
        $t = '2026-12-20 08:00:00';
        $this->dipesan($t, 11000); // masuk saldo
        $this->dipesan($t, 22000, ['selesai_at' => now()]); // masa tunggu
        $this->dipesan($t, 33000, ['status_pesanan' => 'dikirim', 'selesai_at' => null]);
        $this->dipesan($t, 44000, ['selesai_at' => null]); // tanpa tanggal selesai
        $this->dipesan($t, 55000)->masalah()->create(['jenis' => 'perlu_admin', 'status' => 'terbuka', 'alasan' => 'uji']);
        $this->dipesan($t, 66000, [], 'chargeback');

        $s = SaldoUsaha::hitung($this->usaha->id);
        $harap = $s->nilaiDihitung + $s->totalTertahan() + $s->tanpaTanggal['nilai'] - $s->tertahan['dana_ditarik']['nilai'];
        $this->assertSame(165000, $harap);
        $this->assertSame($harap, $this->buka()->viewData('penjualan')['nilai']);
    }

    public function test_lima_produk_terlaris_menurut_jumlah_barang(): void
    {
        $o = $this->dipesan('2026-12-20 08:00:00', 10000);
        $o->items()->delete();
        foreach ([3, 9, 1, 7, 5, 2] as $n) {
            $p = $this->buatProduk($this->usaha, ['nama_produk' => "Produk $n"]);
            $o->items()->create(['product_id' => $p->id, 'nama_produk' => "Produk $n", 'jumlah' => $n, 'harga_satuan' => 1, 'subtotal' => $n]);
        }
        $this->assertSame([['Produk 9', 9], ['Produk 7', 7], ['Produk 5', 5], ['Produk 3', 3], ['Produk 2', 2]],
            array_map(fn ($p) => [$p['nama'], $p['jumlah']], $this->buka()->viewData('terlaris')));
    }

    public function test_produk_dihapus_atau_diganti_nama_tetap_terhitung_dengan_nama_saat_dipesan(): void
    {
        $this->dipesan('2026-12-20 08:00:00', 10000);
        $this->dipesan('2026-12-21 08:00:00', 10000);
        $this->produk->update(['nama_produk' => 'Nama Baru']);
        $this->produk->delete();

        $r = $this->buka();
        $this->assertSame([['Kopi Susu', 2]], array_map(fn ($p) => [$p['nama'], $p['jumlah']], $r->viewData('terlaris')));
        $r->assertDontSee('Nama Baru');
    }

    public function test_nama_dan_kontak_pembeli_tidak_tampil(): void
    {
        $this->dipesan('2026-12-20 08:00:00', 10000, ['nama_pembeli' => 'Pembeli Rahasia', 'no_wa_pembeli' => '6289999888877', 'alamat_pengiriman' => 'Jalan Rahasia 7']);
        $this->buka()->assertDontSee('Pembeli Rahasia')->assertDontSee('6289999888877')->assertDontSee('Jalan Rahasia 7')->assertDontSee($this->pembeli->email);
    }

    // ------------------------------------------------------------ Ulasan, kosong, kueri

    public function test_rata_rata_dan_sebaran_ulasan(): void
    {
        foreach ([5, 5, 4, 2] as $n) {
            Review::create(['business_id' => $this->usaha->id, 'user_id' => $this->buatMasyarakat()->id, 'nama_pengulas' => 'Pengulas Rahasia', 'rating' => $n]);
        }
        $r = $this->buka(); // (5 + 5 + 4 + 2) / 4 = 4
        $this->assertSame(['jumlah' => 4, 'rata' => 4.0, 'sebaran' => [5 => 2, 4 => 1, 3 => 0, 2 => 1, 1 => 0]], $r->viewData('ulasan'));
        $r->assertDontSee('Pengulas Rahasia');
    }

    public function test_keadaan_kosong_punya_pesan_yang_jelas(): void
    {
        $this->buka()->assertOk()->assertSee('Belum ada kunjungan profil dalam rentang ini.')->assertSee('Belum ada penjualan dalam rentang ini.')
            ->assertSee('Belum ada ulasan.')->assertDontSee('role="img"', false);
        $tanpaUsaha = $this->buatAlumni()->user;
        $this->actingAs($tanpaUsaha)->get(route('portal.statistik'))->assertOk()->assertSee('Belum ada usaha.');
    }

    public function test_jumlah_kueri_tetap_walau_data_bertambah(): void
    {
        $hitung = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->buka(['rentang' => '12-bulan'])->assertOk();

            return count(DB::getQueryLog());
        };
        $this->dipesan('2026-12-20 08:00:00', 10000);
        $this->catat('view_profile', '2026-12-20 08:00:00');
        $hitung(); // pemanasan
        $sedikit = $hitung();

        foreach (range(1, 6) as $k) {
            $u = $this->buatUsaha($this->usaha->alumniProfile);
            foreach (range(1, 12) as $b) {
                $this->catat('view_profile', "2026-$b-05 08:00:00", 5, $u);
                $this->dipesan(sprintf('2026-%02d-05 08:00:00', $b), 10000, [], 'settlement', $this->buatProduk($u));
            }
        }
        $this->assertSame($sedikit, $hitung());
    }

    // ------------------------------------------------------------ Dashboard

    public function test_dashboard_memakai_tepat_enam_bulan_termasuk_bulan_ini(): void
    {
        $this->catat('view_profile', '2026-06-30 23:59:59', 50);
        $this->catat('view_profile', '2026-07-01 00:00:00', 2);
        $this->catat('view_profile', '2026-12-23 08:00:00', 3);
        $this->catat('click_route', '2026-06-30 23:59:59', 50);
        $this->catat('click_route', '2026-07-01 00:00:00', 1);

        $r = $this->actingAs($this->penjual)->get(route('portal.dashboard'))->assertOk()->assertSee(route('portal.statistik'), false)->assertSee('Lihat statistik');
        $this->assertSame([5, 1, 0], [$r->viewData('stat')['dilihat'], $r->viewData('stat')['rute'], $r->viewData('stat')['kontak']]);
        $this->assertSame([2, 0, 0, 0, 0, 3], array_column($r->viewData('grafik')['titik'], 'nilai'));

        $this->catat('view_profile', '2026-12-23 08:00:00', 1200);
        $this->get(route('portal.dashboard'))->assertSee('1.205');
    }
}
