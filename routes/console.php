<?php

use App\Repositories\Contracts\JamOperasionalRepositoryInterface;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cron Job Evaluasi Presensi Harian & Deteksi Tidak Absen Pulang (Jam Dinamis via Cache)
$jamEvaluasi = app(JamOperasionalRepositoryInterface::class)->getJamEvaluasi();

Schedule::command('app:evaluasi-presensi-harian')
    ->dailyAt($jamEvaluasi)
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();