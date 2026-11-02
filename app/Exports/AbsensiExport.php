<?php

namespace App\Exports;

use App\Repositories\Contracts\AbsensiRepositoryInterface;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use App\Models\Absensi;

class AbsensiExport implements FromCollection, WithHeadings, WithMapping
{
    protected $startDate;
    protected $endDate;
    protected $absensiRepo;

    public function __construct(string $startDate, string $endDate)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->absensiRepo = app(AbsensiRepositoryInterface::class);
    }

    public function collection()
    {
        return $this->absensiRepo->getRekapAbsensi([
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
        ]);
    }

    public function headings(): array
    {
        return [
            'NISN',
            'NIS',
            'Nama Siswa',
            'Kelas',
            'Tanggal',
            'Waktu Masuk',
            'Waktu Pulang',
            'Status',
            'Keterlambatan (Menit)',
            'Alasan',
        ];
    }

    public function map($absensi): array
    {
        return [
            $absensi->siswa->nisn ?? '-',
            $absensi->siswa->nis ?? '-',
            $absensi->siswa->nama ?? '-',
            $absensi->siswa?->kelas?->nama ?? '-',
            $absensi->waktu_masuk ? $absensi->waktu_masuk->format('Y-m-d') : '-',
            $absensi->waktu_masuk ? $absensi->waktu_masuk->format('H:i') : '-',
            $absensi->waktu_pulang ? $absensi->waktu_pulang->format('H:i') : '-',
            strtoupper($absensi->status),
            $absensi->menit_terlambat > 0 ? $absensi->menit_terlambat : '-',
            $absensi->alasan ?? '-',
        ];
    }
}