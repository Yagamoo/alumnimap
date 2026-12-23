<?php

namespace Tests\Feature\TahapC;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\MasalahPesanan;
use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoVoucher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\BuatData;
use Tests\TestCase;

class MasalahPesananTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private Business $usaha;

    private Product $produk;

    private PromoVoucher $voucher;

    private Order $pesanan;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 10:00:00');
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->produk = $this->buatProduk($this->usaha, ['stock' => 9]);
        $this->voucher = $this->buatVoucher($this->usaha, ['jumlah_terpakai' => 3]);
        $this->pesanan = $this->buatPesanan($this->buatMasyarakat(), $this->produk, ['voucher_id' => $this->voucher->id, 'status_pesanan' => 'diproses']);
        $this->pesanan->payment()->create(['midtrans_order_id' => 'X-1', 'transaction_id' => 'trx-1', 'gross_amount' => 20000, 'transaction_status' => 'settlement']);
        $this->admin = $this->buatAdmin();
        $this->actingAs($this->admin);
    }

    private function buka(string $jenis, array $atribut = []): MasalahPesanan
    {
        return $this->pesanan->masalah()->create(['jenis' => $jenis, 'alasan' => 'Alasan uji', ...$atribut]);
    }

    private function putuskan(MasalahPesanan $m, string $keputusan, array $data = [])
    {
        return $this->post(route('admin.pesanan.putuskan', $m), ['keputusan' => $keputusan, 'catatan' => 'Sudah dicek admin', ...$data]);
    }

    private function assertKeadaan(string $bayar, string $status, int $stok, int $terpakai, array $terbuka = []): void
    {
        $o = $this->pesanan->fresh();
        $this->assertSame([$bayar, $status, $stok, $terpakai, $terbuka], [
            $o->status_pembayaran, $o->status_pesanan, $this->produk->fresh()->stock, $this->voucher->fresh()->jumlah_terpakai,
            $o->masalahTerbuka()->orderBy('jenis')->pluck('jenis')->all(),
        ]);
    }

    public function test_hanya_admin(): void
    {
        $m = $this->buka('permintaan_batal');
        foreach ([$this->pesanan->user, $this->usaha->alumniProfile->user] as $user) {
            $this->actingAs($user);
            $this->get(route('admin.pesanan.index'))->assertForbidden();
            $this->putuskan($m, 'setuju')->assertForbidden();
            $this->post(route('admin.pesanan.status', $this->pesanan), ['status' => 'siap_diambil'])->assertForbidden();
            $this->post(route('admin.pesanan.batalkan', $this->pesanan), ['alasan' => 'Alasan panjang'])->assertForbidden();
        }
        $this->assertKeadaan('settlement', 'diproses', 9, 3, ['permintaan_batal']);
    }

    // ------------------------------------------------------------ Permintaan pembatalan

    public function test_setuju_membatalkan_dan_mengembalikan_stok_serta_voucher_sekali(): void
    {
        $m = $this->buka('permintaan_batal');
        $this->putuskan($m, 'setuju')->assertSessionHas('success');
        $this->assertKeadaan('settlement', 'dibatalkan', 10, 2, ['perlu_refund']);

        $this->putuskan($m, 'setuju')->assertSessionHas('error');
        $this->putuskan($m, 'tolak')->assertSessionHas('error');
        $this->assertKeadaan('settlement', 'dibatalkan', 10, 2, ['perlu_refund']);
        $m->refresh();
        $this->assertSame(['selesai', 'setuju', 'Sudah dicek admin', $this->admin->id], [$m->status, $m->keputusan, $m->catatan, $m->diselesaikan_oleh]);
        $this->assertSame(1, AuditLog::where('aksi', 'pesanan.setujui_batal')->where('user_id', $this->admin->id)->count());
    }

    public function test_tolak_mengembalikan_pesanan_ke_status_sebelumnya(): void
    {
        $m = $this->buka('permintaan_batal');
        $this->putuskan($m, 'tolak', ['catatan' => ''])->assertSessionHasErrors('catatan');
        $this->putuskan($m, 'tolak')->assertSessionHas('success');

        $this->assertKeadaan('settlement', 'diproses', 9, 3);
        $this->assertSame(1, AuditLog::where('aksi', 'pesanan.tolak_batal')->count());
        $this->actingAs($this->usaha->alumniProfile->user)->post(route('portal.pesanan.status', $this->pesanan), ['status' => 'siap_diambil'])->assertSessionHas('success');
    }

    public function test_setuju_tanpa_refund_jika_uangnya_sudah_ditarik_bank(): void
    {
        $this->pesanan->payment->update(['transaction_status' => 'deny']);
        $this->putuskan($this->buka('permintaan_batal'), 'setuju');

        $this->assertKeadaan('deny', 'dibatalkan', 10, 2);
    }

    // ------------------------------------------------------------ Refund dan perlu_admin

    public function test_refund_dicatat_dengan_tanggal_dan_catatan_lalu_menjadi_riwayat(): void
    {
        $m = $this->buka('perlu_refund');
        foreach (['', '2026-12-24', '2026-12-22', 'abc'] as $tanggal) {
            $this->putuskan($m, 'refund', ['tanggal_refund' => $tanggal])->assertSessionHasErrors('tanggal_refund');
        }
        $this->putuskan($m, 'refund', ['tanggal_refund' => '2026-12-23', 'catatan' => ''])->assertSessionHasErrors('catatan');
        $this->putuskan($m, 'refund', ['tanggal_refund' => '2026-12-23', 'catatan' => 'Transfer BCA ref 123'])->assertSessionHas('success');

        $this->assertKeadaan('settlement', 'diproses', 9, 3);
        $this->assertSame('2026-12-23', $m->fresh()->tanggal_refund->toDateString());
        $this->get(route('admin.pesanan.index', ['tab' => 'perlu_refund']))->assertSee('Tidak ada pesanan di tab ini');
        $this->get(route('admin.pesanan.index', ['tab' => 'riwayat']))->assertSee($this->pesanan->order_number)->assertSee('Transfer BCA ref 123');
        $this->assertSame(1, AuditLog::where('aksi', 'pesanan.refund')->count());
        $this->actingAs($this->pesanan->user)->get(route('pesanan.show', $this->pesanan))->assertSee('Dana sudah dikembalikan');
    }

    public function test_perlu_admin_bisa_dilanjutkan_atau_dibatalkan(): void
    {
        $this->putuskan($this->buka('perlu_admin'), 'lanjut')->assertSessionHas('success');
        $this->assertKeadaan('settlement', 'diproses', 9, 3);

        $this->putuskan($this->buka('perlu_admin'), 'batalkan')->assertSessionHas('success');
        $this->assertKeadaan('settlement', 'dibatalkan', 10, 2, ['perlu_refund']);
        $this->assertSame(2, AuditLog::where('aksi', 'like', 'pesanan.%')->count());
    }

    public function test_nominal_berbeda_bisa_diputuskan_refund(): void
    {
        $m = $this->buka('perlu_admin', ['kunci' => 'nominal:trx-9']);
        $this->putuskan($m, 'perlu_refund')->assertSessionHas('success');

        $this->assertKeadaan('settlement', 'diproses', 9, 3, ['perlu_refund']);
    }

    public function test_membatalkan_karena_nominal_berbeda_menandai_kedua_uang_untuk_refund(): void
    {
        $this->putuskan($this->buka('perlu_admin', ['kunci' => 'nominal:trx-9']), 'batalkan')->assertSessionHas('success');

        $this->assertKeadaan('settlement', 'dibatalkan', 10, 2, ['perlu_refund', 'perlu_refund']);
        $this->assertEqualsCanonicalizing(['refund:trx-1', 'refund:trx-9'], $this->pesanan->masalahTerbuka()->pluck('kunci')->all());
        $this->assertStringContainsString('dibatalkan. Sudah dicek admin. Dana Anda', Notifikasi::where('user_id', $this->pesanan->user_id)->value('pesan'));
    }

    public function test_keputusan_yang_tidak_cocok_dengan_jenisnya_ditolak(): void
    {
        foreach (['permintaan_batal' => ['refund', 'lanjut', 'batalkan', 'perlu_refund'], 'perlu_refund' => ['setuju', 'lanjut'], 'perlu_admin' => ['setuju', 'refund', 'perlu_refund', 'ngawur']] as $jenis => $salah) {
            $m = $this->buka($jenis);
            foreach ($salah as $k) {
                $this->putuskan($m, $k, ['tanggal_refund' => '2026-12-23']);
                $this->assertSame('terbuka', $m->fresh()->status, "{$jenis} {$k}");
            }
            $m->delete();
        }
        $this->assertKeadaan('settlement', 'diproses', 9, 3);
    }

    public function test_pesanan_yang_sudah_dikirim_tidak_bisa_dibatalkan_admin(): void
    {
        $this->pesanan->update(['status_pesanan' => 'dikirim']);
        $m = $this->buka('perlu_admin');
        $this->putuskan($m, 'batalkan')->assertSessionHas('error');

        $this->assertKeadaan('settlement', 'dikirim', 9, 3, ['perlu_admin']);
    }

    public function test_pembatalan_tidak_menutup_masalah_uang_berbeda_nominal(): void
    {
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $this->buka('perlu_admin', ['kunci' => 'nominal:trx-9']);
        $this->post(route('admin.pesanan.batalkan', $this->pesanan), ['alasan' => 'Penjual tidak aktif'])->assertSessionHas('success');

        $this->assertKeadaan('settlement', 'dibatalkan', 10, 2, ['perlu_admin', 'perlu_refund']);
    }

    // ------------------------------------------------------------ Halaman dan penjual disuspend

    public function test_halaman_memuat_semua_jenis_masalah(): void
    {
        foreach (['perlu_refund', 'perlu_admin', 'permintaan_batal'] as $jenis) {
            $m = $this->buka($jenis, ['alasan' => "Alasan {$jenis}"]);
            $this->get(route('admin.pesanan.index', ['tab' => $jenis]))->assertOk()->assertSee($this->pesanan->order_number)->assertSee("Alasan {$jenis}");
            $m->delete();
        }
        $this->get(route('admin.pesanan.index', ['tab' => 'suspend']))->assertDontSee($this->pesanan->order_number);
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $this->get(route('admin.pesanan.index', ['tab' => 'suspend']))->assertSee($this->pesanan->order_number);
        $this->usaha->update(['status_verifikasi' => 'pending']);
        $this->usaha->alumniProfile->user->update(['status_akun' => 'suspended']);
        $this->get(route('admin.pesanan.index', ['tab' => 'suspend']))->assertSee($this->pesanan->order_number);
        $this->get(route('admin.dashboard'))->assertSee('data-badge="admin.pesanan.*:1"', false);
    }

    public function test_admin_melanjutkan_pesanan_milik_penjual_yang_disuspend(): void
    {
        $lanjut = fn (string $s) => $this->post(route('admin.pesanan.status', $this->pesanan), ['status' => $s]);
        $lanjut('siap_diambil')->assertSessionHas('error'); // penjual masih aktif
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $lanjut('selesai')->assertSessionHas('error');
        $lanjut('siap_diambil')->assertSessionHas('success');
        $lanjut('selesai')->assertSessionHas('success');

        $this->assertKeadaan('settlement', 'selesai', 9, 3);
        $this->assertSame(2, AuditLog::where('aksi', 'pesanan.lanjut')->count());
    }

    public function test_admin_membatalkan_pesanan_milik_penjual_yang_disuspend(): void
    {
        $batal = fn (string $a = 'Penjual tidak bisa dihubungi') => $this->post(route('admin.pesanan.batalkan', $this->pesanan), ['alasan' => $a]);
        $batal()->assertSessionHas('error');
        $this->usaha->update(['status_verifikasi' => 'suspended']);
        $batal('')->assertSessionHasErrors('alasan');
        $permintaan = $this->buka('permintaan_batal');
        $batal()->assertSessionHas('success');
        $batal()->assertSessionHas('error');

        $this->assertKeadaan('settlement', 'dibatalkan', 10, 2, ['perlu_refund']);
        $this->assertSame('selesai', $permintaan->fresh()->status);
        $this->assertSame(1, AuditLog::where('aksi', 'pesanan.batalkan')->count());
    }
}
