<?php

namespace App\Http\Requests;

use App\Models\B2bForum;
use App\Rules\TanpaKataTerlarang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Batas panjang mengikuti SRS 6.1.g. Hak akses diperiksa lebih dulu, sebelum isinya divalidasi. */
class ForumRequest extends FormRequest
{
    public function authorize(): bool
    {
        $forum = $this->route('forum');

        return $forum ? $this->user()->can('update', $forum) : $this->user()->can('create', B2bForum::class);
    }

    /** Peramban mengirim baris baru sebagai dua karakter (CRLF). Disatukan supaya hitungannya sama dengan yang dilihat penulis. */
    protected function prepareForValidation(): void
    {
        foreach (['judul_post' => ' ', 'isi_post' => "\n"] as $kolom => $barisBaru) {
            if (is_string($teks = $this->input($kolom))) {
                $this->merge([$kolom => trim(str_replace(["\r\n", "\r", "\n"], $barisBaru, mb_scrub($teks)))]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'judul_post' => ['bail', 'required', 'string', 'min:5', 'max:200', new TanpaKataTerlarang('Judul')],
            'kategori_post' => ['bail', 'required', 'string', Rule::in(array_keys(B2bForum::KATEGORI))],
            'isi_post' => ['bail', 'required', 'string', 'min:20', 'max:5000', new TanpaKataTerlarang('Isi')],
        ];
    }

    public function attributes(): array
    {
        return ['judul_post' => 'judul', 'kategori_post' => 'kategori', 'isi_post' => 'isi'];
    }
}
