<?php

namespace App\Support;

use App\Exceptions\AksiPencairanDitolak;
use App\Exceptions\PencairanPerluKonfirmasi;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PencairanDana;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Semua perubahan pencairan dana: diajukan -> diproses -> ditransfer, atau ditolak, atau dibatalkan.
 * Aplikasi hanya mencatat; uangnya ditransfer admin lewat bank.
 */
class AlurPencairan
{
    /**
     * @param  array{jumlah: int, nama_bank: string, nomor_rekening: string, nama_pemilik: string}  $data
     *
     * @throws AksiPencairanDitolak
     */
    public static function ajukan(Business $usaha, User $pengaju, array $data): PencairanDana
    {
        return self::terkunci($usaha, $pengaju, function (Business $usaha) use ($pengaju, $data) {
            self::pastikanPemilik($usaha, $pengaju);
            if (self::disuspend($usaha)) {
                throw new AksiPencairanDitolak('Usaha atau akun Anda sedang disuspend, jadi belum bisa mengajukan pencairan.');
            }
            if (! preg_match('/^\d+$/D', $data['nomor_rekening'])) {
                throw new AksiPencairanDitolak('Nomor rekening hanya boleh berisi angka.');
            }
            if (PencairanDana::where('business_id', $usaha->id)->whereIn('status', PencairanDana::AKTIF)->exists()) {
                throw new AksiPencairanDitolak('Usaha ini masih ada pengajuan pencairan yang belum selesai.');
            }
            self::periksaJumlah($data['jumlah'], SaldoUsaha::hitung($usaha->id)->tersedia);

            $p = PencairanDana::create([
                'business_id' => $usaha->id, 'diajukan_oleh' => $pengaju->id, 'jumlah' => $data['jumlah'],
                'nama_bank' => $data['nama_bank'], 'nomor_rekening' => $data['nomor_rekening'], 'nama_pemilik' => $data['nama_pemilik'],
                'status' => 'diajukan', 'diajukan_at' => now(),
            ]);
            self::kabarkan($p, $usaha);

            return $p;
        });
    }

    /** @throws AksiPencairanDitolak */
    public static function batalkan(PencairanDana $pencairan, User $penjual): void
    {
        self::ubah($pencairan, $penjual, ['diajukan'], 'dibatalkan', function (PencairanDana $p, Business $usaha) use ($penjual) {
            self::pastikanPemilik($usaha, $penjual);

            return [];
        });
    }

    /** @throws AksiPencairanDitolak */
    public static function proses(PencairanDana $pencairan, User $admin): void
    {
        self::pastikanAdmin($admin);
        self::ubah($pencairan, $admin, ['diajukan'], 'diproses', function (PencairanDana $p, Business $usaha) use ($admin) {
            if ($p->nomorTerbaca() === null) {
                throw new AksiPencairanDitolak('Nomor rekening tidak bisa dibaca, jadi pengajuan ini hanya bisa ditolak.');
            }
            if ($peringatan = self::peringatan($usaha, SaldoUsaha::hitung($usaha->id))) {
                throw new AksiPencairanDitolak(implode(' ', $peringatan).' Pengajuan ini belum bisa diproses.');
            }

            return ['diproses_oleh' => $admin->id];
        });
    }

    /**
     * Penolakan mengembalikan saldo. Jika sudah diproses, admin harus menyatakan uangnya belum ditransfer,
     * supaya uang yang sama tidak ditarik dua kali.
     *
     * @throws AksiPencairanDitolak
     */
    public static function tolak(PencairanDana $pencairan, User $admin, string $alasan, bool $belumTransfer = false): void
    {
        self::pastikanAdmin($admin);
        if (trim($alasan) === '') {
            throw new AksiPencairanDitolak('Alasan penolakan wajib diisi.');
        }
        self::ubah($pencairan, $admin, ['diajukan', 'diproses'], 'ditolak', function (PencairanDana $p) use ($admin, $alasan, $belumTransfer) {
            if ($p->status === 'diproses' && ! $belumTransfer) {
                throw new AksiPencairanDitolak('Pencairan ini sudah diproses. Konfirmasi dulu bahwa uangnya belum ditransfer.');
            }

            return ['diselesaikan_oleh' => $admin->id, 'alasan_penolakan' => self::tanpaNomor($p, trim($alasan))];
        });
    }

