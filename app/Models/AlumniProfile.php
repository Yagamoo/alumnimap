<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('alumni_profiles')]
#[Fillable([
    'user_id',
    'nim',
    'nama_lengkap',
    'prodi',
    'tahun_lulus',
    'file_ijazah',
    'no_wa',
    'status_verifikasi',
    'alasan_penolakan',
])]
class AlumniProfile extends Model
{
    protected function casts(): array
    {
        return [
            'tahun_lulus' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'alumni_id');
    }

    public function b2bForums(): HasMany
    {
        return $this->hasMany(B2bForum::class, 'alumni_id');
    }
}
