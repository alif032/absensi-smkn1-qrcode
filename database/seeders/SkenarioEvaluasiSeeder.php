<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\RekapPelanggaran;
use App\Models\Siswa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SkenarioEvaluasiSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }
        
        DB::transaction(function () {
            $hariIni = Carbon::today();

            // 1. Buat 1 Jurusan & 1 Kelas Dummy
            $jurusan = Jurusan::firstOrCreate(
                ['kode' => 'RPL'],
                ['nama' => 'Rekayasa Perangkat Lunak']
            );

            $kelas = Kelas::firstOrCreate(
                [
                    'jurusan_id' => $jurusan->id,
                    'tingkat'    => 'XII',
                    'nama'       => 'XII RPL 1',
                ]
            );

            // Ambil akun Wali Kelas dari seeder bawaan untuk simulasi otorisasi Siswa C
            $waliKelas = User::where('email', 'wali.kelas@smkn1.sch.id')->first();

            // 2. Buat 4 Siswa Dummy (barcode_code = NISN)
            $daftarSiswa = [
                'A' => [
                    'nisn'          => '0011223301',
                    'nis'           => '24251001',
                    'nama'          => 'Siswa A (Hadir & Sudah Pulang)',
                    'jenis_kelamin' => 'L',
                ],
                'B' => [
                    'nisn'          => '0011223302',
                    'nis'           => '24251002',
                    'nama'          => 'Siswa B (Hadir Tapi Kabur / Belum Pulang)',
                    'jenis_kelamin' => 'L',
                ],
                'C' => [
                    'nisn'          => '0011223303',
                    'nis'           => '24251003',
                    'nama'          => 'Siswa C (Izin Pulang Awal / Lomba)',
                    'jenis_kelamin' => 'P',
                ],
                'D' => [
                    'nisn'          => '0011223304',
                    'nis'           => '24251004',
                    'nama'          => 'Siswa D (Belum Absen Sama Sekali)',
                    'jenis_kelamin' => 'P',
                ],
            ];

            $modelsSiswa = [];

            foreach ($daftarSiswa as $kode => $item) {
                $siswa = Siswa::updateOrCreate(
                    ['nisn' => $item['nisn']],
                    [
                        'kelas_id'      => $kelas->id,
                        'jurusan_id'    => $jurusan->id,
                        'nis'           => $item['nis'],
                        'barcode_code'  => $item['nisn'],
                        'nama'          => $item['nama'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'no_hp_ortu'    => '081234567890',
                        'status'        => 'aktif',
                    ]
                );

                // Bersihkan data absensi & pelanggaran hari ini untuk siswa dummy ini agar simulasi selalu bersih
                RekapPelanggaran::where('siswa_id', $siswa->id)->delete();
                Absensi::where('siswa_id', $siswa->id)
                    ->whereDate('waktu_masuk', $hariIni)
                    ->delete();

                $modelsSiswa[$kode] = $siswa;
            }

            // 3. Manipulasi Data Tabel `absensis` Sesuai 4 Skenario Uji

            // SKENARIO 1 - Siswa A: Masuk pukul 06:20, Pulang pukul 15:10 (AMAN)
            Absensi::create([
                'siswa_id'        => $modelsSiswa['A']->id,
                'waktu_masuk'     => $hariIni->copy()->setTime(6, 20, 0),
                'waktu_pulang'    => $hariIni->copy()->setTime(15, 10, 0),
                'status'          => 'hadir',
                'menit_terlambat' => 0,
                'alasan'          => null,
                'diubah_oleh'     => null,
            ]);

            // SKENARIO 2 - Siswa B: Masuk pukul 06:25, BELUM absen pulang (TARGET CRON JOB TIDAK ABSEN PULANG)
            Absensi::create([
                'siswa_id'        => $modelsSiswa['B']->id,
                'waktu_masuk'     => $hariIni->copy()->setTime(6, 25, 0),
                'waktu_pulang'    => null,
                'status'          => 'hadir',
                'menit_terlambat' => 0,
                'alasan'          => null,
                'diubah_oleh'     => null,
            ]);

            // SKENARIO 3 - Siswa C: Masuk pukul 06:15, Izin Pulang Awal pukul 10:30 oleh Wali Kelas (PENGECUALIAN / AMAN)
            Absensi::create([
                'siswa_id'        => $modelsSiswa['C']->id,
                'waktu_masuk'     => $hariIni->copy()->setTime(6, 15, 0),
                'waktu_pulang'    => $hariIni->copy()->setTime(10, 30, 0),
                'status'          => 'hadir',
                'menit_terlambat' => 0,
                'alasan'          => 'Dispensasi pulang lebih awal mengikuti Lomba LKS tingkat Provinsi.',
                'diubah_oleh'     => $waliKelas?->id,
            ]);

            // SKENARIO 4 - Siswa D: Dibiarkan tanpa record di tabel `absensis` (TARGET AUTO-ALPA)
        });
    }
}