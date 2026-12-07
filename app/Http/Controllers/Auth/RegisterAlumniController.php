<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterAlumniRequest;
use App\Models\AlumniProfile;
use App\Models\User;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RegisterAlumniController extends Controller
{
    public function create()
    {
        $sekarang = now()->year;

        return view('auth.register-alumni', [
            'program' => config('amikom.program_studi'),
            'tahunMasuk' => range($sekarang, (int) config('amikom.tahun_awal')),
            'tahunLulus' => range($sekarang, (int) config('amikom.tahun_awal')),
            'stat' => Statistik::ambil(),
        ]);
    }

    public function store(RegisterAlumniRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Ijazah disimpan di disk privat (storage/app/private/private/ijazah), tidak bisa diakses publik.
        $path = $request->file('file_ijazah')->store('private/ijazah', 'local');

        try {
            $user = DB::transaction(function () use ($request, $data, $path) {
                $user = User::create([
                    'email' => $data['email'],
                    'password' => $data['password'], // di-hash oleh cast 'hashed'
                    'role' => 'alumni',
                    'status_akun' => 'pending',
                    'status_verifikasi' => 'pending',
                ]);

                AlumniProfile::create([
                    'user_id' => $user->id,
                    'nim' => $data['nim'],
                    'nama_lengkap' => $data['nama_lengkap'],
                    'jenjang' => $request->input('jenjang'),
                    'prodi' => $request->input('prodi'),
                    'tahun_masuk' => $data['tahun_masuk'],
                    'tahun_lulus' => $data['tahun_lulus'],
                    'file_ijazah' => $path,
                    'no_wa' => $data['no_wa'],
                    'status_verifikasi' => 'pending',
                    'agreed_at' => now(),
                ]);

                return $user;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', 'Pendaftaran berhasil dikirim. Tim DAK akan memverifikasi ijazah Anda maksimal 1×24 jam kerja.');
    }
}
