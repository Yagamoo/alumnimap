<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('business_reports')]
#[Fillable([
    'business_id', 'user_id', 'alasan_laporan', 'deskripsi_laporan', 'status_laporan',
    'catatan_admin', 'handled_by', 'handled_at',
])]
class BusinessReport extends Model
{
    public const STATUS = [
        'pending' => 'Menunggu',
        'investigasi' => 'Investigasi',
        'resolved' => 'Selesai',
        'dismissed' => 'Ditolak',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function labelAlasan(): string
    {
        return config('amikom.alasan_laporan.'.$this->alasan_laporan, $this->alasan_laporan);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by')->withTrashed();
    }
}
