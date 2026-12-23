<?php

namespace App\Support;

use App\Exceptions\MidtransGagal;
use App\Exceptions\PembayaranDitolak;
use App\Models\Business;
use App\Models\MidtransPayment;
use App\Models\Order;
use App\Models\PromoVoucher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Semua perubahan pesanan yang berasal dari Midtrans. Pola tiap alur: hubungi Midtrans dulu tanpa
 * transaksi database, baru terapkan hasilnya dalam satu transaksi dengan baris pesanan terkunci.
 */
class Pembayaran
{
    /** Token baru tidak dibuat jika sisa waktunya kurang dari ini. */
    public const MENIT_MINIMAL = 5;

    /** Jika Midtrans mati, pesanan lewat batas menunggu paling lama sekian jam sebelum diakhiri. */
    public const JAM_TUNGGU_MIDTRANS = 1;

    private const GAGAL = ['deny', 'cancel', 'expire'];

    private const UANG_KEMBALI = ['cancel', 'refund', 'partial_refund', 'chargeback', 'partial_chargeback'];

    // ------------------------------------------------------------ Alur yang memanggil Midtrans

    /**
     * Token Snap pesanan ini. Dibuat sekali, lalu dipakai ulang.
     *
     * @throws PembayaranDitolak|MidtransGagal
     */
    public static function token(Order $order): string
    {
        if ($order->status_pembayaran !== 'pending' || ! $order->batas_bayar_at || $order->sudahLewatBatas()) {
            throw new PembayaranDitolak('Pesanan ini sudah tidak bisa dibayar.');
        }
        if ($order->penjualDisuspend()) {
            throw new PembayaranDitolak('Usaha ini sedang tidak menerima pesanan, jadi pesanan ini tidak bisa dibayar dan akan dibatalkan.');
        }
        if ($order->masalahTerbuka()->exists()) {
            throw new PembayaranDitolak('Pembayaran pesanan ini sedang ditinjau admin, jadi belum bisa dibayar lagi.');
        }
        if ($token = $order->payment?->snap_token) {
            return $token;
        }
        if (now()->addMinutes(self::MENIT_MINIMAL)->gt($order->batas_bayar_at)) {
            throw new PembayaranDitolak('Sisa waktu bayar kurang dari '.self::MENIT_MINIMAL.' menit, jadi pembayaran baru tidak bisa dimulai. Silakan buat pesanan baru.');
        }

        // Akhiran acak membuat nomornya tetap unik di akun Midtrans walau database diisi ulang.
        $id = $order->order_number.'-'.Str::lower(Str::random(6));
        $baru = Midtrans::buatToken($order, $id);

        return DB::transaction(function () use ($order, $id, $baru) {
            $terkunci = Order::lockForUpdate()->findOrFail($order->id);
            if ($terkunci->status_pembayaran !== 'pending') {
                throw new PembayaranDitolak('Pesanan ini sudah tidak bisa dibayar.');
            }

            // Permintaan bersamaan memakai token yang tersimpan lebih dulu, lengkap dengan nomornya.
            return $terkunci->payment()->firstOrCreate([], [
                'midtrans_order_id' => $id, 'snap_token' => $baru, 'gross_amount' => $terkunci->total_bayar, 'transaction_status' => 'pending',
            ])->snap_token;
        }, 5);
    }

    /**
     * Notifikasi yang signature-nya sudah diperiksa.
     *
     * @throws MidtransGagal jika kebenarannya perlu dipastikan tetapi Midtrans tidak bisa dihubungi
     */
    public static function terimaNotifikasi(array $isi): void
    {
        $order = MidtransPayment::where('midtrans_order_id', $isi['order_id'])->first()?->order;
        if (! $order) {
            Log::info('Notifikasi Midtrans untuk pesanan yang tidak dikenal diabaikan.');

            return;
        }

        if ($id = self::terapkan($order, $isi)) {
            self::terapkan($order, Midtrans::status($id) ?? throw new MidtransGagal('Transaksi tidak ditemukan di Midtrans.'), pasti: true);
        }
    }

