<?php

namespace App\Support;

use App\Http\Requests\Auth\LoginRequest;
use App\Mail\KataSandiDiubah;
use App\Mail\TautanKataSandi;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Throwable;

/** Lupa kata sandi. Hasilnya tidak pernah membedakan email yang terdaftar dan yang tidak. */
class ResetKataSandi
{
    private const JEDA_DETIK = 60;

    /** Lama jawaban saat gagal, supaya pemeriksaan token tidak membocorkan email mana yang punya token. */
    private const LAMA_GAGAL_MIKRODETIK = 1_000_000;

    /** Panggil setelah respons terkirim. Tidak pernah melempar galat. */
    public static function kirimTautan(string $email): void
    {
        $token = null;
        try {
            $user = Password::getUser(self::kredensial($email));
            if (! $user || ! Cache::add("reset-kata-sandi:{$user->id}", true, self::JEDA_DETIK)) {
                return;
            }
            $token = Password::createToken($user); // token lama ikut terhapus

            // Alamatnya dari database, bukan dari isian: pencocokan MySQL menganggap "é" sama dengan "e".
            // Token ditaruh setelah "#" supaya tidak pernah dikirim ke server, jadi tidak masuk log akses atau sesi.
            self::kirim($user, new TautanKataSandi(self::alamat('password.reset').'#'.http_build_query(['email' => $user->email, 'token' => $token])), $token);
        } catch (Throwable $e) {
            self::catatGalat($e, null, $token);
        }
    }

    /** Mengembalikan false untuk semua sebab gagal: token salah, kedaluwarsa, sudah dipakai, atau akunnya tidak aktif. */
    public static function simpan(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $sandi): bool
    {
        $user = app(Timebox::class)->call(function (Timebox $kotak) use ($email, $token, $sandi) {
            $user = DB::transaction(function () use ($email, $token, $sandi) {
                // Baris akun dikunci sebagai pembacaan pertama. Permintaan kedua menunggu di sini, lalu melihat tokennya sudah hilang.
                $user = User::where('email', $email)->lockForUpdate()->first();
                $hasil = Password::reset([...self::kredensial($email), 'token' => $token, 'password' => $sandi], function (User $u, #[\SensitiveParameter] string $sandi) {
                    $u->forceFill(['password' => $sandi, 'remember_token' => Str::random(60)])->save();
                    DB::table(config('session.table', 'sessions'))->where('user_id', $u->id)->delete();
                });

                return $hasil === Password::PASSWORD_RESET ? $user : null;
            });
            if ($user) {
                $kotak->returnEarly();
            }

            return $user;
        }, self::LAMA_GAGAL_MIKRODETIK);

        if (! $user) {
            return false;
        }
        LoginRequest::bukaKunci($user);
        defer(fn () => self::kirim($user, new KataSandiDiubah(now()->translatedFormat('j F Y, H.i').' WIB', self::alamat('password.request'))), always: true);

        return true;
    }

    /** Akun yang dihapus sudah disaring SoftDeletes. */
    private static function kredensial(string $email): array
    {
        return ['email' => $email, 'aktif' => fn ($q) => $q->where('status_akun', '!=', 'suspended')];
    }

    /** Selalu dari APP_URL, bukan dari header Host. */
    private static function alamat(string $rute): string
    {
        return rtrim(config('app.url'), '/').route($rute, absolute: false);
    }

    private static function kirim(User $user, Mailable $isi, #[\SensitiveParameter] ?string $token = null): void
    {
        try {
            Mail::to($user->email)->send($isi);
        } catch (Throwable $e) {
            self::catatGalat($e, $user, $token);
        }
    }

    private static function catatGalat(Throwable $e, ?User $user, #[\SensitiveParameter] ?string $token): void
    {
        Log::error('Email kata sandi gagal dikirim.', [
            'user_id' => $user?->id, 'galat' => $e::class,
            'pesan' => $token ? str_replace($token, '[disembunyikan]', $e->getMessage()) : $e->getMessage(),
        ]);
    }
}
