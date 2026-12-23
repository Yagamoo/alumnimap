<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('cart_items')]
#[Fillable(['user_id', 'product_id', 'jumlah'])]
class CartItem extends Model
{
    protected function casts(): array
    {
        return ['jumlah' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Termasuk produk terhapus, supaya keranjang tetap bisa menampilkan barangnya. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id')->withTrashed();
    }

    public function subtotal(): int
    {
        return $this->jumlah * (int) $this->product->harga;
    }

    /** Alasan barang ini tidak bisa dibeli sekarang, atau null jika bisa. */
    public function masalah(): ?string
    {
        $produk = $this->product;
        $usaha = $produk->business;

        return match (true) {
            $produk->trashed() => 'Produk ini sudah dihapus penjual.',
            ! $usaha || $usaha->status_verifikasi !== 'approved' || $usaha->pemilikTidakAktif() => 'Usaha ini sedang tidak menerima pesanan.',
            ! $produk->is_active => 'Produk ini sedang tidak dijual.',
            $produk->stock < 1 => 'Stok habis.',
            $produk->stock < $this->jumlah => 'Stok tersisa '.number_format($produk->stock, 0, ',', '.').'.',
            default => null,
        };
    }
}
