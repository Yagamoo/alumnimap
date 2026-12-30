<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('foto_products')]
#[Fillable(['product_id', 'foto_produk'])]
class FotoProduct extends Model
{
    public function url(): ?string
    {
        return Business::urlFile($this->foto_produk);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
