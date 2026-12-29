<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('audit_logs')]
#[Fillable(['user_id', 'aksi', 'target_tipe', 'target_id', 'keterangan', 'ip_address'])]
class AuditLog extends Model
{
    /** aksi => [label, ikon, warna] */
    public const AKSI = [
        'alumni.setujui' => ['Alumni disetujui', 'circle-check', 'emerald'],
        'alumni.tolak' => ['Alumni ditolak', 'x', 'red'],
        'usaha.setujui' => ['Usaha disetujui', 'badge-check', 'emerald'],
        'usaha.tolak' => ['Usaha ditolak', 'x', 'red'],
        'usaha.suspend' => ['Usaha disuspend', 'shield', 'red'],
        'usaha.aktifkan' => ['Usaha diaktifkan', 'refresh', 'purple'],
        'akun.suspend' => ['Akun disuspend', 'lock', 'red'],
        'akun.aktifkan' => ['Akun diaktifkan', 'refresh', 'purple'],
        'usaha.ubah' => ['Data usaha diubah', 'pencil', 'purple'],
        'usaha.hapus' => ['Usaha dihapus', 'trash', 'red'],
        'usaha.unggulan' => ['Usaha dijadikan unggulan', 'star', 'emerald'],
        'usaha.cabut_unggulan' => ['Unggulan dicabut', 'star', 'red'],
        'alumni.ubah' => ['Data alumni diubah', 'pencil', 'purple'],
        'akun.hapus' => ['Akun dihapus', 'trash', 'red'],
        'pesanan.setujui_batal' => ['Pembatalan disetujui', 'circle-check', 'emerald'],
        'pesanan.tolak_batal' => ['Pembatalan ditolak', 'x', 'red'],
        'pesanan.batalkan' => ['Pesanan dibatalkan', 'x', 'red'],
        'pesanan.refund' => ['Refund dicatat', 'banknote', 'emerald'],
        'pesanan.tinjau' => ['Pesanan ditinjau', 'clipboard', 'purple'],
        'pesanan.lanjut' => ['Status pesanan diubah', 'refresh', 'purple'],
        'pencairan.ajukan' => ['Pencairan diajukan', 'wallet', 'purple'],
        'pencairan.batalkan' => ['Pencairan dibatalkan', 'x', 'red'],
        'pencairan.proses' => ['Pencairan diproses', 'refresh', 'purple'],
        'pencairan.transfer' => ['Pencairan ditransfer', 'banknote', 'emerald'],
        'pencairan.tolak' => ['Pencairan ditolak', 'x', 'red'],
        'forum.hapus' => ['Postingan forum dihapus', 'trash', 'red'],
        'ulasan.hapus' => ['Ulasan dihapus', 'trash', 'red'],
        'laporan.tindak' => ['Laporan ditindak', 'clipboard', 'purple'],
    ];

    /** Catat aktivitas pengguna yang sedang login: admin, dan penjual untuk pencairan dana. */
    public static function catat(string $aksi, ?Model $target, string $keterangan): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'target_tipe' => $target ? class_basename($target) : null,
            'target_id' => $target?->getKey(),
            'keterangan' => mb_substr($keterangan, 0, 500),
            'ip_address' => request()->ip(),
        ]);
    }

    public function meta(): array
    {
        return self::AKSI[$this->aksi] ?? [$this->aksi, 'info', 'slate'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}
