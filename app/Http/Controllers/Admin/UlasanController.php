<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Review;
use App\Support\Pemberitahuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** deleteReview() di class diagram SRS. Penghapusannya permanen, jadi isi ulasan disimpan di audit log. */
class UlasanController extends Controller
{
    public function hapus(Request $request, Review $review): RedirectResponse
    {
        $alasan = $request->validate(['alasan' => ['bail', 'required', 'string', 'min:5', 'max:300']], [
            'alasan.required' => 'Alasan penghapusan wajib diisi.',
            'alasan.min' => 'Alasan penghapusan minimal 5 karakter.',
            'alasan.max' => 'Alasan penghapusan maksimal 300 karakter.',
        ])['alasan'];

        DB::transaction(function () use ($review, $alasan) {
            // Dibaca ulang dengan kunci, supaya dua admin tidak mencatat penghapusan yang sama dua kali.
            $ulasan = Review::lockForUpdate()->findOrFail($review->id);
            $usaha = Str::limit($ulasan->business->nama_usaha, 60);
            $this->catat($ulasan, "Menghapus ulasan #{$ulasan->id} (rating {$ulasan->rating}) dari ".Str::limit($ulasan->nama_pengulas, 40)." untuk usaha \"{$usaha}\". Alasan: {$alasan}. "
                .(filled($ulasan->komentar) ? "Isi ulasan: {$ulasan->komentar}" : 'Ulasan tanpa komentar.'));
            $ulasan->delete();
            Pemberitahuan::ulasanDihapus($ulasan, "Ulasan Anda untuk \"{$usaha}\" dihapus admin. Alasan: {$alasan}");
        });

        $penulis = $review->user;

        return redirect()->to($review->business->url().'#ulasan')->with('success', 'Ulasan dihapus.'.($penulis && ! $penulis->trashed() ? ' Penulis mendapat notifikasi.' : ''));
    }

    /** Satu baris audit log hanya muat 500 karakter, jadi isi yang panjang dilanjutkan di baris berikutnya. */
    private function catat(Review $ulasan, string $keterangan): void
    {
        foreach (mb_str_split($keterangan, 460) as $i => $bagian) {
            AuditLog::catat('ulasan.hapus', $ulasan, ($i ? "Lanjutan ulasan #{$ulasan->id}: " : '').$bagian);
        }
    }
}
