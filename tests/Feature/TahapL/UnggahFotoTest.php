<?php

namespace Tests\Feature\TahapL;

use App\Models\Business;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\BuatData;
use Tests\TestCase;

class UnggahFotoTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->usaha = $this->buatUsaha($pemilik = $this->buatAlumni());
        $this->actingAs($pemilik->user);
    }

    /** @return UploadedFile[] lebarnya berbeda-beda, supaya urutannya bisa dikenali setelah disimpan */
    private function foto(int ...$lebar): array
    {
        return array_map(fn ($l) => UploadedFile::fake()->image("f{$l}.png", $l, 10), $lebar);
    }

    private function lebar(array $path): array
    {
        return array_map(fn ($p) => getimagesize(Storage::disk('public')->path($p))[0], $path);
    }

    public function test_foto_produk_tersimpan_dengan_urutan_yang_dikirim(): void
    {
        $this->post(route('portal.produk.store', $this->usaha), ['nama_produk' => 'Kopi', 'harga' => 1000, 'stock' => 1, 'is_active' => 1, 'foto' => $this->foto(30, 10, 50, 20, 40)])->assertSessionHasNoErrors();
        $produk = Product::sole();
        $this->assertSame([30, 10, 50, 20, 40], $this->lebar($produk->fotoProducts->pluck('foto_produk')->all()));
        $this->get(route('portal.produk.edit', $produk))->assertOk()->assertSee('Sudah 5 foto')->assertDontSee('name="foto[]"', false);
    }

    public function test_berkas_bukan_gambar_bernama_jpg_ditolak_server(): void
    {
        // Berkas sungguhan di disk: berkas tiruan Laravel menebak jenisnya dari nama, jadi tidak menguji apa pun di sini.
        $palsu = function () {
            file_put_contents($path = tempnam(sys_get_temp_dir(), 'foto'), 'bukan foto');
            $this->beforeApplicationDestroyed(fn () => @unlink($path));

            return new UploadedFile($path, 'kopi.jpg', 'image/jpeg', null, true);
        };
        $this->post(route('portal.produk.store', $this->usaha), ['nama_produk' => 'Kopi', 'harga' => 1000, 'stock' => 1, 'is_active' => 1, 'foto' => [$palsu()]])->assertSessionHasErrors('foto.0');
        $this->put(route('portal.usaha.update', $this->usaha), $this->isianUsaha(['logo' => $palsu(), 'foto_sampul' => $palsu(), 'galeri' => [$palsu()]]))->assertSessionHasErrors(['logo', 'foto_sampul', 'galeri.0']);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_galeri_yang_berlebih_ditolak_dengan_pesan_dan_foto_yang_dicentang_memberi_tempat(): void
    {
        $simpan = fn (array $ubah) => $this->put(route('portal.usaha.update', $this->usaha), $this->isianUsaha($ubah));
        $simpan(['galeri' => $this->foto(11, 12, 13)])->assertSessionHasNoErrors();
        [$satu, $dua, $tiga] = $this->usaha->fresh()->galeri;

        // Dulu foto kelima hilang tanpa pesan.
        $simpan(['galeri' => $this->foto(14, 15)])->assertSessionHasErrors(['galeri' => 'Galeri maksimal 4 foto, termasuk yang sudah tersimpan.']);
        $this->assertSame([$satu, $dua, $tiga], $this->usaha->fresh()->galeri);
        // Path yang bukan milik usaha ini tidak menambah tempat.
        $simpan(['galeri' => $this->foto(14, 15), 'hapus_galeri' => ['usaha/galeri/lain.png', ['x']]])->assertSessionHasErrors();

        $simpan(['galeri' => $this->foto(14, 15), 'hapus_galeri' => [$dua]])->assertSessionHasNoErrors();
        $this->assertSame([11, 13, 14, 15], $this->lebar($this->usaha->fresh()->galeri));
        Storage::disk('public')->assertMissing($dua);
    }

    public function test_input_berkas_biasa_tetap_ada_untuk_browser_tanpa_javascript(): void
    {
        $produk = $this->get(route('portal.produk.create', $this->usaha))->assertOk()->assertSee('Pilih File')->getContent();
        $usaha = $this->get(route('portal.usaha.edit', $this->usaha))->assertOk()->getContent();
        foreach ([[$produk, 'foto[]', true], [$usaha, 'logo', false], [$usaha, 'foto_sampul', false], [$usaha, 'galeri[]', true]] as [$html, $nama, $banyak]) {
            $this->assertSame(1, preg_match('/<input[^>]*type="file" name="'.preg_quote($nama, '/').'"[^>]*>/', $html, $m), $nama);
            $this->assertSame($banyak, str_contains($m[0], ' multiple'), $nama);
            $this->assertStringNotContainsString('x-cloak', $m[0]);
        }
    }
}
