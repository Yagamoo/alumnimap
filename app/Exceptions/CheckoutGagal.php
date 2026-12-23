<?php

namespace App\Exceptions;

use RuntimeException;

/** Pesanan tidak dibuat. Pesannya ditampilkan ke pembeli. */
class CheckoutGagal extends RuntimeException
{
    /** @param 'keranjang'|'voucher'|'berubah' $jenis menentukan halaman tujuan pembeli */
    public function __construct(public readonly string $jenis, string $pesan)
    {
        parent::__construct($pesan);
    }
}
