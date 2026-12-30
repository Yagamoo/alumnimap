<?php

namespace App\Support;

use App\Models\B2bForum;
use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\PencairanDana;
use App\Models\Review;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi pesanan, pencairan, forum, dan ulasan di aplikasi dan lewat WhatsApp. Baru dikirim setelah transaksi database selesai, hanya sekali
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

    public static function pencairanKeAdmin(PencairanDana $p, string $judul, string $pesan): void
    {
        $tautan = route('admin.pencairan.index', ['tab' => $p->status === 'diajukan' ? 'diajukan' : 'riwayat'], false);
        self::nanti(function () use ($p, $judul, $pesan, $tautan) {
            foreach (User::where('role', 'admin')->get() as $admin) {
                self::simpan($admin, "pencairan:{$p->id}:{$p->status}", $judul, $pesan, $tautan, $admin->nomorWa());
            }
        });
    }

    public static function pencairanKePenjual(PencairanDana $p, string $judul, string $pesan): void
    {
        self::nanti(function () use ($p, $judul, $pesan) {
            $pemilik = $p->business?->alumniProfile?->user;
            self::simpan($pemilik, "pencairan:{$p->id}:{$p->status}", $judul, $pesan, route('portal.pencairan.index', ['usaha' => $p->business_id], false), $pemilik?->nomorWa());
        });
    }

    public static function forumDihapus(B2bForum $post, string $pesan): void
    {
        self::nanti(function () use ($post, $pesan) {
            $penulis = $post->alumniProfile?->user;
            self::simpan($penulis, "forum:{$post->id}:dihapus", 'Postingan forum dihapus', $pesan, route('forum.index', [], false), $penulis?->nomorWa());
        });
    }

    public static function ulasanDihapus(Review $ulasan, string $pesan): void
    {
        self::nanti(function () use ($ulasan, $pesan) {
            $tautan = parse_url($ulasan->business->url(), PHP_URL_PATH);
            self::simpan($ulasan->user, "ulasan:{$ulasan->id}:dihapus", 'Ulasan dihapus', $pesan, $tautan, $ulasan->user?->nomorWa());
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
                Log::warning('Notifikasi gagal dibuat: '.$e->getMessage());
            }
        });
    }
}
