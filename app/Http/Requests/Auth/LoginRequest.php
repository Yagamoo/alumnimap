<?php

namespace App\Http\Requests\Auth;

use App\Models\AlumniProfile;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAKS_GAGAL = 5;

    private const DETIK_KUNCI = 15 * 60;

    /** Kegagalan berurutan diingat selama satu hari jika tidak ada login yang berhasil. */
    private const DETIK_INGAT_GAGAL = 24 * 60 * 60;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required' => 'NIM atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    /**
     * Login dengan satu input: email (users.email) atau NIM (alumni_profiles.nim).
     * Masyarakat hanya bisa login dengan email karena tidak punya NIM.
     */
    public function authenticate(): void
    {
        $login = Str::lower(trim((string) $this->input('login')));

        $akun = filter_var($login, FILTER_VALIDATE_EMAIL)
            ? User::where('email', $login)->first()
            : AlumniProfile::where('nim', $login)->with('user')->first()?->user;

        // Satu hitungan per akun, baik lewat email maupun NIM. Akun yang tidak terdaftar
        // diperlakukan sama supaya pesannya tidak membocorkan keberadaan akun.
        $kunci = $akun ? self::kunciAkun($akun) : 'login:'.sha1("input:{$login}");

        $this->pastikanTidakTerkunci($kunci);

        if (! Auth::attempt(['email' => $akun?->email ?? $login, 'password' => $this->input('password')], $this->boolean('remember'))) {
            $this->catatGagal($kunci);

            throw ValidationException::withMessages([
                'login' => 'NIM/email atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear("{$kunci}:gagal");

        // Akun yang dinonaktifkan tidak boleh masuk. Akun pending tetap boleh masuk.
        if (Auth::user()->status_akun === 'suspended') {
            Auth::logout();

            throw ValidationException::withMessages([
                'login' => 'Akun Anda dinonaktifkan. Silakan hubungi tim pengelola AlumniMap.',
            ]);
        }
    }

    /** Dipakai setelah kata sandi diatur ulang. */
    public static function bukaKunci(User $user): void
    {
        RateLimiter::clear(self::kunciAkun($user).':gagal');
        RateLimiter::clear(self::kunciAkun($user).':terkunci');
    }

    private static function kunciAkun(User $user): string
    {
        return 'login:'.sha1("akun:{$user->id}");
    }

    /** Kegagalan kelima mengunci akun selama 15 menit, dihitung sejak kegagalan itu. */
    private function catatGagal(string $kunci): void
    {
        if (RateLimiter::hit("{$kunci}:gagal", self::DETIK_INGAT_GAGAL) < self::MAKS_GAGAL) {
            return;
        }

        RateLimiter::clear("{$kunci}:gagal");
        RateLimiter::hit("{$kunci}:terkunci", self::DETIK_KUNCI);
        event(new Lockout($this));

        $this->pastikanTidakTerkunci($kunci);
    }

    private function pastikanTidakTerkunci(string $kunci): void
    {
        if (! RateLimiter::tooManyAttempts("{$kunci}:terkunci", 1)) {
            return;
        }

        $menit = max(1, (int) ceil(RateLimiter::availableIn("{$kunci}:terkunci") / 60));

        throw ValidationException::withMessages([
            'login' => "Terlalu banyak percobaan masuk. Coba lagi dalam {$menit} menit.",
        ]);
    }
}
