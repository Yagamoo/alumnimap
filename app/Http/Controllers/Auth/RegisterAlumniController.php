<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterAlumniRequest;
use App\Models\User;
use App\Support\BerkasPrivat;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class RegisterAlumniController extends Controller
{
    public function create(): View
    {
        return view('auth.register-alumni', ['stat' => Statistik::ringkas()]);
    }

    public function store(RegisterAlumniRequest $request): RedirectResponse
    {
        // Disimpan terenkripsi di storage/app/private (tidak bisa diakses publik).
        $path = BerkasPrivat::simpan($request->file('ijazah'), 'ijazah');

        try {
            $user = DB::transaction(function () use ($request, $path) {
                $user = User::create([
                    'email' => $request->email,
                    'password' => $request->password, // di-hash oleh cast 'hashed'
                    'role' => 'alumni',
                    'status_akun' => 'pending',
                    'status_verifikasi' => 'pending',
                ]);

                $user->alumniProfile()->create([
                    'nim' => $request->nim,
                    'nama_lengkap' => $request->nama_lengkap,
                    'jenjang' => $request->jenjang,
                    'prodi' => $request->prodi,
                    'tahun_masuk' => $request->tahun_masuk,
                    'tahun_lulus' => $request->tahun_lulus,
                    'file_ijazah' => $path,
                    'no_wa' => $request->validated('no_wa'),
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

        return redirect()->route('peta')->with(
            'success',
            'Pendaftaran terkirim. Admin DAK akan memeriksa berkas Anda.'
        );
    }
}
