<?php

namespace App\Models;

use App\Rules\NomorWhatsapp;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Table('businesses')]
#[Fillable([
    'alumni_id',
    'category_id',
    'nama_usaha',
    'bentuk_usaha',
    'tahun_berdiri',
    'jumlah_karyawan',
    'slogan',
    'provinsi',
    'kota_kabupaten',
    'kecamatan',
    'kode_pos',
    'tags',
    'deskripsi',
    'alamat_lengkap',
    'latitude',
    'longitude',
    'radius_layanan_km',
    'jam_operasional',
    'jadwal_operasional',
    'kontak_bisnis',
    'email_bisnis',
    'link_website_sosmed',
    'instagram',
    'logo_bisnis',
    'foto_sampul',
    'galeri',
    'nomor_nib',
    'file_nib',
    'status_verifikasi',
    'alasan_penolakan',
    'catatan_internal',
    'verified_at',
    'verified_by',
    'suspended_at',
    'alasan_suspend',
    'is_featured',
])]
class Business extends Model
{
    use SoftDeletes;

    public const STATUS = [
        'draft' => 'Draft',
        'pending' => 'Menunggu Verifikasi',
        'approved' => 'Terverifikasi',
        'rejected' => 'Ditolak / Perlu Revisi',
        'suspended' => 'Disuspend',
    ];

