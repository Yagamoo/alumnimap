<?php

namespace App\Exceptions;

use RuntimeException;

/** Pesanan tidak boleh dibayar sekarang. Pesannya ditampilkan ke pembeli. */
class PembayaranDitolak extends RuntimeException {}
