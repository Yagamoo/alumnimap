<?php

namespace Tests\Feature\TahapC;

use App\Models\Order;
use App\Models\Product;
use App\Models\PromoVoucher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\BuatData;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use BuatData, RefreshDatabase;

    private const API = 'https://api.sandbox.midtrans.com/v2/';

    private const SNAP = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    private Product $produk;

    private User $pembeli;

    private Order $pesanan;

    private PromoVoucher $voucher;

    /** @var array<string, array|int|null> balasan Midtrans per jalur; null berarti tidak bisa dihubungi */
    private array $balasan = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-23 10:00:00');
        $usaha = $this->buatUsaha($this->buatAlumni());
        $this->produk = $this->buatProduk($usaha, ['stock' => 9]); // satu sudah dipesan
        $this->voucher = $this->buatVoucher($usaha, ['jumlah_terpakai' => 2]);
        $this->pembeli = $this->buatMasyarakat();
        $this->pesanan = $this->buatPesanan($this->pembeli, $this->produk, [
            'status_pembayaran' => 'pending', 'batas_bayar_at' => now()->addDay(), 'voucher_id' => $this->voucher->id,
            'diskon_nominal' => 2000, 'total_bayar' => 18000,
        ]);
        $this->actingAs($this->pembeli);

        Http::preventStrayRequests();
        $tingkat = DB::transactionLevel(); // RefreshDatabase membuka satu transaksi
        Http::fake(function (Request $r) use ($tingkat) {
            $this->assertSame($tingkat, DB::transactionLevel(), 'Midtrans dipanggil saat transaksi database masih terbuka.');
            $jalur = $r->url() === self::SNAP ? 'token' : str_replace(self::API, '', $r->url());
            $this->assertArrayHasKey($jalur, $this->balasan, "Panggilan Midtrans tidak diduga: {$jalur}");
            $b = $this->balasan[$jalur];

            return match (true) {
                $b === null => Http::failedConnection(),
                is_int($b) => Http::response('galat', $b),
                default => Http::response($b, $jalur === 'token' ? 201 : 200),
            };
        });
    }

    /** Isi notifikasi Midtrans dengan signature yang sah. */
    private function isi(string $status, array $ubah = []): array
    {
        $d = [
            'transaction_status' => $status, 'transaction_id' => 'trx-1', 'order_id' => $this->idMidtrans(), 'gross_amount' => '18000.00',
            'status_code' => ['pending' => '201', 'deny' => '202', 'expire' => '407'][$status] ?? '200', 'payment_type' => 'credit_card',
            'fraud_status' => 'accept', 'transaction_time' => '2026-12-23 10:05:00', ...$ubah,
        ];

        return ['signature_key' => hash('sha512', $d['order_id'].$d['status_code'].$d['gross_amount'].'kunci-server-uji'), ...$d];
    }

    private function webhook(string $status, array $ubah = [], int $kode = 200): void
    {
        if (! $this->pesanan->payment()->exists()) {
            $this->pasangToken();
        }
        $this->postJson('/midtrans/notifikasi', $this->isi($status, $ubah))->assertStatus($kode);
    }

    private function pasangToken(): void
    {
        $this->pesanan->payment()->create(['midtrans_order_id' => $this->idMidtrans(), 'snap_token' => 'token-1', 'gross_amount' => 18000]);
        $this->pesanan->unsetRelation('payment');
    }

    private function idMidtrans(): string
    {
        return $this->pesanan->order_number.'-uji123';
    }

    /** Status pembayaran, status pesanan, stok, pemakaian voucher, dan penanda. */
    private function assertKeadaan(string $bayar, string $pesanan, int $stok, int $terpakai, ?string $penanganan = null): void
    {
        $o = $this->pesanan->fresh();
        $this->assertSame([$bayar, $pesanan, $stok, $terpakai, $penanganan], [
            $o->status_pembayaran, $o->status_pesanan, Product::withTrashed()->find($this->produk->id)->stock, $this->voucher->fresh()->jumlah_terpakai,
            $o->masalahTerbuka()->orderBy('jenis')->pluck('jenis')->implode(',') ?: null,
        ]);
    }

    private function balasan404(): array
    {
        return ['status_code' => '404', 'status_message' => "Transaction doesn't exist."];
    }

    private function nomor(string $aksi): string
    {
        return "{$this->idMidtrans()}/{$aksi}";
    }

    // ------------------------------------------------------------ Token Snap

    public function test_token_dibuat_di_server_sekali_dan_dipakai_ulang(): void
    {
        $this->travel(2)->hours();
        $this->balasan['token'] = ['token' => 'token-baru', 'redirect_url' => 'https://contoh.test'];

        $this->post(route('pesanan.bayar', $this->pesanan))->assertRedirect(route('pesanan.show', $this->pesanan))->assertSessionHas('buka_snap', true);
        $this->get(route('pesanan.show', $this->pesanan))->assertSee('token-baru')->assertSee('kunci-klien-uji')->assertDontSee('kunci-server-uji');
        $this->post(route('pesanan.bayar', $this->pesanan));

        $this->assertSame('token-baru', $this->pesanan->payment->snap_token);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $r) {
            $this->assertSame(['order_id' => $this->pesanan->payment->midtrans_order_id, 'gross_amount' => 18000], $r['transaction_details']);
            $this->assertMatchesRegularExpression("/^{$this->pesanan->order_number}-[a-z0-9]{6}$/", $r['transaction_details']['order_id']);
            $this->assertSame(18000, collect($r['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']));
            $this->assertSame(['start_time' => '2026-12-23 10:00:00 +0700', 'duration' => 1440, 'unit' => 'minutes'], $r['expiry']);
            $this->assertSame(['duration' => 1320, 'unit' => 'minutes'], $r['page_expiry']);

            return $r->hasHeader('Authorization', 'Basic '.base64_encode('kunci-server-uji:'));
        });
    }

    public function test_token_tidak_dibuat_saat_midtrans_gagal_dan_bisa_dicoba_lagi(): void
    {
        foreach ([null, 500, 401, ['aneh' => 1]] as $b) {
            $this->balasan['token'] = $b;
            $this->post(route('pesanan.bayar', $this->pesanan))->assertSessionHas('error')->assertSessionMissing('buka_snap');
        }
        $this->assertKeadaan('pending', 'baru', 9, 2);
        $this->assertNull($this->pesanan->payment);

        $this->balasan['token'] = ['token' => 'token-baru'];
        $this->post(route('pesanan.bayar', $this->pesanan))->assertSessionHas('buka_snap');
    }

    public function test_token_baru_ditolak_jika_sisa_waktu_kurang_dari_lima_menit(): void
    {
        $this->travelTo('2026-12-24 09:55:01');
        $this->post(route('pesanan.bayar', $this->pesanan))->assertSessionHas('error');
        Http::assertNothingSent();

        $this->pasangToken(); // token yang sudah ada tetap bisa dilanjutkan
        $this->post(route('pesanan.bayar', $this->pesanan))->assertSessionHas('buka_snap');
    }

    public function test_hanya_pembeli_yang_bisa_membayar_dan_mengecek_status(): void
    {
        $this->actingAs($this->buatMasyarakat('Orang Lain'));

        $this->post(route('pesanan.bayar', $this->pesanan))->assertForbidden();
        $this->post(route('pesanan.cek-status', $this->pesanan))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_pesanan_yang_dibatalkan_tidak_bisa_dibayar(): void
    {
        $this->pesanan->update(['status_pembayaran' => 'cancel', 'status_pesanan' => 'dibatalkan']);

        $this->post(route('pesanan.bayar', $this->pesanan))->assertSessionHas('error');
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------ Webhook: keabsahan

    public function test_signature_salah_dibalas_403_tanpa_mengubah_data(): void
    {
        $sah = $this->isi('settlement');
        foreach ([['signature_key' => str_repeat('a', 128)], ['signature_key' => null], ['signature_key' => ['x']], ['gross_amount' => '1.00'], ['order_id' => 'INV-LAIN'], ['status_code' => ['200']]] as $ubah) {
            $this->postJson('/midtrans/notifikasi', [...$sah, ...$ubah])->assertForbidden();
        }
        $this->postJson('/midtrans/notifikasi', [])->assertForbidden();
        $this->assertKeadaan('pending', 'baru', 9, 2);
        $this->assertNull($this->pesanan->payment);
    }

    public function test_kunci_server_kosong_tidak_menerima_webhook(): void
    {
        config(['midtrans.server_key' => '']);
        $d = $this->isi('settlement');
        $d['signature_key'] = hash('sha512', $d['order_id'].$d['status_code'].$d['gross_amount']);

        $this->postJson('/midtrans/notifikasi', $d)->assertForbidden();
    }

    public function test_hanya_lunas_jika_semua_syarat_terpenuhi(): void
    {
        $this->webhook('settlement', ['status_code' => '201']);
        $this->webhook('capture', ['fraud_status' => 'challenge', 'status_code' => '201']);
        $this->webhook('capture', ['fraud_status' => 'deny']);
        $this->webhook('authorize');
        $this->webhook('settlement', ['order_id' => 'INV-TIDAK-ADA']);
        $this->assertKeadaan('pending', 'baru', 9, 2);

        $this->webhook('capture');
        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_nominal_berbeda_ditandai_untuk_admin_tanpa_mengubah_status_bayar(): void
    {
        $this->webhook('settlement', ['gross_amount' => '17999.00']);
        $this->webhook('settlement', ['gross_amount' => '17999.00']);
        $this->assertKeadaan('pending', 'baru', 9, 2, 'perlu_admin');
        $this->get(route('pesanan.show', $this->pesanan))->assertSee('sedang ditinjau admin')->assertDontSee('Lanjutkan Pembayaran');

        // Selama ditinjau, pembeli tidak bisa membayar lagi atau membatalkan.
        $this->post(route('pesanan.bayar', $this->pesanan))->assertSessionHas('error')->assertSessionMissing('buka_snap');
        $this->post(route('pesanan.batalkan', $this->pesanan))->assertSessionHas('error');
        $this->assertKeadaan('pending', 'baru', 9, 2, 'perlu_admin');
    }

    public function test_nomor_invoice_saja_tidak_dikenali_webhook(): void
    {
        $this->webhook('settlement', ['order_id' => $this->pesanan->order_number]);

        $this->assertKeadaan('pending', 'baru', 9, 2);
    }

    public function test_pembayaran_lama_tetap_memakai_nomor_invoice(): void
    {
        $this->pasangToken();
        $this->pesanan->payment()->update(['midtrans_order_id' => $this->pesanan->order_number]);
        $this->webhook('settlement', ['order_id' => $this->pesanan->order_number]);

        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_settlement_tanpa_fraud_status_dianggap_lunas_dan_respons_tersimpan(): void
    {
        $this->webhook('settlement', ['fraud_status' => null, 'payment_type' => 'bank_transfer']);

        $this->assertKeadaan('settlement', 'baru', 9, 3);
        $p = $this->pesanan->payment;
        $this->assertSame(['trx-1', 'bank_transfer', 'settlement'], [$p->transaction_id, $p->payment_type, $p->transaction_status]);
        $this->assertSame('2026-12-23 10:05:00', $p->raw_response['transaction_time']);
        $this->assertArrayNotHasKey('signature_key', $p->raw_response);
    }

    // ------------------------------------------------------------ Webhook: ganda dan tidak berurutan

    public function test_webhook_ganda_hanya_menaikkan_voucher_sekali(): void
    {
        $this->webhook('capture');
        $this->webhook('capture');
        $this->webhook('settlement');
        $this->webhook('settlement');

        $this->assertKeadaan('settlement', 'baru', 9, 3);
        $this->assertSame('settlement', $this->pesanan->payment->transaction_status);
    }

    public function test_urutan_terbalik_tidak_memundurkan_status(): void
    {
        $this->webhook('settlement');
        $this->webhook('capture');
        $this->webhook('pending');
        $this->webhook('expire');
        // Deny dari percobaan kartu yang lebih lama.
        $this->webhook('deny', ['transaction_id' => 'trx-0', 'transaction_time' => '2026-12-23 10:01:00']);

        $this->assertKeadaan('settlement', 'baru', 9, 3);
        $this->assertSame(['trx-1', 'settlement'], [$this->pesanan->payment->transaction_id, $this->pesanan->payment->transaction_status]);
    }

    public function test_pending_yang_terlambat_tidak_menimpa_deny(): void
    {
        $this->webhook('deny');
        $this->webhook('pending');
        $this->assertSame('deny', $this->pesanan->payment->transaction_status);

        // Percobaan baru menggantikan, lalu deny percobaan lama tidak menimpanya.
        $this->webhook('pending', ['transaction_id' => 'trx-2', 'transaction_time' => '2026-12-23 10:09:00']);
        $this->webhook('deny');
        $this->assertSame(['trx-2', 'pending'], [$this->pesanan->payment()->first()->transaction_id, $this->pesanan->payment()->first()->transaction_status]);
    }

    public function test_lunas_setelah_deny_pada_transaksi_yang_sama_dipastikan_ke_midtrans(): void
    {
        $this->webhook('deny');
        $this->balasan['trx-1/status'] = $this->isi('deny');
        $this->webhook('settlement');
        $this->assertKeadaan('pending', 'baru', 9, 2);

        $this->balasan['trx-1/status'] = null;
        $this->webhook('settlement', kode: 500);
        $this->assertKeadaan('pending', 'baru', 9, 2);

        $this->balasan['trx-1/status'] = $this->isi('settlement');
        $this->webhook('settlement');
        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    // ------------------------------------------------------------ Deny, expire, cancel

    public function test_deny_tidak_membatalkan_pesanan_dan_bisa_dicoba_lagi(): void
    {
        $this->pasangToken();
        $this->webhook('deny');
        $this->assertKeadaan('pending', 'baru', 9, 2);
        $this->get(route('pesanan.show', $this->pesanan))->assertSee('Pembayaran terakhir gagal')->assertSee('Lanjutkan Pembayaran');

        $this->webhook('capture', ['transaction_id' => 'trx-2', 'transaction_time' => '2026-12-23 10:08:00']);
        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_expire_dan_cancel_membatalkan_dan_mengembalikan_stok_sekali(): void
    {
        $this->balasan[$this->nomor('status')] = $this->isi('expire');
        $this->webhook('expire');
        $this->webhook('expire');

        $this->assertKeadaan('expire', 'dibatalkan', 10, 2);
    }

    public function test_cancel_transaksi_lama_tidak_membatalkan_pesanan_yang_punya_transaksi_baru(): void
    {
        $this->balasan[$this->nomor('status')] = $this->isi('pending', ['transaction_id' => 'trx-2', 'transaction_time' => '2026-12-23 10:09:00']);
        $this->webhook('cancel');

        $this->assertKeadaan('pending', 'baru', 9, 2);
        $this->assertSame('trx-2', $this->pesanan->payment->transaction_id);
    }

    public function test_settlement_lalu_deny_sebelum_diproses_membatalkan_sekali(): void
    {
        $this->webhook('settlement');
        $this->balasan['trx-1/status'] = $this->isi('deny');
        $this->webhook('deny');
        $this->webhook('deny');
        $this->assertKeadaan('deny', 'dibatalkan', 10, 2);

        // Settlement lama yang dikirim ulang tidak menghidupkan pesanan.
        $this->webhook('settlement');
        $this->assertKeadaan('deny', 'dibatalkan', 10, 2);
    }

    public function test_settlement_lalu_deny_setelah_diproses_hanya_ditandai(): void
    {
        $this->webhook('settlement');
        $this->pesanan->fresh()->update(['status_pesanan' => 'diproses']);
        $this->balasan['trx-1/status'] = $this->isi('deny');
        $this->webhook('deny');
        $this->webhook('deny');

        $this->assertKeadaan('settlement', 'diproses', 9, 3, 'perlu_admin');
    }

    public function test_deny_yang_tidak_bisa_dipastikan_dibalas_500(): void
    {
        $this->webhook('settlement');
        $this->balasan['trx-1/status'] = null;
        $this->webhook('deny', kode: 500);

        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_perubahan_lain_pada_transaksi_lunas_ditandai_untuk_admin(): void
    {
        $this->webhook('settlement');
        $this->webhook('refund');

        $this->assertKeadaan('settlement', 'baru', 9, 3, 'perlu_admin');
    }

    public function test_dua_transaksi_lunas_untuk_satu_pesanan_ditandai_perlu_refund(): void
    {
        $this->webhook('settlement');
        $this->webhook('settlement', ['transaction_id' => 'trx-2', 'transaction_time' => '2026-12-23 10:09:00']);

        $this->assertKeadaan('settlement', 'baru', 9, 3, 'perlu_refund');
        $this->assertSame('trx-1', $this->pesanan->payment->transaction_id);
    }

    // ------------------------------------------------------------ Pembayaran telat

    private function buatKedaluwarsa(string $status = 'expire', int $stok = 10): void
    {
        $this->pesanan->update(['status_pembayaran' => $status, 'status_pesanan' => 'dibatalkan', 'dibatalkan_at' => now()]);
        $this->produk->update(['stock' => $stok]);
    }

    public function test_bayar_setelah_expire_dengan_stok_cukup_menghidupkan_pesanan_sekali(): void
    {
        $this->voucher->update(['kuota_penggunaan' => 2]); // kuota sudah habis, harga lama tetap berlaku
        $this->buatKedaluwarsa();
        $this->webhook('settlement');
        $this->webhook('settlement');

        $this->assertKeadaan('settlement', 'baru', 9, 3);
        $this->assertNull($this->pesanan->fresh()->dibatalkan_at);
    }

    public function test_bayar_setelah_expire_dengan_stok_kurang_perlu_refund(): void
    {
        $this->buatKedaluwarsa(stok: 0);
        $this->webhook('settlement');
        $this->webhook('settlement');

        $this->assertKeadaan('expire', 'dibatalkan', 0, 2, 'perlu_refund');
        $this->get(route('pesanan.show', $this->pesanan))->assertSee('Perlu refund');
    }

    public function test_pesanan_beberapa_barang_tidak_mengambil_stok_sebagian(): void
    {
        $lain = $this->buatProduk($this->produk->business, ['stock' => 0]);
        $this->pesanan->items()->create(['product_id' => $lain->id, 'nama_produk' => 'Lain', 'jumlah' => 1, 'harga_satuan' => 1, 'subtotal' => 1]);
        $this->buatKedaluwarsa();
        $this->webhook('settlement');

        $this->assertKeadaan('expire', 'dibatalkan', 10, 2, 'perlu_refund');
    }

    public function test_bayar_setelah_expire_saat_usaha_tidak_approved_atau_produk_dihapus_perlu_refund(): void
    {
        $this->buatKedaluwarsa();
        $this->produk->business->update(['status_verifikasi' => 'suspended']);
        $this->webhook('settlement');
        $this->assertKeadaan('expire', 'dibatalkan', 10, 2, 'perlu_refund');

        $this->produk->business->update(['status_verifikasi' => 'approved']);
        $this->pesanan->masalah()->delete();
        $this->pesanan->payment()->delete();
        $this->produk->delete();
        $this->webhook('settlement');
        $this->assertKeadaan('expire', 'dibatalkan', 10, 2, 'perlu_refund');
    }

    public function test_bayar_setelah_dibatalkan_perlu_refund(): void
    {
        foreach (['cancel', 'deny'] as $status) {
            $this->pesanan->masalah()->delete();
            $this->pesanan->payment()->delete();
            $this->buatKedaluwarsa($status);
            $this->webhook('settlement');
            $this->assertKeadaan($status, 'dibatalkan', 10, 2, 'perlu_refund');
        }
    }

    public function test_deny_setelah_ditandai_refund_mencegah_refund_keliru(): void
    {
        $this->buatKedaluwarsa('cancel');
        $this->webhook('settlement');
        $this->balasan['trx-1/status'] = $this->isi('deny');
        $this->webhook('deny');

        $this->assertKeadaan('cancel', 'dibatalkan', 10, 2, 'perlu_admin');
    }

    public function test_deny_saat_pembatalan_diajukan_langsung_menutup_permintaannya(): void
    {
        $this->webhook('capture');
        $m = $this->pesanan->masalah()->create(['jenis' => 'permintaan_batal', 'alasan' => 'Stok habis']);
        $this->balasan['trx-1/status'] = $this->isi('deny');
        $this->webhook('deny');

        $this->assertKeadaan('deny', 'dibatalkan', 10, 2);
        $this->assertSame(['selesai', 'otomatis'], [$m->fresh()->status, $m->fresh()->keputusan]);
    }

    public function test_webhook_ulang_tidak_membuka_lagi_penanda_yang_sudah_selesai(): void
    {
        $this->buatKedaluwarsa('cancel');
        $this->webhook('settlement');
        $this->webhook('settlement', ['transaction_id' => 'trx-2', 'transaction_time' => '2026-12-23 10:09:00']);
        $this->assertSame(2, $this->pesanan->masalahTerbuka()->count()); // dua uang masuk, dua refund
        $this->pesanan->masalah()->update(['status' => 'selesai', 'keputusan' => 'refund']);
        $this->webhook('settlement');
        $this->webhook('settlement', ['transaction_id' => 'trx-2', 'transaction_time' => '2026-12-23 10:09:00']);
        $this->webhook('refund'); // konfirmasi refund yang memang sudah dicatat

        $this->assertKeadaan('cancel', 'dibatalkan', 10, 2);
    }

    // ------------------------------------------------------------ Pembatalan oleh pembeli

    private function batalkan(string $flash): void
    {
        $this->post(route('pesanan.batalkan', $this->pesanan))->assertSessionHas($flash);
    }

    public function test_batal_saat_transaksi_masih_terbuka_membatalkan_di_midtrans_dulu(): void
    {
        $this->pasangToken();
        $this->balasan = [$this->nomor('status') => $this->isi('pending'), $this->nomor('cancel') => $this->isi('cancel')];
        $this->batalkan('success');

        $this->assertKeadaan('cancel', 'dibatalkan', 10, 2);
        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/cancel'));
    }

    public function test_batal_saat_metode_belum_dipilih_atau_kartu_ditolak_cukup_di_database(): void
    {
        $this->pasangToken();
        $this->balasan[$this->nomor('status')] = $this->balasan404();
        $this->batalkan('success');
        $this->assertKeadaan('cancel', 'dibatalkan', 10, 2);

        $this->pesanan->update(['status_pembayaran' => 'pending', 'status_pesanan' => 'baru']);
        $this->balasan[$this->nomor('status')] = $this->isi('deny');
        $this->pesanan = $this->pesanan->fresh();
        $this->pesanan->update(['status_pembayaran' => 'pending', 'status_pesanan' => 'baru']);
        $this->batalkan('success');
    }

    public function test_batal_ditolak_jika_ternyata_sudah_lunas(): void
    {
        $this->pasangToken();
        $this->balasan[$this->nomor('status')] = $this->isi('settlement');
        $this->batalkan('error');

        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_batal_ditolak_jika_midtrans_menolak_dan_lunas_di_saat_terakhir(): void
    {
        $this->pasangToken();
        $ke = 0;
        Http::swap(new Factory);
        Http::fake(function (Request $r) use (&$ke) {
            return Http::response(str_ends_with($r->url(), '/cancel') ? ['status_code' => '412'] : $this->isi(++$ke === 1 ? 'pending' : 'settlement'));
        });
        $this->batalkan('error');

        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_batal_ditolak_jika_midtrans_tidak_bisa_dihubungi(): void
    {
        $this->pasangToken();
        $this->balasan[$this->nomor('status')] = null;
        $this->batalkan('error');
        $this->assertKeadaan('pending', 'baru', 9, 2);

        $this->balasan = [$this->nomor('status') => $this->isi('pending'), $this->nomor('cancel') => 503];
        $this->batalkan('error');
        $this->assertKeadaan('pending', 'baru', 9, 2);
    }

    // ------------------------------------------------------------ Cek status dan batas bayar

    public function test_cek_status_melunasi_dan_melaporkan_kegagalan(): void
    {
        $this->post(route('pesanan.cek-status', $this->pesanan))->assertSessionHas('info'); // belum ada token, tidak memanggil Midtrans
        $this->pasangToken();
        $this->balasan[$this->nomor('status')] = null;
        $this->post(route('pesanan.cek-status', $this->pesanan))->assertSessionHas('error');
        $this->balasan[$this->nomor('status')] = $this->balasan404();
        $this->post(route('pesanan.cek-status', $this->pesanan))->assertSessionHas('info');
        $this->balasan[$this->nomor('status')] = [...$this->isi('settlement'), 'signature_key' => 'palsu'];
        $this->post(route('pesanan.cek-status', $this->pesanan));
        $this->assertKeadaan('pending', 'baru', 9, 2);

        $this->balasan[$this->nomor('status')] = $this->isi('settlement');
        $this->post(route('pesanan.cek-status', $this->pesanan))->assertSessionHas('success');
        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_scheduler_memeriksa_midtrans_sebelum_mengakhiri(): void
    {
        $this->pasangToken();
        $this->travel(25)->hours();
        $this->balasan[$this->nomor('status')] = $this->isi('settlement');
        $this->artisan('pesanan:kedaluwarsa')->assertSuccessful();

        $this->assertKeadaan('settlement', 'baru', 9, 3);
    }

    public function test_lewat_batas_tanpa_pembayaran_diakhiri(): void
    {
        $this->pasangToken();
        $this->travelTo('2026-12-24 10:00:01');
        foreach ([$this->balasan404(), $this->isi('pending'), $this->isi('deny'), $this->isi('expire')] as $b) {
            $this->pesanan->fresh()->update(['status_pembayaran' => 'pending', 'status_pesanan' => 'baru']);
            $this->produk->refresh()->update(['stock' => 9]);
            $this->pesanan->payment()->update(['transaction_id' => null, 'transaction_status' => 'pending', 'raw_response' => null]);
            $this->balasan[$this->nomor('status')] = $b;
            $this->artisan('pesanan:kedaluwarsa');
            $this->assertKeadaan('expire', 'dibatalkan', 10, 2);
        }
    }

    public function test_midtrans_mati_menunda_expire_paling_lama_satu_jam(): void
    {
        $this->pasangToken();
        $this->balasan[$this->nomor('status')] = null;
        $this->travelTo('2026-12-24 10:59:00');
        $this->artisan('pesanan:kedaluwarsa');
        $this->get(route('pesanan.show', $this->pesanan))->assertOk()->assertSee('sedang diperiksa')->assertDontSee('Lanjutkan Pembayaran');
        $this->assertKeadaan('pending', 'baru', 9, 2);

        $this->travelTo('2026-12-24 11:00:01');
        $this->artisan('pesanan:kedaluwarsa');
        $this->assertKeadaan('expire', 'dibatalkan', 10, 2);
    }

    public function test_halaman_usaha_keranjang_checkout_dan_daftar_tidak_memanggil_midtrans(): void
    {
        $this->pasangToken();
        $tanpaToken = $this->buatPesanan($this->pembeli, $this->produk, ['status_pembayaran' => 'pending', 'batas_bayar_at' => now()->addDay()]);
        $this->travel(26)->hours();
        $this->post(route('keranjang.tambah', $this->produk), ['jumlah' => 1]);

        foreach ([$this->produk->business->url(), route('keranjang.index'), route('checkout'), route('pesanan.index')] as $url) {
            $this->get($url)->assertOk();
        }
        Http::assertNothingSent();
        $this->assertSame('expire', $tanpaToken->fresh()->status_pembayaran);
        $this->assertSame('pending', $this->pesanan->fresh()->status_pembayaran);
    }

    // ------------------------------------------------------------ Pesanan Saya

    public function test_pesanan_saya_hanya_berisi_pesanan_sendiri_dan_ada_di_navbar(): void
    {
        $lain = $this->buatPesanan($this->buatMasyarakat('Orang Lain'), $this->produk);

        $this->get(route('beranda'))->assertSee(route('pesanan.index'));
        $this->get(route('pesanan.index'))->assertOk()->assertSee($this->pesanan->order_number)->assertSee('Rp 18.000')->assertDontSee($lain->order_number);
        $this->actingAs($this->buatAdmin())->get(route('pesanan.index'))->assertForbidden();
        $this->get(route('beranda'))->assertDontSee(route('pesanan.index'));
    }
}
