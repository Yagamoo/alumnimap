<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Portal\UsahaRequest;

/** Admin mengubah data usaha dengan validasi yang sama seperti portal alumni. Status usaha tidak berubah. */
class UbahUsahaRequest extends UsahaRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['aksi' => 'draft']);
    }

    /** Hanya draft dan usaha ditolak yang boleh belum lengkap. */
    protected function harusLengkap(): bool
    {
        return ! in_array($this->usaha()?->status_verifikasi, ['draft', 'rejected'], true);
    }
}
