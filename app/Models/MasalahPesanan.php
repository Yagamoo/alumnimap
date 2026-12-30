<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu masalah pesanan. Yang sudah selesai tetap disimpan sebagai riwayat. */
#[Table('masalah_pesanan')]
#[Fillable([
    'order_id', 'jenis', 'status', 'kunci', 'alasan', 'diajukan_oleh',
    'keputusan', 'catatan', 'tanggal_refund', 'diselesaikan_oleh', 'diselesaikan_at',
])]
class MasalahPesanan extends Model
{
    /** Penjual tidak bisa melanjutkan pesanan selama masalah jenis ini terbuka. */
    public const MENAHAN = ['perlu_admin', 'permintaan_batal'];

    /** keputusan => label riwayat */
    public const KEPUTUSAN = [
        'setuju' => 'Pembatalan disetujui',
        'tolak' => 'Pembatalan ditolak',
        'refund' => 'Dana dikembalikan',
        'lanjut' => 'Pesanan dilanjutkan',
        'perlu_refund' => 'Diteruskan ke refund',
        'batalkan' => 'Pesanan dibatalkan',
        'otomatis' => 'Selesai otomatis',
    ];

    protected function casts(): array
    {
        return ['tanggal_refund' => 'date', 'diselesaikan_at' => 'datetime'];
    }

    #[Scope]
    protected function terbuka(Builder $query): void
    {
        $query->where('status', 'terbuka');
    }

    /** Masalah ini tentang uang berbeda nominal, yang harus dibereskan terpisah dari pesanannya. */
    public function soalNominal(): bool
    {
        return str_starts_with((string) $this->kunci, 'nominal:');
    }

    /** @return string[] keputusan yang boleh diambil admin */
    public function pilihan(): array
    {
        return match ($this->jenis) {
            'permintaan_batal' => ['setuju', 'tolak'],
            'perlu_refund' => ['refund'],
            default => $this->soalNominal() ? ['lanjut', 'perlu_refund', 'batalkan'] : ['lanjut', 'batalkan'],
        };
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh')->withTrashed();
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_oleh')->withTrashed();
    }
}
