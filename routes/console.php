<?php

use App\Support\PembatalanPesanan;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pesanan:kedaluwarsa', function () {
    $this->info(PembatalanPesanan::akhiriYangLewat().' pesanan kedaluwarsa dibatalkan.');
})->purpose('Batalkan pesanan yang lewat batas bayar dan kembalikan stoknya');

Schedule::command('pesanan:kedaluwarsa')->everyFiveMinutes()->withoutOverlapping();