    /**
     * Catat transfer yang sudah dilakukan. Saldo turun atau suspend tidak memblokir, karena uangnya mungkin sudah
     * dikirim, tetapi admin harus mengonfirmasinya.
     *
     * @param  array{tanggal_transfer: string, nomor_referensi: string, bukti_transfer?: ?string, catatan_admin?: ?string}  $data
     *
     * @throws PencairanPerluKonfirmasi|AksiPencairanDitolak
     */
    public static function catatTransfer(PencairanDana $pencairan, User $admin, array $data, bool $konfirmasi = false): void
    {
        self::pastikanAdmin($admin);
        if (trim($data['nomor_referensi']) === '') {
            throw new AksiPencairanDitolak('Nomor referensi transfer wajib diisi.');
        }
        self::ubah($pencairan, $admin, ['diproses'], 'ditransfer', function (PencairanDana $p, Business $usaha) use ($admin, $data, $konfirmasi) {
            $tanggal = Carbon::parse($data['tanggal_transfer'])->startOfDay();
            if ($tanggal->isFuture() || $tanggal->lt($p->diajukan_at->copy()->startOfDay())) {
                throw new AksiPencairanDitolak('Tanggal transfer tidak boleh di masa depan atau sebelum tanggal pengajuan.');
            }
            if (self::sepertiRekening($p, $data['nomor_referensi'])) {
                throw new AksiPencairanDitolak('Isi nomor referensi dari bukti transfer, bukan nomor rekening tujuan.');
            }
            if (! $konfirmasi && $peringatan = self::peringatan($usaha, SaldoUsaha::hitung($usaha->id))) {
                throw new PencairanPerluKonfirmasi(implode(' ', $peringatan).' Konfirmasi dulu jika uangnya memang sudah ditransfer.');
            }

            return [
                'diselesaikan_oleh' => $admin->id, 'tanggal_transfer' => $tanggal, 'nomor_referensi' => trim($data['nomor_referensi']),
                'bukti_transfer' => $data['bukti_transfer'] ?? null, 'catatan_admin' => isset($data['catatan_admin']) ? self::tanpaNomor($p, $data['catatan_admin']) : null,
            ];
        });
    }

    /**
     * Keadaan yang perlu diketahui admin sebelum memproses atau mencatat transfer. Pengajuan yang aktif sudah ikut
     * mengurangi saldo, jadi saldo negatif berarti dananya tidak cukup.
     *
     * @return string[]
     */
    public static function peringatan(Business $usaha, SaldoUsaha $saldo): array
    {
        return array_values(array_filter([
            self::disuspend($usaha) ? 'Usaha atau akun pemiliknya sedang disuspend.' : null,
            $saldo->tersedia < 0 ? 'Saldo usaha kurang '.Rupiah::format(-$saldo->tersedia).' untuk pencairan ini.' : null,
        ]));
    }

    private static function periksaJumlah(int $jumlah, int $tersedia): void
    {
        $minimal = config('pencairan.minimal');
        $tolak = match (true) {
            $tersedia < 0 => 'Saldo usaha sedang negatif '.Rupiah::format(-$tersedia).', jadi belum bisa mengajukan pencairan.',
            $tersedia === 0 => 'Belum ada saldo yang bisa dicairkan.',
            $jumlah < 1 => 'Jumlah pencairan harus lebih dari nol.',
            $jumlah > $tersedia => 'Jumlah melebihi saldo tersedia, yaitu '.Rupiah::format($tersedia).'.',
            $jumlah < $minimal && $jumlah !== $tersedia => 'Pencairan minimal '.Rupiah::format($minimal).', kecuali Anda menarik seluruh saldo.',
            default => null,
        };
        if ($tolak) {
            throw new AksiPencairanDitolak($tolak);
        }
    }

    /**
     * @param  string[]  $dari  status yang boleh berubah menjadi $ke
     * @param  callable(PencairanDana, Business): array  $isi  pemeriksaan terakhir, mengembalikan kolom tambahan
     */
    private static function ubah(PencairanDana $pencairan, User $pelaku, array $dari, string $ke, callable $isi): void
    {
        self::terkunci($pencairan->business, $pelaku, function (Business $usaha) use ($pencairan, $dari, $ke, $isi) {
            $p = PencairanDana::lockForUpdate()->findOrFail($pencairan->id);
            if (! in_array($p->status, $dari, true)) {
                throw new AksiPencairanDitolak('Pencairan ini sudah berstatus '.PencairanDana::STATUS[$p->status].', jadi tindakan ini tidak bisa dilakukan.');
            }
            $p->update([...$isi($p, $usaha), 'status' => $ke, "{$ke}_at" => now()]);
            self::kabarkan($p, $usaha);
        });
        $pencairan->refresh();
    }

