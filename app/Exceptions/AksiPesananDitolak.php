<?php

namespace App\Exceptions;

use RuntimeException;

/** Tindakan pada pesanan tidak diizinkan. Pesannya aman ditampilkan ke pengguna. */
class AksiPesananDitolak extends RuntimeException {}
