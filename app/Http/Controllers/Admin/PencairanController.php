<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AksiPencairanDitolak;
use App\Http\Controllers\Controller;
use App\Models\PencairanDana;
use App\Support\AlurPencairan;
use App\Support\BerkasPrivat;
use App\Support\Rupiah;
use App\Support\SaldoUsaha;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class PencairanController extends Controller
{
    private const TAB = ['diajukan' => 'Diajukan', 'diproses' => 'Diproses', 'riwayat' => 'Riwayat'];

    /** Saldo dan pesanan diambil sekaligus untuk semua usaha di halaman ini, bukan satu per satu. */
    public function index(Request $request): View
    {
        $tab = is_string($request->query('tab')) && isset(self::TAB[$request->query('tab')]) ? $request->query('tab') : 'diajukan';
        $daftar = PencairanDana::with(['business.alumniProfile.user', 'pengaju', 'pemroses', 'penyelesai'])
            ->when($tab === 'riwayat', fn ($q) => $q->whereNotIn('status', PencairanDana::AKTIF)->latest('updated_at')->latest('id'),
                fn ($q) => $q->where('status', $tab)->oldest('id'))
            ->paginate(10)->withQueryString();
        $usaha = $daftar->getCollection()->pluck('business_id')->unique()->all();

        return view('admin.pencairan.index', [
            'tab' => $tab, 'daftarTab' => self::TAB, 'daftar' => $daftar,
            'hitung' => ['diajukan' => 0, 'diproses' => 0, ...PencairanDana::whereIn('status', PencairanDana::AKTIF)
                ->groupBy('status')->selectRaw('status, count(*) as banyak')->pluck('banyak', 'status')->all()],
            'saldo' => $tab === 'riwayat' ? collect() : SaldoUsaha::hitungBanyak($usaha),
            'pesanan' => $tab === 'riwayat' ? collect() : SaldoUsaha::pesananDihitung($usaha),
            'total' => $total = self::total(),
            'tanpaTanggal' => $total['tanpa_tanggal']['jumlah'] ? SaldoUsaha::pesananTanpaTanggal() : collect(),
        ]);
    }

    public function proses(Request $request, PencairanDana $pencairan): RedirectResponse
    {
        return $this->jalankan(fn () => AlurPencairan::proses($pencairan, $request->user()), 'Pencairan ditandai Diproses. Sekarang uangnya boleh ditransfer.');
    }

    public function tolak(Request $request, PencairanDana $pencairan): RedirectResponse
    {
        $data = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:400'], 'belum_transfer' => ['nullable', 'boolean']], [
            'alasan.required' => 'Alasan penolakan wajib diisi.', 'alasan.min' => 'Alasan penolakan minimal 5 karakter.', 'alasan.max' => 'Alasan penolakan maksimal 400 karakter.',
        ]);

        return $this->jalankan(
            fn () => AlurPencairan::tolak($pencairan, $request->user(), $data['alasan'], $request->boolean('belum_transfer')),
            'Pencairan ditolak. Jumlahnya kembali ke saldo usaha.',
        );
    }

    public function transfer(Request $request, PencairanDana $pencairan): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_transfer' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$pencairan->diajukan_at->toDateString()],
            'nomor_referensi' => ['required', 'string', 'max:100'],
            'catatan_admin' => ['nullable', 'string', 'max:400'],
            'bukti_transfer' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'konfirmasi' => ['nullable', 'boolean'],
        ], [
            'tanggal_transfer.required' => 'Tanggal transfer wajib diisi.',
            'tanggal_transfer.date_format' => 'Tanggal transfer tidak valid.',
            'tanggal_transfer.before_or_equal' => 'Tanggal transfer tidak boleh setelah hari ini.',
            'tanggal_transfer.after_or_equal' => 'Tanggal transfer tidak boleh sebelum tanggal pengajuan.',
            'nomor_referensi.*' => 'Nomor referensi transfer wajib diisi, maksimal 100 karakter.',
            'catatan_admin.*' => 'Catatan maksimal 400 karakter.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 2 MB.',
            'bukti_transfer.*' => 'Bukti transfer harus berupa PDF, JPG, atau PNG.',
        ]);

        return $this->jalankan(function () use ($request, $pencairan, $data) {
            $bukti = $request->hasFile('bukti_transfer') ? BerkasPrivat::simpan($request->file('bukti_transfer'), 'bukti-transfer') : null;
            try {
                AlurPencairan::catatTransfer($pencairan, $request->user(), [...$data, 'bukti_transfer' => $bukti], $request->boolean('konfirmasi'));
            } catch (Throwable $e) {
                // Jangan hapus jika ternyata sudah tercatat dan kesalahannya terjadi sesudahnya.
                if ($bukti && PencairanDana::where('bukti_transfer', $bukti)->doesntExist()) {
                    Storage::disk('local')->delete($bukti);
                }
                throw $e;
            }
        }, 'Transfer '.Rupiah::format($pencairan->jumlah).' dicatat.');
    }

    public function bukti(PencairanDana $pencairan): Response
    {
        abort_unless($pencairan->bukti_transfer && Storage::disk('local')->exists($pencairan->bukti_transfer), 404);

        return BerkasPrivat::tampilkan($pencairan->bukti_transfer);
    }

    /** @return array{belum: int, tersedia: int, aktif: int, tertahan: int, negatif: int, usaha_negatif: int, tanpa_tanggal: array{jumlah: int, nilai: int}} */
    private static function total(): array
    {
        $semua = SaldoUsaha::semua();
        $negatif = $semua->filter(fn (SaldoUsaha $s) => $s->tersedia < 0);

        return [
            'belum' => $semua->sum(fn (SaldoUsaha $s) => max(0, $s->nilaiDihitung - $s->ditransfer)),
            'tersedia' => $semua->sum(fn (SaldoUsaha $s) => max(0, $s->tersedia)),
            'aktif' => $semua->sum(fn (SaldoUsaha $s) => $s->aktif()),
            'tertahan' => $semua->sum(fn (SaldoUsaha $s) => $s->totalTertahan()),
            'negatif' => $negatif->sum('tersedia'),
            'usaha_negatif' => $negatif->count(),
            'tanpa_tanggal' => ['jumlah' => $semua->sum('tanpaTanggal.jumlah'), 'nilai' => $semua->sum('tanpaTanggal.nilai')],
        ];
    }

    private function jalankan(Closure $aksi, string $sukses): RedirectResponse
    {
        try {
            $aksi();
        } catch (AksiPencairanDitolak $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $sukses);
    }
}
