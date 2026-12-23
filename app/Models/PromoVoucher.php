<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('promo_vouchers')]
#[Fillable([
    'business_id',
    'kode_promo',
    'deskripsi_promo',
    'tipe_diskon',
    'nilai_diskon',
    'min_pembelian',
    'maks_potongan',
    'kuota_penggunaan',
    'jumlah_terpakai',
    'tanggal_mulai',
    'tanggal_berakhir',
    'is_active',
])]
class PromoVoucher extends Model
{
    protected function casts(): array
    {
        return [
            'nilai_diskon' => 'decimal:2',
            'min_pembelian' => 'decimal:2',
            'maks_potongan' => 'decimal:2',
            'kuota_penggunaan' => 'integer',
            'jumlah_terpakai' => 'integer',
            'tanggal_mulai' => 'datetime',
            'tanggal_berakhir' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('tanggal_mulai', '<=', now())
            ->where('tanggal_berakhir', '>=', now())
            ->whereColumn('jumlah_terpakai', '<', 'kuota_penggunaan');
    }

    /** Status untuk ditampilkan. "aktif" selalu sejalan dengan scope active(). */
    public function status(): string
    {
        return match (true) {
            ! $this->is_active => 'nonaktif',
            $this->tanggal_berakhir->lt(now()) => 'kedaluwarsa',
            $this->jumlah_terpakai >= $this->kuota_penggunaan => 'kuota_habis',
            $this->tanggal_mulai->gt(now()) => 'belum_mulai',
            default => 'aktif',
        };
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'voucher_id');
    }
}
