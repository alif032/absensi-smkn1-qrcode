<?php

namespace App\Repositories\Eloquent;

use App\Models\JamOperasional;
use App\Repositories\Contracts\JamOperasionalRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class JamOperasionalRepository implements JamOperasionalRepositoryInterface
{
    private const CACHE_KEY_PENGATURAN = 'jam_operasional.pengaturan_data';
    private const CACHE_KEY_JAM_EVALUASI = 'jam_operasional.jam_evaluasi';

    public function getPengaturan(): JamOperasional
    {
        // Menggunakan array/attributes murni di dalam cache untuk menghindari __PHP_Incomplete_Class
        $attributes = Cache::rememberForever(self::CACHE_KEY_PENGATURAN, function () {
            $model = JamOperasional::firstOrCreate(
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
            return $model->getAttributes();
        });

        $instance = new JamOperasional();
        $instance->setRawAttributes($attributes, true);
        $instance->exists = true;

        return $instance;
    }

    public function updatePengaturan(array $data): bool
    {
        $pengaturan = JamOperasional::firstOrCreate(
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

        $jamEvaluasi = $data['jam_evaluasi'] ?? ($pengaturan->jam_evaluasi ?? '22:00');

        $updated = $pengaturan->update([
            'jam_masuk' => $data['jam_masuk'],
            'jam_pulang' => $data['jam_pulang'],
            'jam_batas_pulang' => $data['jam_batas_pulang'],
            'jam_evaluasi' => $jamEvaluasi,
            'toleransi_terlambat_menit' => $data['toleransi_terlambat_menit'],
        ]);

        // Bersihkan dan perbarui cache
        Cache::forget(self::CACHE_KEY_PENGATURAN);
        Cache::forever(self::CACHE_KEY_JAM_EVALUASI, date('H:i', strtotime((string) $jamEvaluasi)));

        return $updated;
    }

    public function getJamEvaluasi(): string
    {
        try {
            return (string) Cache::rememberForever(self::CACHE_KEY_JAM_EVALUASI, function (): string {
                if (!Schema::hasTable('jam_operasionals')) {
                    return '22:00';
                }

                $pengaturan = JamOperasional::find(1);
                if (!$pengaturan || empty($pengaturan->jam_evaluasi)) {
                    return '22:00';
                }

                return date('H:i', strtotime((string) $pengaturan->jam_evaluasi));
            });
        } catch (Throwable) {
            return '22:00';
        }
    }
}