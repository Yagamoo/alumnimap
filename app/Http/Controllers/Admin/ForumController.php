<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\B2bForum;
use App\Support\Pemberitahuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ForumController extends Controller
{
    public function hapus(Request $request, B2bForum $forum): RedirectResponse
    {
        $alasan = $request->validate(['alasan' => ['bail', 'required', 'string', 'min:5', 'max:400']], [
            'alasan.required' => 'Alasan penghapusan wajib diisi.',
            'alasan.min' => 'Alasan penghapusan minimal 5 karakter.',
            'alasan.max' => 'Alasan penghapusan maksimal 400 karakter.',
        ])['alasan'];

        DB::transaction(function () use ($forum, $alasan) {
            // Dibaca ulang dengan kunci, supaya dua admin tidak mencatat penghapusan yang sama dua kali.
            $post = B2bForum::lockForUpdate()->findOrFail($forum->id);
            $post->delete();
            $judul = Str::limit($post->judul_post, 40);
            AuditLog::catat('forum.hapus', $post, "Menghapus postingan forum #{$post->id} \"{$judul}\": {$alasan}");
            Pemberitahuan::forumDihapus($post, "Postingan \"{$judul}\" dihapus admin. Alasan: {$alasan}");
        });

        return redirect()->route('forum.index')->with('success', 'Postingan dihapus.'.($forum->alumniProfile?->user ? ' Penulis mendapat notifikasi.' : ''));
    }
}
