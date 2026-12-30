<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Table('products')]
#[Fillable(['business_id', 'nama_produk', 'deskripsi_produk', 'harga', 'stock', 'is_active'])]
class Product extends Model
{
    use SoftDeletes;

    public const MAKS_FOTO = 5;

    /** Sejalan dengan nilai default di database. */
    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Halaman detailnya boleh dibuka publik. Usaha dan produk yang dihapus juga tidak lolos. */
    public function bisaDibuka(): bool
    {
        return ! $this->trashed() && $this->is_active && (bool) $this->business?->bisaMenerimaPesanan();
    }

    /** URL halaman detail. Slug hanya kosmetik, kunci pencarian tetap id. */
    public function url(): string
    {
        return route('produk.show', ['product' => $this->id, 'slug' => Str::slug($this->nama_produk)]);
    }

    /** @return string[] URL foto yang berkasnya ada. Kosong berarti tampilkan placeholder. */
    public function fotoUrls(): array
    {
        return $this->fotoProducts->map(fn (FotoProduct $f) => $f->url())->filter()->values()->all();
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