    /** Audit log ikut dalam transaksi. Notifikasi dikirim sesudahnya, dan kegagalannya tidak membatalkan apa pun. */
    private static function kabarkan(PencairanDana $p, Business $usaha): void
    {
        $ini = 'pencairan '.Rupiah::format($p->jumlah)." untuk usaha {$usaha->nama_usaha}";
        [$aksi, $catatan] = match ($p->status) {
            'diajukan' => ['ajukan', "Mengajukan {$ini}"],
            'dibatalkan' => ['batalkan', "Membatalkan {$ini}"],
            'diproses' => ['proses', "Memproses {$ini}"],
            'ditransfer' => ['transfer', "Mencatat transfer {$ini} tanggal {$p->tanggal_transfer->toDateString()}"],
            'ditolak' => ['tolak', "Menolak {$ini}: {$p->alasan_penolakan}"],
        };
        AuditLog::catat("pencairan.{$aksi}", $p, $catatan);

        match ($p->status) {
            'diajukan' => Pemberitahuan::pencairanKeAdmin($p, 'Pengajuan pencairan dana', ucfirst($ini).' menunggu diperiksa.'),
            'dibatalkan' => Pemberitahuan::pencairanKeAdmin($p, 'Pengajuan pencairan dibatalkan', "Penjual membatalkan {$ini}. Jangan ditransfer."),
            'diproses' => Pemberitahuan::pencairanKePenjual($p, 'Pencairan dana diproses', ucfirst($ini).' sedang diproses admin.'),
            'ditransfer' => Pemberitahuan::pencairanKePenjual($p, 'Dana sudah ditransfer', ucfirst($ini).' sudah ditransfer. Nomor referensinya ada di halaman Pencairan Dana.'),
            'ditolak' => Pemberitahuan::pencairanKePenjual($p, 'Pencairan dana ditolak', ucfirst($ini)." ditolak. Alasan: {$p->alasan_penolakan}"),
        };
    }

    /**
     * Admin bisa saja mengetik nomor rekening di alasan atau catatan. Nomor itu disamarkan sebelum disimpan, jadi tidak
     * ikut tampil di riwayat, notifikasi, WhatsApp, atau audit log.
     */
    private static function tanpaNomor(PencairanDana $p, string $teks): string
    {
        $nomor = $p->nomorTerbaca();
        $pola = $nomor === null || ltrim($nomor, '0') === ''
            ? '\d(?:[\s.\-]*\d){4,}' // nomornya tidak diketahui, jadi samarkan semua deretan angka panjang
            : '[0\s.\-]*'.implode('[\s.\-]*', str_split(ltrim($nomor, '0')));

        return trim(preg_replace("/{$pola}/", ' [nomor disamarkan]', $teks));
    }

    /** Nomor pendek hanya dianggap sama jika persis, supaya nomor referensi yang sah tidak ikut ditolak. */
    private static function sepertiRekening(PencairanDana $p, string $referensi): bool
    {
        $nomor = ltrim((string) $p->nomorTerbaca(), '0');
        $angka = preg_replace('/\D+/', '', $referensi);

        return $nomor !== '' && (ltrim($angka, '0') === $nomor || (strlen($nomor) >= 8 && str_contains($angka, $nomor)));
    }

    /**
     * Kunci akun, lalu usaha, sama dengan urutan hapus akun. Baris pesanan sengaja tidak dikunci: webhook mengunci
     * pesanan lalu usaha, jadi urutan sebaliknya bisa saling menunggu. Pembacaan biasa baru dimulai setelah usaha
     * terkunci, supaya saldo di MySQL (REPEATABLE READ) tidak dihitung dari data basi.
     */
    private static function terkunci(Business $usaha, User $pelaku, callable $kerja): mixed
    {
        $akun = array_unique(array_filter([$usaha->alumniProfile?->user_id, $pelaku->id]));

        return DB::transaction(function () use ($usaha, $akun, $kerja) {
            User::withTrashed()->whereIn('id', $akun)->orderBy('id')->sharedLock()->get();

            return $kerja(Business::withTrashed()->lockForUpdate()->findOrFail($usaha->id));
        }, 5);
    }

    public static function disuspend(Business $usaha): bool
    {
        return $usaha->trashed() || $usaha->status_verifikasi === 'suspended' || $usaha->pemilikTidakAktif();
    }

    private static function pastikanPemilik(Business $usaha, User $user): void
    {
        if ($usaha->alumniProfile?->user_id !== $user->id) {
            throw new AksiPencairanDitolak('Hanya pemilik usaha yang bisa melakukan ini.');
        }
    }

    private static function pastikanAdmin(User $user): void
    {
        if (! $user->isAdmin()) {
            throw new AksiPencairanDitolak('Hanya admin yang bisa melakukan ini.');
        }
    }
}
