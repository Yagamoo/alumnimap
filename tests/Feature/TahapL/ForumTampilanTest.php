<?php

namespace Tests\Feature\TahapL;

use App\Models\AlumniProfile;
use App\Models\B2bForum;
use App\Models\BusinessAnalytic;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

/** Tampilan forum dan tombol WhatsApp ke kontak bisnis (AM-12, AM-03). */
class ForumTampilanTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const PRIBADI = '6281999888777';

    private AlumniProfile $penulis;

    private B2bForum $post;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 10:00:00');
        $this->penulis = $this->buatAlumni();
        $this->penulis->update(['no_wa' => self::PRIBADI]);
        $this->post = $this->tulis('Cari pemasok kemasan');
    }

    private function tulis(string $judul): B2bForum
    {
        return B2bForum::create(['alumni_id' => $this->penulis->id, 'judul_post' => $judul, 'kategori_post' => 'supplier', 'isi_post' => 'Kami mencari pemasok kemasan untuk kedai kopi.']);
    }

    /** @return array{daftar: string, detail: string} */
    private function html(User $pembaca): array
    {
        $this->actingAs($pembaca);

        return ['daftar' => $this->get(route('forum.index'))->assertOk()->getContent(), 'detail' => $this->get(route('forum.show', $this->post))->assertOk()->getContent()];
    }

    /** @return string[] alamat semua tombol WhatsApp setelah entitas HTML dikembalikan, seperti yang dibaca browser */
    private function tautanWa(string $html): array
    {
        preg_match_all('~<a href="(https://wa\.me/[^"]*)"~', $html, $m);

        return array_map(fn ($u) => html_entity_decode($u, ENT_QUOTES), $m[1]);
    }

    private function teks(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame(['text'], array_keys($q), 'Teks pesan terpotong menjadi parameter lain.');
        $this->assertNull(parse_url($url, PHP_URL_FRAGMENT), 'Teks pesan terpotong oleh tanda #.');

        return $q['text'];
    }

    public function test_nomor_pribadi_penulis_tidak_ada_di_html_forum(): void
    {
        $this->buatUsaha($this->penulis, 'approved', ['kontak_bisnis' => '6281999888666']);
        $this->buatUsaha($this->penulis, 'approved', ['kontak_bisnis' => null]);
        $this->buatUsaha($this->penulis, 'pending', ['kontak_bisnis' => '6281999888555']);
        $pembaca = [$this->buatMasyarakat(), $this->buatAlumni()->user, $this->buatAlumni('pending', 'pending')->user, $this->penulis->user, $this->buatAdmin()];

        foreach ($pembaca as $user) {
            $halaman = $this->html($user);
            if ($user->is($this->penulis->user)) {
                $halaman[] = $this->get(route('forum.edit', $this->post))->assertOk()->getContent();
                $halaman[] = $this->get(route('forum.create'))->assertOk()->getContent();
            }
            foreach ($halaman as $nama => $html) {
                // Dibandingkan sebagai angka saja, supaya bentuk 08, +62, atau berspasi juga ketahuan.
                $angka = preg_replace('/[^0-9]+/', '', preg_replace('/(?<=\d)[\s\-.()]+(?=\d)/', '', $html));
                $this->assertStringNotContainsString('81999888777', $angka, "{$user->role} {$nama}");
                $this->assertStringNotContainsString('81999888555', $angka, "{$user->role} {$nama}");
                $this->assertStringNotContainsString('no_wa', $html);
            }
            $this->assertStringContainsString('6281999888666', $halaman['detail']);
        }

        // Tanpa kontak bisnis, nomor pribadi tidak dipakai sebagai pengganti.
        $this->penulis->businesses()->update(['kontak_bisnis' => null]);
        foreach ($this->html($pembaca[0]) as $html) {
            $this->assertSame([], $this->tautanWa($html));
            $this->assertStringNotContainsString('data-pilih-usaha', $html);
            $this->assertStringNotContainsString('81999888777', $html);
        }
    }

    public function test_pesan_whatsapp_utuh_walau_judul_memuat_tanda_khusus(): void
    {
        $this->buatUsaha($this->penulis, 'approved', ['nama_usaha' => "Kopi & Roti 'Pagi' #1", 'kontak_bisnis' => '6281999888666']);
        $judul = "Kopi & Teh #1 \"Promo\" 'hemat' 50% + bonus? 😀\nbaris dua <b>";
        $this->post->update(['judul_post' => $judul]);

        foreach ($this->html($this->buatMasyarakat()) as $html) {
            $url = $this->tautanWa($html);
            $this->assertCount(1, $url);
            $this->assertStringStartsWith('https://wa.me/6281999888666?text=', $url[0]);
            $this->assertMatchesRegularExpression('/^[\x21-\x7E]+$/', $url[0]);
            $this->assertSame("Halo Kopi & Roti 'Pagi' #1, saya membaca postingan \"{$judul}\" di Forum B2B AlumniMap Amikom dan ingin membahasnya.", $this->teks($url[0]));
        }
    }

    public function test_beberapa_usaha_dipilih_di_detail(): void
    {
        $a = $this->buatUsaha($this->penulis, 'approved', ['nama_usaha' => 'Kedai Satu', 'kontak_bisnis' => '6281999888666']);
        $b = $this->buatUsaha($this->penulis, 'approved', ['nama_usaha' => 'Kedai Dua', 'kontak_bisnis' => '6281999888555']);
        $c = $this->buatUsaha($this->penulis, 'approved', ['nama_usaha' => 'Kedai Tanpa Nomor', 'kontak_bisnis' => null]);

        ['daftar' => $daftar, 'detail' => $detail] = $this->html($this->buatMasyarakat());
        $this->assertSame([], $this->tautanWa($daftar));
        $this->assertStringContainsString('href="'.route('forum.show', $this->post).'#usaha" data-pilih-usaha', $daftar);
        $this->assertStringContainsString('id="usaha"', $detail);
        $tautan = $this->tautanWa($detail);
        $this->assertCount(2, $tautan);
        $this->assertStringContainsString('6281999888666?', $tautan[0]);
        $this->assertStringContainsString('Kedai Satu', $this->teks($tautan[0]));
        $this->assertStringContainsString('6281999888555?', $tautan[1]);
        $this->assertStringContainsString('Kedai Dua', $this->teks($tautan[1]));
        foreach ([$a, $b, $c] as $usaha) {
            $this->assertStringContainsString("data-usaha=\"{$usaha->id}\"", $detail);
        }
    }

    public function test_tombol_tidak_tampil_untuk_postingan_sendiri_dan_akun_yang_tidak_aktif(): void
    {
        $this->buatUsaha($this->penulis, 'approved', ['kontak_bisnis' => '6281999888666']);
        $admin = $this->buatAdmin();
        foreach ($this->html($this->buatAlumni()->user) as $html) {
            $this->assertCount(1, $this->tautanWa($html));
        }
        foreach ($this->html($this->penulis->user) as $html) {
            $this->assertSame([], $this->tautanWa($html));
        }
        // Admin masih bisa membuka postingan akun yang disuspend, tetapi tanpa tombol.
        $this->penulis->user->update(['status_akun' => 'suspended']);
        foreach ($this->html($admin) as $html) {
            $this->assertSame([], $this->tautanWa($html));
        }
    }

    public function test_kartu_usaha_lengkap_dan_kliknya_tidak_masuk_statistik(): void
    {
        $usaha = $this->buatUsaha($this->penulis, 'approved', [
            'kontak_bisnis' => '6281999888666', 'email_bisnis' => 'kedai@contoh.test',
            'jadwal_operasional' => ['selasa' => ['buka' => '08:00', 'tutup' => '17:00', 'aktif' => 1]],
        ]);
        foreach ([5, 4] as $r) {
            Review::create(['business_id' => $usaha->id, 'user_id' => $this->buatMasyarakat()->id, 'nama_pengulas' => 'Budi', 'rating' => $r]);
        }
        $detail = $this->html($this->buatMasyarakat())['detail'];
        foreach (['Kopi Uji Coba', 'Kuliner &amp; Kafe', 'Kedai kopi milik alumni', 'Jl. Ring Road Utara', 'Buka Hari Ini · 08:00–17:00 WIB', '★ 4.5', '(2 ulasan)', '+6281999888666', 'kedai@contoh.test', 'Lihat Usaha', $usaha->url(), 'Rute', e($usaha->getDirectionsLink())] as $isi) {
            $this->assertStringContainsString($isi, $detail);
        }
        $this->assertStringNotContainsString('kirim(', $detail);
        $this->assertStringNotContainsString('usaha/'.$usaha->id.'/interaksi', $detail);
        $this->assertSame(0, BusinessAnalytic::count());
    }

    public function test_daftar_menampilkan_inisial_dan_waktu_relatif(): void
    {
        $this->travel(2)->hours();
        ['daftar' => $daftar, 'detail' => $detail] = $this->html($this->buatMasyarakat());
        $this->assertStringContainsString('>AP</span>', $daftar);
        $this->assertStringContainsString('2 jam yang lalu', $daftar);
        $this->assertStringContainsString('title="29 Des 2026 10:00 WIB"', $daftar);
        $this->assertStringContainsString('2 jam yang lalu', $detail);
        $this->assertStringNotContainsString('id="usaha"', $detail); // penulis tanpa usaha
    }
}
