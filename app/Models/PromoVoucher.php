<?php

namespace App\Models;

use App\Support\Rupiah;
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

    /** Potongan dalam rupiah bulat: dibulatkan ke bawah, dibatasi maks_potongan, tidak melebihi belanja. */
    public function diskon(int $subtotal): int
    {
        if ($this->tipe_diskon !== 'persentase') {
            return min((int) $this->nilai_diskon, $subtotal);
        }
        // Persen disimpan dengan dua desimal, jadi dihitung per 10.000 tanpa pecahan.
        $diskon = intdiv($subtotal * (int) round((float) $this->nilai_diskon * 100), 10000);

        return min($diskon, $subtotal, $this->maks_potongan === null ? $subtotal : (int) $this->maks_potongan);
    }

    /** Alasan voucher tidak bisa dipakai untuk belanja ini, atau null jika bisa. */
    public function alasanDitolak(int $businessId, int $subtotal): ?string
    {
        return match (true) {
            $this->business_id !== $businessId => 'Voucher ini bukan untuk usaha yang Anda pilih.',
            ! $this->is_active => 'Voucher ini sedang tidak aktif.',
            $this->tanggal_mulai->gt(now()) => 'Voucher ini belum berlaku. Mulai '.$this->tanggal_mulai->translatedFormat('d M Y H:i').'.',
            $this->tanggal_berakhir->lt(now()) => 'Voucher ini sudah kedaluwarsa.',
            $subtotal < (int) $this->min_pembelian => 'Minimal pembelian untuk voucher ini '.Rupiah::format($this->min_pembelian).'.',
            $subtotal - $this->diskon($subtotal) < 1 => 'Voucher tidak bisa dipakai karena total bayar menjadi kurang dari Rp 1.',
            // Pesanan yang menunggu pembayaran ikut memesan kuota. jumlah_terpakai baru naik saat lunas.
            $this->jumlah_terpakai + $this->orders()->where('status_pembayaran', 'pending')->count() >= $this->kuota_penggunaan => 'Kuota voucher ini sudah habis.',
            default => null,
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
