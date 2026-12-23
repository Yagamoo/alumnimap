<?php

namespace Tests\Feature\TahapI;

use App\Http\Controllers\Auth\LupaKataSandiController;
use App\Http\Requests\Auth\LupaKataSandiRequest;
use App\Mail\KataSandiDiubah;
use App\Mail\TautanKataSandi;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\BuatData;
use Tests\TestCase;

class LupaKataSandiTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const PESAN = 'Jika email itu terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim.';

    private const TIDAK_BERLAKU = 'Tautan ini tidak berlaku lagi.';

    private const SANDI = 'SandiBaru#2026';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Sleep::fake();
        $this->user = $this->buatMasyarakat();
        $this->user->update(['email' => 'budi@contoh.test', 'password' => 'SandiLama#1']);
    }

    private function minta(string $email = 'budi@contoh.test'): TestResponse
    {
        return $this->post('/lupa-kata-sandi', ['email' => $email]);
    }

    /** Token dari email terakhir. */
    private function token(): string
    {
        parse_str((string) parse_url(Mail::sent(TautanKataSandi::class)->last()->url, PHP_URL_FRAGMENT), $isi);

        return $isi['token'];
    }

    private function simpan(string $token, array $ubah = []): TestResponse
    {
        return $this->post('/atur-ulang-kata-sandi', ['email' => 'budi@contoh.test', 'token' => $token, 'password' => self::SANDI, 'password_confirmation' => self::SANDI, ...$ubah]);
    }

    private function sandiMasihLama(): void
    {
        $this->assertTrue(Hash::check('SandiLama#1', $this->user->fresh()->password));
        Mail::assertNotSent(KataSandiDiubah::class);
    }

    // ------------------------------------------------------------ Meminta tautan

    public function test_halaman_masuk_menautkan_formulir_dan_rute_sementara_sudah_hilang(): void
    {
        $this->get('/masuk')->assertSee(route('password.request'), false);
        $this->get('/lupa-kata-sandi')->assertOk()->assertSee('name="email"', false);
        $this->get('/segera/password-request')->assertNotFound();
    }

    public function test_jawaban_selalu_sama_untuk_email_terdaftar_atau_tidak(): void
    {
        $suspend = $this->buatMasyarakat();
        $suspend->update(['email' => 'suspend@contoh.test', 'status_akun' => 'suspended']);
        $hapus = $this->buatMasyarakat();
        $hapus->update(['email' => 'hapus@contoh.test']);
        $hapus->delete();

        $jawaban = [];
        foreach (['budi@contoh.test', 'tidakada@contoh.test', 'suspend@contoh.test', 'hapus@contoh.test'] as $email) {
            $r = $this->minta($email)->assertRedirect('/lupa-kata-sandi')->assertSessionHasNoErrors();
            $jawaban[] = [$r->getStatusCode(), $r->headers->get('Location'), $r->getContent()];
            $halaman = $this->get('/lupa-kata-sandi')->assertSee(self::PESAN)->assertDontSee($email);
            $jawaban[array_key_last($jawaban)][] = preg_replace('/[A-Za-z0-9]{40}/', '', $halaman->getContent()); // tanpa token CSRF
        }
        $this->assertCount(1, array_unique($jawaban, SORT_REGULAR));

        Mail::assertSentCount(1);
        Mail::assertSent(TautanKataSandi::class, fn ($m) => $m->hasTo('budi@contoh.test'));
        $this->assertSame(['budi@contoh.test'], DB::table('password_reset_tokens')->pluck('email')->all());
    }

    public function test_pencarian_akun_dan_pengiriman_terjadi_setelah_respons(): void
    {
        $permintaan = LupaKataSandiRequest::create('/lupa-kata-sandi', 'POST', ['email' => 'budi@contoh.test']);
        $permintaan->setContainer(app())->setRedirector(app('redirect'))->setLaravelSession(app('session.store'));
        $permintaan->validateResolved();
        DB::enableQueryLog();
        $respons = app(LupaKataSandiController::class)->store($permintaan);

        $this->assertSame(302, $respons->getStatusCode());
        $this->assertSame([], DB::getQueryLog());
        Mail::assertNothingSent();
        app(DeferredCallbackCollection::class)->invoke();
        Mail::assertSent(TautanKataSandi::class, 1);
    }

    public function test_browser_diberi_tahu_jawaban_sudah_lengkap(): void
    {
        foreach ([$this->minta(), $this->minta('tidakada@contoh.test'), $this->simpan($this->token())] as $r) {
            $this->assertSame([(string) strlen($r->getContent()), 'close'], [$r->headers->get('Content-Length'), $r->headers->get('Connection')]);
        }
    }

    public function test_alumni_pending_dan_admin_juga_bisa_meminta(): void
    {
        $this->minta($this->buatAlumni('pending', 'pending')->user->email);
        $this->minta($this->buatAdmin()->email);
        Mail::assertSentCount(2);
    }

    public function test_email_dirapikan_seperti_saat_mendaftar(): void
    {
        $this->minta("  BuDi@Contoh.TEST \t")->assertSessionHasNoErrors();
        Mail::assertSent(TautanKataSandi::class, fn ($m) => $m->hasTo('budi@contoh.test'));
        $this->simpan($this->token(), ['email' => ' BUDI@contoh.test '])->assertRedirect('/masuk');
    }

    public function test_email_kosong_atau_salah_format_ditolak(): void
    {
        foreach (['', 'bukan-email', ['a@b.test']] as $email) {
            $this->post('/lupa-kata-sandi', ['email' => $email])->assertSessionHasErrors('email');
        }
        Mail::assertNothingSent();
    }

    public function test_satu_email_per_menit_per_akun_dengan_pesan_yang_sama(): void
    {
        foreach (range(1, 3) as $_) {
            $this->minta()->assertSessionHasNoErrors();
            $this->get('/lupa-kata-sandi')->assertSee(self::PESAN);
        }
        Mail::assertSentCount(1);
        $this->travel(61)->seconds();
        $this->minta();
        Mail::assertSentCount(2);
    }

    public function test_token_yang_sudah_dipakai_tidak_membuka_batas_satu_menit(): void
    {
        $this->minta();
        $this->simpan($this->token());
        $this->minta();
        Mail::assertSent(TautanKataSandi::class, 1);
    }

    public function test_batas_per_alamat_ip(): void
    {
        foreach (range(1, 10) as $i) {
            $this->minta("orang{$i}@contoh.test")->assertSessionHasNoErrors();
        }
        $this->minta()->assertSessionHasErrors(['email' => 'Terlalu banyak permintaan. Coba lagi dalam 15 menit.']);
        Mail::assertNothingSent();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->minta()->assertSessionHasNoErrors();
        Mail::assertSentCount(1);
    }

    public function test_tautan_memakai_app_url_bukan_header_host(): void
    {
        config(['app.url' => 'https://alumnimap.contoh/']);
        $this->withHeaders(['X-Forwarded-Host' => 'jahat.test'])->post('http://jahat.test/lupa-kata-sandi', ['email' => 'budi@contoh.test']);
        $m = Mail::sent(TautanKataSandi::class)->first();
        $this->assertStringStartsWith('https://alumnimap.contoh/atur-ulang-kata-sandi#', $m->url);
        $m->assertDontSeeInHtml('jahat.test');
        $m->assertDontSeeInText('jahat.test');
    }

    public function test_isi_email_tautan(): void
    {
        $this->minta();
        $m = Mail::sent(TautanKataSandi::class)->first();
        $m->assertHasSubject('Atur ulang kata sandi AlumniMap Amikom');
        foreach (['AlumniMap Amikom', '60 menit', 'Abaikan email ini jika Anda tidak memintanya.'] as $teks) {
            $m->assertSeeInHtml($teks);
            $m->assertSeeInText($teks);
        }
        $m->assertSeeInText($m->url);
        $m->assertSeeInHtml($m->url);
    }

    public function test_email_gagal_dikirim_pesannya_tetap_sama_dan_log_tanpa_token(): void
    {
        $catatan = [];
        Log::listen(function ($l) use (&$catatan) {
            $catatan[] = $l->message.json_encode($l->context);
        });
        $terakhir = null;
        $gagal = \Mockery::mock(Factory::class);
        $gagal->shouldReceive('to->send')->andReturnUsing(function ($m) use (&$terakhir) {
            $terakhir = $m->url;
            throw new RuntimeException("Koneksi SMTP gagal untuk {$m->url}");
        });
        Mail::swap($gagal);

        $this->minta()->assertSessionHasNoErrors();
        $this->get('/lupa-kata-sandi')->assertSee(self::PESAN);

        parse_str((string) parse_url($terakhir, PHP_URL_FRAGMENT), $isi);
        $this->assertCount(1, $catatan);
        $this->assertStringContainsString('Koneksi SMTP gagal', $catatan[0]);
        $this->assertStringNotContainsString($isi['token'], $catatan[0]);
    }

    // ------------------------------------------------------------ Token

    public function test_token_disimpan_dalam_bentuk_hash(): void
    {
        $this->minta();
        $baris = DB::table('password_reset_tokens')->first();
        $this->assertNotSame($this->token(), $baris->token);
        $this->assertTrue(Hash::check($this->token(), $baris->token));
        $this->assertGreaterThanOrEqual(40, strlen($this->token()));
    }

    public function test_token_berlaku_60_menit(): void
    {
        $this->minta();
        $this->travel(61)->minutes();
        $this->simpan($this->token())->assertUnprocessable()->assertSee(self::TIDAK_BERLAKU);
        $this->sandiMasihLama();
    }

    public function test_token_masih_berlaku_di_menit_ke_59(): void
    {
        $this->minta();
        $this->travel(59)->minutes();
        $this->simpan($this->token())->assertRedirect('/masuk');
    }

    public function test_token_hanya_sekali_pakai(): void
    {
        $this->minta();
        $token = $this->token();
        $this->simpan($token)->assertRedirect('/masuk');
        $this->simpan($token, ['password' => 'SandiLain#99', 'password_confirmation' => 'SandiLain#99'])->assertUnprocessable()->assertSee(self::TIDAK_BERLAKU);
        $this->assertTrue(Hash::check(self::SANDI, $this->user->fresh()->password));
        Mail::assertSent(KataSandiDiubah::class, 1);
    }

    public function test_permintaan_baru_membatalkan_token_lama(): void
    {
        $this->minta();
        $lama = $this->token();
        $this->travel(2)->minutes();
        $this->minta();
        $baru = $this->token();
        $this->simpan($lama)->assertUnprocessable();
        $this->sandiMasihLama();
        $this->simpan($baru)->assertRedirect('/masuk');
    }

    public function test_semua_kegagalan_menampilkan_halaman_yang_sama(): void
    {
        $lain = $this->buatMasyarakat();
        $this->minta();
        $token = $this->token();
        $halaman = [];
        foreach ([[$token.'x', []], ['salah', []], [$token, ['email' => 'tidakada@contoh.test']], [$token, ['email' => $lain->email]]] as [$t, $ubah]) {
            $r = $this->simpan($t, $ubah)->assertUnprocessable()->assertSee(self::TIDAK_BERLAKU)->assertSee(route('password.request'), false);
            $halaman[] = preg_replace('/[A-Za-z0-9]{40}/', '', $r->getContent());
        }
        $this->assertCount(1, array_unique($halaman));
        $this->sandiMasihLama();
    }

    public function test_status_akun_diperiksa_lagi_saat_menyimpan(): void
    {
        $this->minta();
        $token = $this->token();
        $this->user->update(['status_akun' => 'suspended']);
        $this->simpan($token)->assertUnprocessable()->assertSee(self::TIDAK_BERLAKU);
        $this->sandiMasihLama();

        $this->user->update(['status_akun' => 'active']);
        $this->user->delete();
        $this->simpan($token)->assertUnprocessable()->assertSee(self::TIDAK_BERLAKU);
        $this->assertTrue(Hash::check('SandiLama#1', User::withTrashed()->find($this->user->id)->password));
    }

    public function test_percobaan_menyimpan_dibatasi_per_alamat_ip(): void
    {
        $this->minta();
        foreach (range(1, 10) as $_) {
            $this->simpan('salah')->assertUnprocessable();
        }
        $this->simpan($this->token())->assertTooManyRequests()->assertSee('Terlalu banyak percobaan. Coba lagi dalam 15 menit.');
        $this->sandiMasihLama();
    }

    // ------------------------------------------------------------ Kata sandi baru

    public static function sandiBuruk(): array
    {
        return [
            'pendek' => ['Ab#1', 'Ab#1', 'minimal 8 karakter'], 'panjang' => [$p = 'Aa#1'.str_repeat('x', 61), $p, 'maksimal 64 karakter'],
            'tanpa huruf besar' => ['sandi#2026', 'sandi#2026', 'harus memuat huruf besar'], 'tanpa simbol' => ['Sandi2026', 'Sandi2026', 'harus memuat huruf besar'],
            'konfirmasi beda' => [self::SANDI, 'SandiBeda#1', 'Konfirmasi kata sandi tidak cocok'], 'kosong' => ['', '', 'wajib diisi'],
        ];
    }

    #[DataProvider('sandiBuruk')]
    public function test_aturan_kata_sandi_sama_dengan_pendaftaran(string $sandi, string $ulang, string $pesan): void
    {
        $this->minta();
        $token = $this->token();
        $this->simpan($token, ['password' => $sandi, 'password_confirmation' => $ulang])->assertUnprocessable()->assertSee($pesan)->assertDontSee('value="'.self::SANDI, false);
        $this->sandiMasihLama();
        $this->simpan($token)->assertRedirect('/masuk'); // token belum terpakai
    }

    public function test_berhasil_mengeluarkan_semua_sesi_tanpa_masuk_otomatis(): void
    {
        $lain = $this->buatMasyarakat();
        $this->user->forceFill(['remember_token' => 'ingat-lama'])->save();
        foreach ([['a', $this->user->id], ['b', $this->user->id], ['c', $lain->id], ['d', null]] as [$id, $u]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $u, 'payload' => '', 'last_activity' => time()]);
        }
        $this->minta();
        $this->simpan($this->token())->assertRedirect('/masuk')->assertSessionHas('success');

        $this->assertGuest();
        $this->assertSame(['c', 'd'], DB::table('sessions')->orderBy('id')->pluck('id')->all());
        $this->assertNotSame('ingat-lama', $this->user->fresh()->remember_token);
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
        $this->post('/masuk', ['login' => 'budi@contoh.test', 'password' => 'SandiLama#1'])->assertSessionHasErrors('login');
        $this->post('/masuk', ['login' => 'budi@contoh.test', 'password' => self::SANDI])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_pengguna_yang_sedang_masuk_di_browser_itu_juga_dikeluarkan(): void
    {
        $this->minta();
        $this->actingAs($this->user)->get('/atur-ulang-kata-sandi')->assertOk();
        $this->simpan($this->token())->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_kunci_login_terbuka_setelah_berhasil(): void
    {
        foreach (range(1, 5) as $_) {
            $this->post('/masuk', ['login' => 'budi@contoh.test', 'password' => 'salah']);
        }
        $this->post('/masuk', ['login' => 'budi@contoh.test', 'password' => 'SandiLama#1'])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->minta();
        $this->simpan('salah');
        $this->post('/masuk', ['login' => 'budi@contoh.test', 'password' => 'SandiLama#1'])->assertSessionHasErrors('login'); // gagal reset tidak membuka kunci
        $this->simpan($this->token());
        $this->post('/masuk', ['login' => 'budi@contoh.test', 'password' => self::SANDI])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_email_pemberitahuan_tanpa_kata_sandi_dan_token(): void
    {
        $this->minta();
        $token = $this->token();
        $this->simpan($token);
        Mail::assertSent(KataSandiDiubah::class, function ($m) use ($token) {
            $m->assertHasSubject('Kata sandi AlumniMap Amikom diubah');
            foreach ([self::SANDI, 'SandiLama#1', $token] as $rahasia) {
                $m->assertDontSeeInHtml($rahasia);
                $m->assertDontSeeInText($rahasia);
            }

            return $m->hasTo('budi@contoh.test');
        });
    }

    // ------------------------------------------------------------ Jejak

    public function test_halaman_reset_tidak_meninggalkan_jejak(): void
    {
        $this->minta();
        foreach ([$this->get('/atur-ulang-kata-sandi')->assertOk(), $this->simpan('salah'), $this->simpan($this->token(), ['password' => 'x']), $this->simpan($this->token())] as $r) {
            $this->assertSame('no-referrer', $r->headers->get('Referrer-Policy'));
            $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
        }
    }

    public function test_token_dan_kata_sandi_tidak_masuk_log_sesi_atau_audit_log(): void
    {
        $catatan = '';
        Log::listen(function ($l) use (&$catatan) {
            $catatan .= $l->message.json_encode($l->context);
        });
        $this->minta();
        $token = $this->token();
        $jejak = '';
        foreach ([fn () => $this->simpan($token, ['password' => 'x']), fn () => $this->simpan($token.'x'), fn () => $this->simpan($token)] as $f) {
            $f();
            $jejak .= json_encode(session()->all());
        }
        $jejak .= $catatan.AuditLog::all()->toJson();
        $this->assertStringNotContainsString($token, $jejak);
        $this->assertStringNotContainsString(self::SANDI, $jejak);
    }
}
