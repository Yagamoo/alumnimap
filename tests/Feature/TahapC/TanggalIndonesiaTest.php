<?php

namespace Tests\Feature\TahapC;

use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class TanggalIndonesiaTest extends TestCase
{
    use BuatData, RefreshDatabase;

    public function test_tanggal_tampil_dalam_bahasa_indonesia(): void
    {
        $this->travelTo('2026-12-23 10:00:00');
        $pemilik = $this->buatAlumni();
        $this->buatVoucher($this->buatUsaha($pemilik), ['tanggal_mulai' => '2026-08-17 08:00:00', 'tanggal_berakhir' => '2027-05-20 08:00:00']);

        $this->actingAs($pemilik->user)->get(route('portal.voucher.index'))->assertSee('17 Agt 2026')->assertSee('20 Mei 2027');

        $this->actingAs($this->buatAdmin());
        AuditLog::catat('laporan.tindak', null, 'Uji');
        $this->travel(5)->minutes();
        $this->get(route('admin.audit.index'))->assertSee('23 Des 2026');
        $this->get(route('admin.dashboard'))->assertSee('5 menit yang lalu');
    }

    public function test_locale_bawaan_adalah_id(): void
    {
        $this->assertStringContainsString("env('APP_LOCALE', 'id')", file_get_contents(config_path('app.php')));
        $this->assertStringContainsString("APP_LOCALE=id\n", str_replace("\r", '', file_get_contents(base_path('.env.example'))));
    }
}
