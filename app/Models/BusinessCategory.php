<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Blade;

#[Table('business_categories')]
#[Fillable(['nama_kategori', 'slug', 'deskripsi', 'icon_marker'])]
class BusinessCategory extends Model
{
    public function warna(): string
    {
        return config('amikom.warna_klaster.'.$this->slug, '#581C87');
    }

    /** Nama ikon di komponen x-icon. */
    public function ikon(): string
    {
        return preg_match('/^[a-z-]+$/', (string) $this->icon_marker) ? $this->icon_marker : 'store';
    }

    /** Markup SVG ikon untuk pin peta. Isinya selalu dari komponen x-icon, bukan dari database. */
    public function ikonSvg(): string
    {
        return trim(Blade::render('<x-icon :name="$nama" />', ['nama' => $this->ikon()]));
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'category_id');
    }
}
