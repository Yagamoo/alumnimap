<?php

namespace Tests\Feature\TahapF;

use App\Models\Business;
use App\Models\Order;
use App\Models\PencairanDana;
use App\Models\Product;
use App\Models\User;
use App\Support\AlurPencairan;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Tests\BuatData;

/** Usaha dengan saldo, dan pencairan dalam status tertentu. */
trait DataPencairan
{
    use BuatData;

    protected const REKENING = '0012345678';

    protected Business $usaha;

    protected Product $produk;

    protected User $penjual;

    protected User $admin;

    protected User $pembeli;

    protected function siapkanPencairan(): void
    {
        $this->travelTo('2026-12-23 10:00:00');
        $this->usaha = $this->buatUsaha($this->buatAlumni());
        $this->penjual = $this->usaha->alumniProfile->user;
        $this->produk = $this->buatProduk($this->usaha);
        $this->pembeli = $this->buatMasyarakat();
        $this->admin = $this->buatAdmin();
    }

    /** Pesanan yang memenuhi semua syarat saldo, kecuali yang diubah lewat $atribut. */
    protected function pesanan(int $total, array $atribut = [], ?string $midtrans = 'settlement', ?Product $produk = null): Order
    {
        $o = $this->buatPesanan($this->pembeli, $produk ?? $this->produk, [
            'total_harga' => $total, 'total_bayar' => $total, 'status_pesanan' => 'selesai', 'selesai_at' => now()->subDays(4), ...$atribut,
        ]);
        $o->payment()->create(['midtrans_order_id' => "M-{$o->id}", 'transaction_id' => "trx-{$o->id}", 'gross_amount' => $total, 'transaction_status' => $midtrans]);

        return $o;
    }

    protected function ajukan(int $jumlah, array $data = [], ?User $oleh = null, ?Business $usaha = null): PencairanDana
    {
        return AlurPencairan::ajukan(($usaha ?? $this->usaha)->fresh(), $oleh ?? $this->penjual, [
            'jumlah' => $jumlah, 'nama_bank' => 'Bank Karangan', 'nomor_rekening' => self::REKENING, 'nama_pemilik' => 'Nama Karangan', ...$data,
        ]);
    }

    protected function transfer(PencairanDana $p, bool $konfirmasi = false, array $data = []): void
    {
        AlurPencairan::catatTransfer($p, $this->admin, ['tanggal_transfer' => '2026-12-23', 'nomor_referensi' => 'REF-1', ...$data], $konfirmasi);
    }

    protected function diproses(int $jumlah): PencairanDana
    {
        $p = $this->ajukan($jumlah);
        AlurPencairan::proses($p, $this->admin);

        return $p->fresh();
    }

    /** Seperti setelah APP_KEY diganti: nomor rekening terenkripsi dengan kunci lain. */
    protected function rusakkanRekening(PencairanDana $p): void
    {
        $lain = new Encrypter(random_bytes(32), 'aes-256-cbc');
        DB::table('pencairan_dana')->where('id', $p->id)->update(['nomor_rekening' => $lain->encryptString(self::REKENING)]);
    }
}
