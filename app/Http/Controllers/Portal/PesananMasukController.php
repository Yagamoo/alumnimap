<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\AksiPesananDitolak;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\AlurPesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pesanan lunas dari sisi penjual. Pesanan yang belum lunas tidak pernah ditampilkan. */
class PesananMasukController extends Controller
{
    public const TAB = [
        'semua' => 'Semua', 'baru' => 'Baru', 'diproses' => 'Diproses', 'siap_diambil' => 'Siap Diambil',
        'dikirim' => 'Dikirim', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan',
    ];

    public static function milik(Request $request): Builder
    {
        return Order::where('status_pembayaran', 'settlement')
            ->whereIn('business_id', $request->user()->alumniProfile->businesses()->withTrashed()->select('id'));
    }

    public function index(Request $request): View
    {
        $tab = is_string($request->query('tab')) && isset(self::TAB[$request->query('tab')]) ? $request->query('tab') : 'semua';
        $hitung = self::milik($request)->groupBy('status_pesanan')->selectRaw('status_pesanan, count(*) as jumlah')->pluck('jumlah', 'status_pesanan');

        return view('portal.pesanan.index', [
            'tab' => $tab, 'daftarTab' => self::TAB, 'hitung' => ['semua' => $hitung->sum(), ...$hitung],
            'pesanan' => self::milik($request)->when($tab !== 'semua', fn ($q) => $q->where('status_pesanan', $tab))
                ->with(['business', 'items', 'masalahTerbuka'])->latest('id')->paginate(10)->withQueryString(),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->izinkan($request, $order);

        return view('portal.pesanan.show', [
            'pesanan' => $order->load(['items.product.business.alumniProfile.user', 'business', 'promoVoucher', 'masalah' => fn ($q) => $q->orderBy('id')]),
            'tertahan' => AlurPesanan::alasanTertahan($order),
            'berikutnya' => AlurPesanan::berikutnya($order),
        ]);
    }

    public function status(Request $request, Order $order): RedirectResponse
    {
        $this->izinkan($request, $order);
        $status = $request->validate(['status' => ['required', 'string']])['status'];

        try {
            AlurPesanan::lanjutkan($order, $status);
        } catch (AksiPesananDitolak $e) {
            return $this->keDetail($order)->with('error', $e->getMessage());
        }

        return $this->keDetail($order)->with('success', "Status pesanan {$order->order_number} diperbarui.");
    }

    public function ajukanBatal(Request $request, Order $order): RedirectResponse
    {
        $this->izinkan($request, $order);
        $alasan = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:400']], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 5 karakter.',
            'alasan.max' => 'Alasan pembatalan maksimal 400 karakter.',
        ])['alasan'];

        try {
            AlurPesanan::ajukanPembatalan($order, $request->user(), $alasan);
        } catch (AksiPesananDitolak $e) {
            return $this->keDetail($order)->with('error', $e->getMessage());
        }

        return $this->keDetail($order)->with('success', 'Permintaan pembatalan dikirim ke admin.');
    }

    private function keDetail(Order $order): RedirectResponse
    {
        return $order->refresh()->status_pembayaran === 'settlement'
            ? redirect()->route('portal.pesanan.show', $order)
            : redirect()->route('portal.pesanan.index');
    }

    private function izinkan(Request $request, Order $order): void
    {
        abort_unless($order->business && $request->user()->can('view', $order->business), 403, 'Anda tidak memiliki akses ke pesanan ini.');
        abort_unless($order->status_pembayaran === 'settlement', 404);
    }
}
