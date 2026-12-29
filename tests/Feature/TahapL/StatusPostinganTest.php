<?php

namespace Tests\Feature\TahapL;

use App\Models\AlumniProfile;
use App\Models\B2bForum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

/** Penanda status postingan forum: keputusan tim, belum disetujui dosen. */
class StatusPostinganTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private AlumniProfile $penulis;

    private B2bForum $post;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 10:00:00');
        $this->penulis = $this->buatAlumni();
        $this->buatUsaha($this->penulis, 'approved', ['kontak_bisnis' => '6281999888666']);
        $this->post = $this->tulis('Cari pemasok kemasan');
    }

    private function tulis(string $judul): B2bForum
    {
        return B2bForum::create(['alumni_id' => $this->penulis->id, 'judul_post' => $judul, 'kategori_post' => 'supplier', 'isi_post' => 'Kami mencari pemasok kemasan untuk kedai kopi.']);
    }

    private function statusDb(?B2bForum $post = null): string
    {
        return DB::table('b2b_forums')->where('id', ($post ?? $this->post)->id)->value('status_post');
    }

    public function test_postingan_baru_terbuka_dan_formulir_tidak_bisa_mengisi_status(): void
    {
        $this->assertSame('terbuka', $this->post->status_post);
        $isi = ['judul_post' => 'Judul lain', 'kategori_post' => 'diskusi', 'isi_post' => 'Isi yang cukup panjang untuk lolos.', 'status_post' => 'selesai'];
        $this->actingAs($this->penulis->user)->post(route('forum.store'), $isi)->assertSessionHasNoErrors();
        $baru = B2bForum::latest('id')->first();
        $this->put(route('forum.update', $baru), [...$isi, 'judul_post' => 'Judul lagi'])->assertSessionHasNoErrors();
        $this->assertSame('terbuka', $this->statusDb($baru));
    }

    public static function peran(): array
    {
        return array_map(fn ($p) => [$p], array_combine($k = ['tamu', 'alumni lain', 'pending', 'ditolak', 'masyarakat', 'admin', 'penulis suspend', 'penulis belum terverifikasi'], $k));
    }

    #[DataProvider('peran')]
    public function test_selain_penulis_tidak_bisa_mengubah_status(string $peran): void
    {
        $user = match ($peran) {
            'tamu' => null,
            'alumni lain' => $this->buatAlumni()->user,
            'pending' => $this->buatAlumni('pending', 'pending')->user,
            'ditolak' => $this->buatAlumni('rejected', 'pending')->user,
            'masyarakat' => $this->buatMasyarakat(),
            'admin' => $this->buatAdmin(),
            'penulis suspend' => tap($this->penulis->user)->update(['status_akun' => 'suspended']),
            'penulis belum terverifikasi' => tap($this->penulis)->update(['status_verifikasi' => 'pending'])->user,
        };
        if ($peran === 'penulis belum terverifikasi') {
            $user->update(['status_verifikasi' => 'pending']);
        }
        if ($user) {
            $this->actingAs($user->fresh());
        }
        $r = $this->post(route('forum.status', $this->post), ['status_post' => 'selesai']);
        in_array($peran, ['tamu', 'penulis suspend']) ? $r->assertRedirect(route('login')) : $r->assertForbidden();
        $this->assertSame('terbuka', $this->statusDb());

        if ($user && $peran !== 'penulis suspend') {
            $this->get(route('forum.show', $this->post))->assertOk()->assertDontSee(route('forum.status', $this->post));
        }
    }

    public function test_menutup_dan_membuka_tanpa_mengubah_waktu_dan_urutan(): void
    {
        $this->travel(1)->hours();
        $terbaru = $this->tulis('Postingan terbaru');
        $this->travel(1)->hours();
        $awal = (array) DB::table('b2b_forums')->find($this->post->id);

        $this->actingAs($this->penulis->user);
        foreach (['bermitra' => 'Sudah Bermitra', 'selesai' => 'Selesai', 'terbuka' => 'Terbuka'] as $status => $label) {
            $this->post(route('forum.status', $this->post), ['status_post' => $status])
                ->assertRedirect(route('forum.show', $this->post))->assertSessionHas('success');
            $this->assertSame([...$awal, 'status_post' => $status], (array) DB::table('b2b_forums')->find($this->post->id));
            $this->get(route('forum.show', $this->post))->assertOk()->assertSee("data-status=\"{$status}\"", false)->assertSee($label)->assertDontSee('data-diubah', false);
            $daftar = $this->get(route('forum.index'))->assertDontSee('data-diubah', false)->viewData('daftar');
            $this->assertSame([$terbaru->id, $this->post->id], $daftar->pluck('id')->all());
        }
    }

    public function test_postingan_yang_ditutup_bisa_dibaca_tanpa_tombol_whatsapp(): void
    {
        $pembaca = $this->buatMasyarakat();
        $halaman = [route('forum.index'), route('forum.show', $this->post)];
        foreach (['terbuka' => true, 'bermitra' => false, 'selesai' => false] as $status => $tombol) {
            $this->actingAs($this->penulis->user)->post(route('forum.status', $this->post), ['status_post' => $status]);
            $this->actingAs($pembaca);
            foreach ($halaman as $url) {
                $html = $this->get($url)->assertOk()->assertSee('Cari pemasok kemasan')->assertSee("data-status=\"{$status}\"", false)->getContent();
                $this->assertSame($tombol, str_contains($html, 'https://wa.me/'), "{$status} {$url}");
            }
        }
        // Lebih dari satu usaha: tautan "pilih usaha" di daftar juga hilang.
        $this->buatUsaha($this->penulis);
        $this->get(route('forum.index'))->assertDontSee('data-pilih-usaha', false);
        $this->get(route('forum.show', $this->post))->assertDontSee('https://wa.me/', false);
    }

    public function test_nilai_status_tidak_sah_ditolak(): void
    {
        $this->actingAs($this->penulis->user);
        foreach (['', 'tutup', 'SELESAI', '0', ['selesai'], null] as $nilai) {
            $this->from(route('forum.show', $this->post))->post(route('forum.status', $this->post), ['status_post' => $nilai])
                ->assertRedirect(route('forum.show', $this->post))->assertSessionHasErrors('status_post');
        }
        $this->post(route('forum.status', $this->post))->assertSessionHasErrors('status_post');
        $this->assertSame('terbuka', $this->statusDb());
    }

    public function test_postingan_terhapus_tidak_bisa_diubah_statusnya(): void
    {
        $this->post->delete();
        $this->actingAs($this->penulis->user)->post(route('forum.status', $this->post), ['status_post' => 'selesai'])->assertNotFound();
        $this->post(route('forum.status', 999), ['status_post' => 'selesai'])->assertNotFound();
        $this->assertSame('terbuka', $this->statusDb());
    }

    public function test_filter_status(): void
    {
        $b = $this->tulis('Mitra ditemukan');
        $c = $this->tulis('Urusan beres');
        $this->actingAs($this->penulis->user);
        $this->post(route('forum.status', $b), ['status_post' => 'bermitra']);
        $this->post(route('forum.status', $c), ['status_post' => 'selesai']);

        $id = fn (array $q) => $this->get(route('forum.index', $q))->assertOk()->viewData('daftar')->pluck('id')->all();
        $this->assertSame([$this->post->id], $id(['status' => 'terbuka']));
        $this->assertSame([$b->id], $id(['status' => 'bermitra']));
        $this->assertSame([$c->id], $id(['status' => 'selesai', 'kategori' => 'supplier', 'q' => 'kemasan']));
        $this->assertSame([], $id(['status' => 'selesai', 'kategori' => 'diskusi']));
        $this->assertCount(3, $id(['status' => 'ngawur']));
        $this->assertCount(3, $id(['status' => ['selesai']]));
    }

    public function test_formulir_status_memakai_konfirmasi_saat_menutup(): void
    {
        $this->actingAs($this->penulis->user);
        $url = 'action="'.route('forum.status', $this->post).'"';
        $html = $this->get(route('forum.show', $this->post))->assertSee('Sudah menemukan mitra')->assertSee('Sudah selesai')->assertDontSee('Buka Kembali')->getContent();
        $this->assertSame(1, substr_count($html, $url));
        $this->assertStringContainsString('Tutup postingan ini?', $html);

        $this->post(route('forum.status', $this->post), ['status_post' => 'selesai']);
        $html = $this->get(route('forum.show', $this->post))->assertSee('Buka Kembali')->assertDontSee('Tutup postingan ini?')->getContent();
        $this->assertSame(1, substr_count($html, $url));
    }
}
