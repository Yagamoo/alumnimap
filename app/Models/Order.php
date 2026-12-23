<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('orders')]
#[Fillable([
    'order_number',
    'kunci_checkout',
    'user_id',
    'business_id',
    'voucher_id',
    'nama_pembeli',
    'no_wa_pembeli',
    'diskon_nominal',
    'total_harga',
    'total_bayar',
    'status_pembayaran',
    'status_pesanan',
    'metode_penyerahan',
    'alamat_pengiriman',
    'catatan_pembeli',
    'batas_bayar_at',
    'diproses_at',
    'siap_diambil_at',
    'dikirim_at',
    'selesai_at',
    'dibatalkan_at',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'diskon_nominal' => 'decimal:2',
            'total_harga' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'batas_bayar_at' => 'datetime',
            'diproses_at' => 'datetime',
            'siap_diambil_at' => 'datetime',
            'dikirim_at' => 'datetime',
            'selesai_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
        ];
    }

    /** Pesanan yang belum dibayar sampai batas bayarnya lewat. */
    #[Scope]
    protected function lewatBatas(Builder $query): void
    {
        $query->where('status_pembayaran', 'pending')->where('batas_bayar_at', '<=', now());
    }

    /** Sudah lunas tetapi belum selesai. */
    #[Scope]
    protected function berjalan(Builder $query): void
    {
        $query->where('status_pembayaran', 'settlement')->whereNotIn('status_pesanan', ['selesai', 'dibatalkan']);
    }

    /** Masih ada yang harus dibereskan, jadi usaha dan akunnya belum boleh dihapus. */
    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('status_pembayaran', 'pending')->orWhere(fn ($q) => $q->berjalan())->orWhereHas('masalahTerbuka'));
    }

    /** Sejalan dengan penjualDisuspend(). */
    #[Scope]
    protected function milikPenjualDisuspend(Builder $query): void
    {
        $query->whereHas('business', fn ($b) => $b->where(fn ($q) => $q->where('status_verifikasi', 'suspended')->orWhereNotNull('businesses.deleted_at')
            ->orWhereDoesntHave('alumniProfile.user', fn ($u) => $u->where('status_akun', '!=', 'suspended'))));
    }

    #[Scope]
    protected function milikPembeliDisuspend(Builder $query): void
    {
        $query->whereHas('user', fn ($u) => $u->where(fn ($q) => $q->where('status_akun', 'suspended')->orWhereNotNull('users.deleted_at')));
    }

    /** Usaha atau akun penjualnya disuspend atau dihapus, jadi adminlah yang mengurus pesanan ini. */
    public function penjualDisuspend(): bool
    {
        $usaha = $this->business;

        return ! $usaha || $usaha->trashed() || $usaha->status_verifikasi === 'suspended' || $usaha->pemilikTidakAktif();
    }

    /** Sejalan dengan scope lewatBatas(). */
    public function sudahLewatBatas(): bool
    {
        return $this->status_pembayaran === 'pending' && $this->batas_bayar_at?->lte(now()) === true;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id')->withTrashed();
    }

    public function promoVoucher(): BelongsTo
    {
        return $this->belongsTo(PromoVoucher::class, 'voucher_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(MidtransPayment::class, 'order_id');
    }

    public function masalah(): HasMany
    {
        return $this->hasMany(MasalahPesanan::class, 'order_id');
    }

    public function masalahTerbuka(): HasMany
    {
        return $this->masalah()->where('status', 'terbuka');
    }
}
