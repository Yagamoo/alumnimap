<?php

namespace App\Support;

use App\Exceptions\MidtransGagal;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Panggilan HTTP ke Midtrans. Jangan dipanggil di dalam transaksi database. */
class Midtrans
{
    private const DETIK_SAMBUNG = 4;

    private const DETIK_TUNGGU = 8;

    /**
     * @param  string  $id  nomor pesanan di Midtrans, berbeda dari nomor invoice
     *
     * @throws MidtransGagal
     */
    public static function buatToken(Order $order, string $id): string
    {
        $menit = Checkout::JAM_BAYAR * 60;
        $barang = $order->items->map(fn ($i) => [
            'id' => (string) $i->product_id, 'name' => Str::limit($i->nama_produk, 50, ''),
            'price' => (int) $i->harga_satuan, 'quantity' => $i->jumlah,
        ])->all();
        if ((int) $order->diskon_nominal > 0) {
            $barang[] = ['id' => 'DISKON', 'name' => 'Diskon voucher', 'price' => -(int) $order->diskon_nominal, 'quantity' => 1];
        }

        $token = self::kirim('POST', config('midtrans.snap_url').'/v1/transactions', [
            'transaction_details' => ['order_id' => $id, 'gross_amount' => (int) $order->total_bayar],
            'item_details' => $barang,
            'customer_details' => ['first_name' => $order->nama_pembeli, 'phone' => $order->no_wa_pembeli],
            'credit_card' => ['secure' => true],
            // Semua metode bayar berakhir tepat di batas_bayar_at, kapan pun pembeli memilihnya.
            'expiry' => ['start_time' => $order->batas_bayar_at->copy()->subMinutes($menit)->format('Y-m-d H:i:s O'), 'duration' => $menit, 'unit' => 'minutes'],
            // Midtrans menolak page_expiry di bawah 5 menit.
            'page_expiry' => ['duration' => max(Pembayaran::MENIT_MINIMAL, (int) now()->diffInMinutes($order->batas_bayar_at)), 'unit' => 'minutes'],
            'callbacks' => ['finish' => route('pesanan.show', $order)],
        ])['token'] ?? null;

        return is_string($token) && $token !== '' ? $token : throw new MidtransGagal('Midtrans tidak memberi token.');
    }

    /**
     * Status transaksi menurut midtrans_order_id atau transaction_id.
     *
     * @return ?array null jika pembeli belum memilih metode bayar
     *
     * @throws MidtransGagal
     */
    public static function status(string $id): ?array
    {
        $isi = self::kirim('GET', config('midtrans.api_url').'/'.rawurlencode($id).'/status');
        if (($isi['status_code'] ?? null) === '404') {
            return null;
        }
        if (! self::sah($isi) || ! in_array($id, [$isi['order_id'], $isi['transaction_id']], true)) {
            throw new MidtransGagal('Balasan status Midtrans tidak sah.');
        }

        return $isi;
    }

    /**
     * Batalkan transaksi yang masih terbuka.
     *
     * @return bool false jika Midtrans menolak karena statusnya sudah berubah
     *
     * @throws MidtransGagal
     */
    public static function batalkan(string $id): bool
    {
        $kode = self::kirim('POST', config('midtrans.api_url').'/'.rawurlencode($id).'/cancel')['status_code'] ?? null;

        return match ($kode) {
            '200', '404' => true,
            '412' => false,
            default => throw new MidtransGagal('Midtrans tidak membatalkan transaksi.'),
        };
    }

    /** Isian lengkap dan signature-nya cocok dengan server key. */
    public static function sah(array $isi): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status', 'transaction_id'] as $kolom) {
            if (! is_string($isi[$kolom] ?? null) || $isi[$kolom] === '') {
                return false;
            }
        }
        $kunci = (string) config('midtrans.server_key');

        return $kunci !== '' && hash_equals(hash('sha512', $isi['order_id'].$isi['status_code'].$isi['gross_amount'].$kunci), $isi['signature_key']);
    }

    private static function kirim(string $metode, string $url, array $isi = []): array
    {
        $kunci = (string) config('midtrans.server_key');
        if ($kunci === '') {
            throw new MidtransGagal('MIDTRANS_SERVER_KEY belum diisi.');
        }

        try {
            $balasan = Http::withBasicAuth($kunci, '')->acceptJson()->asJson()
                ->connectTimeout(self::DETIK_SAMBUNG)->timeout(self::DETIK_TUNGGU)
                ->send($metode, $url, $metode === 'POST' ? ['json' => (object) $isi] : []);
        } catch (ConnectionException) {
            throw new MidtransGagal('Midtrans tidak bisa dihubungi.');
        }

        $data = $balasan->json();
        if (! $balasan->successful() || ! is_array($data)) {
            throw new MidtransGagal("Midtrans membalas HTTP {$balasan->status()}.");
        }

        return $data;
    }
}
