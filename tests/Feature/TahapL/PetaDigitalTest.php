<?php

namespace Tests\Feature\TahapL;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class PetaDigitalTest extends TestCase
{
    use BuatData, RefreshDatabase;

    /** Server mengirim nama apa adanya sebagai JSON. Browser menulisnya sebagai teks, bukan HTML. */
    public function test_nama_berisi_html_dikirim_sebagai_data_dan_tidak_pernah_dicetak_di_halaman(): void
    {
        $nama = '<img src=x onerror=alert(1)><b>Tebal</b>';
        $usaha = $this->buatUsaha($this->buatAlumni());
        $usaha->forceFill(['nama_usaha' => $nama])->save();

        $jawab = $this->getJson(route('peta.data'))->assertOk()->assertJsonPath('data.0.nama', $nama);
        $this->assertStringContainsString('application/json', $jawab->headers->get('Content-Type'));
        $this->get(route('peta'))->assertOk()->assertDontSee($nama, false);
        $this->get($usaha->url())->assertOk()->assertDontSee($nama, false)->assertSee($nama);
    }

    /** Leaflet membaca teks tooltip dan html pin sebagai HTML, jadi nama usaha hanya boleh masuk lewat textContent. */
    public function test_nama_usaha_di_peta_hanya_ditulis_lewat_text_content(): void
    {
        $js = implode("\n", array_map('file_get_contents', [resource_path('js/peta.js'), resource_path('js/peta-nama.js'), resource_path('js/leaflet-loader.js')]));
        $this->assertStringContainsString('label.textContent = nama;', $js);
        $this->assertStringNotContainsString('bindTooltip', $js);
        preg_match_all('/innerHTML = (.+)$/m', $js, $m);
        $this->assertCount(2, $m[1]);
        foreach ($m[1] as $isi) {
            $this->assertStringNotContainsString('nama', $isi);
        }
    }

    public function test_penggeser_radius_punya_label(): void
    {
        $this->get(route('peta'))->assertSee('<label for="radius"', false)->assertSee('<input id="radius" type="range"', false);
    }
}
