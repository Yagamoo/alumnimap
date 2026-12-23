<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AksiPesananDitolak;
use App\Http\Controllers\Controller;
use App\Models\MasalahPesanan;
use App\Models\Order;
use App\Support\AlurPesanan;
use App\Support\PenangananPesanan;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesananBermasalahController extends Controller
{
    private const TAB = [
        'permintaan_batal' => 'Permintaan Pembatalan', 'perlu_refund' => 'Perlu Refund', 'perlu_admin' => 'Perlu Ditinjau',
        'suspend' => 'Penjual Disuspend', 'riwayat' => 'Riwayat',
    ];

    public function index(Request $request): View
    {
        $tab = is_string($request->query('tab')) && isset(self::TAB[$request->query('tab')]) ? $request->query('tab') : 'permintaan_batal';
        $relasi = ['business.alumniProfile.user', 'items', 'payment'];

        $daftar = match ($tab) {
            'suspend' => Order::berjalan()->milikPenjualDisuspend()->with([...$relasi, 'masalahTerbuka'])->oldest('id'),
            'riwayat' => MasalahPesanan::where('status', 'selesai')->with([...array_map(fn ($r) => "order.{$r}", $relasi), 'penyelesai', 'pengaju'])->latest('diselesaikan_at')->latest('id'),
            default => MasalahPesanan::terbuka()->where('jenis', $tab)->with([...array_map(fn ($r) => "order.{$r}", $relasi), 'pengaju'])->oldest('id'),
        };
        $hitung = MasalahPesanan::terbuka()->groupBy('jenis')->selectRaw('jenis, count(*) as jumlah')->pluck('jumlah', 'jenis')->all();

        return view('admin.pesanan.index', [
            'tab' => $tab, 'daftarTab' => self::TAB, 'daftar' => $daftar->paginate(10)->withQueryString(),
            'hitung' => ['permintaan_batal' => 0, 'perlu_refund' => 0, 'perlu_admin' => 0, ...$hitung, 'suspend' => Order::berjalan()->milikPenjualDisuspend()->count()],
        ]);
    }

    public function putuskan(Request $request, MasalahPesanan $masalah): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', 'string'],
            'catatan' => ['required', 'string', 'min:5', 'max:400'],
            'tanggal_refund' => ['exclude_unless:keputusan,refund', 'required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$masalah->order->created_at->toDateString()],
        ], [
            'catatan.required' => 'Catatan admin wajib diisi.',
            'catatan.min' => 'Catatan admin minimal 5 karakter.',
            'tanggal_refund.required' => 'Tanggal refund wajib diisi.',
            'tanggal_refund.date_format' => 'Tanggal refund tidak valid.',
            'tanggal_refund.before_or_equal' => 'Tanggal refund tidak boleh setelah hari ini.',
            'tanggal_refund.after_or_equal' => 'Tanggal refund tidak boleh sebelum pesanan dibuat.',
        ]);

        return $this->jalankan(fn () => PenangananPesanan::putuskan($masalah, $data['keputusan'], $data), "Keputusan untuk pesanan {$masalah->order->order_number} disimpan.");
    }

    public function status(Request $request, Order $order): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', 'string']])['status'];

        return $this->jalankan(fn () => AlurPesanan::lanjutkanOlehAdmin($order, $status), "Status pesanan {$order->order_number} diperbarui.");
    }

    public function batalkan(Request $request, Order $order): RedirectResponse
    {
        $alasan = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:400']], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.', 'alasan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ])['alasan'];

        return $this->jalankan(fn () => PenangananPesanan::batalkanOlehAdmin($order, $alasan), "Pesanan {$order->order_number} dibatalkan.");
    }

    private function jalankan(Closure $aksi, string $sukses): RedirectResponse
    {
        try {
            $aksi();
        } catch (AksiPesananDitolak $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $sukses);
    }
}
