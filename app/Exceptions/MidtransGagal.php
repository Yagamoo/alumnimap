<?php

namespace App\Exceptions;

use RuntimeException;

/** Midtrans tidak bisa dihubungi atau balasannya tidak bisa dipakai. Pesannya tidak pernah memuat kunci. */
class MidtransGagal extends RuntimeException {}
