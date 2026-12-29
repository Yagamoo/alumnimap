<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterMasyarakatRequest;
use App\Models\User;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterMasyarakatController extends Controller
{
    public function create(): View
    {
        return view('auth.register-masyarakat', ['stat' => Statistik::ringkas()]);
    }

    public function store(RegisterMasyarakatRequest $request): RedirectResponse
    {
        // Masyarakat tidak butuh verifikasi DAK: langsung aktif (mengikuti data Budi di UserSeeder).
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'email' => $request->email,
                'password' => $request->password,
                'role' => 'masyarakat',
                'status_akun' => 'active',
                'status_verifikasi' => 'approved',
            ]);

            $user->masyarakat()->create([
                'nama' => $request->nama,
                'no_telp' => $request->validated('no_telp'),
                'gender' => $request->gender,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('peta')->with('success', 'Akun berhasil dibuat. Selamat datang di AlumniMap, '.$request->nama.'!');
    }
}
