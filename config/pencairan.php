<?php

return [
    // Pesanan baru masuk saldo setelah sekian hari sejak selesai, supaya masalah pembayaran sempat terlihat.
    'masa_tunggu_hari' => 3,

    // Jumlah terkecil tiap pengajuan (rupiah), kecuali usaha menarik seluruh saldonya.
    'minimal' => 50000,

    // Pilihan tujuan di formulir. "Lainnya" ditambahkan otomatis.
    'bank' => [
        'Bank' => ['BCA', 'BRI', 'BNI', 'Mandiri', 'BSI', 'BTN', 'CIMB Niaga', 'Permata', 'Danamon', 'Bank Jago', 'SeaBank', 'BPD DIY'],
        'Dompet digital' => ['GoPay', 'OVO', 'DANA', 'ShopeePay', 'LinkAja'],
    ],
];
