<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\VoucherRequest;
use App\Models\Business;
use App\Models\PromoVoucher;
use App\Support\PilihUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VoucherController extends Controller
{
    public function index(Request $request): View
    {
        $pilih = PilihUsaha::dari($request);

        return view('portal.voucher.index', [
            ...$pilih,
            'voucher' => $pilih['usaha']?->promoVouchers()->withCount('orders')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Business $business): View
    {
        Gate::authorize('kelolaKatalog', $business);

        return view('portal.voucher.form', ['usaha' => $business, 'voucher' => new PromoVoucher(['tipe_diskon' => 'persentase', 'is_active' => true])]);
    }

    public function store(VoucherRequest $request, Business $business): RedirectResponse
    {
        $voucher = $business->promoVouchers()->create($request->isian());

        return $this->keDaftar($business->id, "Voucher {$voucher->kode_promo} ditambahkan.");
    }

    public function edit(PromoVoucher $voucher): View
    {
        $this->izinkan($voucher);

        return view('portal.voucher.form', ['usaha' => $voucher->business, 'voucher' => $voucher]);
    }

    public function update(VoucherRequest $request, PromoVoucher $voucher): RedirectResponse
    {
        $voucher->update($request->isian());

        return $this->keDaftar($voucher->business_id, "Perubahan voucher {$voucher->kode_promo} tersimpan.");
    }

    public function status(Request $request, PromoVoucher $voucher): RedirectResponse
    {
        $this->izinkan($voucher);
        $aktif = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $voucher->update(['is_active' => $aktif]);

        return back()->with('success', "Voucher {$voucher->kode_promo} ".($aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(PromoVoucher $voucher): RedirectResponse
    {
        $this->izinkan($voucher);

        // Syaratnya ikut di kueri supaya tidak terhapus jika baru saja dipakai pesanan lain.
        $terhapus = PromoVoucher::whereKey($voucher->id)->where('jumlah_terpakai', 0)->whereDoesntHave('orders')->delete();

        return $terhapus
            ? back()->with('success', "Voucher {$voucher->kode_promo} dihapus.")
            : back()->with('error', "Voucher {$voucher->kode_promo} sudah pernah dipakai, jadi hanya bisa dinonaktifkan.");
    }

    // ----------------------------------------------------------------

    private function izinkan(PromoVoucher $voucher): void
    {
        Gate::authorize('kelolaKatalog', $voucher->business ?? abort(404));
    }

    private function keDaftar(int $usaha, string $pesan): RedirectResponse
    {
        return redirect()->route('portal.voucher.index', ['usaha' => $usaha])->with('success', $pesan);
    }
}
