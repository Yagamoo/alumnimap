<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterMasyarakatRequest;
use App\Models\Masyarakat;
use App\Models\User;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterMasyarakatController extends Controller
{
    public function create()
    {
        return view('auth.register-masyarakat', ['stat' => Statistik::ambil()]);
    }

    public function store(RegisterMasyarakatRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Masyarakat tidak perlu verifikasi DAK: langsung aktif.
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'masyarakat',
                'status_akun' => 'active',
                'status_verifikasi' => 'approved',
            ]);

            Masyarakat::create([
                'user_id' => $user->id,
                'nama' => $data['nama'],
                'no_telp' => $data['no_telp'] ?? null,
                'gender' => $data['gender'] ?? null,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Akun berhasil dibuat. Selamat datang di AlumniMap!');
    }
}
