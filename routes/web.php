<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaKataSandiController;
use App\Http\Controllers\Auth\RegisterAlumniController;
use App\Http\Controllers\Auth\RegisterMasyarakatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\PetaController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\ProdukPublikController;
use App\Http\Controllers\UsahaPublikController;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\TanpaJejak;
use App\Http\Middleware\TuntaskanRespons;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Halaman pertama adalah peta (SRS 4.3.1 dan 4.4.1).
Route::get('/', [PetaController::class, 'index'])->name('peta');
Route::get('/beranda', LandingController::class)->name('beranda');
Route::get('/peta', fn (Request $request) => redirect()->route('peta', $request->query())); // tautan lama

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [LoginController::class, 'create'])->name('login');
    Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');

    Route::get('/lupa-kata-sandi', [LupaKataSandiController::class, 'create'])->name('password.request');
    Route::post('/lupa-kata-sandi', [LupaKataSandiController::class, 'store'])->middleware(TuntaskanRespons::class)->name('password.email');

    Route::redirect('/daftar', '/daftar/alumni')->name('register');
    Route::get('/daftar/alumni', [RegisterAlumniController::class, 'create'])->name('register.alumni');
    Route::post('/daftar/alumni', [RegisterAlumniController::class, 'store'])->name('register.alumni.store');
    Route::get('/daftar/masyarakat', [RegisterMasyarakatController::class, 'create'])->name('register.masyarakat');
    Route::post('/daftar/masyarakat', [RegisterMasyarakatController::class, 'store'])->name('register.masyarakat.store');
});

