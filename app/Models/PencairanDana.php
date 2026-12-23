<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu pengajuan pencairan dana. Diubah hanya lewat App\Support\AlurPencairan. */
#[Table('pencairan_dana')]
#[Fillable([
    'business_id', 'diajukan_oleh', 'jumlah', 'nama_bank', 'nomor_rekening', 'nama_pemilik', 'status', 'alasan_penolakan',
    'tanggal_transfer', 'nomor_referensi', 'bukti_transfer', 'catatan_admin', 'diproses_oleh', 'diselesaikan_oleh',
    'diajukan_at', 'diproses_at', 'ditransfer_at', 'ditolak_at', 'dibatalkan_at',
])]
#[Hidden(['nomor_rekening'])]
class PencairanDana extends Model
{
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'diproses' => 'Diproses',
        'ditransfer' => 'Ditransfer',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    /** Hanya boleh ada satu yang aktif per usaha. */
    public const AKTIF = ['diajukan', 'diproses'];

    public const TIDAK_TERBACA = 'Nomor rekening tidak bisa dibaca';

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'nomor_rekening' => 'encrypted',
            'tanggal_transfer' => 'date',
            'diajukan_at' => 'datetime',
            'diproses_at' => 'datetime',
            'ditransfer_at' => 'datetime',
            'ditolak_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
        ];
    }

    /** Nomor rekening lengkap, atau null jika tidak bisa didekripsi (misalnya APP_KEY berubah). */
    public function nomorTerbaca(): ?string
    {
        try {
            return $this->nomor_rekening;
        } catch (DecryptException) {
            return null;
        }
    }

    /** Hanya 4 digit terakhir yang terlihat. */
    public function nomorSamar(): string
    {
        $nomor = $this->nomorTerbaca();

        return $nomor === null ? self::TIDAK_TERBACA : '•••• '.substr($nomor, -4);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id')->withTrashed();
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh')->withTrashed();
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh')->withTrashed();
    }

    public function penyelesai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_oleh')->withTrashed();
    }
}
