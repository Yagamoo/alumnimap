<?php

namespace Tests\Feature\TahapL;

use App\Models\Product;
use App\Models\PromoVoucher;
use App\Support\Rupiah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

/** Titik ribuan hanya tampilan di browser. Server tetap menerima dan menulis angka bulat. */
class FormatUangTest extends TestCase
{
    use BuatData, RefreshDatabase;

    /** Tag input dengan nama itu, supaya atributnya bisa diperiksa. */
    private function input(string $html, string $nama): string
    {
        $this->assertSame(1, preg_match('/<input[^>]*\sname="'.$nama.'".*?>(?=\s*<)/s', $html, $m), $nama);

        return $m[0];
    }

    public function test_isian_uang_memakai_format_dan_tetap_berisi_angka_bulat_tanpa_javascript(): void
    {
        $usaha = $this->buatUsaha($profil = $this->buatAlumni());
        $produk = $this->buatProduk($usaha, ['harga' => Rupiah::MAKS]);
        $voucher = $this->buatVoucher($usaha, ['maks_potongan' => 1500000, 'min_pembelian' => 25000]);
        $this->actingAs($profil->user);

        $harga = $this->input($this->get(route('portal.produk.edit', $produk))->getContent(), 'harga');
        $html = $this->get(route('portal.voucher.edit', $voucher))->getContent();
        foreach ([[$harga, '999999999'], [$this->input($html, 'maks_potongan'), '1500000'], [$this->input($html, 'min_pembelian'), '25000'], [$this->input($html, 'nilai_diskon'), '10']] as [$tag, $nilai]) {
            $this->assertStringContainsString('x-uang=', $tag);
            $this->assertStringContainsString("value=\"{$nilai}\"", $tag);
            $this->assertStringContainsString('pattern="[0-9]*"', $tag);
            $this->assertStringNotContainsString('type="number"', $tag);
            $this->assertStringNotContainsString('maxlength', $tag); // memotong tempelan seperti "Rp 25.000"
            $this->assertStringNotContainsString('autocomplete="off"', $tag); // browser tidak memulihkannya setelah tombol Kembali
        }
    }

    public function test_server_tetap_menolak_titik_dan_menerima_angka_terbesar_tanpa_berubah(): void
    {
        $usaha = $this->buatUsaha($profil = $this->buatAlumni());
        $this->actingAs($profil->user);
        $produk = ['nama_produk' => 'Kopi', 'stock' => 1, 'is_active' => 1];
        $voucher = ['kode_promo' => 'BESAR1', 'tipe_diskon' => 'nominal', 'kuota_penggunaan' => 1, 'tanggal_mulai' => '2027-01-01T08:00', 'tanggal_berakhir' => '2027-01-02T08:00', 'is_active' => 1];
        foreach (['25.000', 'Rp 25000', '25,000'] as $salah) {
            $this->post(route('portal.produk.store', $usaha), [...$produk, 'harga' => $salah])->assertSessionHasErrors('harga');
            $this->post(route('portal.voucher.store', $usaha), [...$voucher, 'nilai_diskon' => $salah, 'min_pembelian' => $salah])->assertSessionHasErrors(['nilai_diskon', 'min_pembelian']);
        }
        $this->post(route('portal.produk.store', $usaha), [...$produk, 'harga' => '999999999'])->assertSessionHasNoErrors();
        $this->post(route('portal.voucher.store', $usaha), [...$voucher, 'nilai_diskon' => '999999999', 'min_pembelian' => '999999999'])->assertSessionHasNoErrors();
        $this->assertSame(999999999, (int) Product::sole()->harga);
        $this->assertSame([999999999, 999999999], [(int) PromoVoucher::sole()->nilai_diskon, (int) PromoVoucher::sole()->min_pembelian]);
    }

    public function test_isian_lama_setelah_validasi_gagal_tetap_angka_yang_dikirim(): void
    {
        $usaha = $this->buatUsaha($profil = $this->buatAlumni());
        $form = route('portal.produk.create', $usaha);
        $this->actingAs($profil->user)->from($form)->post(route('portal.produk.store', $usaha), ['nama_produk' => 'Kopi & Teh', 'harga' => '1234567', 'stock' => 1, 'is_active' => 1])->assertRedirect($form);
        $this->assertStringContainsString('value="1234567"', $this->input($this->get($form)->getContent(), 'harga'));
    }

    public function test_form_pencairan_bisa_dikirim_tanpa_javascript(): void
    {
        $this->travelTo(now()->subDays(10));
        $pesanan = $this->buatPesanan($this->buatMasyarakat(), $produk = $this->buatProduk($this->buatUsaha($profil = $this->buatAlumni()), ['harga' => 100000]));
        $pesanan->forceFill(['status_pembayaran' => 'settlement', 'status_pesanan' => 'selesai', 'selesai_at' => now()])->save();
        $this->travelBack();
        $html = $this->actingAs($profil->user)->get(route('portal.pencairan.index', ['usaha' => $produk->business_id]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<noscript><style>#langkah-kirim \{ display: block !important; \}/', $html);
        $this->assertStringContainsString('id="langkah-kirim"', $html);
        $this->assertStringContainsString('x-uang="{ min: 1, max: 99999999999 }"', $html);
    }
}
