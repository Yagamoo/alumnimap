<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('business_categories')]
#[Fillable(['nama_kategori', 'slug', 'deskripsi', 'icon_marker'])]
class BusinessCategory extends Model
{
    public function warna(): string
    {
        return config('amikom.warna_klaster.'.$this->slug, '#581C87');
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'category_id');
    }
}
