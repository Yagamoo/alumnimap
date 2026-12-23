<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/** Dibuat hanya lewat App\Support\Pemberitahuan. */
#[Table('notifikasi')]
#[Fillable(['user_id', 'kunci', 'judul', 'pesan', 'tautan', 'dibaca_at'])]
class Notifikasi extends Model
{
    protected function casts(): array
    {
        return ['dibaca_at' => 'datetime'];
    }
}
