<?php

namespace Tests\Feature\TahapF;

use App\Exceptions\AksiPencairanDitolak;
use App\Exceptions\PencairanPerluKonfirmasi;
use App\Support\AlurPencairan;
use App\Support\Pembayaran;
use App\Support\SaldoUsaha;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PencairanDanaTest extends TestCase
{
    use DataPencairan, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanPencairan();
    }

    private function saldo(): SaldoUsaha
    {
        return SaldoUsaha::hitung($this->usaha->id);
    }

    private function assertDitolak(string $potongan, callable $aksi, string $kelas = AksiPencairanDitolak::class): void
    {
        $sebelum = DB::table('pencairan_dana')->get()->toJson();
        try {
            $aksi();
        } catch (AksiPencairanDitolak $e) {
            $this->assertInstanceOf($kelas, $e);
            $this->assertStringContainsString($potongan, $e->getMessage());
            $this->assertSame($sebelum, DB::table('pencairan_dana')->get()->toJson());

            return;
        }
        $this->fail("Seharusnya ditolak: {$potongan}");
    }

    // ------------------------------------------------------------ Saldo

    public function test_pesanan_yang_memenuhi_semua_syarat_dihitung_dari_total_bayar(): void
    {
        $this->pesanan(100000, ['total_harga' => 120000, 'diskon_nominal' => 20000]);

        $s = $this->saldo();
        $this->assertSame([100000, 100000, 0], [$s->nilaiDihitung, $s->tersedia, $s->totalTertahan()]);
    }

    public function test_masa_tunggu_tiga_hari_sejak_selesai(): void
    {
        $this->pesanan(70000, ['selesai_at' => now()->subDays(3)->addSecond()]);
        $this->assertSame([0, 70000], [$this->saldo()->tersedia, $this->saldo()->tertahan['masa_tunggu']['nilai']]);

        $this->travel(1)->seconds();
        $this->assertSame([70000, 0], [$this->saldo()->tersedia, $this->saldo()->totalTertahan()]);
    }

    public function test_masa_tunggu_dan_minimal_dibaca_dari_config(): void
    {
        $this->assertSame([3, 50000], [config('pencairan.masa_tunggu_hari'), config('pencairan.minimal')]);
        config(['pencairan.masa_tunggu_hari' => 5]);
        $this->pesanan(70000);
        $this->assertSame(0, $this->saldo()->tersedia);
    }

    #[DataProvider('statusPembayaranLain')]
    public function test_pembayaran_yang_tidak_settlement_tidak_dihitung_dan_tidak_tertahan(string $status): void
    {
        $this->pesanan(70000, ['status_pembayaran' => $status]);
        $this->assertSame([0, 0], [$this->saldo()->tersedia, $this->saldo()->totalTertahan()]);
    }

    public static function statusPembayaranLain(): array
    {
        return [['pending'], ['expire'], ['cancel'], ['deny']];
    }

    #[DataProvider('statusBelumSelesai')]
    public function test_pesanan_belum_selesai_tertahan(string $status): void
    {
        $this->pesanan(70000, ['status_pesanan' => $status, 'selesai_at' => null]);
        $this->assertSame(0, $this->saldo()->tersedia);
        $this->assertSame(['jumlah' => 1, 'nilai' => 70000], $this->saldo()->tertahan['belum_selesai']);
    }

    public static function statusBelumSelesai(): array
    {
        return [['baru'], ['diproses'], ['siap_diambil'], ['dikirim']];
    }

    public function test_pesanan_lunas_yang_dibatalkan_bukan_uang_penjual(): void
    {
        $this->pesanan(70000, ['status_pesanan' => 'dibatalkan', 'selesai_at' => null]);
        $this->assertSame([0, 0], [$this->saldo()->tersedia, $this->saldo()->totalTertahan()]);
    }

    public function test_selesai_tanpa_tanggal_tidak_dihitung_dan_dilaporkan_jumlahnya(): void
    {
        $this->pesanan(70000, ['selesai_at' => null]);
        $this->pesanan(30000, ['selesai_at' => null]);
        $s = $this->saldo();
        $this->assertSame([0, ['jumlah' => 2, 'nilai' => 100000]], [$s->tersedia, $s->tanpaTanggal]);
    }

    #[DataProvider('masalahMenahan')]
    public function test_masalah_terbuka_menahan_pesanan_sampai_selesai(string $jenis): void
    {
        $m = $this->pesanan(70000)->masalah()->create(['jenis' => $jenis, 'alasan' => 'Uji']);
        $this->assertSame([0, 70000], [$this->saldo()->tersedia, $this->saldo()->tertahan['ditinjau_admin']['nilai']]);

        $m->update(['status' => 'selesai']);
        $this->assertSame(70000, $this->saldo()->tersedia);
    }

    public static function masalahMenahan(): array
    {
        return [['perlu_admin'], ['permintaan_batal']];
    }

    #[DataProvider('danaDitarik')]
    public function test_dana_yang_ditarik_bank_tidak_dihitung_walau_masalahnya_selesai(string $status): void
    {
        $this->pesanan(70000, [], $status)->masalah()->create(['jenis' => 'perlu_admin', 'status' => 'selesai', 'alasan' => 'Uji']);
        $this->assertSame([0, 70000], [$this->saldo()->tersedia, $this->saldo()->tertahan['dana_ditarik']['nilai']]);
    }

    public static function danaDitarik(): array
    {
        return [['refund'], ['partial_refund'], ['chargeback'], ['partial_chargeback'], ['deny'], ['cancel']];
    }

    public function test_pembayaran_ganda_tidak_menambah_dan_tidak_menahan_saldo(): void
    {
        $o = $this->pesanan(70000);
        Pembayaran::terimaNotifikasi([
            'transaction_status' => 'settlement', 'transaction_id' => 'trx-kedua', 'order_id' => "M-{$o->id}",
            'gross_amount' => '70000.00', 'status_code' => '200', 'fraud_status' => 'accept',
        ]);
        $this->assertSame(['perlu_refund'], $o->masalahTerbuka()->pluck('jenis')->all());
        $this->assertSame([70000, 0], [$this->saldo()->tersedia, $this->saldo()->totalTertahan()]);
    }

    public function test_saldo_dikurangi_pencairan_diajukan_diproses_dan_ditransfer_saja(): void
    {
        $this->pesanan(1000000);
        $p = $this->ajukan(100000);
        $this->assertSame(900000, $this->saldo()->tersedia);
        AlurPencairan::proses($p, $this->admin);
        $this->assertSame(900000, $this->saldo()->tersedia);
        $this->transfer($p);
        $this->assertSame([900000, 100000], [$this->saldo()->tersedia, $this->saldo()->ditransfer]);

        AlurPencairan::batalkan($this->ajukan(200000), $this->penjual);
        AlurPencairan::tolak($this->ajukan(200000), $this->admin, 'Rekening tidak ditemukan');
        $this->assertSame(900000, $this->saldo()->tersedia);
    }

    public function test_saldo_usaha_lain_tidak_tercampur(): void
    {
        $lain = $this->buatUsaha($this->buatAlumni());
        $this->pesanan(100000);
        $this->assertSame(0, SaldoUsaha::hitung($lain->id)->tersedia);
    }

    public function test_saldo_negatif_apa_adanya_dan_pengajuan_baru_ditolak(): void
    {
        $o = $this->pesanan(100000);
        $this->transfer($this->diproses(100000));
        $o->payment->update(['transaction_status' => 'chargeback']);

        $this->assertSame(-100000, $this->saldo()->tersedia);
        $this->assertDitolak('negatif', fn () => $this->ajukan(50000));
    }

    // ------------------------------------------------------------ Mengajukan

    public function test_pengajuan_menyimpan_salinan_rekening_terenkripsi_dengan_nol_di_depan(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(60000);

        $mentah = DB::table('pencairan_dana')->value('nomor_rekening');
        $this->assertStringNotContainsString(self::REKENING, $mentah);
        $this->assertStringNotContainsString('12345678', $mentah);
        $this->assertSame(self::REKENING, $p->fresh()->nomor_rekening);
        $this->assertStringNotContainsString('nomor_rekening', $p->fresh()->toJson());
        $this->assertSame(['diajukan', $this->penjual->id, '2026-12-23 10:00:00'], [$p->status, $p->diajukan_oleh, $p->diajukan_at->toDateTimeString()]);
    }

    public function test_jumlah_tidak_boleh_melebihi_saldo(): void
    {
        $this->pesanan(100000);
        $this->assertDitolak('melebihi saldo', fn () => $this->ajukan(100001));
        $this->assertSame(100000, (int) $this->ajukan(100000)->jumlah);
    }

    public function test_minimal_lima_puluh_ribu(): void
    {
        $this->pesanan(100000);
        $this->assertDitolak('minimal Rp 50.000', fn () => $this->ajukan(49999));
        $this->assertSame(50000, (int) $this->ajukan(50000)->jumlah);
    }

    public function test_di_bawah_minimal_boleh_jika_menarik_seluruh_saldo(): void
    {
        $this->pesanan(30000);
        $this->assertDitolak('minimal Rp 50.000', fn () => $this->ajukan(29999));
        $this->assertSame(30000, (int) $this->ajukan(30000)->jumlah);
    }

    public function test_saldo_kosong_dan_jumlah_tidak_sah_ditolak(): void
    {
        $this->assertDitolak('Belum ada saldo', fn () => $this->ajukan(50000));
        $this->pesanan(100000);
        $this->assertDitolak('Jumlah', fn () => $this->ajukan(0));
        $this->assertDitolak('Jumlah', fn () => $this->ajukan(-50000));
    }

    public function test_nomor_rekening_hanya_angka(): void
    {
        $this->pesanan(100000);
        foreach (['', '12-34 56', 'abc', "123456\n"] as $nomor) {
            $this->assertDitolak('hanya boleh berisi angka', fn () => $this->ajukan(50000, ['nomor_rekening' => $nomor]));
        }
    }

    public function test_hanya_satu_pengajuan_aktif(): void
    {
        $this->pesanan(500000);
        $p = $this->ajukan(100000);
        $this->assertDitolak('masih ada pengajuan', fn () => $this->ajukan(100000));
        AlurPencairan::proses($p, $this->admin);
        $this->assertDitolak('masih ada pengajuan', fn () => $this->ajukan(100000));
        $this->transfer($p);
        $this->assertSame('diajukan', $this->ajukan(100000)->status);
    }

    public function test_hanya_pemilik_yang_mengajukan_dan_membatalkan(): void
    {
        $this->pesanan(100000);
        $lain = $this->buatAlumni()->user;
        $this->assertDitolak('pemilik usaha', fn () => $this->ajukan(50000, [], $lain));
        $p = $this->ajukan(50000);
        $this->assertDitolak('pemilik usaha', fn () => AlurPencairan::batalkan($p, $lain));
    }

    public function test_hanya_admin_yang_memproses_menolak_dan_mencatat(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(50000);
        $this->assertDitolak('admin', fn () => AlurPencairan::proses($p, $this->penjual));
        $this->assertDitolak('admin', fn () => AlurPencairan::tolak($p, $this->penjual, 'Alasan uji'));
        AlurPencairan::proses($p, $this->admin);
        $this->assertDitolak('admin', fn () => AlurPencairan::catatTransfer($p, $this->penjual, ['tanggal_transfer' => '2026-12-23', 'nomor_referensi' => 'R']));
    }

    // ------------------------------------------------------------ Urutan status

    public function test_alur_sampai_ditransfer_mencatat_pelaku_dan_waktu(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(50000);
        $this->travel(1)->hours();
        AlurPencairan::proses($p, $this->admin);
        $lain = $this->buatAdmin();
        $this->travel(1)->hours();
        AlurPencairan::catatTransfer($p, $lain, ['tanggal_transfer' => '2026-12-23', 'nomor_referensi' => 'REF-9', 'catatan_admin' => 'Lewat m-banking']);

        $p = $p->fresh();
        $this->assertSame(
            ['ditransfer', $this->admin->id, $lain->id, '11:00', '12:00', '2026-12-23', 'REF-9', 'Lewat m-banking'],
            [$p->status, $p->diproses_oleh, $p->diselesaikan_oleh, $p->diproses_at->format('H:i'), $p->ditransfer_at->format('H:i'), $p->tanggal_transfer->toDateString(), $p->nomor_referensi, $p->catatan_admin],
        );
    }

    public function test_langkah_tidak_bisa_dilompati(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(50000);
        $this->assertDitolak('status', fn () => $this->transfer($p));
        AlurPencairan::proses($p, $this->admin);
        $this->assertDitolak('status', fn () => AlurPencairan::proses($p, $this->admin));
        $this->assertDitolak('status', fn () => AlurPencairan::batalkan($p, $this->penjual));
    }

    public function test_tolak_dari_diajukan_dan_diproses_wajib_beralasan(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(50000);
        $this->assertDitolak('Alasan', fn () => AlurPencairan::tolak($p, $this->admin, '  '));
        AlurPencairan::tolak($p, $this->admin, 'Nama rekening berbeda');
        $this->assertSame(['ditolak', 'Nama rekening berbeda', $this->admin->id], [$p->fresh()->status, $p->fresh()->alasan_penolakan, $p->fresh()->diselesaikan_oleh]);

        $q = $this->diproses(50000);
        // Menolak mengembalikan saldo, jadi admin harus menyatakan uangnya belum dikirim.
        $this->assertDitolak('belum ditransfer', fn () => AlurPencairan::tolak($q, $this->admin, 'Rekening tutup'));
        AlurPencairan::tolak($q, $this->admin, 'Rekening tutup', belumTransfer: true);
        $this->assertSame('ditolak', $q->fresh()->status);
        $this->assertNotNull($q->fresh()->ditolak_at);
    }

    public function test_status_akhir_tidak_bisa_diubah(): void
    {
        $this->pesanan(500000);
        $ditransfer = $this->diproses(50000);
        $this->transfer($ditransfer);
        $ditolak = $this->ajukan(50000);
        AlurPencairan::tolak($ditolak, $this->admin, 'Alasan uji');
        $dibatalkan = $this->ajukan(50000);
        AlurPencairan::batalkan($dibatalkan, $this->penjual);

        foreach ([$ditransfer, $ditolak, $dibatalkan] as $p) {
            $this->assertDitolak('status', fn () => AlurPencairan::proses($p, $this->admin));
            $this->assertDitolak('status', fn () => AlurPencairan::tolak($p, $this->admin, 'Alasan uji'));
            $this->assertDitolak('status', fn () => AlurPencairan::batalkan($p, $this->penjual));
            $this->assertDitolak('status', fn () => $this->transfer($p, true));
        }
    }

    public function test_tanggal_dan_referensi_transfer_diperiksa(): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(50000);
        $this->assertDitolak('Tanggal', fn () => $this->transfer($p, false, ['tanggal_transfer' => '2026-12-24']));
        $this->assertDitolak('Tanggal', fn () => $this->transfer($p, false, ['tanggal_transfer' => '2026-12-22']));
        $this->assertDitolak('referensi', fn () => $this->transfer($p, false, ['nomor_referensi' => ' ']));
    }

    // ------------------------------------------------------------ Saldo turun dan suspend

    public function test_memproses_memeriksa_ulang_saldo(): void
    {
        $o = $this->pesanan(100000);
        $p = $this->ajukan(100000);
        $o->payment->update(['transaction_status' => 'refund']);
        $this->assertDitolak('Saldo', fn () => AlurPencairan::proses($p, $this->admin));
    }

    public function test_saldo_turun_setelah_diproses_perlu_konfirmasi_tetapi_tidak_diblokir(): void
    {
        $o = $this->pesanan(100000);
        $p = $this->diproses(100000);
        $this->assertSame([], AlurPencairan::peringatan($this->usaha, $this->saldo()));
        $o->payment->update(['transaction_status' => 'refund']);

        $this->assertDitolak('Saldo', fn () => $this->transfer($p), PencairanPerluKonfirmasi::class);
        $this->transfer($p, true);
        $this->assertSame('ditransfer', $p->fresh()->status);
    }

    #[DataProvider('caraSuspend')]
    public function test_disuspend_tidak_bisa_mengajukan_atau_diproses_tetapi_bisa_ditolak(string $cara): void
    {
        $this->pesanan(500000);
        $p = $this->ajukan(100000);
        $this->suspend($cara);
        $this->assertDitolak('disuspend', fn () => AlurPencairan::proses($p, $this->admin));
        AlurPencairan::tolak($p, $this->admin, 'Usaha disuspend');
        $this->assertDitolak('disuspend', fn () => $this->ajukan(100000));
    }

    #[DataProvider('caraSuspend')]
    public function test_disuspend_setelah_diproses_perlu_konfirmasi(string $cara): void
    {
        $this->pesanan(500000);
        $p = $this->diproses(100000);
        $this->suspend($cara);
        $this->assertDitolak('disuspend', fn () => $this->transfer($p), PencairanPerluKonfirmasi::class);
        $this->transfer($p, true);
        $this->assertSame('ditransfer', $p->fresh()->status);
    }

    public static function caraSuspend(): array
    {
        return ['usaha' => ['usaha'], 'akun' => ['akun']];
    }

    private function suspend(string $cara): void
    {
        $cara === 'usaha' ? $this->usaha->update(['status_verifikasi' => 'suspended']) : $this->penjual->update(['status_akun' => 'suspended']);
    }

    public function test_usaha_yang_menunggu_verifikasi_ulang_tetap_bisa(): void
    {
        $this->pesanan(100000);
        $this->usaha->update(['status_verifikasi' => 'pending']);
        $p = $this->diproses(100000);
        $this->transfer($p);
        $this->assertSame('ditransfer', $p->fresh()->status);
    }

    public function test_rekening_yang_tidak_bisa_dibaca_tidak_bisa_diproses_tetapi_bisa_ditolak(): void
    {
        $this->pesanan(100000);
        $p = $this->ajukan(100000);
        $this->assertSame([self::REKENING, '•••• 5678'], [$p->nomorTerbaca(), $p->nomorSamar()]);
        $this->rusakkanRekening($p);
        $p = $p->fresh();

        $this->assertSame([null, 'Nomor rekening tidak bisa dibaca'], [$p->nomorTerbaca(), $p->nomorSamar()]);
        $this->assertDitolak('tidak bisa dibaca', fn () => AlurPencairan::proses($p, $this->admin));
        AlurPencairan::tolak($p, $this->admin, 'Ajukan ulang rekeningnya');
        $this->assertSame('ditolak', $p->fresh()->status);
    }

    // ------------------------------------------------------------ Banyak usaha

    public function test_saldo_banyak_usaha_sama_dengan_hitung_dan_jumlah_kuerinya_tetap(): void
    {
        $status = ['settlement', 'refund', 'chargeback', 'capture'];
        $usaha = collect([$this->usaha]);
        for ($i = 0; $i < 6; $i++) {
            $usaha->push($this->buatUsaha($this->buatAlumni()));
        }
        foreach ($usaha->slice(0, 6)->values() as $i => $u) { // satu usaha sengaja tanpa pesanan
            $produk = $this->buatProduk($u);
            for ($j = 0; $j < 5; $j++) {
                $o = $this->pesanan(100000 + $i * 7000 + $j * 11, [
                    'selesai_at' => $j === 4 ? null : now()->subDays(($i + $j) % 6), 'status_pesanan' => $j === 3 ? 'dikirim' : 'selesai',
                ], $status[($i * $j) % 4], $produk);
                ($i + $j) % 5 === 0 && $o->masalah()->create(['jenis' => 'perlu_admin', 'alasan' => 'Uji']);
            }
            $this->pesanan(200000, [], 'settlement', $produk);
            $p = $this->ajukan(60000 + $i, [], $u->alumniProfile->user, $u);
            $i % 2 && AlurPencairan::proses($p, $this->admin);
            $i === 3 && $this->transfer($p);
        }

        $kueri = function (callable $f): array {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $hasil = $f();

            return [$hasil, count(DB::getQueryLog())];
        };
        [$banyak, $n7] = $kueri(fn () => SaldoUsaha::hitungBanyak($usaha->pluck('id')->all()));
        [, $n1] = $kueri(fn () => SaldoUsaha::hitungBanyak([$this->usaha->id]));
        [$semua, $nSemua] = $kueri(fn () => SaldoUsaha::semua());

        $this->assertSame([2, 2, 2], [$n1, $n7, $nSemua]);
        foreach ($usaha as $u) {
            $this->assertEquals(SaldoUsaha::hitung($u->id), $banyak[$u->id]);
        }
        $this->assertCount(6, $semua);
        $this->assertEquals($banyak->except($usaha->last()->id)->all(), $semua->all());
        $this->assertSame($usaha->sum(fn ($u) => SaldoUsaha::hitung($u->id)->tersedia), $semua->sum('tersedia'));
        $dasar = SaldoUsaha::pesananDihitung($usaha->pluck('id')->all());
        foreach ($usaha as $u) {
            $this->assertSame($banyak[$u->id]->nilaiDihitung, (int) ($dasar[$u->id] ?? collect())->sum('total_bayar'));
        }
    }

    // ------------------------------------------------------------ Riwayat

    public function test_riwayat_tetap_ada_saat_usaha_dan_akun_dihapus(): void
    {
        $this->pesanan(100000);
        $p = $this->diproses(100000);
        $this->transfer($p);
        $this->usaha->delete();
        $this->penjual->delete();
        $this->admin->delete();

        $p = $p->fresh();
        $this->assertSame([$this->usaha->id, $this->penjual->id, $this->admin->id], [$p->business->id, $p->pengaju->id, $p->penyelesai->id]);
    }

    public function test_usaha_dan_akun_dengan_riwayat_tidak_bisa_dihapus_permanen(): void
    {
        DB::table('pencairan_dana')->insert([
            'business_id' => $this->usaha->id, 'diajukan_oleh' => $this->penjual->id, 'jumlah' => 50000, 'nama_bank' => 'B',
            'nomor_rekening' => 'x', 'nama_pemilik' => 'N', 'status' => 'ditransfer', 'diselesaikan_oleh' => $this->admin->id, 'diajukan_at' => now(),
        ]);
        foreach ([$this->usaha, $this->penjual, $this->admin] as $target) {
            try {
                $target->forceDelete();
                $this->fail('Seharusnya ditolak database.');
            } catch (QueryException) {
                $this->assertDatabaseCount('pencairan_dana', 1);
            }
        }
    }
}
