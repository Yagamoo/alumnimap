<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('businesses')]
#[Fillable([
    'alumni_id',
    'category_id',
    'nama_usaha',
    'deskripsi',
    'alamat_lengkap',
    'latitude',
    'longitude',
    'jam_operasional',
    'kontak_bisnis',
    'link_website_sosmed',
    'logo_bisnis',
    'foto_sampul',
    'status_verifikasi',
    'alasan_penolakan',
    'is_featured',
])]
class Business extends Model
{
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'is_featured' => 'boolean',
        ];
    }

    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status_verifikasi', 'approved');
    }

    public function getDirectionsLink(): string
    {
        return "https://www.google.com/maps/dir/?api=1&destination={$this->latitude},{$this->longitude}";
    }

    public function alumniProfile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class, 'alumni_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'category_id');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'business_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'business_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(BusinessReport::class, 'business_id');
    }

    public function analytics(): HasMany
    {
        return $this->hasMany(BusinessAnalytic::class, 'business_id');
    }

    public function promoVouchers(): HasMany
    {
        return $this->hasMany(PromoVoucher::class, 'business_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'business_id');
    }
}
