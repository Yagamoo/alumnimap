<?php

namespace App\Http\Controllers\Portal;

use App\Exceptions\AksiPencairanDitolak;
use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\PencairanRequest;
use App\Models\Business;
use App\Models\PencairanDana;
use App\Support\AlurPencairan;
use App\Support\BerkasPrivat;
use App\Support\PilihUsaha;
use App\Support\Rupiah;
use App\Support\SaldoUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PencairanController extends Controller
{
    public function index(Request $request): View
    {
        if ($diminta = Business::find($request->integer('usaha'))) {
            Gate::authorize('cairkan', $diminta);
        }
        ['daftar' => $daftar, 'usaha' => $usaha] = PilihUsaha::dari($request);
        if (! $usaha) {
            return view('portal.pencairan.index', ['daftar' => $daftar, 'usaha' => null]);
        }

        $riwayat = PencairanDana::where('business_id', $usaha->id)->latest('id');
        $aktif = (clone $riwayat)->whereIn('status', PencairanDana::AKTIF)->first();
        $saldo = SaldoUsaha::hitung($usaha->id);
        $terakhir = (clone $riwayat)->first();

        return view('portal.pencairan.index', [
            'daftar' => $daftar, 'usaha' => $usaha, 'saldo' => $saldo, 'aktif' => $aktif,
            'terakhir' => $terakhir?->nomorTerbaca() === null ? null : $terakhir,
            'penghalang' => match (true) {
                AlurPencairan::disuspend($usaha) => 'Usaha ini sedang disuspend, jadi belum bisa mengajukan pencairan.',
                $aktif !== null => null, // kartu pengajuan aktif sudah menjelaskan
                $saldo->tersedia < 0 => 'Saldo usaha sedang negatif karena ada dana yang ditarik bank setelah dicairkan. Pengajuan baru bisa dibuat setelah saldonya positif lagi.',
                $saldo->tersedia === 0 => 'Belum ada saldo yang bisa dicairkan.',
                default => null,
            },
            'riwayat' => $riwayat->paginate(10)->withQueryString(),
        ]);
    }

    public function store(PencairanRequest $request, Business $business): RedirectResponse
    {
        $ke = redirect()->route('portal.pencairan.index', ['usaha' => $business->id]);
        try {
            $p = AlurPencairan::ajukan($business, $request->user(), $request->isian());
        } catch (AksiPencairanDitolak $e) {
            return $ke->withInput($request->safe()->only(['jumlah', 'nama_bank', 'bank_lain', 'nama_pemilik', 'rekening_dari']))->with('error', $e->getMessage());
        }

        return $ke->with('success', 'Pengajuan pencairan '.Rupiah::format($p->jumlah).' dikirim ke admin.');
    }

    public function bukti(PencairanDana $pencairan): Response
    {
        Gate::authorize('cairkan', $pencairan->business);
        abort_unless($pencairan->bukti_transfer && Storage::disk('local')->exists($pencairan->bukti_transfer), 404);

        return BerkasPrivat::tampilkan($pencairan->bukti_transfer);
    }

    public function batalkan(Request $request, PencairanDana $pencairan): RedirectResponse
    {
        Gate::authorize('cairkan', $pencairan->business);
        $ke = redirect()->route('portal.pencairan.index', ['usaha' => $pencairan->business_id]);
        try {
            AlurPencairan::batalkan($pencairan, $request->user());
        } catch (AksiPencairanDitolak $e) {
            return $ke->with('error', $e->getMessage());
        }

        return $ke->with('success', 'Pengajuan pencairan dibatalkan. Jumlahnya kembali ke saldo tersedia.');
    }
}