// Bisa dibuka walau sedang masuk, supaya tautan dari email tidak diarahkan ke dashboard.
Route::middleware(TanpaJejak::class)->group(function () {
    Route::get('/atur-ulang-kata-sandi', [LupaKataSandiController::class, 'edit'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [LupaKataSandiController::class, 'update'])->middleware(TuntaskanRespons::class)->name('password.update');
});

Route::post('/keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---------------------------------------------------------------- Publik: peta & detail usaha
Route::get('/peta/data', [PetaController::class, 'data'])->name('peta.data');
Route::get('/direktori', [PetaController::class, 'direktori'])->name('direktori');
Route::get('/usaha/{business}/{slug?}', [UsahaPublikController::class, 'show'])
    ->whereNumber('business')->name('usaha.show');
Route::get('/produk/{product}/{slug?}', [ProdukPublikController::class, 'show'])
    ->whereNumber('product')->name('produk.show');
Route::post('/usaha/{business}/interaksi', [UsahaPublikController::class, 'interaksi'])
    ->whereNumber('business')->middleware('throttle:60,1,interaksi')->block(5, 5)->name('usaha.interaksi');

// Halaman statis
Route::view('/syarat-ketentuan', 'statis.syarat')->name('syarat');
Route::view('/kebijakan-privasi', 'statis.privasi')->name('privasi');
Route::view('/bantuan', 'statis.bantuan')->name('bantuan');

// Webhook Midtrans. Dikecualikan dari CSRF di bootstrap/app.php dan diamankan dengan signature.
Route::post('/midtrans/notifikasi', MidtransController::class)->name('midtrans.notifikasi');

Route::middleware(['auth', EnsureAccountActive::class])->group(function () {
    Route::post('/usaha/{business}/ulasan', [UsahaPublikController::class, 'ulasan'])
        ->whereNumber('business')->middleware('throttle:6,1')->name('usaha.ulasan');
    Route::post('/usaha/{business}/laporan', [UsahaPublikController::class, 'laporan'])
        ->whereNumber('business')->middleware('throttle:4,1')->name('usaha.laporan');

    // ------------------------------------------------------------ Belanja (masyarakat dan alumni)
    Route::middleware(EnsureRole::class.':masyarakat,alumni')->group(function () {
        Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
        Route::post('/keranjang/{product}', [KeranjangController::class, 'tambah'])->whereNumber('product')->name('keranjang.tambah');
        Route::patch('/keranjang/{item}', [KeranjangController::class, 'ubah'])->whereNumber('item')->name('keranjang.ubah');
        Route::delete('/keranjang/{item}', [KeranjangController::class, 'hapus'])->whereNumber('item')->name('keranjang.hapus');
        Route::delete('/keranjang', [KeranjangController::class, 'kosongkan'])->name('keranjang.kosongkan');

        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout');
        Route::post('/checkout/voucher', [CheckoutController::class, 'hitung'])->name('checkout.hitung');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{order:order_number}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::post('/pesanan/{order:order_number}/batalkan', [PesananController::class, 'batalkan'])->name('pesanan.batalkan');
        Route::middleware('throttle:20,1')->group(function () {
            Route::post('/pesanan/{order:order_number}/bayar', [PesananController::class, 'bayar'])->name('pesanan.bayar');
            Route::post('/pesanan/{order:order_number}/cek-status', [PesananController::class, 'cekStatus'])->name('pesanan.cek-status');
        });
    });

    // ------------------------------------------------------------ Forum B2B: semua akun membaca, alumni terverifikasi menulis
    Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
    Route::get('/forum/tulis', [ForumController::class, 'create'])->name('forum.create');
    Route::post('/forum', [ForumController::class, 'store'])->name('forum.store');
    Route::get('/forum/{forum}', [ForumController::class, 'show'])->whereNumber('forum')->name('forum.show');
    Route::get('/forum/{forum}/ubah', [ForumController::class, 'edit'])->whereNumber('forum')->name('forum.edit');
    Route::put('/forum/{forum}', [ForumController::class, 'update'])->whereNumber('forum')->name('forum.update');
    Route::post('/forum/{forum}/status', [ForumController::class, 'status'])->whereNumber('forum')->name('forum.status');
    Route::delete('/forum/{forum}', [ForumController::class, 'destroy'])->whereNumber('forum')->name('forum.destroy');

    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::get('/notifikasi/{notifikasi}', [NotifikasiController::class, 'buka'])->whereNumber('notifikasi')->name('notifikasi.buka');

    // Arahkan ke dashboard sesuai peran
    Route::get('/dashboard', fn () => redirect(auth()->user()->dashboardUrl()))->name('dashboard');
    Route::get('/usaha-baru', fn () => auth()->user()->role === 'alumni'
        ? redirect()->route('portal.usaha.create')
        : redirect()->route('peta')->with('info', 'Hanya alumni yang dapat mendaftarkan usaha.'))->name('usaha.create');

    // ------------------------------------------------------------ Portal alumni
    Route::prefix('portal')->name('portal.')->middleware(EnsureRole::class.':alumni')->group(function () {
        Route::get('/', Portal\DashboardController::class)->name('dashboard');
        Route::get('/statistik', Portal\StatistikController::class)->name('statistik');
        Route::get('/verifikasi-ulang', [Portal\VerifikasiUlangController::class, 'create'])->name('verifikasi-ulang');
        Route::post('/verifikasi-ulang', [Portal\VerifikasiUlangController::class, 'store'])->name('verifikasi-ulang.store');

        Route::get('/usaha', [Portal\UsahaController::class, 'index'])->name('usaha.index');
        Route::get('/usaha/tambah', [Portal\UsahaController::class, 'create'])->name('usaha.create');
        Route::post('/usaha', [Portal\UsahaController::class, 'store'])->name('usaha.store');
        Route::get('/usaha/{business}/ubah', [Portal\UsahaController::class, 'edit'])->whereNumber('business')->name('usaha.edit');
        Route::put('/usaha/{business}', [Portal\UsahaController::class, 'update'])->whereNumber('business')->name('usaha.update');
        Route::post('/usaha/{business}/ajukan', [Portal\UsahaController::class, 'ajukan'])->whereNumber('business')->name('usaha.ajukan');
        Route::delete('/usaha/{business}', [Portal\UsahaController::class, 'destroy'])->whereNumber('business')->name('usaha.destroy');
        Route::get('/usaha/{business}/nib', [Portal\UsahaController::class, 'nib'])->whereNumber('business')->name('usaha.nib');

        Route::get('/produk', [Portal\ProdukController::class, 'index'])->name('produk.index');
        Route::get('/usaha/{business}/produk/tambah', [Portal\ProdukController::class, 'create'])->whereNumber('business')->name('produk.create');
        Route::post('/usaha/{business}/produk', [Portal\ProdukController::class, 'store'])->whereNumber('business')->name('produk.store');
        Route::get('/produk/{product}/ubah', [Portal\ProdukController::class, 'edit'])->whereNumber('product')->name('produk.edit');
        Route::put('/produk/{product}', [Portal\ProdukController::class, 'update'])->whereNumber('product')->name('produk.update');
        Route::post('/produk/{product}/status', [Portal\ProdukController::class, 'status'])->whereNumber('product')->name('produk.status');
        Route::delete('/produk/{product}', [Portal\ProdukController::class, 'destroy'])->whereNumber('product')->name('produk.destroy');
        Route::delete('/produk/{product}/foto/{foto}', [Portal\ProdukController::class, 'hapusFoto'])->whereNumber(['product', 'foto'])->name('produk.foto.destroy');

        Route::get('/pesanan', [Portal\PesananMasukController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{order:order_number}', [Portal\PesananMasukController::class, 'show'])->name('pesanan.show');
        Route::post('/pesanan/{order:order_number}/status', [Portal\PesananMasukController::class, 'status'])->name('pesanan.status');
        Route::post('/pesanan/{order:order_number}/ajukan-batal', [Portal\PesananMasukController::class, 'ajukanBatal'])->name('pesanan.ajukan-batal');

        Route::get('/pencairan', [Portal\PencairanController::class, 'index'])->name('pencairan.index');
        Route::post('/usaha/{business}/pencairan', [Portal\PencairanController::class, 'store'])->whereNumber('business')->name('pencairan.store');
        Route::post('/pencairan/{pencairan}/batalkan', [Portal\PencairanController::class, 'batalkan'])->whereNumber('pencairan')->name('pencairan.batalkan');
        Route::get('/pencairan/{pencairan}/bukti', [Portal\PencairanController::class, 'bukti'])->whereNumber('pencairan')->name('pencairan.bukti');

        Route::get('/voucher', [Portal\VoucherController::class, 'index'])->name('voucher.index');
        Route::get('/usaha/{business}/voucher/tambah', [Portal\VoucherController::class, 'create'])->whereNumber('business')->name('voucher.create');
        Route::post('/usaha/{business}/voucher', [Portal\VoucherController::class, 'store'])->whereNumber('business')->name('voucher.store');
        Route::get('/voucher/{voucher}/ubah', [Portal\VoucherController::class, 'edit'])->whereNumber('voucher')->name('voucher.edit');
        Route::put('/voucher/{voucher}', [Portal\VoucherController::class, 'update'])->whereNumber('voucher')->name('voucher.update');
        Route::post('/voucher/{voucher}/status', [Portal\VoucherController::class, 'status'])->whereNumber('voucher')->name('voucher.status');
        Route::delete('/voucher/{voucher}', [Portal\VoucherController::class, 'destroy'])->whereNumber('voucher')->name('voucher.destroy');
    });

    // ------------------------------------------------------------ Admin DAK
    Route::prefix('admin')->name('admin.')->middleware(EnsureRole::class.':admin')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/alumni', [Admin\VerifikasiAlumniController::class, 'index'])->name('alumni.index');
        Route::get('/alumni/{profile}/ijazah', [Admin\VerifikasiAlumniController::class, 'ijazah'])->whereNumber('profile')->name('alumni.ijazah');
        Route::post('/alumni/{profile}/setujui', [Admin\VerifikasiAlumniController::class, 'setujui'])->whereNumber('profile')->name('alumni.setujui');
        Route::post('/alumni/{profile}/tolak', [Admin\VerifikasiAlumniController::class, 'tolak'])->whereNumber('profile')->name('alumni.tolak');
        Route::post('/alumni/massal', [Admin\VerifikasiAlumniController::class, 'massal'])->name('alumni.massal');

        Route::get('/usaha', [Admin\VerifikasiUsahaController::class, 'index'])->name('usaha.index');
        Route::get('/usaha/{business}/nib', [Admin\VerifikasiUsahaController::class, 'nib'])->whereNumber('business')->name('usaha.nib');
        Route::post('/usaha/{business}/setujui', [Admin\VerifikasiUsahaController::class, 'setujui'])->whereNumber('business')->name('usaha.setujui');
        Route::post('/usaha/{business}/tolak', [Admin\VerifikasiUsahaController::class, 'tolak'])->whereNumber('business')->name('usaha.tolak');
        Route::post('/usaha/massal', [Admin\VerifikasiUsahaController::class, 'massal'])->name('usaha.massal');

        Route::get('/data', [Admin\ManajemenDataController::class, 'index'])->name('data.index');
        Route::post('/data/akun/{user}/suspend', [Admin\ManajemenDataController::class, 'suspendAkun'])->whereNumber('user')->name('data.akun.suspend');
        Route::post('/data/akun/{user}/aktifkan', [Admin\ManajemenDataController::class, 'aktifkanAkun'])->whereNumber('user')->name('data.akun.aktifkan');
        Route::post('/data/usaha/{business}/suspend', [Admin\ManajemenDataController::class, 'suspendUsaha'])->whereNumber('business')->name('data.usaha.suspend');
        Route::post('/data/usaha/{business}/aktifkan', [Admin\ManajemenDataController::class, 'aktifkanUsaha'])->whereNumber('business')->name('data.usaha.aktifkan');

        Route::get('/data/akun/{user}/ubah', [Admin\ManajemenDataController::class, 'editAkun'])->whereNumber('user')->name('data.akun.edit');
        Route::put('/data/akun/{user}', [Admin\ManajemenDataController::class, 'updateAkun'])->whereNumber('user')->name('data.akun.update');
        Route::delete('/data/akun/{user}', [Admin\ManajemenDataController::class, 'hapusAkun'])->whereNumber('user')->name('data.akun.hapus');
        Route::get('/data/usaha/{business}/ubah', [Admin\ManajemenDataController::class, 'editUsaha'])->whereNumber('business')->name('data.usaha.edit');
        Route::put('/data/usaha/{business}', [Admin\ManajemenDataController::class, 'updateUsaha'])->whereNumber('business')->name('data.usaha.update');
        Route::delete('/data/usaha/{business}', [Admin\ManajemenDataController::class, 'hapusUsaha'])->whereNumber('business')->name('data.usaha.hapus');
        Route::post('/data/usaha/{business}/unggulan', [Admin\ManajemenDataController::class, 'jadikanUnggulan'])->whereNumber('business')->name('data.usaha.unggulan');
        Route::delete('/data/usaha/{business}/unggulan', [Admin\ManajemenDataController::class, 'cabutUnggulan'])->whereNumber('business')->name('data.usaha.cabut-unggulan');

        Route::get('/laporan', [Admin\LaporanController::class, 'index'])->name('laporan.index');
        Route::post('/laporan/{report}', [Admin\LaporanController::class, 'tindak'])->whereNumber('report')->name('laporan.tindak');

        Route::delete('/ulasan/{review}', [Admin\UlasanController::class, 'hapus'])->whereNumber('review')->name('ulasan.hapus');
        Route::delete('/forum/{forum}', [Admin\ForumController::class, 'hapus'])->whereNumber('forum')->name('forum.hapus');

        Route::get('/pesanan', [Admin\PesananBermasalahController::class, 'index'])->name('pesanan.index');
        Route::post('/pesanan/masalah/{masalah}', [Admin\PesananBermasalahController::class, 'putuskan'])->whereNumber('masalah')->name('pesanan.putuskan');
        Route::post('/pesanan/{order:order_number}/status', [Admin\PesananBermasalahController::class, 'status'])->name('pesanan.status');
        Route::post('/pesanan/{order:order_number}/batalkan', [Admin\PesananBermasalahController::class, 'batalkan'])->name('pesanan.batalkan');

        Route::get('/pencairan', [Admin\PencairanController::class, 'index'])->name('pencairan.index');
        Route::post('/pencairan/{pencairan}/proses', [Admin\PencairanController::class, 'proses'])->whereNumber('pencairan')->name('pencairan.proses');
        Route::post('/pencairan/{pencairan}/tolak', [Admin\PencairanController::class, 'tolak'])->whereNumber('pencairan')->name('pencairan.tolak');
        Route::post('/pencairan/{pencairan}/transfer', [Admin\PencairanController::class, 'transfer'])->whereNumber('pencairan')->name('pencairan.transfer');
        Route::get('/pencairan/{pencairan}/bukti', [Admin\PencairanController::class, 'bukti'])->whereNumber('pencairan')->name('pencairan.bukti');

        Route::get('/audit', [Admin\AuditLogController::class, 'index'])->name('audit.index');
    });
});
