<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cron Job Evaluasi Presensi Harian & Deteksi Tidak Absen Pulang (Setiap Pukul 22:00 WIB)
Schedule::command('app:evaluasi-presensi-harian')
    ->dailyAt('22:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
