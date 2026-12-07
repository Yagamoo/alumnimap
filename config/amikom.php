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

    // Tahun masuk paling awal yang bisa dipilih di form registrasi
    'tahun_awal' => 2000,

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

    // Ikon & teks tautan kartu klaster di landing (berdasarkan slug)
    'ui_klaster' => [
        'teknologi-it' => ['ikon' => 'terminal', 'cta' => 'Jelajahi portfolio'],
        'kuliner-kafe' => ['ikon' => 'coffee', 'cta' => 'Jelajahi titik kuliner'],
        'industri-kreatif-media' => ['ikon' => 'film', 'cta' => 'Jelajahi studio karya'],
        'konsultan-bisnis' => ['ikon' => 'briefcase', 'cta' => 'Jelajahi konsultan'],
        'ritel-percetakan' => ['ikon' => 'package', 'cta' => 'Jelajahi vendor ritel'],
        'pendidikan-pelatihan' => ['ikon' => 'book-open', 'cta' => 'Jelajahi program kursus'],
    ],

    /*
    | Statistik yang tampil di landing, login, dan registrasi (satu sumber).
    | mode "db"   : usaha, provinsi, dan alumni dihitung dari database.
    | mode "demo" : memakai angka di bawah (untuk presentasi sesuai desain).
    | Atur lewat .env: AMIKOM_STAT_MODE=demo
    | nilai_sinergi & kepuasan belum punya sumber data (orders ditunda), jadi statis.
    */
    'statistik' => [
        'mode' => env('AMIKOM_STAT_MODE', 'db'),
        'demo' => ['usaha' => 1850, 'provinsi' => 34, 'alumni' => 18400],
        'nilai_sinergi' => '14,2',
        'kepuasan' => '98,4',
    ],

    'kontak' => [
        'alamat' => 'Kampus Terpadu Universitas AMIKOM Yogyakarta, Jl. Ring Road Utara, Condongcatur, Sleman, D.I. Yogyakarta 55283',
        'email' => 'alumnimap@amikom.ac.id',
        'telepon' => '+62 (274) 884201 - Ext 14',
    ],

    'testimoni' => [
        ['nama' => 'Raden Arya, S.Kom', 'peran' => 'CEO PT Arkana Solusi • Alumni \'14', 'inisial' => 'RA',
         'isi' => 'Berkat direktori AlumniMap, agensi kami mendapat vendor animasi 3D sesama alumni yang profesional dan berhasil mengerjakan proyek BUMN senilai 400 juta.'],
        ['nama' => 'Dian Nugraha', 'peran' => 'Owner Titik Temu Roastery • Alumni \'19', 'inisial' => 'DN',
         'isi' => 'Warung kopi saya di Seturan mengalami kenaikan kunjungan hingga 65% setelah terverifikasi di peta AlumniMap. Mahasiswa dan rekan alumni menjadikannya meeting point resmi.'],
        ['nama' => 'Tania Wulandari', 'peran' => 'Procurement, Media Solusi • Alumni \'17', 'inisial' => 'TW',
         'isi' => 'Fitur Forum Kemitraan B2B mempermudah pengadaan perlengkapan kantor. Semua transaksi tervalidasi aman dan langsung memberdayakan rekan alumnus.'],
    ],
];
