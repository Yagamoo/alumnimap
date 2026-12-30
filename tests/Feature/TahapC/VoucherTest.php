<?php

namespace Tests\Feature\TahapC;

use App\Models\AlumniProfile;
use App\Models\Business;
use App\Models\PromoVoucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private AlumniProfile $pemilik;

    private Business $usaha;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pemilik = $this->buatAlumni();
        $this->usaha = $this->buatUsaha($this->pemilik);
        $this->actingAs($this->pemilik->user);
    }

    private function isian(array $ubah = []): array
    {
        return [
            'kode_promo' => 'HEMAT10', 'tipe_diskon' => 'persentase', 'nilai_diskon' => 10, 'maks_potongan' => 25000, 'min_pembelian' => 50000,
            'kuota_penggunaan' => 100, 'tanggal_mulai' => '2026-12-01T00:00', 'tanggal_berakhir' => '2027-01-31T23:59', 'is_active' => '1', ...$ubah,
        ];
    }

    private function tambah(array $ubah = [])
    {
        return $this->post(route('portal.voucher.store', $this->usaha), $this->isian($ubah));
    }

    public function test_alumni_lain_masyarakat_dan_admin_ditolak(): void
    {
        $voucher = $this->buatVoucher($this->usaha);
        $lain = $this->buatAlumni();
        $this->buatUsaha($lain);

        foreach ([$lain->user, $this->buatMasyarakat(), $this->buatAdmin()] as $user) {
            $this->actingAs($user);
            $this->get(route('portal.voucher.create', $this->usaha))->assertForbidden();
            $this->tambah()->assertForbidden();
            $this->get(route('portal.voucher.edit', $voucher))->assertForbidden();
            $this->put(route('portal.voucher.update', $voucher), $this->isian())->assertForbidden();
            $this->post(route('portal.voucher.status', $voucher), ['is_active' => '0'])->assertForbidden();
            $this->delete(route('portal.voucher.destroy', $voucher))->assertForbidden();
        }
        $this->actingAs($lain->user)->get(route('portal.voucher.index', ['usaha' => $this->usaha->id]))->assertNotFound();

        $this->assertSame($voucher->kode_promo, PromoVoucher::sole()->kode_promo);
        $this->assertTrue($voucher->fresh()->is_active);
    }

    public function test_usaha_belum_approved_hanya_bisa_melihat_voucher(): void
    {
        $voucher = $this->buatVoucher($this->usaha);
        $this->usaha->update(['status_verifikasi' => 'pending']);

        $this->get(route('portal.voucher.index'))->assertOk()->assertSee($voucher->kode_promo)->assertSee('menunggu verifikasi')
            ->assertDontSee(route('portal.voucher.edit', $voucher));
        $this->tambah()->assertForbidden();
        $this->delete(route('portal.voucher.destroy', $voucher))->assertForbidden();
    }

    public function test_kode_diubah_ke_kapital_dan_unik_di_seluruh_aplikasi(): void
    {
        $this->get(route('portal.voucher.create', $this->usaha))->assertOk();
        $this->tambah(['kode_promo' => ' hemat10 '])->assertSessionHasNoErrors();
        $this->assertSame('HEMAT10', PromoVoucher::sole()->kode_promo);

        $lain = $this->buatAlumni();
        $usahaLain = $this->buatUsaha($lain);
        $this->actingAs($lain->user)->post(route('portal.voucher.store', $usahaLain), $this->isian(['kode_promo' => 'Hemat10']))
            ->assertSessionHasErrors('kode_promo');

        foreach (['', 'ABC', 'HEMAT 10', 'HEMAT-10', str_repeat('A', 21)] as $kode) {
            $this->post(route('portal.voucher.store', $usahaLain), $this->isian(['kode_promo' => $kode]))->assertSessionHasErrors('kode_promo');
        }
        $this->assertSame(1, PromoVoucher::count());
    }

    public function test_nilai_voucher_yang_tidak_sah_ditolak(): void
    {
        $nominal = ['tipe_diskon' => 'nominal', 'maks_potongan' => ''];
        foreach ([
            ['nilai_diskon', ['nilai_diskon' => 0]], ['nilai_diskon', ['nilai_diskon' => 101]], ['nilai_diskon', ['nilai_diskon' => '10.5']],
            ['nilai_diskon', [...$nominal, 'nilai_diskon' => 999]], ['nilai_diskon', [...$nominal, 'nilai_diskon' => 1000000000]],
            ['tipe_diskon', ['tipe_diskon' => 'gratis']],
            ['maks_potongan', ['tipe_diskon' => 'nominal', 'nilai_diskon' => 5000, 'maks_potongan' => 1000]],
            ['maks_potongan', ['maks_potongan' => 0]],
            ['min_pembelian', ['min_pembelian' => -1]], ['min_pembelian', ['min_pembelian' => '99999999999999']],
            ['kuota_penggunaan', ['kuota_penggunaan' => 0]], ['kuota_penggunaan', ['kuota_penggunaan' => 1000001]],
            ['tanggal_berakhir', ['tanggal_berakhir' => '2026-12-01T00:00']], ['tanggal_mulai', ['tanggal_mulai' => 'besok']],
        ] as [$kolom, $ubah]) {
            $this->tambah($ubah)->assertSessionHasErrors($kolom);
        }
        $this->assertSame(0, PromoVoucher::count());

        $this->tambah([...$nominal, 'nilai_diskon' => 1000, 'min_pembelian' => ''])->assertSessionHasNoErrors();
        $this->assertNull(PromoVoucher::sole()->maks_potongan);
        $this->tambah(['kode_promo' => 'PENUH', 'nilai_diskon' => 100, 'maks_potongan' => ''])->assertSessionHasNoErrors();
    }

    public function test_mengubah_tipe_ke_nominal_mengosongkan_maks_potongan(): void
    {
        $voucher = $this->buatVoucher($this->usaha, ['maks_potongan' => 5000]);
        $isian = $this->isian(['tipe_diskon' => 'nominal', 'nilai_diskon' => 5000]);
        unset($isian['maks_potongan']);

        $this->put(route('portal.voucher.update', $voucher), $isian)->assertSessionHasNoErrors();

        $this->assertNull($voucher->fresh()->maks_potongan);
    }

    public function test_kuota_tidak_boleh_di_bawah_jumlah_terpakai_dan_jumlah_terpakai_tidak_bisa_diubah(): void
    {
        $voucher = $this->buatVoucher($this->usaha, ['kuota_penggunaan' => 10, 'jumlah_terpakai' => 4]);
        $this->get(route('portal.voucher.edit', $voucher))->assertOk()->assertSee('2026');

        $this->put(route('portal.voucher.update', $voucher), $this->isian(['kuota_penggunaan' => 3]))->assertSessionHasErrors('kuota_penggunaan');
        $this->put(route('portal.voucher.update', $voucher), $this->isian(['kuota_penggunaan' => 4, 'jumlah_terpakai' => 0]))->assertSessionHasNoErrors();

        $this->assertSame([4, 4], [$voucher->fresh()->kuota_penggunaan, $voucher->fresh()->jumlah_terpakai]);
        $this->tambah(['kode_promo' => 'BARU1', 'jumlah_terpakai' => 7])->assertSessionHasNoErrors();
        $this->assertSame(0, PromoVoucher::where('kode_promo', 'BARU1')->sole()->jumlah_terpakai);
    }

    public function test_voucher_yang_pernah_dipakai_hanya_bisa_dinonaktifkan(): void
    {
        $terpakai = $this->buatVoucher($this->usaha, ['jumlah_terpakai' => 1]);
        // Pesanan yang belum lunas belum menaikkan jumlah_terpakai, tetapi vouchernya sudah dipakai.
        $dipesan = $this->buatVoucher($this->usaha);
        $this->buatPesanan($this->buatMasyarakat(), $this->buatProduk($this->usaha), ['voucher_id' => $dipesan->id, 'status_pembayaran' => 'pending']);

        foreach ([$terpakai, $dipesan] as $v) {
            $this->delete(route('portal.voucher.destroy', $v))->assertSessionHas('error');
            $this->assertModelExists($v);
            $this->post(route('portal.voucher.status', $v), ['is_active' => '0'])->assertSessionHas('success');
            $this->assertFalse($v->fresh()->is_active);
        }

        $baru = $this->buatVoucher($this->usaha);
        $this->delete(route('portal.voucher.destroy', $baru))->assertSessionHas('success');
        $this->assertModelMissing($baru);
    }

    public function test_status_voucher_jelas(): void
    {
        $kasus = [
            'Aktif' => [],
            'Belum mulai' => ['tanggal_mulai' => now()->addHour()],
            'Kedaluwarsa' => ['tanggal_mulai' => now()->subDays(3), 'tanggal_berakhir' => now()->subHour()],
            'Kuota habis' => ['kuota_penggunaan' => 2, 'jumlah_terpakai' => 2],
            'Nonaktif' => ['is_active' => false],
        ];
        foreach ($kasus as $label => $atribut) {
            PromoVoucher::query()->delete();
            $v = $this->buatVoucher($this->usaha, $atribut);
            $this->get(route('portal.voucher.index'))->assertSeeInOrder([$v->kode_promo, 'data-status="'.$v->status().'"', $label], false);
            // Label "Aktif" harus sejalan dengan scope yang dipakai saat checkout.
            $this->assertSame($label === 'Aktif', PromoVoucher::active()->exists(), $label);
        }
    }
}
