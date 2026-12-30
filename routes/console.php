<?php

use App\Support\BerkasPrivat;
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

Artisan::command('berkas:enkripsi {--dry-run : Hanya menghitung, tidak mengubah berkas}', function () {
    $dryRun = (bool) $this->option('dry-run');
    $n = BerkasPrivat::enkripsiLama($dryRun);

    $this->line(($dryRun ? 'Akan dienkripsi: ' : 'Dienkripsi: ').$n['dienkripsi']);
    $this->line("Sudah terenkripsi: {$n['sudah']}");
    $this->line("Tidak dikenali: {$n['asing']}");
    $this->line("Tidak bisa dibuka: {$n['rusak']}");
    $this->line("Gagal: {$n['gagal']}");

    return $n['asing'] + $n['rusak'] + $n['gagal'] ? 1 : 0;
})->purpose('Enkripsi berkas ijazah, NIB, dan bukti transfer lama yang masih polos');

Schedule::command('pesanan:kedaluwarsa')->everyFiveMinutes()->withoutOverlapping();
