<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['email', 'password', 'role', 'status_akun', 'status_verifikasi', 'email_verified_at', 'suspended_at', 'alasan_suspend'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'suspended_at' => 'datetime',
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

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isSuspended(): bool
    {
        return $this->status_akun === 'suspended';
    }

    /** Alumni yang ijazahnya sudah disetujui admin dan akunnya tidak disuspend. */
    public function isAlumniTerverifikasi(): bool
    {
        return $this->role === 'alumni'
            && ! $this->isSuspended()
            && $this->alumniProfile?->status_verifikasi === 'approved';
    }

    /** Keranjang dan checkout hanya untuk masyarakat dan alumni. */
    public function bisaBelanja(): bool
    {
        return in_array($this->role, ['masyarakat', 'alumni'], true);
    }

    /** Halaman utama setelah login, sesuai peran. */
    public function dashboardUrl(): string
    {
        return match ($this->role) {
            'admin' => route('admin.dashboard'),
            'alumni' => route('portal.dashboard'),
            default => route('home'),
        };
    }

    /** Nomor WhatsApp/telepon untuk notifikasi (format 62...). */
    public function nomorWa(): ?string
    {
        return $this->alumniProfile?->no_wa ?? $this->masyarakat?->no_telp;
    }

    public function masyarakat(): HasOne
    {
        return $this->hasOne(Masyarakat::class);
    }

    public function alumniProfile(): HasOne
    {
        return $this->hasOne(AlumniProfile::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function businessReports(): HasMany
    {
        return $this->hasMany(BusinessReport::class);
    }
}
