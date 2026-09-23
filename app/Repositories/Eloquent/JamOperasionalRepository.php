<?php

namespace App\Repositories\Eloquent;

use App\Models\JamOperasional;
use App\Repositories\Contracts\JamOperasionalRepositoryInterface;

class JamOperasionalRepository implements JamOperasionalRepositoryInterface
{
    public function getPengaturan(): JamOperasional
    {
        // Mengambil baris pertama atau membuat default jika tabel masih kosong
        return JamOperasional::firstOrCreate(
            ['id' => 1],
            [
                'hari' => 'Senin-Jumat',
                'jam_masuk' => '06:30:00',
                'jam_pulang' => '15:00:00',
                'jam_batas_pulang' => '18:00:00',
                'toleransi_terlambat_menit' => 0, // atau disimpan sebagai menit
                'is_libur' => false,
            ]
        );
    }

    public function updatePengaturan(array $data): bool
    {
        $pengaturan = $this->getPengaturan();
        return $pengaturan->update([
            'jam_masuk' => $data['jam_masuk'],
            'jam_pulang' => $data['jam_pulang'],
            'jam_batas_pulang' => $data['jam_batas_pulang'],
            'toleransi_terlambat_menit' => $data['toleransi_terlambat_menit'],
        ]);
    }
}