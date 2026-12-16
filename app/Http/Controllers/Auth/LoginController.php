<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login', ['stat' => Statistik::ringkas()]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        $pesan = 'Selamat datang kembali, '.$user->display_name.'!';

        if ($user->role === 'alumni' && $user->status_verifikasi === 'pending') {
            $pesan .= ' Akun Anda masih menunggu verifikasi ijazah oleh tim DAK.';
        }

        return redirect()->intended($user->dashboardUrl())->with('success', $pesan);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('info', 'Anda telah keluar dari AlumniMap.');
    }
}
