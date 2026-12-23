<?php

namespace App\Exceptions;

use RuntimeException;

/** Tindakan pada pencairan dana tidak diizinkan. Pesannya aman ditampilkan ke pengguna. */
class AksiPencairanDitolak extends RuntimeException {}
