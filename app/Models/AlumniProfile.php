<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Table('alumni_profiles')]
#[Fillable([
    'user_id', 'nim', 'nama_lengkap', 'jenjang', 'prodi', 'tahun_masuk', 'tahun_lulus',
    'file_ijazah', 'no_wa', 'status_verifikasi', 'alasan_penolakan', 'catatan_internal',
    'agreed_at', 'verified_at', 'verified_by',
])]
class AlumniProfile extends Model
{
    protected function casts(): array
    {
        return [
            'tahun_masuk' => 'integer',
            'tahun_lulus' => 'integer',
            'agreed_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /** Contoh: "SI '18" */
    protected function badge(): Attribute
    {
        return Attribute::get(function () {
            $kode = config('amikom.singkatan.'.$this->prodi, strtoupper(substr($this->prodi, 0, 2)));

            return $kode." '".substr((string) $this->tahun_masuk, -2);
        });
    }

    /** Berkas ijazah ada di disk privat? */
    public function ijazahAda(): bool
    {
        return $this->file_ijazah && Storage::disk('local')->exists($this->file_ijazah);
    }

    /** "pdf" | "image" untuk pratinjau. */
    public function ijazahJenis(): string
    {
        return strtolower(pathinfo((string) $this->file_ijazah, PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : 'image';
    }

    /** Hanya profil yang akunnya belum dihapus. */
    #[Scope]
    protected function akunAda(Builder $query): void
    {
        $query->whereHas('user');
    }

    /** Null jika akunnya sudah dihapus. */
    /** Dua huruf untuk avatar. Gelar setelah koma tidak dihitung. */
    public function inisial(): string
    {
        return Str::of($this->nama_lengkap)->before(',')->explode(' ')->filter()->take(2)->map(fn ($k) => Str::upper(Str::substr($k, 0, 1)))->implode('');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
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