    public const MAKS_GALERI = 4;

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'is_featured' => 'boolean',
            'tags' => 'array',
            'galeri' => 'array',
            'jadwal_operasional' => 'array',
            'tahun_berdiri' => 'integer',
            'radius_layanan_km' => 'integer',
            'verified_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where('status_verifikasi', 'approved');
    }

    // ---------------------------------------------------------------- URL & file

    /** URL halaman detail. Slug hanya kosmetik, kunci pencarian tetap id. */
    public function url(): string
    {
        return route('usaha.show', ['business' => $this->id, 'slug' => Str::slug($this->nama_usaha)]);
    }

    public function getDirectionsLink(): string
    {
        return "https://www.google.com/maps/dir/?api=1&destination={$this->latitude},{$this->longitude}";
    }

    /** Tautan ke WhatsApp kontak bisnis, dengan $pesan yang sudah terisi jika diberikan. */
    public function whatsappLink(?string $pesan = null): ?string
    {
        if (! $this->kontak_bisnis) {
            return null;
        }

        return 'https://wa.me/'.preg_replace('/\D+/', '', $this->kontak_bisnis).($pesan === null ? '' : '?text='.rawurlencode($pesan));
    }

    public static function urlFile(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    /** URL foto sampul, atau null jika file belum ada. */
    public function coverUrl(): ?string
    {
        return self::urlFile($this->foto_sampul);
    }

    public function logoUrl(): ?string
    {
        return self::urlFile($this->logo_bisnis);
    }

    /** @return string[] */
    public function galeriUrls(): array
    {
        return collect($this->galeri ?? [])->map(fn ($p) => self::urlFile($p))->filter()->values()->all();
    }

    public function inisial(): string
    {
        return Str::of($this->nama_usaha)->explode(' ')->filter()->take(2)
            ->map(fn ($k) => Str::upper(Str::substr($k, 0, 1)))->implode('');
    }

    // ---------------------------------------------------------------- Lokasi

    /** Jarak garis lurus dari kampus (km). */
    public function jarakDariKampus(): float
    {
        return round(self::haversine((float) $this->latitude, (float) $this->longitude, config('amikom.kampus.lat'), config('amikom.kampus.lng')), 1);
    }

    /** Jarak dua titik (km), rumus Haversine. */
    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }

    // ---------------------------------------------------------------- Jadwal

    /** Ringkasan satu baris untuk kolom jam_operasional (kompatibel dengan data lama). */
    public static function ringkasJadwal(?array $jadwal): ?string
    {
        $grup = self::kelompokJadwal($jadwal ?? []);
        $buka = collect($grup)->filter(fn ($g) => $g['jam'] !== null);

        return $buka->isEmpty() ? null : $buka->map(fn ($g) => "{$g['label']} {$g['jam']}")->implode(', ');
    }

    /**
     * Kelompokkan hari berurutan yang jamnya sama.
     *
     * @return array<int, array{label: string, jam: ?string}>
     */
    public static function kelompokJadwal(array $jadwal): array
    {
        $hari = config('amikom.hari');
        $hasil = [];
        $kunci = array_keys($hari);

        foreach ($kunci as $k) {
            $j = $jadwal[$k] ?? null;
            $jam = ($j && ! empty($j['buka']) && ! empty($j['tutup'])) ? "{$j['buka']} – {$j['tutup']} WIB" : null;
            $terakhir = count($hasil) - 1;

            if ($terakhir >= 0 && $hasil[$terakhir]['jam'] === $jam) {
                $hasil[$terakhir]['akhir'] = $k;
            } else {
                $hasil[] = ['awal' => $k, 'akhir' => $k, 'jam' => $jam];
            }
        }

        return array_map(fn ($g) => [
            'label' => $g['awal'] === $g['akhir'] ? $hari[$g['awal']] : $hari[$g['awal']].' – '.$hari[$g['akhir']],
            'jam' => $g['jam'],
        ], $hasil);
    }

    /** @return array{buka: bool, teks: string} berdasarkan waktu Asia/Jakarta */
    public function statusBuka(): array
    {
        $sekarang = now('Asia/Jakarta');
        $kunci = array_keys(config('amikom.hari'))[$sekarang->dayOfWeekIso - 1];
        $j = ($this->jadwal_operasional ?? [])[$kunci] ?? null;

        if (! $j || empty($j['buka']) || empty($j['tutup'])) {
            return ['buka' => false, 'teks' => $this->jadwal_operasional ? 'Tutup Hari Ini' : 'Jam operasional belum diisi'];
        }

        $buka = $sekarang->format('H:i') >= $j['buka'] && $sekarang->format('H:i') <= $j['tutup'];

        return ['buka' => $buka, 'teks' => ($buka ? 'Buka Hari Ini' : 'Tutup Sekarang')." · {$j['buka']}–{$j['tutup']} WIB"];
    }

    // ---------------------------------------------------------------- Kelengkapan

    /** @return array{persen: int, kurang: string[]} */
    public function kelengkapan(): array
    {
        $cek = [
            'Nama usaha' => filled($this->nama_usaha),
            'Bentuk usaha' => filled($this->bentuk_usaha),
            'Klaster industri' => filled($this->category_id),
            'Tahun berdiri' => filled($this->tahun_berdiri),
            'Jumlah karyawan' => filled($this->jumlah_karyawan),
            'Deskripsi (minimal 100 karakter)' => Str::length((string) $this->deskripsi) >= 100,
            'Logo usaha' => filled($this->logo_bisnis),
            'Alamat lengkap' => filled($this->alamat_lengkap),
            'Provinsi' => filled($this->provinsi),
            'Kota/Kabupaten' => filled($this->kota_kabupaten),
            'Titik koordinat peta' => filled($this->latitude) && filled($this->longitude),
            'Nomor WhatsApp bisnis' => filled($this->kontak_bisnis),
            'Email bisnis' => filled($this->email_bisnis),
        ];

        $kurang = array_keys(array_filter($cek, fn ($ok) => ! $ok));

        return ['persen' => (int) round((count($cek) - count($kurang)) / count($cek) * 100), 'kurang' => $kurang];
    }

    /**
     * Syarat pengajuan yang belum terpenuhi. Harus sejalan dengan UsahaRequest::rules().
     *
     * @return string[]
     */
    public function kurangUntukDiajukan(): array
    {
        $cek = [
            'klaster industri' => filled($this->category_id),
            'bentuk usaha' => filled($this->bentuk_usaha),
            'deskripsi (minimal 30 karakter)' => Str::length((string) $this->deskripsi) >= 30,
            'provinsi' => filled($this->provinsi),
            'kota/kabupaten' => filled($this->kota_kabupaten),
            'alamat lengkap (minimal 10 karakter)' => Str::length((string) $this->alamat_lengkap) >= 10,
            'titik peta' => filled($this->latitude) && filled($this->longitude),
            'nomor WhatsApp yang sah' => NomorWhatsapp::sahTersimpan($this->kontak_bisnis),
            'NIB (nomor dan berkas harus lengkap)' => filled($this->nomor_nib) === filled($this->file_nib),
        ];

        return array_keys(array_filter($cek, fn ($ok) => ! $ok));
    }

    /** Akun pemilik disuspend atau sudah dihapus, sehingga usahanya tidak boleh ditampilkan. */
    public function pemilikTidakAktif(): bool
    {
        $pemilik = $this->alumniProfile?->user;

        return ! $pemilik || $pemilik->isSuspended();
    }

    public function bisaMenerimaPesanan(): bool
    {
        return $this->status_verifikasi === 'approved' && ! $this->pemilikTidakAktif();
    }

    /** Alasan produk dan voucher usaha ini hanya bisa dilihat, atau null jika boleh dikelola. */
    public function alasanKatalogTerkunci(): ?string
    {
        return match ($this->status_verifikasi) {
            'approved' => null,
            'pending' => 'Usaha ini sedang menunggu verifikasi admin DAK. Produk dan voucher bisa dikelola setelah usaha disetujui.',
            'rejected' => 'Usaha ini ditolak'.($this->alasan_penolakan ? ": {$this->alasan_penolakan}" : '').'. Perbaiki data usaha, lalu ajukan ulang.',
            'suspended' => 'Usaha ini disuspend'.($this->alasan_suspend ? ": {$this->alasan_suspend}" : '').'. Hubungi admin DAK.',
            default => 'Usaha ini masih draft. Lengkapi datanya, lalu ajukan verifikasi.',
        };
    }

    // ---------------------------------------------------------------- Relasi

    public function alumniProfile(): BelongsTo
    {
        return $this->belongsTo(AlumniProfile::class, 'alumni_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BusinessCategory::class, 'category_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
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
