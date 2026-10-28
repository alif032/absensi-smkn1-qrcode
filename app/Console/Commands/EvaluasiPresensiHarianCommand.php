<?php

namespace App\Console\Commands;

use App\Repositories\Contracts\AbsensiRepositoryInterface;
use Illuminate\Console\Command;

class EvaluasiPresensiHarianCommand extends Command
{
    /**
     * Nama dan signature dari console command.
     *
     * @var string
     */
    protected $signature = 'app:evaluasi-presensi-harian {--tanggal= : Tanggal evaluasi (YYYY-MM-DD), default hari ini}';

    /**
     * Deskripsi console command.
     *
     * @var string
     */
    protected $description = 'Mengevaluasi presensi harian: mencatat auto-alpa dan mendeteksi siswa yang tidak absen pulang';

    /**
     * Eksekusi console command.
     */
    public function handle(AbsensiRepositoryInterface $absensiRepo): int
    {
        $tanggal = $this->option('tanggal');
        $tanggalStr = is_string($tanggal) && $tanggal !== '' ? $tanggal : null;

        $result = $absensiRepo->evaluasiPresensiHarian($tanggalStr);

        if ($result['success']) {
            $this->info($result['message']);
        } else {
            $this->warn($result['message']);
        }

        return self::SUCCESS;
    }
}