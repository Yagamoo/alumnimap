<?php

$produksi = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);

return [
    // Server key hanya dipakai di server. Yang boleh sampai ke browser hanya client key.
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),

    'api_url' => $produksi ? 'https://api.midtrans.com/v2' : 'https://api.sandbox.midtrans.com/v2',
    'snap_url' => $produksi ? 'https://app.midtrans.com/snap' : 'https://app.sandbox.midtrans.com/snap',
];
