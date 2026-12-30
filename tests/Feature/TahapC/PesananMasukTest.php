<?php

namespace Tests\Feature\TahapC;

use App\Models\Business;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class PesananMasukTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    private Product $produk;

    private User $penjual;

    private User $pembeli;

    private Order $pesanan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->penjual = $this->usaha->alumniProfile->user;
        $this->produk = $this->buatProduk($this->usaha, ['stock' => 9]);
        $this->pembeli = $this->buatMasyarakat();
        $this->pesanan = $this->buatPesanan($this->pembeli, $this->produk, ['nama_pembeli' => 'Siti Pembeli', 'no_wa_pembeli' => '6281200001111']);
        $this->actingAs($this->penjual);
    }

    private function ubah(string $status, ?Order $pesanan = null)
    {
        return $this->post(route('portal.pesanan.status', $pesanan ?? $this->pesanan), ['status' => $status]);
    }

    private function statusKini(): string
    {
        return $this->pesanan->fresh()->status_pesanan;
    }

    // ------------------------------------------------------------ Daftar dan akses

    public function test_hanya_pesanan_lunas_yang_tampil_dan_data_pembeli_tertutup_sebelum_lunas(): void
    {
        $belum = $this->buatPesanan($this->pembeli, $this->produk, ['status_pembayaran' => 'pending', 'nama_pembeli' => 'Rahasia Dulu']);

        $this->get(route('portal.pesanan.index'))->assertOk()->assertSee($this->pesanan->order_number)->assertSee('Siti Pembeli')
            ->assertDontSee($belum->order_number)->assertDontSee('Rahasia Dulu');
        $this->get(route('portal.pesanan.show', $this->pesanan))->assertOk()->assertSee('6281200001111')->assertSee('Kopi Susu');
        foreach (['pending', 'expire', 'cancel', 'deny'] as $status) {
            $belum->update(['status_pembayaran' => $status]);
            $this->get(route('portal.pesanan.show', $belum))->assertNotFound();
            $this->ubah('diproses', $belum)->assertNotFound();
        }
    }

    public function test_badge_menghitung_pesanan_baru_dan_filter_status_bekerja(): void
    {
        $lain = $this->buatPesanan($this->pembeli, $this->produk, ['status_pesanan' => 'diproses']);

        $this->get(route('portal.dashboard'))->assertSee('data-badge="portal.pesanan.*:1"', false);
        $this->get(route('portal.pesanan.index', ['tab' => 'diproses']))->assertSee($lain->order_number)->assertDontSee($this->pesanan->order_number);
        $this->get(route('portal.pesanan.index', ['tab' => 'ngawur']))->assertOk()->assertSee($this->pesanan->order_number);
        $this->ubah('diproses');
        $this->get(route('portal.dashboard'))->assertDontSee('data-badge="portal.pesanan.*', false);
    }

    public function test_pesanan_usaha_lain_tidak_bisa_diakses(): void
    {
        $this->actingAs($this->buatUsaha($this->buatAlumni())->alumniProfile->user);
        $this->get(route('portal.pesanan.index'))->assertDontSee($this->pesanan->order_number);
        $this->get(route('portal.pesanan.show', $this->pesanan))->assertForbidden();
        $this->ubah('diproses')->assertForbidden();
        $this->post(route('portal.pesanan.ajukan-batal', $this->pesanan), ['alasan' => 'Stok rusak semua'])->assertForbidden();

        $this->actingAs($this->pembeli);
        $this->get(route('portal.pesanan.show', $this->pesanan))->assertForbidden();
        $this->ubah('diproses')->assertForbidden();
        $this->actingAs($this->buatAdmin());
        $this->ubah('diproses')->assertForbidden();
        $this->assertSame('baru', $this->statusKini());
    }

    // ------------------------------------------------------------ Alur status

    public function test_alur_pickup_dan_kurir(): void
    {
        foreach (['pickup' => ['diproses', 'siap_diambil', 'selesai'], 'kurir' => ['diproses', 'dikirim', 'selesai']] as $metode => $alur) {
            $this->pesanan = $this->buatPesanan($this->pembeli, $this->produk, ['metode_penyerahan' => $metode]);
            foreach ($alur as $status) {
                $this->ubah($status)->assertSessionHas('success');
                $this->assertSame($status, $this->statusKini());
                $this->assertNotNull($this->pesanan->fresh()->{"{$status}_at"});
            }
        }
    }

    public function test_lompatan_mundur_dan_jalur_yang_salah_ditolak(): void
    {
        foreach (['siap_diambil', 'selesai', 'dikirim', 'baru', 'dibatalkan', 'ngawur', ''] as $status) {
            $this->ubah($status);
            $this->assertSame('baru', $this->statusKini());
        }
        $this->ubah('diproses');
        foreach (['baru', 'diproses', 'dikirim', 'selesai'] as $status) {
            $this->ubah($status)->assertSessionHas('error');
            $this->assertSame('diproses', $this->statusKini());
        }
        $this->ubah('siap_diambil');
        $this->ubah('selesai');
        $this->ubah('diproses')->assertSessionHas('error');
        $this->assertSame('selesai', $this->statusKini());
    }

    public function test_usaha_yang_menunggu_verifikasi_ulang_tetap_bisa_memproses(): void
    {
        $this->usaha->update(['status_verifikasi' => 'pending']);

        $this->ubah('diproses')->assertSessionHas('success');
    }

    public function test_penjual_yang_disuspend_tidak_bisa_memproses(): void
    {
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $this->get(route('portal.pesanan.show', $this->pesanan))->assertOk()->assertSee('disuspend')->assertDontSee('value="diproses"', false);
        $this->ubah('diproses')->assertSessionHas('error');
        $this->post(route('portal.pesanan.ajukan-batal', $this->pesanan), ['alasan' => 'Stok rusak semua'])->assertSessionHas('error');

        $this->usaha->update(['status_verifikasi' => 'approved']);
        $this->penjual->update(['status_akun' => 'suspended']);
        $this->ubah('diproses')->assertRedirect(route('login'));
        $this->assertSame('baru', $this->statusKini());
        $this->assertSame(0, $this->pesanan->masalah()->count());
    }

    public function test_penanda_menahan_penjual_kecuali_pembayaran_ganda(): void
    {
        $m = $this->pesanan->masalah()->create(['jenis' => 'perlu_refund', 'alasan' => 'Ada lebih dari satu pembayaran.']);
        $this->ubah('diproses')->assertSessionHas('success');

        foreach (['perlu_admin', 'permintaan_batal'] as $jenis) {
            $m->update(['jenis' => $jenis]);
            $this->ubah('siap_diambil')->assertSessionHas('error');
            $this->get(route('portal.pesanan.show', $this->pesanan))->assertDontSee('value="siap_diambil"', false);
        }
        $m->update(['status' => 'selesai']);
        $this->ubah('siap_diambil')->assertSessionHas('success');
    }

    // ------------------------------------------------------------ Pengajuan pembatalan

    public function test_pengajuan_pembatalan_butuh_alasan_dan_hanya_sebelum_dikirim(): void
    {
        $ajukan = fn (string $alasan = 'Stok rusak semua') => $this->post(route('portal.pesanan.ajukan-batal', $this->pesanan), ['alasan' => $alasan]);
        $ajukan('')->assertSessionHasErrors('alasan');
        $ajukan('abc')->assertSessionHasErrors('alasan');
        $ajukan(str_repeat('a', 401))->assertSessionHasErrors('alasan');

        foreach (['dikirim', 'selesai', 'dibatalkan'] as $status) {
            $this->pesanan->update(['status_pesanan' => $status]);
            $ajukan()->assertSessionHas('error');
        }
        $this->assertSame(0, $this->pesanan->masalah()->count());

        foreach (['baru', 'diproses', 'siap_diambil'] as $status) {
            $this->pesanan->masalah()->delete();
            $this->pesanan->update(['status_pesanan' => $status]);
            $ajukan()->assertSessionHas('success');
            $ajukan()->assertSessionHas('error'); // satu pengajuan terbuka saja
            $this->assertSame([$status, 1], [$this->statusKini(), $this->pesanan->masalah()->count()]);
        }
        $this->assertSame([$this->penjual->id, 'Stok rusak semua'], [$this->pesanan->masalah()->sole()->diajukan_oleh, $this->pesanan->masalah()->sole()->alasan]);
    }
}
