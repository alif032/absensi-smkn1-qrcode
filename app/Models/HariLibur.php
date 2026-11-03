<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class HariLibur extends Model
{
    protected $table = 'hari_liburs';

    protected $fillable = [
        'nama',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date:Y-m-d',
        'tanggal_selesai' => 'date:Y-m-d',
    ];

    /**
     * Memeriksa apakah suatu tanggal merupakan Hari Libur (Nasional / Sekolah / Cuti Bersama)
     * atau Hari Libur Akhir Pekan (Sabtu & Minggu).
     *
     * @param  Carbon|string|null  $tanggal
     * @return array{is_libur: bool, nama: string, kategori: string, label: string}|null
     */
    public static function cekHariLibur(Carbon|string|null $tanggal = null): ?array
    {
        $targetDate = $tanggal instanceof Carbon
            ? $tanggal->copy()->startOfDay()
            : ($tanggal ? Carbon::parse($tanggal)->startOfDay() : Carbon::today());

        $dateString = $targetDate->toDateString();

        // 1. Cek terlebih dahulu di tabel hari_liburs (Rentang tanggal_mulai s/d tanggal_selesai)
        if (Schema::hasTable('hari_liburs')) {
            $jadwalLibur = self::query()
                ->whereDate('tanggal_mulai', '<=', $dateString)
                ->whereDate('tanggal_selesai', '>=', $dateString)
                ->first();

            if ($jadwalLibur) {
                $labelKategori = match ($jadwalLibur->kategori) {
                    'nasional'     => 'Libur Nasional',
                    'cuti_bersama' => 'Cuti Bersama',
                    default        => 'Libur Akademik Sekolah',
                };

                return [
                    'is_libur' => true,
                    'nama'     => $jadwalLibur->nama,
                    'kategori' => $jadwalLibur->kategori,
                    'label'    => "{$labelKategori}: {$jadwalLibur->nama}",
                ];
            }
        }

        // 2. Cek apakah jatuh pada Akhir Pekan (Sabtu atau Minggu)
        if ($targetDate->isWeekend()) {
            $namaHari = $targetDate->isSaturday() ? 'Sabtu' : 'Minggu';

            return [
                'is_libur' => true,
                'nama'     => "Akhir Pekan (Hari {$namaHari})",
                'kategori' => 'akhir_pekan',
                'label'    => "Libur Akhir Pekan (Hari {$namaHari})",
            ];
        }

        return null;
    }

    /**
     * Helper boolean cepat untuk mengecek apakah tanggal terkait sedang libur.
     */
    public static function sedangLibur(Carbon|string|null $tanggal = null): bool
    {
        return self::cekHariLibur($tanggal) !== null;
    }
}