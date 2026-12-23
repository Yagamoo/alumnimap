<?php

return [
    // Titik pusat kampus (untuk jarak "dari kampus")
    'kampus' => ['lat' => -7.7603, 'lng' => 110.4086],

    // jenjang => [prodi => fakultas]. Sesuaikan dengan data resmi DAK.
    'program_studi' => [
        'D3' => ['Manajemen Informatika' => 'Fakultas Ilmu Komputer', 'Teknik Informatika' => 'Fakultas Ilmu Komputer'],
        'S1' => [
            'Informatika' => 'Fakultas Ilmu Komputer',
            'Sistem Informasi' => 'Fakultas Ilmu Komputer',
            'Teknologi Informasi' => 'Fakultas Ilmu Komputer',
            'Ilmu Komunikasi' => 'Fakultas Ekonomi dan Sosial',
            'Manajemen' => 'Fakultas Ekonomi dan Sosial',
            'Akuntansi' => 'Fakultas Ekonomi dan Sosial',
        ],
        'S2' => ['Informatika' => 'Fakultas Ilmu Komputer', 'Teknik Informatika' => 'Fakultas Ilmu Komputer'],
    ],

    // Singkatan prodi untuk badge "TI '16"
    'singkatan' => [
        'Informatika' => 'IF', 'Sistem Informasi' => 'SI', 'Teknologi Informasi' => 'TI',
        'Ilmu Komunikasi' => 'IK', 'Manajemen' => 'MN', 'Akuntansi' => 'AK',
        'Manajemen Informatika' => 'MI', 'Teknik Informatika' => 'TIF',
    ],

    // Warna klaster (berdasarkan slug)
    'warna_klaster' => [
        'teknologi-it' => '#2563EB', 'kuliner-kafe' => '#D97706', 'industri-kreatif-media' => '#DB2777',
        'konsultan-bisnis' => '#4F46E5', 'ritel-percetakan' => '#059669', 'pendidikan-pelatihan' => '#7C3AED',
    ],

    // Ikon klaster (nama ikon di resources/views/components/icon.blade.php)
    'ikon_klaster' => [
        'teknologi-it' => 'terminal', 'kuliner-kafe' => 'coffee', 'industri-kreatif-media' => 'clapperboard',
        'konsultan-bisnis' => 'briefcase', 'ritel-percetakan' => 'shopping-bag', 'pendidikan-pelatihan' => 'graduation-cap',
    ],

    // Tag pencarian populer di hero landing: [label, warna]
    'tag_populer' => [
        ['#SoftwareHouse', '#2563EB'], ['#KopiJogja', '#D97706'],
        ['#AnimasiAmikom', '#DB2777'], ['#CreativeAgency', '#059669'],
    ],

    // Angka statis (belum ada sumber data di DB)
    'statistik' => ['nilai_sinergi' => '14,2', 'kepuasan' => '98,4'],

    'testimoni' => [
        ['nama' => 'Raden Arya, S.Kom', 'peran' => 'CEO PT Arkana Solusi • Alumni \'14', 'inisial' => 'RA',
            'isi' => 'Berkat direktori AlumniMap, agensi kami mendapat vendor animasi 3D sesama alumni yang profesional dan berhasil mengerjakan proyek BUMN senilai 400 juta.'],
        ['nama' => 'Dian Nugraha', 'peran' => 'Owner Titik Temu Roastery • Alumni \'19', 'inisial' => 'DN',
            'isi' => 'Warung kopi saya di Seturan mengalami kenaikan kunjungan hingga 65% setelah terverifikasi di peta AlumniMap. Mahasiswa dan rekan alumni menjadikannya meeting point resmi.'],
        ['nama' => 'Tania Wulandari', 'peran' => 'Procurement, Media Solusi • Alumni \'17', 'inisial' => 'TW',
            'isi' => 'Fitur Forum Kemitraan B2B mempermudah pengadaan perlengkapan kantor. Semua transaksi tervalidasi aman dan langsung memberdayakan rekan alumnus.'],
    ],

    // ===== Sprint 2 =====

    'bentuk_usaha' => [
        'PT' => 'Perseroan Terbatas',
        'CV' => 'Persekutuan Komanditer',
        'Firma' => 'Kongsi / Persekutuan',
        'Mikro' => 'Usaha Perorangan',
    ],

    'jumlah_karyawan' => [
        '1-5' => '1 – 5 Orang (Mikro)',
        '6-15' => '6 – 15 Orang (Kecil)',
        '16-50' => '16 – 50 Orang (Menengah)',
        '51-100' => '51 – 100 Orang',
        '100+' => 'Lebih dari 100 Orang',
    ],

    'hari' => [
        'senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis',
        'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu',
    ],

    'alasan_laporan' => [
        'tutup' => 'Usaha sudah tutup',
        'pindah_lokasi' => 'Pindah lokasi',
        'penipuan' => 'Dugaan penipuan',
        'klaim_palsu' => 'Klaim kepemilikan palsu',
        'alamat_fiktif' => 'Alamat fiktif',
        'konten_melanggar' => 'Konten melanggar syarat',
        'lainnya' => 'Lainnya',
    ],

    // Kata yang tidak boleh ada di komentar ulasan. Dicocokkan sebagai kata utuh, tanpa membedakan huruf besar/kecil.
    'kata_terlarang' => [
        'asu', 'bajingan', 'bangsat', 'brengsek', 'goblok', 'jancok', 'jancuk', 'keparat',
        'kontol', 'lonte', 'memek', 'ngentot', 'pelacur', 'perek', 'tolol',
    ],

    // Template alasan cepat untuk admin
    'alasan_cepat_alumni' => [
        'Berkas ijazah tidak terbaca. Mohon unggah ulang pindaian yang lebih jelas.',
        'Nama pada ijazah tidak sesuai dengan data pendaftaran.',
        'NIM tidak ditemukan pada data kelulusan.',
        'Berkas yang diunggah bukan ijazah/SKL resmi.',
    ],
    'alasan_cepat_usaha' => [
        'Nomor NIB tidak valid atau berkas NIB tidak terbaca.',
        'Titik koordinat tidak sesuai dengan alamat usaha.',
        'Deskripsi usaha belum jelas. Mohon dilengkapi.',
        'Data usaha tidak sesuai dengan ketentuan direktori alumni.',
    ],

    'provinsi' => [
        'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan',
        'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung', 'DKI Jakarta', 'Banten', 'Jawa Barat', 'Jawa Tengah',
        'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 'Kalimantan Barat',
        'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara', 'Sulawesi Utara',
        'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara', 'Maluku',
        'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Selatan', 'Papua Tengah', 'Papua Pegunungan',
    ],
];
