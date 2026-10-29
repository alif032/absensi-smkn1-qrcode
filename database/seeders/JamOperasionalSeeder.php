<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JamOperasional;

class JamOperasionalSeeder extends Seeder
{
    public function run(): void
    {
        JamOperasional::firstOrCreate(
            ['id' => 1],
            [
                'hari' => 'Senin-Jumat',
                'jam_masuk' => '06:30:00',
                'jam_pulang' => '15:00:00',
                'jam_batas_pulang' => '18:00:00',
                'jam_evaluasi' => '22:00:00',
                'toleransi_terlambat_menit' => 0,
                'is_libur' => false,
            ]
        );
    }
}