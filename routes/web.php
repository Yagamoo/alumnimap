<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterAlumniController;
use App\Http\Controllers\Auth\RegisterMasyarakatController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');

    Route::get('/daftar', fn () => redirect()->route('register.alumni'))->name('register');
    Route::get('/daftar/alumni', [RegisterAlumniController::class, 'create'])->name('register.alumni');
    Route::post('/daftar/alumni', [RegisterAlumniController::class, 'store'])->name('register.alumni.store');
    Route::get('/daftar/masyarakat', [RegisterMasyarakatController::class, 'create'])->name('register.masyarakat');
    Route::post('/daftar/masyarakat', [RegisterMasyarakatController::class, 'store'])->name('register.masyarakat.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', fn () => view('dashboard', [
        'user' => auth()->user()->load(['alumniProfile', 'masyarakat']),
    ]))->name('dashboard');
});

/*
| Halaman yang belum dibangun di Sprint 1. Rute sudah diberi nama supaya tautan di
| landing/footer tidak putus; ganti closure ini dengan controller di sprint berikutnya.
*/
$segera = fn (string $judul) => fn () => view('placeholder', ['judul' => $judul]);

Route::get('/peta', $segera('Peta Digital Interaktif'))->name('peta');
Route::get('/forum-b2b', $segera('Forum Kolaborasi B2B'))->name('forum');
Route::get('/usaha/{id}', $segera('Profil Usaha'))->whereNumber('id')->name('usaha.show');
Route::get('/lupa-sandi', $segera('Atur Ulang Kata Sandi'))->name('password.request');
Route::get('/syarat-ketentuan', $segera('Syarat & Ketentuan'))->name('syarat');
Route::get('/kebijakan-privasi', $segera('Kebijakan Privasi'))->name('privasi');
Route::get('/bantuan', $segera('Pusat Bantuan & FAQ'))->name('bantuan');
