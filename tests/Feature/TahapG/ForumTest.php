<?php

namespace Tests\Feature\TahapG;

use App\Models\AlumniProfile;
use App\Models\AuditLog;
use App\Models\B2bForum;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\BuatData;
use Tests\TestCase;

class ForumTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const ISI = 'Kami mencari pemasok kemasan untuk kedai kopi di Sleman.';

    private AlumniProfile $penulis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 10:00:00');
        $this->penulis = $this->buatAlumni();
    }

    private function buatPost(array $atribut = [], ?AlumniProfile $penulis = null): B2bForum
    {
        return B2bForum::create([
            'alumni_id' => ($penulis ?? $this->penulis)->id, 'judul_post' => 'Cari pemasok kemasan', 'kategori_post' => 'supplier', 'isi_post' => self::ISI, ...$atribut,
        ]);
    }

    private function isian(array $ubah = []): array
    {
        return ['judul_post' => 'Cari pemasok kemasan', 'kategori_post' => 'supplier', 'isi_post' => self::ISI, ...$ubah];
    }

    private function sebagai(string $peran): ?User
    {
        return match ($peran) {
            'tamu' => null,
            'masyarakat' => $this->buatMasyarakat(),
            'pending' => $this->buatAlumni('pending', 'pending')->user,
            'ditolak' => $this->buatAlumni('rejected', 'pending')->user,
            'alumni lain' => $this->buatAlumni()->user,
            'penulis' => $this->penulis->user,
            'admin' => $this->buatAdmin(),
            'suspend' => $this->buatAlumni('approved', 'suspended')->user,
        };
    }

    // ---------------------------------------------------------------- Hak akses

    /** Kode status tiap rute: daftar, detail, form tulis, simpan, form ubah, ubah, hapus sendiri, hapus admin. */
    public static function hakAkses(): array
    {
        return [
            'tamu' => ['tamu', ['login', 'login', 'login', 'login', 'login', 'login', 'login', 'login']],
            'suspend' => ['suspend', ['login', 'login', 'login', 'login', 'login', 'login', 'login', 'login']],
            'masyarakat' => ['masyarakat', [200, 200, 403, 403, 403, 403, 403, 403]],
            'alumni pending' => ['pending', [200, 200, 403, 403, 403, 403, 403, 403]],
            'alumni ditolak' => ['ditolak', [200, 200, 403, 403, 403, 403, 403, 403]],
            'alumni lain' => ['alumni lain', [200, 200, 200, 302, 403, 403, 403, 403]],
            'penulis' => ['penulis', [200, 200, 200, 302, 200, 302, 302, 403]],
            'admin' => ['admin', [200, 200, 403, 403, 403, 403, 403, 302]],
        ];
    }

    #[DataProvider('hakAkses')]
    public function test_hak_akses_semua_rute(string $peran, array $harapan): void
    {
        $user = $this->sebagai($peran);
        $post = $this->buatPost();
        $baru = $this->isian(['judul_post' => 'Judul yang berbeda']);
        $permintaan = [
            ['get', route('forum.index'), []],
            ['get', route('forum.show', $post), []],
            ['get', route('forum.create'), []],
            ['post', route('forum.store'), $baru],
            ['get', route('forum.edit', $post), []],
            ['put', route('forum.update', $post), $this->isian(['judul_post' => 'Judul hasil ubah'])],
            ['delete', route('forum.destroy', $post), []],
            ['delete', route('admin.forum.hapus', $post), ['alasan' => 'Melanggar ketentuan']],
        ];

        foreach ($permintaan as $i => [$cara, $url, $data]) {
            DB::table('b2b_forums')->where('id', $post->id)->update(['deleted_at' => null, 'judul_post' => 'Cari pemasok kemasan']);
            $r = ($user ? $this->actingAs($user->fresh()) : $this)->call(strtoupper($cara), $url, $data);
            if ($harapan[$i] === 'login') {
                $r->assertRedirect(route('login'));
            } else {
                $this->assertSame($harapan[$i], $r->status(), "{$peran}: {$cara} {$url}");
            }
            $asli = DB::table('b2b_forums')->find($post->id);
            $boleh = in_array($harapan[$i], [302], true);
            $this->assertSame($boleh && $cara === 'put' ? 'Judul hasil ubah' : 'Cari pemasok kemasan', $asli->judul_post);
            $this->assertSame($boleh && $cara === 'delete', $asli->deleted_at !== null);
        }
        $this->assertSame($harapan[3] === 302 ? 2 : 1, B2bForum::withTrashed()->count());
    }

    public function test_tamu_kembali_ke_forum_setelah_masuk(): void
    {
        $user = $this->buatMasyarakat();
        $this->get(route('forum.index'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])->assertRedirect(route('forum.index'));
    }

    public function test_tombol_hanya_tampil_untuk_yang_berhak(): void
    {
        $post = $this->buatPost();
        foreach (['masyarakat' => [0, 0, 0], 'pending' => [0, 0, 0], 'alumni lain' => [1, 0, 0], 'penulis' => [1, 1, 0], 'admin' => [0, 0, 1]] as $peran => [$tulis, $ubah, $hapusAdmin]) {
            $this->actingAs($this->sebagai($peran));
            $daftar = $this->get(route('forum.index'))->getContent();
            $detail = $this->get(route('forum.show', $post))->getContent();
            $this->assertSame((bool) $tulis, str_contains($daftar, route('forum.create')), $peran);
            $this->assertSame((bool) $ubah, str_contains($detail, route('forum.edit', $post)), $peran);
            $this->assertSame((bool) $hapusAdmin, str_contains($detail, route('admin.forum.hapus', $post)), $peran);
            $this->assertSame(in_array($peran, ['masyarakat', 'pending']), str_contains($daftar, 'hanya bisa membaca'), $peran);
        }
    }

    // ---------------------------------------------------------------- Validasi

    public static function batas(): array
    {
        return [
            'judul 4' => [['judul_post' => 'abcd'], 'judul_post'],
            'judul 5' => [['judul_post' => 'abcde'], null],
            'judul 4 dan spasi' => [['judul_post' => '   abcd   '], 'judul_post'],
            'judul 200' => [['judul_post' => str_repeat('é', 200)], null],
            'judul 201' => [['judul_post' => str_repeat('a', 201)], 'judul_post'],
            'isi 19' => [['isi_post' => str_repeat('a', 19)], 'isi_post'],
            'isi 20' => [['isi_post' => str_repeat('a', 20)], null],
            'isi 19 dan spasi' => [['isi_post' => "\n  ".str_repeat('a', 19)."  \r\n"], 'isi_post'],
            'isi 5000' => [['isi_post' => str_repeat('a', 5000)], null],
            'isi 5000 dan spasi' => [['isi_post' => '  '.str_repeat('a', 5000)."\n"], null],
            'isi 5000 dengan baris baru dari peramban' => [['isi_post' => str_repeat("a\r\n", 2499).'bc'], null],
            'isi 5001' => [['isi_post' => str_repeat('a', 5001)], 'isi_post'],
            'kosong' => [['judul_post' => '', 'isi_post' => ''], 'judul_post'],
            'kategori lain' => [['kategori_post' => 'promosi'], 'kategori_post'],
            'kategori kosong' => [['kategori_post' => ''], 'kategori_post'],
            'judul array' => [['judul_post' => ['abcde']], 'judul_post'],
            'isi array' => [['isi_post' => ['a']], 'isi_post'],
            'kata terlarang di judul' => [['judul_post' => 'Dasar GOBLOK semua'], 'judul_post'],
            'kata terlarang di isi' => [['isi_post' => self::ISI.' Dasar tolol.'], 'isi_post'],
            'bagian kata bukan kata terlarang' => [['isi_post' => 'Kami menawarkan asuransi untuk usaha kecil.'], null],
        ];
    }

    #[DataProvider('batas')]
    public function test_validasi_saat_menulis_dan_mengubah(array $ubah, ?string $galat): void
    {
        $lama = $this->buatPost(['judul_post' => 'Postingan lama saya', 'isi_post' => 'Isi lama yang cukup panjang untuk lolos.']);
        $this->actingAs($this->penulis->user);

        foreach ([['post', route('forum.store')], ['put', route('forum.update', $lama)]] as [$cara, $url]) {
            $r = $this->from(route('forum.create'))->{$cara}($url, $this->isian($ubah));
            if ($galat) {
                $r->assertRedirect(route('forum.create'))->assertSessionHasErrors($galat);
            } elseif ($cara === 'post') {
                $r->assertSessionHasNoErrors();
                B2bForum::whereKeyNot($lama->id)->forceDelete(); // supaya ubah tidak dianggap menyalin
            } else {
                $r->assertSessionHasNoErrors()->assertRedirect(route('forum.show', $lama));
            }
        }
        $this->assertSame($galat ? 'Postingan lama saya' : trim($this->isian($ubah)['judul_post']), $lama->fresh()->judul_post);
        $this->assertSame(1, B2bForum::count());
    }

    public function test_pesan_kata_terlarang_menyebut_kolomnya(): void
    {
        $this->actingAs($this->penulis->user)->post(route('forum.store'), $this->isian(['judul_post' => 'Dasar goblok']))
            ->assertSessionHasErrors(['judul_post' => 'Judul memuat kata yang tidak diperbolehkan.']);
    }

    // ---------------------------------------------------------------- Anti-spam

    public function test_maksimal_lima_postingan_per_jam_per_akun(): void
    {
        $this->actingAs($this->penulis->user);
        foreach (range(1, 5) as $i) {
            $this->post(route('forum.store'), $this->isian(['judul_post' => "Judul nomor {$i}"]))->assertSessionHasNoErrors();
        }
        // Menghapus tidak mengembalikan jatah.
        $this->delete(route('forum.destroy', B2bForum::first()));
        $this->post(route('forum.store'), $this->isian(['judul_post' => 'Judul nomor 6']))->assertSessionHasErrors('judul_post');
        $this->assertSame(5, B2bForum::withTrashed()->count());

        // Akun lain tidak terpengaruh, dan mengubah tetap boleh.
        $this->put(route('forum.update', B2bForum::first()), $this->isian(['judul_post' => 'Judul diubah']))->assertSessionHasNoErrors();
        $this->actingAs($this->buatAlumni()->user)->post(route('forum.store'), $this->isian())->assertSessionHasNoErrors();

        $this->travelTo('2026-12-23 11:00:01');
        $this->actingAs($this->penulis->user)->post(route('forum.store'), $this->isian(['judul_post' => 'Judul nomor 6']))->assertSessionHasNoErrors();
    }

    public function test_postingan_yang_sama_ditolak_dalam_24_jam(): void
    {
        $this->actingAs($this->penulis->user);
        $this->post(route('forum.store'), $this->isian())->assertSessionHasNoErrors();
        $this->post(route('forum.store'), $this->isian())->assertSessionHasErrors('isi_post');
        $this->post(route('forum.store'), $this->isian(['kategori_post' => 'diskusi', 'isi_post' => '  '.self::ISI."\r\n"]))->assertSessionHasErrors('isi_post');
        $this->post(route('forum.store'), $this->isian(['judul_post' => 'cari pemasok KEMASAN']))->assertSessionHasNoErrors(); // tidak sama persis
        $this->assertSame(2, B2bForum::count());

        // Mengubah menjadi salinan postingan sendiri juga ditolak, menyimpan tanpa perubahan tidak.
        [$a, $b] = B2bForum::orderBy('id')->get();
        $this->put(route('forum.update', $b), $this->isian())->assertSessionHasErrors('isi_post');
        $this->put(route('forum.update', $a), $this->isian())->assertSessionHasNoErrors();

        // Dihapus lalu dikirim lagi tetap ditolak.
        $this->delete(route('forum.destroy', $a));
        $this->post(route('forum.store'), $this->isian())->assertSessionHasErrors('isi_post');

        $this->actingAs($this->buatAlumni()->user)->post(route('forum.store'), $this->isian())->assertSessionHasNoErrors();
        $this->travelTo('2026-12-24 10:00:01');
        $this->actingAs($this->penulis->user)->post(route('forum.store'), $this->isian())->assertSessionHasNoErrors();
    }

    // ---------------------------------------------------------------- Daftar

    public function test_daftar_terbaru_dulu_dan_filter_dengan_pencarian(): void
    {
        $a = $this->buatPost(['judul_post' => 'Kopi pertama']);
        $this->travel(1)->minutes();
        $b = $this->buatPost(['judul_post' => 'Pemasok kedua', 'kategori_post' => 'diskusi', 'isi_post' => 'Bahasan tentang KOPI robusta dari lereng Merapi.']);
        $this->travel(1)->minutes();
        $c = $this->buatPost(['judul_post' => 'Diskon 50% ketiga', 'kategori_post' => 'diskusi', 'isi_post' => 'Bahasan tentang teh_hijau dari Kulon Progo.']);
        $this->actingAs($this->buatMasyarakat());

        $id = fn (array $q) => $this->get(route('forum.index', $q))->assertOk()->viewData('daftar')->pluck('id')->all();
        $this->assertSame([$c->id, $b->id, $a->id], $id([]));
        $this->assertSame([$c->id, $b->id], $id(['kategori' => 'diskusi']));
        $this->assertSame([$a->id], $id(['kategori' => 'supplier']));
        $this->assertSame([$b->id], $id(['q' => 'robusta']));
        $this->assertSame([$b->id], $id(['q' => 'kopi', 'kategori' => 'diskusi']));
        $this->assertSame([], $id(['q' => 'kopi', 'kategori' => 'investasi']));
        // % dan _ dicari apa adanya.
        $this->assertSame([$c->id], $id(['q' => '%']));
        $this->assertSame([$c->id], $id(['q' => 'h_h']));
        $this->assertSame([], $id(['q' => '!']));
        // Masukan aneh diabaikan, bukan galat.
        $this->assertCount(3, $id(['kategori' => 'ngawur', 'q' => '   ']));
        $this->assertCount(3, $id(['kategori' => ['diskusi'], 'q' => ['kopi']]));
        $this->get(route('forum.index', ['page' => 'x']))->assertOk();
    }

    public function test_penomoran_halaman_membawa_filter(): void
    {
        foreach (range(1, 12) as $i) {
            $this->buatPost(['judul_post' => "Kopi nomor {$i}"]);
        }
        $this->actingAs($this->buatMasyarakat());
        $r = $this->get(route('forum.index', ['q' => 'kopi', 'kategori' => 'supplier']))->assertOk();
        $this->assertCount(10, $r->viewData('daftar'));
        $this->assertStringContainsString('q=kopi&kategori=supplier&page=2', $r->viewData('daftar')->nextPageUrl());
        $this->assertSame(['Kopi nomor 2', 'Kopi nomor 1'], $this->get($r->viewData('daftar')->nextPageUrl())->viewData('daftar')->pluck('judul_post')->all());
    }

    public function test_jumlah_kueri_tidak_bertambah_dengan_jumlah_postingan(): void
    {
        foreach (['masyarakat', 'admin'] as $peran) {
            $this->actingAs($this->sebagai($peran));
            $kueri = function () {
                DB::flushQueryLog();
                DB::enableQueryLog();
                $this->get(route('forum.index'))->assertOk();

                return count(DB::getQueryLog());
            };
            B2bForum::query()->forceDelete();
            $this->buatPost();
            $kueri(); // pemanasan
            $satu = $kueri();
            foreach (range(1, 8) as $i) {
                $penulis = $this->buatAlumni();
                $this->buatUsaha($penulis);
                $this->buatPost(['judul_post' => "Judul nomor {$i}"], $penulis);
            }
            $this->assertLessThanOrEqual($satu, $kueri(), $peran);
        }
    }

    // ---------------------------------------------------------------- Tampilan

    public function test_html_dan_skrip_tidak_jalan(): void
    {
        $jahat = '<script>alert(1)</script><img src=x onerror=alert(2)>';
        $this->actingAs($this->penulis->user)->post(route('forum.store'), $this->isian(['judul_post' => "Judul {$jahat} '\"", 'isi_post' => "Baris satu {$jahat}\r\nBaris dua {{ 7*7 }}"]))->assertSessionHasNoErrors();
        $post = B2bForum::sole();

        foreach (['penulis', 'admin', 'masyarakat'] as $peran) {
            $this->actingAs($this->sebagai($peran));
            foreach ([route('forum.index'), route('forum.show', $post), ...($peran === 'penulis' ? [route('forum.edit', $post)] : []), route('forum.index', ['q' => $jahat])] as $url) {
                $isi = $this->get($url)->assertOk()->getContent();
                $this->assertStringNotContainsString('<script>alert', $isi, $url);
                $this->assertStringNotContainsString('<img src=x', $isi, $url);
            }
        }
        $isi = $this->get(route('forum.show', $post))->getContent();
        $this->assertStringContainsString("&lt;img src=x onerror=alert(2)&gt;\nBaris dua {{ 7*7 }}", $isi); // baris baru tetap ada
        $this->assertStringContainsString('whitespace-pre-wrap', $isi);
    }

    public function test_data_penulis_yang_tampil_dan_yang_tidak(): void
    {
        $this->penulis->update(['no_wa' => '6281999888777']);
        $tampil = $this->buatUsaha($this->penulis, 'approved', ['nama_usaha' => 'Kedai Tampil', 'kontak_bisnis' => '6281999888666']);
        $this->buatUsaha($this->penulis, 'pending', ['nama_usaha' => 'Kedai Menunggu']);
        $this->buatUsaha($this->penulis, 'suspended', ['nama_usaha' => 'Kedai Suspend']);
        $this->buatUsaha($this->penulis, 'approved', ['nama_usaha' => 'Kedai Terhapus'])->delete();
        $post = $this->buatPost();

        foreach (['masyarakat', 'alumni lain', 'admin'] as $peran) {
            $this->actingAs($this->sebagai($peran));
            foreach ([route('forum.index'), route('forum.show', $post)] as $url) {
                $r = $this->get($url)->assertOk()->assertSee('Andi Prasetyo, S.Kom.')->assertSee('Informatika')->assertSee('2016')->assertSee('23 Des 2026')
                    ->assertSee('Kedai Tampil')->assertSee($tampil->url());
                foreach ([$this->penulis->nim, $this->penulis->user->email, '81999888777', 'Kedai Menunggu', 'Kedai Suspend', 'Kedai Terhapus'] as $rahasia) {
                    $r->assertDontSee($rahasia);
                }
            }
        }
    }

    public function test_tanda_diubah_hanya_setelah_isinya_berubah(): void
    {
        $post = $this->buatPost();
        $this->actingAs($this->penulis->user);
        $this->travel(5)->minutes();
        $this->put(route('forum.update', $post), $this->isian());
        $this->get(route('forum.show', $post))->assertDontSee('data-diubah', false);
        $this->put(route('forum.update', $post), $this->isian(['kategori_post' => 'kemitraan']))->assertRedirect(route('forum.show', $post));
        $this->get(route('forum.show', $post))->assertSee('data-diubah', false);
        $this->get(route('forum.index'))->assertSee('data-diubah', false);
    }

    // ---------------------------------------------------------------- Suspend dan hapus akun

    public function test_postingan_akun_yang_disuspend_disembunyikan_dan_kembali(): void
    {
        $post = $this->buatPost();
        [$pembaca, $admin] = [$this->buatMasyarakat(), $this->buatAdmin()];
        $terlihat = fn (User $u) => [$this->actingAs($u)->get(route('forum.index'))->viewData('daftar')->total(), $this->get(route('forum.show', $post))->status()];

        $this->assertSame([1, 200], $terlihat($pembaca));
        $this->actingAs($admin)->post(route('admin.data.akun.suspend', $this->penulis->user), ['alasan' => 'Melanggar ketentuan']);
        $this->assertSame([0, 404], $terlihat($pembaca));
        $this->assertSame([1, 200], $terlihat($admin));
        $this->get(route('forum.show', $post))->assertSee('Akun disuspend');

        $this->post(route('admin.data.akun.aktifkan', $this->penulis->user));
        $this->assertSame([1, 200], $terlihat($pembaca));
    }

    public function test_postingan_akun_yang_dihapus_hanya_dilihat_admin(): void
    {
        $post = $this->buatPost();
        $admin = $this->buatAdmin();
        $this->actingAs($admin)->delete(route('admin.data.akun.hapus', $this->penulis->user), ['alasan' => 'Permintaan pemilik'])->assertSessionHas('success');

        $this->get(route('forum.show', $post))->assertOk()->assertSee('Akun dihapus')->assertSee('Andi Prasetyo');
        $this->assertSame(1, $this->get(route('forum.index'))->viewData('daftar')->total());
        $this->actingAs($this->buatMasyarakat())->get(route('forum.show', $post))->assertNotFound();
        $this->assertSame(0, $this->get(route('forum.index'))->viewData('daftar')->total());

        // Menghapus postingannya tetap bisa, tanpa notifikasi ke akun yang sudah tidak ada.
        $this->actingAs($admin)->delete(route('admin.forum.hapus', $post), ['alasan' => 'Spam promosi'])->assertSessionHas('success', 'Postingan dihapus.');
        $this->assertSoftDeleted($post);
        $this->assertSame(0, Notifikasi::count());
    }

    // ---------------------------------------------------------------- Hapus

    public function test_hapus_oleh_admin_masuk_audit_dan_memberi_tahu_penulis(): void
    {
        config(['fonnte.token' => 'uji']);
        Http::fake(['*' => Http::response(['status' => true])]);
        $post = $this->buatPost();
        $admin = $this->buatAdmin();

        $this->actingAs($admin)->delete(route('admin.forum.hapus', $post), ['alasan' => 'Promosi berulang'])
            ->assertRedirect(route('forum.index'))->assertSessionHas('success', 'Postingan dihapus. Penulis mendapat notifikasi.');
        Http::assertSentCount(1);

        $this->assertSoftDeleted($post);
        $log = AuditLog::sole();
        $this->assertSame([$admin->id, 'forum.hapus', 'B2bForum', $post->id], [$log->user_id, $log->aksi, $log->target_tipe, $log->target_id]);
        $this->assertStringContainsString('Cari pemasok kemasan', $log->keterangan);
        $this->assertStringContainsString('Promosi berulang', $log->keterangan);
        $this->get(route('admin.audit.index'))->assertOk()->assertSee('Postingan forum dihapus');

        $n = Notifikasi::sole();
        $this->assertSame($this->penulis->user_id, $n->user_id);
        $this->assertStringContainsString('Cari pemasok kemasan', $n->pesan);
        $this->assertStringContainsString('Promosi berulang', $n->pesan);
        $this->actingAs($this->penulis->user)->get(route('notifikasi.buka', $n))->assertRedirect(route('forum.index'));

        $this->get(route('forum.show', $post))->assertNotFound();
        $this->actingAs($admin)->get(route('forum.show', $post))->assertNotFound();
        $this->delete(route('admin.forum.hapus', $post), ['alasan' => 'Promosi berulang'])->assertNotFound();
        $this->assertSame(1, AuditLog::count());
    }

    public function test_alasan_admin_wajib(): void
    {
        $post = $this->buatPost();
        $this->actingAs($this->buatAdmin());
        foreach (['', '    ', 'abcd', str_repeat('a', 401), ['abcde']] as $alasan) {
            $this->from(route('forum.show', $post))->delete(route('admin.forum.hapus', $post), ['alasan' => $alasan])->assertSessionHasErrors('alasan');
        }
        $this->assertNotSoftDeleted($post);
        $this->assertSame(0, AuditLog::count() + Notifikasi::count());
    }

    public function test_alasan_terpanjang_tetap_utuh_di_notifikasi(): void
    {
        $post = $this->buatPost(['judul_post' => str_repeat('j', 200)]);
        $alasan = str_repeat('a', 399).'Z';
        $this->actingAs($this->buatAdmin())->delete(route('admin.forum.hapus', $post), ['alasan' => $alasan]);
        $this->assertStringContainsString($alasan, Notifikasi::sole()->pesan);
        $this->assertStringContainsString($alasan, AuditLog::sole()->keterangan);
    }

    public function test_kegagalan_whatsapp_tidak_membatalkan_penghapusan(): void
    {
        config(['fonnte.token' => 'uji']);
        Http::fake(['*' => Http::failedConnection()]);
        $post = $this->buatPost();
        $this->actingAs($this->buatAdmin())->delete(route('admin.forum.hapus', $post), ['alasan' => 'Promosi berulang'])->assertSessionHas('success');
        $this->assertSoftDeleted($post);
    }

    public function test_hapus_sendiri_tidak_masuk_audit_dan_tidak_memberi_notifikasi(): void
    {
        $post = $this->buatPost();
        $this->actingAs($this->penulis->user)->delete(route('forum.destroy', $post))->assertRedirect(route('forum.index'))->assertSessionHas('success');
        $this->assertSoftDeleted($post);
        $this->assertSame(0, AuditLog::count() + Notifikasi::count());
    }

    // ---------------------------------------------------------------- Halaman lain

    public function test_halaman_publik_menautkan_forum_dan_menjelaskan_aksesnya(): void
    {
        $isi = $this->get(route('beranda'))->assertOk()->assertDontSee('segera hadir')->assertDontSee('Segera hadir')
            ->assertSee('Membaca perlu login, menulis khusus alumni terverifikasi.')->getContent();
        $this->assertGreaterThanOrEqual(3, substr_count($isi, 'href="'.route('forum.index').'"')); // navbar, beranda, footer
        $this->get('/segera/forum')->assertNotFound();
        $this->get(route('bantuan'))->assertSee('id="forum"', false)->assertSee('alumni terverifikasi');
        $this->get(route('privasi'))->assertSee('forum');
        $this->get(route('syarat'))->assertSee('Forum B2B')->assertSee('5 postingan per jam');
        $this->actingAs($this->penulis->user)->get(route('portal.dashboard'))->assertSee(route('forum.index'));
        $this->actingAs($this->buatAdmin())->get(route('admin.dashboard'))->assertSee(route('forum.index'));
    }
}
