<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['email', 'password', 'role', 'status_akun', 'status_verifikasi', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Nama tampilan: nama ada di profil, bukan di tabel users. */
    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => $this->alumniProfile?->nama_lengkap
            ?? $this->masyarakat?->nama
            ?? ($this->role === 'admin' ? 'Admin' : $this->email));
    }

    public function masyarakat(): HasOne { return $this->hasOne(Masyarakat::class); }
    public function alumniProfile(): HasOne { return $this->hasOne(AlumniProfile::class); }
    public function orders(): HasMany { return $this->hasMany(Order::class); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function businessReports(): HasMany { return $this->hasMany(BusinessReport::class); }
}
