<?php

namespace Tests\Feature\TahapL;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Notifikasi;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\BuatData;
use Tests\TestCase;

/** deleteReview() di class diagram SRS: hanya untuk admin. */
class HapusUlasanTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    private User $penulis;

    private Review $ulasan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->penulis = $this->buatMasyarakat('Rina Wati');
        $this->ulasan = $this->ulas($this->penulis, 1, 'Tempatnya kotor dan pelayanannya lambat.');
        $this->ulas($this->buatMasyarakat(), 5, 'Kopinya enak sekali.');
    }

    private function ulas(User $user, int $rating, ?string $komentar): Review
    {
        return Review::create(['business_id' => $this->usaha->id, 'user_id' => $user->id, 'nama_pengulas' => $user->display_name, 'rating' => $rating, 'komentar' => $komentar]);
    }

    public function test_hanya_admin_yang_bisa_menghapus(): void
    {
        $hapus = route('admin.ulasan.hapus', $this->ulasan);
        $isi = ['alasan' => 'Memuat hinaan'];
        $this->delete($hapus, $isi)->assertRedirect(route('login'));
        $this->get($this->usaha->url())->assertOk()->assertDontSee($hapus);
        foreach ([$this->penulis, $this->buatMasyarakat(), $this->usaha->alumniProfile->user, $this->buatAlumni()->user] as $user) {
            $this->actingAs($user)->delete($hapus, $isi)->assertForbidden();
            $this->get($this->usaha->url())->assertOk()->assertDontSee($hapus)->assertDontSee('Hapus ulasan');
        }
        $this->assertSame([2, 0], [Review::count(), AuditLog::count()]);
        $this->actingAs($this->buatAdmin())->get($this->usaha->url())->assertOk()->assertSee($hapus)->assertSee('Hapus ulasan');
    }

    public function test_hapus_memperbarui_rating_mencatat_audit_dan_memberi_tahu_penulis(): void
    {
        config(['fonnte.token' => 'uji']);
        Http::fake(['*' => Http::response(['status' => true])]);
        $admin = $this->buatAdmin();
        $peta = fn () => collect($this->getJson('/peta/data')->json())->flatten(1)->first(fn ($b) => is_array($b) && ($b['id'] ?? null) === $this->usaha->id);
        $this->assertEquals([3, 2], [$peta()['rating'], $peta()['ulasan']]);

        $this->actingAs($admin)->delete(route('admin.ulasan.hapus', $this->ulasan), ['alasan' => 'Memuat hinaan'])
            ->assertRedirect($this->usaha->url().'#ulasan')->assertSessionHas('success', 'Ulasan dihapus. Penulis mendapat notifikasi.');
        Http::assertSentCount(1);

        $this->assertModelMissing($this->ulasan);
        $halaman = $this->get($this->usaha->url())->assertDontSee('Tempatnya kotor');
        $this->assertSame([5.0, 1], [$halaman->viewData('rata'), $halaman->viewData('jumlah')]);
        $this->assertEquals([5, 1], [$peta()['rating'], $peta()['ulasan']]);

        $log = AuditLog::sole();
        $this->assertSame([$admin->id, 'ulasan.hapus', 'Review', $this->ulasan->id], [$log->user_id, $log->aksi, $log->target_tipe, $log->target_id]);
        foreach (['Rina Wati', 'Kopi Uji Coba', 'rating 1', 'Memuat hinaan', 'Tempatnya kotor dan pelayanannya lambat.'] as $isi) {
            $this->assertStringContainsString($isi, $log->keterangan);
        }
        $this->get(route('admin.audit.index'))->assertOk()->assertSee('Ulasan dihapus');

        $n = Notifikasi::sole();
        $this->assertSame([$this->penulis->id, 'Ulasan dihapus'], [$n->user_id, $n->judul]);
        $this->assertStringContainsString('Kopi Uji Coba', $n->pesan);
        $this->assertStringContainsString('Memuat hinaan', $n->pesan);
        $this->actingAs($this->penulis)->get(route('notifikasi.buka', $n))->assertRedirect($this->usaha->url());

        // Ditekan dua kali: yang kedua tidak menemukan ulasan dan tidak mencatat lagi.
        $this->actingAs($admin)->delete(route('admin.ulasan.hapus', $this->ulasan->id), ['alasan' => 'Memuat hinaan'])->assertNotFound();
        $this->assertSame([1, 1], [AuditLog::count(), Notifikasi::count()]);
    }

    public function test_isi_ulasan_paling_panjang_tetap_tersimpan_utuh_di_audit(): void
    {
        $komentar = implode(' ', array_map(fn ($i) => "kata{$i}é", range(1, 62)));
        $komentar .= str_repeat('z', 500 - mb_strlen($komentar));
        $this->usaha->update(['nama_usaha' => str_repeat('Kopi ', 30)]);
        $this->ulasan->update(['komentar' => $komentar, 'nama_pengulas' => str_repeat('Nama ', 20)]);
        $alasan = str_repeat('a', 300);
        $this->actingAs($this->buatAdmin())->delete(route('admin.ulasan.hapus', $this->ulasan), ['alasan' => $alasan])->assertSessionHas('success');

        $log = AuditLog::orderBy('id')->get();
        $this->assertGreaterThan(1, $log->count());
        $this->assertSame([$this->ulasan->id], $log->pluck('target_id')->unique()->values()->all());
        $utuh = $log->map(fn ($l) => preg_replace('/^Lanjutan ulasan #\d+: /', '', $l->keterangan))->implode('');
        $this->assertStringContainsString($komentar, $utuh);
        $this->assertStringContainsString($alasan, $utuh);
        $this->assertStringContainsString($alasan, Notifikasi::sole()->pesan);
    }

    public function test_alasan_wajib_dan_dialognya_terbuka_lagi_untuk_ulasan_yang_sama(): void
    {
        $this->actingAs($this->buatAdmin());
        foreach (['', '   ', 'abcd', str_repeat('a', 301), ['abcde']] as $alasan) {
            $this->from($this->usaha->url())->delete(route('admin.ulasan.hapus', $this->ulasan), ['alasan' => $alasan, 'ulasan_id' => $this->ulasan->id])
                ->assertRedirect($this->usaha->url())->assertSessionHasErrors('alasan');
        }
        $this->assertModelExists($this->ulasan);
        $this->assertSame(0, AuditLog::count());
        $html = $this->followingRedirects()->from($this->usaha->url())->delete(route('admin.ulasan.hapus', $this->ulasan), ['alasan' => 'abc', 'ulasan_id' => $this->ulasan->id])->getContent();
        $this->assertSame(1, substr_count($html, '{ hapus: true }'));
        $this->assertSame(1, substr_count($html, '{ hapus: false }'));
        $this->assertSame(1, substr_count($html, 'Alasan penghapusan minimal 5 karakter.'));
    }

    public function test_ulasan_tanpa_akun_atau_komentar_dan_akun_terhapus(): void
    {
        $this->actingAs($this->buatAdmin());
        $lama = Review::create(['business_id' => $this->usaha->id, 'user_id' => null, 'nama_pengulas' => 'Pengulas Lama', 'rating' => 2]);
        $this->delete(route('admin.ulasan.hapus', $lama), ['alasan' => 'Data palsu'])->assertSessionHas('success', 'Ulasan dihapus.');
        $this->assertStringContainsString('tanpa komentar', AuditLog::latest('id')->value('keterangan'));
        $this->penulis->delete();
        $this->delete(route('admin.ulasan.hapus', $this->ulasan), ['alasan' => 'Data palsu'])->assertSessionHas('success', 'Ulasan dihapus.');
        $this->assertSame(0, Notifikasi::count());
    }
}
