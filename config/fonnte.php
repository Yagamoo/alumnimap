<?php

return [
    // Isi FONNTE_TOKEN di .env. Jika kosong, notifikasi WhatsApp dilewati tanpa error.
    'token' => env('FONNTE_TOKEN'),
    'url' => env('FONNTE_URL', 'https://api.fonnte.com/send'),
];
