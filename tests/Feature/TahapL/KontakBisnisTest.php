<?php

namespace Tests\Feature\TahapL;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

/** Aturan kontak bisnis sama dengan nomor WhatsApp di SRS 6.1.a.7. */
class KontakBisnisTest extends TestCase
{
    use BuatData, RefreshDatabase;

    public static function nomor(): array
    {
        return [
            '08, 9 digit' => ['081234567', null],
            '08, 10 digit' => ['0812345678', '62812345678'],
            '08, 15 digit' => ['081234567890123', '6281234567890123'],
            '08, 16 digit' => ['0812345678901234', null],
            '62, 9 digit' => ['628123456', null],
            '62, 10 digit' => ['6281234567', '6281234567'],
            '62, 15 digit' => ['628123456789012', '628123456789012'],
            '62, 16 digit' => ['6281234567890123', null],
            'spasi, tanda hubung, dan +62' => ['+62 812-3456-7890', '6281234567890'],
            'awalan 8 dihitung 62' => ['812 3456 7890', '6281234567890'],
            'memuat huruf' => ['0812abc34567', null],
            'telepon rumah' => ['0274123456', null],
            'awalan lain' => ['12345678901', null],
        ];
    }

    #[DataProvider('nomor')]
    public function test_tambah_ubah_draft_dan_pengajuan(string $isian, ?string $hasil): void
    {
        $pemilik = $this->buatAlumni();
        $form = route('portal.usaha.create');
        $this->actingAs($pemilik->user);

        foreach (['draft', 'ajukan'] as $aksi) {
            // Tambah
            $r = $this->from($form)->post(route('portal.usaha.store'), $this->isianUsaha(['aksi' => $aksi, 'kontak_bisnis' => $isian]));
            $baru = Business::latest('id')->first();
            if ($hasil) {
                $r->assertSessionHasNoErrors();
                $this->assertSame([$hasil, $aksi === 'draft' ? 'draft' : 'pending'], [$baru->kontak_bisnis, $baru->status_verifikasi]);
            } else {
                $r->assertRedirect($form)->assertSessionHasErrors('kontak_bisnis')->assertSessionHasInput('kontak_bisnis', $isian);
                $this->assertNull($baru);
            }
            Business::query()->forceDelete();

            // Ubah draft
            $lama = $this->buatUsaha($pemilik, 'draft', ['kontak_bisnis' => '6285600001111']);
            $r = $this->put(route('portal.usaha.update', $lama), $this->isianUsaha(['aksi' => $aksi, 'kontak_bisnis' => $isian]));
            $hasil ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors('kontak_bisnis');
            $this->assertSame($hasil ?? '6285600001111', $lama->fresh()->kontak_bisnis);
            Business::query()->forceDelete();
        }

        // Usaha yang sudah tampil di peta, diubah pemilik lalu admin
        $usaha = $this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => '6285600001111']);
        $isi = $this->isianUsaha(['kontak_bisnis' => $isian]);
        foreach ([[$pemilik->user, 'portal.usaha.update'], [$this->buatAdmin(), 'admin.data.usaha.update']] as [$user, $rute]) {
            $usaha->update(['kontak_bisnis' => '6285600001111']);
            $r = $this->actingAs($user)->put(route($rute, $usaha), $isi);
            $hasil ? $r->assertSessionHasNoErrors() : $r->assertSessionHasErrors('kontak_bisnis');
            $this->assertSame([$hasil ?? '6285600001111', 'approved'], [$usaha->fresh()->kontak_bisnis, $usaha->fresh()->status_verifikasi]);
        }
    }

    public function test_draft_boleh_tanpa_kontak_tetapi_pengajuan_tidak(): void
    {
        $this->actingAs($this->buatAlumni()->user);
        $this->post(route('portal.usaha.store'), $this->isianUsaha(['aksi' => 'draft', 'kontak_bisnis' => '']))->assertSessionHasNoErrors();
        $this->assertNull(Business::sole()->kontak_bisnis);
        $this->post(route('portal.usaha.store'), $this->isianUsaha(['kontak_bisnis' => '']))->assertSessionHasErrors('kontak_bisnis');
        $this->post(route('portal.usaha.store'), $this->isianUsaha(['kontak_bisnis' => ['0812345678']]))->assertSessionHasErrors('kontak_bisnis');
        $this->assertSame(1, Business::count());
    }

    /** Nomor 08 dengan 15 digit tersimpan sebagai 16 digit berawalan 62, jadi formulir menampilkannya lagi dalam bentuk 08. */
    public function test_menyimpan_ulang_formulir_tanpa_perubahan_selalu_diterima(): void
    {
        $pemilik = $this->buatAlumni();
        $this->actingAs($pemilik->user);
        foreach (['6281234567890123', '6281234567890', '6281234567', '62274123456'] as $nomor) {
            $usaha = $this->buatUsaha($pemilik, 'approved', ['kontak_bisnis' => $nomor]);
            $html = $this->get(route('portal.usaha.edit', $usaha))->assertOk()->getContent();
            $this->assertSame(1, preg_match('/name="kontak_bisnis" value="(\d+)"/', $html, $m));
            $this->put(route('portal.usaha.update', $usaha), $this->isianUsaha(['kontak_bisnis' => $m[1]]))->assertSessionHasNoErrors();
            $this->assertSame($nomor, $usaha->fresh()->kontak_bisnis);
        }
    }

    /** Tombol Ajukan di daftar tidak melewati formulir, jadi kontak lama yang tidak sah diperiksa di sana. */
    public function test_ajukan_dari_daftar_memeriksa_kontak_lama(): void
    {
        $pemilik = $this->buatAlumni();
        $this->actingAs($pemilik->user);
        foreach (['0899' => false, '62812' => false, '6281234567890' => true, '6281234567890123' => true] as $nomor => $boleh) {
            $usaha = $this->buatUsaha($pemilik, 'draft', ['kontak_bisnis' => (string) $nomor]);
            $r = $this->post(route('portal.usaha.ajukan', $usaha));
            $boleh ? $r->assertSessionHas('success') : $r->assertSessionHas('error', 'Lengkapi dulu: nomor WhatsApp yang sah.');
            $this->assertSame([(string) $nomor, $boleh ? 'pending' : 'draft'], [$usaha->fresh()->kontak_bisnis, $usaha->fresh()->status_verifikasi]);
        }
    }
}
