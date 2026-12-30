<?php

namespace Tests\Feature\TahapL;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class TampilanTest extends TestCase
{
    use BuatData, RefreshDatabase;

    public function test_filter_dan_daftar_usaha_ada_di_panel_yang_bisa_ditutup(): void
    {
        $this->get('/')->assertSee('aria-controls="panel-filter"', false)->assertSee('id="panel-filter"', false)
            ->assertSee('aria-controls="panel-daftar"', false)->assertSee('id="panel-daftar"', false);
    }

    /** Teks putih dipakai di atas warna klaster, jadi kontrasnya minimal 4,5 : 1. */
    public function test_warna_klaster_cukup_kontras_dengan_teks_putih(): void
    {
        foreach (config('amikom.warna_klaster') as $klaster => $warna) {
            [$r, $g, $b] = array_map(fn ($x) => ($v = hexdec($x) / 255) <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4, str_split(ltrim($warna, '#'), 2));

            $this->assertGreaterThanOrEqual(4.5, 1.05 / (0.2126 * $r + 0.7152 * $g + 0.0722 * $b + 0.05), $klaster);
        }
    }
}
