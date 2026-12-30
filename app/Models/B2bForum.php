<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table('b2b_forums')]
#[Fillable(['alumni_id', 'judul_post', 'kategori_post', 'isi_post'])]
class B2bForum extends Model
{
    use SoftDeletes;

    /** Nilai enum kategori_post => label. */
    public const KATEGORI = ['kemitraan' => 'Kemitraan', 'supplier' => 'Supplier', 'investasi' => 'Investasi', 'diskusi' => 'Diskusi'];

    /** Nilai enum status_post => label. Diubah hanya lewat ForumController::status(), jadi tidak ada di Fillable. */
    public const STATUS = ['terbuka' => 'Terbuka', 'bermitra' => 'Sudah Bermitra', 'selesai' => 'Selesai'];

    protected $attributes = ['status_post' => 'terbuka'];

    /** Postingan dari akun yang disuspend atau dihapus hanya terlihat oleh admin. */
    #[Scope]
    protected function terlihatOleh(Builder $query, User $user): void
    {
        if (! $user->isAdmin()) {
            $query->whereHas('alumniProfile.user', fn ($q) => $q->where('status_akun', '!=', 'suspended'));
        }
    }

    /** Hanya data penulis yang boleh tampil. NIM, email, dan nomor WhatsApp pribadi tidak ikut diambil. */
    #[Scope]
    protected function denganPenulis(Builder $query): void
    {
        $query->with([
            'alumniProfile:id,user_id,nama_lengkap,prodi,tahun_masuk',
            'alumniProfile.user:id,status_akun',
            'alumniProfile.businesses' => fn ($q) => $q->approved()->select('id', 'alumni_id', 'nama_usaha', 'kontak_bisnis')->orderBy('id'),
        ]);
    }

    /** Usaha penulis yang sudah disetujui, lengkap untuk kartu di halaman detail. */
    public function muatUsahaLengkap(): static
    {
        return $this->load(['alumniProfile.businesses' => fn ($q) => $q->approved()->with('category')->withAvg('reviews', 'rating')->withCount('reviews')->orderBy('id')]);
    }

    public function terbuka(): bool
    {
        return $this->status_post === 'terbuka';
    }

    /** Tombol WhatsApp tampil untuk orang lain selama postingannya terbuka dan akun penulisnya aktif. Nomornya selalu kontak bisnis usaha. */
    public function bisaDihubungi(User $pembaca): bool
    {
        $penulis = $this->alumniProfile->user;

        return $this->terbuka() && $this->alumni_id !== $pembaca->alumniProfile?->id && $penulis && ! $penulis->isSuspended();
    }

    public function pesanWhatsapp(Business $usaha): string
    {
        return "Halo {$usaha->nama_usaha}, saya membaca postingan \"{$this->judul_post}\" di Forum B2B AlumniMap Amikom dan ingin membahasnya.";
    }

    public function pernahDiubah(): bool
    {
        return $this->updated_at->gt($this->created_at);
    }

    public function alumniProfile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class, 'alumni_id');
    }
}
