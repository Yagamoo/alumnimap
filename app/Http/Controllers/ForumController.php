<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForumRequest;
use App\Models\AlumniProfile;
use App\Models\B2bForum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Forum B2B (AM-12). */
class ForumController extends Controller
{
    private const MAKS_PER_JAM = 5;

    public function index(Request $request): View
    {
        $kategori = $request->query('kategori');
        $kategori = is_string($kategori) && isset(B2bForum::KATEGORI[$kategori]) ? $kategori : null;
        $status = $request->query('status');
        $status = is_string($status) && isset(B2bForum::STATUS[$status]) ? $status : null;
        $q = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 200) : '';
        $pola = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';

        $daftar = B2bForum::terlihatOleh($request->user())->denganPenulis()
            ->when($kategori, fn ($w) => $w->where('kategori_post', $kategori))
            ->when($status, fn ($w) => $w->where('status_post', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->whereRaw("judul_post like ? escape '!'", [$pola])
                ->orWhereRaw("isi_post like ? escape '!'", [$pola])))
            ->latest()->latest('id')
            ->paginate(10)->appends(array_filter(['q' => $q, 'kategori' => $kategori, 'status' => $status], filled(...)));

        return view('forum.index', compact('daftar', 'kategori', 'status', 'q'));
    }

    public function show(Request $request, int $forum): View
    {
        return view('forum.show', ['post' => B2bForum::terlihatOleh($request->user())->denganPenulis()->findOrFail($forum)->muatUsahaLengkap()]);
    }

    public function create(): View
    {
        Gate::authorize('create', B2bForum::class);

        return view('forum.form', ['post' => new B2bForum]);
    }

    public function store(ForumRequest $request): RedirectResponse
    {
        $post = DB::transaction(function () use ($request) {
            $penulis = $this->kunciPenulis($request);
            if ($this->milik($penulis)->where('created_at', '>', now()->subHour())->count() >= self::MAKS_PER_JAM) {
                throw ValidationException::withMessages(['judul_post' => 'Anda sudah membuat '.self::MAKS_PER_JAM.' postingan dalam satu jam terakhir. Coba lagi nanti.']);
            }
            $this->tolakSalinan($penulis, $request->validated());

            return B2bForum::create(['alumni_id' => $penulis->id, ...$request->validated()]);
        });

        return redirect()->route('forum.show', $post)->with('success', 'Postingan diterbitkan.');
    }

    public function edit(B2bForum $forum): View
    {
        Gate::authorize('update', $forum);

        return view('forum.form', ['post' => $forum]);
    }

    public function update(ForumRequest $request, B2bForum $forum): RedirectResponse
    {
        DB::transaction(function () use ($request, $forum) {
            $this->tolakSalinan($this->kunciPenulis($request), $request->validated(), $forum->id);
            // Dibaca ulang, karena admin bisa saja menghapusnya sesaat sebelum ini.
            B2bForum::lockForUpdate()->findOrFail($forum->id)->update($request->validated());
        });

        return redirect()->route('forum.show', $forum)->with('success', 'Postingan disimpan.');
    }

    /** Menandai postingan tidak dianggap mengubah isinya, jadi updated_at tetap. */
    public function status(Request $request, B2bForum $forum): RedirectResponse
    {
        Gate::authorize('ubahStatus', $forum);
        $status = $request->validate(['status_post' => ['bail', 'required', 'string', Rule::in(array_keys(B2bForum::STATUS))]], [
            'status_post.*' => 'Status postingan tidak valid.',
        ])['status_post'];

        // Tanpa model, supaya updated_at tidak ikut berubah. Postingan yang baru saja dihapus tidak tersentuh.
        B2bForum::whereKey($forum->id)->toBase()->update(['status_post' => $status]);

        return redirect()->route('forum.show', $forum)->with('success', $status === 'terbuka' ? 'Postingan dibuka kembali.' : 'Postingan ditutup dengan status '.B2bForum::STATUS[$status].'.');
    }

    public function destroy(B2bForum $forum): RedirectResponse
    {
        Gate::authorize('delete', $forum);
        $forum->delete();

        return redirect()->route('forum.index')->with('success', 'Postingan dihapus.');
    }

    /** Satu akun menulis satu per satu, supaya tombol yang ditekan dua kali tidak membuat dua postingan. */
    private function kunciPenulis(Request $request): AlumniProfile
    {
        return AlumniProfile::lockForUpdate()->findOrFail($request->user()->alumniProfile->id);
    }

    /** Yang sudah dihapus ikut dihitung, supaya batasnya tidak bisa diakali dengan menghapus lalu mengirim lagi. */
    private function milik(AlumniProfile $penulis)
    {
        return B2bForum::withTrashed()->where('alumni_id', $penulis->id);
    }

    private function tolakSalinan(AlumniProfile $penulis, array $data, ?int $kecuali = null): void
    {
        // Dibandingkan lagi di PHP, karena MySQL menganggap huruf besar dan kecil sama.
        $sama = $this->milik($penulis)->where('created_at', '>', now()->subDay())->where('judul_post', $data['judul_post'])
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->get(['judul_post', 'isi_post'])
            ->contains(fn (B2bForum $p) => $p->judul_post === $data['judul_post'] && $p->isi_post === $data['isi_post']);
        if ($sama) {
            throw ValidationException::withMessages(['isi_post' => 'Anda sudah mengirim postingan yang sama dalam 24 jam terakhir.']);
        }
    }
}