    /**
     * Samakan pesanan dengan Midtrans, lalu akhiri jika sudah lewat batas dan belum lunas.
     *
     * @return bool false jika Midtrans tidak bisa dihubungi
     */
    public static function segarkan(Order $order): bool
    {
        $terhubung = true;
        if ($order->payment?->snap_token) {
            try {
                if ($isi = Midtrans::status($order->payment->midtrans_order_id)) {
                    self::terapkan($order, $isi, pasti: true);
                }
            } catch (MidtransGagal $e) {
                Log::warning("Cek status {$order->order_number} gagal: {$e->getMessage()}");
                $terhubung = false;
            }
        }

        $order->refresh();
        if ($order->sudahLewatBatas() && ($terhubung || self::tungguHabis($order))) {
            PembatalanPesanan::batalkan($order, 'expire');
        }

        return $terhubung;
    }

    /** Dipakai scheduler. @return int jumlah pesanan yang menjadi expire */
    public static function akhiriYangLewat(): int
    {
        $jumlah = PembatalanPesanan::akhiriYangLewat();
        $terhubung = true;

        foreach (Order::lewatBatas()->with('payment')->orderBy('batas_bayar_at')->limit(100)->get() as $order) {
            if ($terhubung) {
                $terhubung = self::segarkan($order);
            } elseif (self::tungguHabis($order)) { // Midtrans mati: jangan menunggu lagi untuk tiap pesanan
                PembatalanPesanan::batalkan($order, 'expire');
            }
            $jumlah += $order->status_pembayaran === 'expire' ? 1 : 0;
        }

        return $jumlah;
    }

    /**
     * Batalkan pesanan yang belum dibayar: di Midtrans dulu, baru di database.
     *
     * @param  ?string  $kabar  alasan yang diberitahukan ke pembeli, atau null jika pembeli sendiri yang membatalkan
     * @return 'batal'|'lunas'|'gagal'|'tertahan' gagal: Midtrans tidak bisa dihubungi
     */
    public static function batalkan(Order $order, ?string $kabar = null): string
    {
        if ($order->status_pembayaran === 'pending' && $order->payment?->snap_token) {
            $id = $order->payment->midtrans_order_id;
            try {
                $isi = Midtrans::status($id);
                $terbuka = $isi && ! self::uangMasuk($isi) && ! in_array($isi['transaction_status'], self::GAGAL, true);
                if ($terbuka && ! Midtrans::batalkan($id)) {
                    $isi = Midtrans::status($id);
                    $terbuka = $isi && ! self::uangMasuk($isi) && ! in_array($isi['transaction_status'], self::GAGAL, true);
                    if ($terbuka) {
                        return 'tertahan';
                    }
                }
            } catch (MidtransGagal $e) {
                Log::warning("Pembatalan {$order->order_number} gagal: {$e->getMessage()}");

                return 'gagal';
            }
            if ($isi) {
                self::terapkan($order, $isi, pasti: true);
            }
            if ($isi && self::uangMasuk($isi) && $order->refresh()->status_pembayaran === 'pending') {
                return 'tertahan'; // uang masuk dengan nominal yang tidak cocok
            }
        }

        PembatalanPesanan::batalkan($order, 'cancel', $kabar);

        return $order->status_pembayaran === 'settlement' ? 'lunas' : 'batal';
    }

    /**
     * Batalkan pesanan belum dibayar yang penjual atau pembelinya disuspend. Dipanggil setelah suspend tersimpan,
     * dan diulang scheduler untuk yang belum berhasil.
     *
     * @param  ?Builder  $lingkup  batasi ke pesanan tertentu
     */
    public static function batalkanYangDisuspend(?Builder $lingkup = null, int $batas = 100): void
    {
        $terhubung = true;
        $pesanan = ($lingkup ?? Order::query())->where('status_pembayaran', 'pending')
            ->where(fn ($q) => $q->where(fn ($q) => $q->milikPenjualDisuspend())->orWhere(fn ($q) => $q->milikPembeliDisuspend()))
            ->with('payment')->orderBy('id')->get();

        foreach ($pesanan as $order) {
            $perluMidtrans = (bool) $order->payment?->snap_token;
            if ($perluMidtrans && (! $terhubung || $batas-- <= 0)) {
                continue;
            }
            $kabar = $order->penjualDisuspend() ? 'Usaha ini sedang tidak menerima pesanan.' : 'Akun Anda sedang disuspend.';
            $terhubung = self::batalkan($order, $kabar) !== 'gagal' && $terhubung;
        }
    }

