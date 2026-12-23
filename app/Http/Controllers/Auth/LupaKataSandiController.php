<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AturUlangKataSandiRequest;
use App\Http\Requests\Auth\LupaKataSandiRequest;
use App\Support\ResetKataSandi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LupaKataSandiController extends Controller
{
    /** Batas per alamat IP, dihitung terpisah untuk meminta tautan dan menyimpan kata sandi. */
    private const MAKS_PER_IP = 10;

    private const DETIK_IP = 15 * 60;

    public function create(): View
    {
        return view('auth.lupa-kata-sandi');
    }

    public function store(LupaKataSandiRequest $request): RedirectResponse
    {
        if ($menit = $this->menitTunggu("reset-minta:{$request->ip()}")) {
            throw ValidationException::withMessages(['email' => "Terlalu banyak permintaan. Coba lagi dalam {$menit} menit."]);
        }

        // Akun baru dicari setelah respons terkirim, jadi lama jawabannya sama untuk semua email.
        $email = $request->validated('email');
        defer(fn () => ResetKataSandi::kirimTautan($email), always: true);

        return redirect()->route('password.request')->with('terkirim', true);
    }

    public function edit(): View
    {
        return view('auth.atur-ulang-kata-sandi', ['email' => '', 'token' => '', 'gagal' => false]);
    }

    public function update(AturUlangKataSandiRequest $request): RedirectResponse|Response
    {
        if ($menit = $this->menitTunggu("reset-simpan:{$request->ip()}")) {
            $validator = Validator::make([], []);
            $validator->errors()->add('password', "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit.");

            return $request->tampilkanLagi($validator, 429);
        }

        if (! ResetKataSandi::simpan($request->input('email'), $request->input('token'), $request->validated('password'))) {
            return response()->view('auth.atur-ulang-kata-sandi', ['email' => '', 'token' => '', 'gagal' => true], 422);
        }

        // Browser ini mungkin sedang masuk. Pengguna harus masuk lagi dengan kata sandi baru.
        if (Auth::check()) {
            Auth::logoutCurrentDevice();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }

    /** Mencatat satu permintaan. Mengembalikan sisa menit jika batasnya sudah habis. */
    private function menitTunggu(string $kunci): ?int
    {
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PER_IP)) {
            return max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60));
        }
        RateLimiter::hit($kunci, self::DETIK_IP);

        return null;
    }
}
