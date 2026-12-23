<?php

namespace App\Support;

use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi pesanan di aplikasi dan lewat WhatsApp. Baru dikirim setelah transaksi database selesai, hanya sekali
 * untuk tiap $kunci dan penerima, dan kegagalannya tidak pernah menggagalkan proses yang memanggil.
 */
class Pemberitahuan
{
    public static function pembeli(Order $order, string $kunci, string $judul, string $pesan): void
    {
        self::nanti(fn () => self::simpan($order->user, $kunci, $judul, $pesan, route('pesanan.show', $order, false), $order->no_wa_pembeli));
    }

    public static function penjual(Order $order, string $kunci, string $judul, string $pesan): void
    {
        self::nanti(function () use ($order, $kunci, $judul, $pesan) {
            // Penjual hanya bisa membuka pesanan yang lunas.
            $tautan = $order->status_pembayaran === 'settlement' ? route('portal.pesanan.show', $order, false) : route('portal.pesanan.index', [], false);
            $pemilik = $order->business?->alumniProfile?->user;
            self::simpan($pemilik, $kunci, $judul, $pesan, $tautan, $pemilik?->nomorWa());
        });
    }

    public static function admin(string $tab, string $kunci, string $judul, string $pesan): void
    {
        self::nanti(function () use ($tab, $kunci, $judul, $pesan) {
            foreach (User::where('role', 'admin')->get() as $admin) {
                self::simpan($admin, $kunci, $judul, $pesan, route('admin.pesanan.index', ['tab' => $tab], false), $admin->nomorWa());
            }
        });
    }

    private static function simpan(?User $penerima, string $kunci, string $judul, string $pesan, string $tautan, ?string $nomor): void
    {
        if (! $penerima || $penerima->trashed()) {
            return;
        }
        $pesan = mb_substr($pesan, 0, 500);
        $baru = Notifikasi::query()->insertOrIgnore([
            'user_id' => $penerima->id, 'kunci' => $kunci, 'judul' => $judul, 'pesan' => $pesan, 'tautan' => $tautan,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($baru) {
            // Alamat dari konfigurasi, karena webhook dan scheduler tidak datang dari alamat yang dibuka pengguna.
            Whatsapp::kirim($nomor, "Halo {$penerima->display_name}, *{$judul}*.\n{$pesan}\n".rtrim(config('app.url'), '/').$tautan);
        }
    }

    private static function nanti(Closure $kirim): void
    {
        DB::afterCommit(function () use ($kirim) {
            try {
                $kirim();
            } catch (Throwable $e) {
                Log::warning('Notifikasi pesanan gagal dibuat: '.$e->getMessage());
            }
        });
    }
}
