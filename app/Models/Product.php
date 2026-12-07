<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('products')]
#[Fillable(['business_id', 'nama_produk', 'deskripsi_produk', 'harga', 'stock'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function fotoProducts(): HasMany
    {
        return $this->hasMany(FotoProduct::class, 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id');
    }
}
