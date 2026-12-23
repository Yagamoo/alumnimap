<?php

use App\Support\Pembayaran;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('pesanan:kedaluwarsa', function () {
    Pembayaran::batalkanYangDisuspend();
    $this->info(Pembayaran::akhiriYangLewat().' pesanan kedaluwarsa dibatalkan.');
})->purpose('Batalkan pesanan yang lewat batas bayar atau pihaknya disuspend, dan kembalikan stoknya');

Schedule::command('pesanan:kedaluwarsa')->everyFiveMinutes()->withoutOverlapping();
