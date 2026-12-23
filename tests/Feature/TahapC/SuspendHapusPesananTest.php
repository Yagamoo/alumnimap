<?php

namespace Tests\Feature\TahapC;

use App\Models\Business;
use App\Models\BusinessReport;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\BuatData;
use Tests\TestCase;

class SuspendHapusPesananTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    private Product $produk;

    private User $penjual;

    private User $pembeli;

    private bool $midtransMati = false;

    /** @var array<string, array> */
    private array $balasanStatus = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->penjual = $this->usaha->alumniProfile->user;
        $this->produk = $this->buatProduk($this->usaha, ['stock' => 5]);
        $this->pembeli = $this->buatMasyarakat();
        $this->actingAs($this->buatAdmin());

        $tingkat = DB::transactionLevel();
        Http::preventStrayRequests();
        Http::fake(function (Request $r) use ($tingkat) {
            $this->assertSame($tingkat, DB::transactionLevel(), 'Midtrans dipanggil saat transaksi database masih terbuka.');

            return $this->midtransMati ? Http::failedConnection() : Http::response($this->balasanStatus[basename(dirname($r->url()))] ?? ['status_code' => '404']);
        });
    }

    private function pending(bool $token = true): Order
    {
        $o = $this->buatPesanan($this->pembeli, $this->produk, ['status_pembayaran' => 'pending', 'batas_bayar_at' => now()->addDay()]);
        if ($token) {
            $o->payment()->create(['midtrans_order_id' => "{$o->order_number}-a", 'snap_token' => 't', 'gross_amount' => 20000]);
        }

        return $o;
    }

    /** Semua jalur suspend. @return array<string, callable> */
    private function jalurSuspend(): array
    {
        $laporan = fn (string $aksi) => $this->post(route('admin.laporan.tindak', BusinessReport::create([
            'business_id' => $this->usaha->id, 'user_id' => $this->pembeli->id, 'alasan_laporan' => 'lainnya', 'deskripsi_laporan' => 'Uji laporan', 'status_laporan' => 'pending',
        ])), ['aksi' => $aksi, 'catatan_admin' => 'Terbukti benar']);

        return [
            'usaha' => fn () => $this->post(route('admin.data.usaha.suspend', $this->usaha), ['alasan' => 'Melanggar aturan']),
            'akun penjual' => fn () => $this->post(route('admin.data.akun.suspend', $this->penjual), ['alasan' => 'Melanggar aturan']),
            'laporan usaha' => fn () => $laporan('suspend_usaha'),
            'laporan akun' => fn () => $laporan('suspend_akun'),
            'akun pembeli' => fn () => $this->post(route('admin.data.akun.suspend', $this->pembeli), ['alasan' => 'Melanggar aturan']),
        ];
    }

    private function pulihkan(): void
    {
        $this->usaha->refresh()->update(['status_verifikasi' => 'approved']);
        foreach ([$this->penjual, $this->pembeli] as $u) {
            $u->refresh()->update(['status_akun' => 'active']);
        }
    }

    public function test_suspend_membatalkan_pesanan_pending_di_semua_jalur(): void
    {
        foreach ($this->jalurSuspend() as $nama => $suspend) {
            $pending = [$this->pending(), $this->pending(token: false)];
            $lunas = $this->buatPesanan($this->pembeli, $this->produk);
            $stok = $this->produk->fresh()->stock;
            $suspend()->assertSessionHas('success');

            foreach ($pending as $o) {
                $this->assertSame(['cancel', 'dibatalkan'], [$o->fresh()->status_pembayaran, $o->fresh()->status_pesanan], $nama);
            }
            $this->assertSame(['settlement', 'baru'], [$lunas->fresh()->status_pembayaran, $lunas->fresh()->status_pesanan], $nama);
            $this->assertSame($stok + 2, $this->produk->fresh()->stock, $nama);
            $this->pulihkan();
        }
    }

    public function test_midtrans_mati_tidak_menahan_suspend_dan_dicoba_lagi_oleh_scheduler(): void
    {
        $this->midtransMati = true;
        $bertoken = $this->pending();
        $tanpaToken = $this->pending(token: false);
        $this->jalurSuspend()['usaha']()->assertSessionHas('success');

        $this->assertSame('suspended', $this->usaha->fresh()->status_verifikasi);
        $this->assertSame(['pending', 'cancel'], [$bertoken->fresh()->status_pembayaran, $tanpaToken->fresh()->status_pembayaran]);
        // Sambil menunggu, pembeli tidak bisa membayar.
        $this->actingAs($this->pembeli)->post(route('pesanan.bayar', $bertoken))->assertSessionHas('error')->assertSessionMissing('buka_snap');

        $this->artisan('pesanan:kedaluwarsa')->assertSuccessful();
        $this->assertSame('pending', $bertoken->fresh()->status_pembayaran);
        $this->midtransMati = false;
        $this->artisan('pesanan:kedaluwarsa');
        $this->assertSame('cancel', $bertoken->fresh()->status_pembayaran);
    }

    public function test_pesanan_yang_tertahan_tidak_menghalangi_pembatalan_pesanan_lain(): void
    {
        $tertahan = $this->pending();
        $lain = $this->pending();
        $this->balasanStatus["{$tertahan->order_number}-a"] = [
            'status_code' => '200', 'transaction_status' => 'settlement', 'transaction_id' => 'trx-x', 'gross_amount' => '500.00', 'order_id' => "{$tertahan->order_number}-a",
            'signature_key' => hash('sha512', "{$tertahan->order_number}-a200500.00kunci-server-uji"),
        ];
        $this->jalurSuspend()['usaha']()->assertSessionHas('success');

        $this->assertSame(['pending', 'cancel'], [$tertahan->fresh()->status_pembayaran, $lain->fresh()->status_pembayaran]);
        $this->assertSame('perlu_admin', $tertahan->masalahTerbuka()->sole()->jenis);
    }

    public function test_scheduler_tidak_membatalkan_pesanan_usaha_yang_menunggu_verifikasi_ulang(): void
    {
        $o = $this->pending();
        $this->usaha->update(['status_verifikasi' => 'pending']);
        $this->artisan('pesanan:kedaluwarsa');

        $this->assertSame('pending', $o->fresh()->status_pembayaran);
    }

    public function test_jumlah_pesanan_terdampak_tampil_sebelum_konfirmasi(): void
    {
        $this->pending();
        $this->buatPesanan($this->pembeli, $this->produk);
        $this->buatPesanan($this->pembeli, $this->produk, ['status_pesanan' => 'selesai']);
        $teks = '1 belum dibayar akan dibatalkan, 1 sudah lunas';
        foreach (['usaha', 'alumni', 'masyarakat'] as $tab) {
            $this->get(route('admin.data.index', ['tab' => $tab]))->assertSee($teks);
        }
        BusinessReport::create(['business_id' => $this->usaha->id, 'user_id' => $this->pembeli->id, 'alasan_laporan' => 'lainnya', 'status_laporan' => 'pending']);
        $this->get(route('admin.laporan.index'))->assertSee($teks);
    }

    public function test_hapus_ditolak_di_semua_jalur_selama_ada_pesanan_aktif(): void
    {
        $admin = auth()->user();
        $jalur = [
            [$admin, fn () => $this->delete(route('admin.data.usaha.hapus', $this->usaha), ['alasan' => 'Sudah tutup'])],
            [$admin, fn () => $this->delete(route('admin.data.akun.hapus', $this->penjual), ['alasan' => 'Sudah tutup'])],
            [$admin, fn () => $this->delete(route('admin.data.akun.hapus', $this->pembeli), ['alasan' => 'Sudah tutup'])],
            [$this->penjual, fn () => $this->delete(route('portal.usaha.destroy', $this->usaha))],
        ];
        $o = $this->buatPesanan($this->pembeli, $this->produk);
        $aktif = [
            fn () => $o->update(['status_pembayaran' => 'pending']),
            fn () => $o->update(['status_pembayaran' => 'settlement', 'status_pesanan' => 'dikirim']),
            fn () => $o->update(['status_pesanan' => 'dibatalkan']) && $o->masalah()->create(['jenis' => 'perlu_refund', 'alasan' => 'Uji']),
        ];
        foreach ($aktif as $buat) {
            $buat();
            foreach ($jalur as [$user, $hapus]) {
                $this->actingAs($user);
                $hapus()->assertSessionHas('error', fn (string $p) => str_contains($p, $o->order_number));
            }
        }
        $this->assertSame([false, false, false], [$this->usaha->fresh()->trashed(), $this->penjual->fresh()->trashed(), $this->pembeli->fresh()->trashed()]);

        $o->masalah()->update(['status' => 'selesai']);
        [$user, $hapus] = $jalur[3];
        $this->actingAs($user);
        $hapus()->assertSessionHas('success');
        $this->assertSoftDeleted($this->usaha);
    }
}
