<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('business_categories')]
#[Fillable(['nama_kategori', 'icon_marker'])]
class BusinessCategory extends Model
{
    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'category_id');
    }
}