    // ------------------------------------------------------------ Keputusan status (tanpa panggilan HTTP)

    /**
     * Terapkan satu keadaan transaksi ke pesanan.
     *
     * Notifikasi bisa datang ganda dan tidak berurutan. Jika isinya bertentangan dengan yang sudah tercatat,
     * tidak ada yang diubah dan pemanggil diminta memastikan dulu ke Midtrans.
     *
     * @param  bool  $pasti  true jika $isi berasal dari pengecekan status langsung
     * @return ?string id yang harus dipastikan ke Midtrans, atau null jika selesai
     */
    private static function terapkan(Order $order, array $isi, bool $pasti = false): ?string
    {
        return DB::transaction(function () use ($order, $isi, $pasti) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $bayar = $order->payment()->firstOrFail();
            $status = $isi['transaction_status'];
            $masuk = self::uangMasuk($isi);
            $sama = $bayar->transaction_id === $isi['transaction_id'];
            $pernahMasuk = $sama && self::uangMasuk($bayar->raw_response ?? []);

            if ($masuk && ! self::nominalCocok($order, $isi)) {
                PenangananPesanan::buka($order, 'perlu_admin', "nominal:{$isi['transaction_id']}", 'Uang yang diterima '.Rupiah::format($isi['gross_amount']).', berbeda dari total bayar '.Rupiah::format($order->total_bayar).'.');

                return null;
            }

            if ($masuk) {
                if ($sama && ! $pasti && in_array($bayar->transaction_status, self::GAGAL, true)) {
                    return $isi['transaction_id'];
                }
                self::terapkanUangMasuk($order, $bayar, $isi, $sama);

                return null;
            }

            if ($order->status_pembayaran === 'settlement' || $pernahMasuk) {
                if (! $sama) {
                    return null; // percobaan lain yang gagal tidak memengaruhi pembayaran yang sudah masuk
                }
                if ($pernahMasuk && ! $pasti && in_array($status, ['deny', 'cancel'], true)) {
                    return $isi['transaction_id'];
                }
                self::terapkanUangHilang($order, $bayar, $isi);

                return null;
            }

            $lebihLama = ! $sama && $bayar->transaction_id
                && ($isi['transaction_time'] ?? '') < ($bayar->raw_response['transaction_time'] ?? '');
            $mundur = $sama && $status === 'pending' && $bayar->transaction_status !== 'pending';
            if ($order->status_pembayaran !== 'pending' || $lebihLama || $mundur) {
                return null;
            }

            if (in_array($status, ['expire', 'cancel'], true)) {
                if (! $pasti) {
                    return $isi['order_id']; // pembeli mungkin sudah pindah ke transaksi lain
                }
                PembatalanPesanan::batalkan($order, $status, $status === 'expire' ? 'Batas bayar sudah lewat.' : 'Transaksinya dibatalkan di Midtrans.');
            }
            self::catat($bayar, $isi); // deny hanya dicatat: token yang sama masih bisa dipakai mencoba lagi

            return null;
        }, 5);
    }

    private static function terapkanUangMasuk(Order $order, MidtransPayment $bayar, array $isi, bool $sama): void
    {
        $sudahDitandai = $order->masalah()->where('kunci', "refund:{$isi['transaction_id']}")->exists();
        if ($order->status_pembayaran === 'settlement' || $sudahDitandai || $order->masalahTerbuka()->exists()) {
            if (! $sama && ! $sudahDitandai) {
                self::perluRefund($order, $isi, 'Ada lebih dari satu pembayaran untuk pesanan ini.');
            } elseif ($sama && $bayar->transaction_status === 'capture') {
                self::catat($bayar, $isi);
            }

            return;
        }

        self::catat($bayar, $isi);
        $berakhir = $order->status_pembayaran;
        if ($berakhir !== 'pending') {
            $buka = $berakhir === 'expire' && Business::whereKey($order->business_id)->sharedLock()->first()?->bisaMenerimaPesanan();
            if (! $buka || ! PembatalanPesanan::ambilStokLagi($order)) {
                self::perluRefund($order, $isi, $berakhir === 'expire'
                    ? 'Pembayaran masuk setelah batas bayar, dan barangnya sudah tidak tersedia.'
                    : 'Pembayaran masuk setelah pesanan dibatalkan.');

                return;
            }
        }

        $order->update(['status_pembayaran' => 'settlement', 'status_pesanan' => 'baru', 'dibatalkan_at' => null]);
        PromoVoucher::whereKey($order->voucher_id)->increment('jumlah_terpakai');
        Pemberitahuan::penjual($order, "lunas:{$order->id}", 'Pesanan baru', "Pesanan {$order->order_number} sudah dibayar dan menunggu diproses.");
    }

    /** Transaksi yang tadinya lunas berubah: ditolak, dibatalkan, atau dikembalikan. */
    private static function terapkanUangHilang(Order $order, MidtransPayment $bayar, array $isi): void
    {
        $status = $isi['transaction_status'];
        if ($status !== 'deny' && ! in_array($status, self::UANG_KEMBALI, true)) {
            return; // pending atau expire yang terlambat
        }
        self::catat($bayar, $isi);

        if ($status === 'deny' && PembatalanPesanan::batalkanLunasDitolak($order)) {
            return;
        }
        $refund = "refund:{$isi['transaction_id']}";
        if ($status !== 'deny' && $order->masalah()->where('kunci', $refund)->exists()) {
            return; // refund yang memang sedang atau sudah diurus admin
        }
        PenangananPesanan::tutupOtomatis($order, ['kunci' => $refund], 'Bank menolak pembayarannya, jadi tidak ada uang yang perlu dikembalikan sebelum dicek.');
        PenangananPesanan::buka($order, 'perlu_admin', "hilang:{$isi['transaction_id']}:{$status}", $status === 'deny'
            ? 'Pembayaran yang sudah lunas berubah menjadi ditolak. Jangan refund sebelum dicek di Midtrans.'
            : "Midtrans mengubah pembayaran yang sudah lunas menjadi {$status}.");
    }

    /** Uang benar-benar diterima. Kecocokan nominal diperiksa terpisah. */
    private static function uangMasuk(array $isi): bool
    {
        return in_array($isi['transaction_status'] ?? null, ['settlement', 'capture'], true)
            && ($isi['status_code'] ?? null) === '200'
            && in_array($isi['fraud_status'] ?? null, [null, 'accept'], true);
    }

    private static function nominalCocok(Order $order, array $isi): bool
    {
        return is_numeric($isi['gross_amount']) && number_format((float) $isi['gross_amount'], 2, '.', '') === $order->total_bayar;
    }

    private static function tungguHabis(Order $order): bool
    {
        return $order->batas_bayar_at->copy()->addHours(self::JAM_TUNGGU_MIDTRANS)->lt(now());
    }

    private static function catat(MidtransPayment $bayar, array $isi): void
    {
        $bayar->fill([
            'transaction_id' => $isi['transaction_id'],
            'transaction_status' => $isi['transaction_status'],
            'payment_type' => $isi['payment_type'] ?? null,
            'pdf_url' => $isi['pdf_url'] ?? $bayar->pdf_url,
            'raw_response' => Arr::except($isi, 'signature_key'),
        ])->save();
    }

    private static function perluRefund(Order $order, array $isi, string $alasan): void
    {
        PenangananPesanan::buka($order, 'perlu_refund', "refund:{$isi['transaction_id']}", $alasan);
        Pemberitahuan::pembeli($order, "perlu_refund:{$isi['transaction_id']}", 'Dana akan dikembalikan', "Pesanan {$order->order_number}: {$alasan} Admin akan menghubungi Anda lewat WhatsApp.");
    }
}
