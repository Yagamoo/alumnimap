<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Notifikasi WhatsApp via Fonnte. Tanpa token = dilewati diam-diam. */
class Whatsapp
{
    public static function kirim(?string $nomor, string $pesan): void
    {
        $token = config('fonnte.token');
        if (! $token || ! $nomor) {
            return;
        }

        dispatch(function () use ($token, $nomor, $pesan) {
            try {
                Http::withHeaders(['Authorization' => $token])->timeout(10)
                    ->asForm()->post(config('fonnte.url'), [
                        'target' => $nomor,
                        'message' => $pesan,
                        'countryCode' => '62',
                    ]);
            } catch (\Throwable $e) {
                Log::warning('Fonnte gagal: '.$e->getMessage());
            }
        })->afterResponse();
    }

    public static function alumniDisetujui(string $nama, ?string $nomor): void
    {
        self::kirim($nomor, "Halo {$nama}, verifikasi alumni Anda di AlumniMap Amikom telah *disetujui*. Sekarang Anda dapat mendaftarkan usaha: ".url('/dashboard'));
    }

    public static function alumniDitolak(string $nama, ?string $nomor, string $alasan): void
    {
        self::kirim($nomor, "Halo {$nama}, verifikasi alumni Anda *ditolak*.\nAlasan: {$alasan}\nSilakan unggah ulang ijazah melalui dashboard: ".url('/dashboard'));
    }

    public static function usahaDisetujui(string $nama, string $usaha, ?string $nomor): void
    {
        self::kirim($nomor, "Halo {$nama}, usaha *{$usaha}* telah diverifikasi dan kini tampil di peta AlumniMap.");
    }

    public static function usahaDitolak(string $nama, string $usaha, ?string $nomor, string $alasan): void
    {
        self::kirim($nomor, "Halo {$nama}, usaha *{$usaha}* belum dapat disetujui.\nAlasan: {$alasan}\nSilakan perbaiki dan ajukan ulang melalui dashboard.");
    }

    public static function akunDisuspend(string $nama, ?string $nomor, string $alasan): void
    {
        self::kirim($nomor, "Halo {$nama}, akun/usaha Anda di AlumniMap disuspend.\nAlasan: {$alasan}\nHubungi admin DAK untuk informasi lebih lanjut.");
    }
}
