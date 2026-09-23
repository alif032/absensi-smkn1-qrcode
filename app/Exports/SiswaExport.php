<?php

namespace App\Exports;

use App\Models\Siswa;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SiswaExport implements FromQuery, WithHeadings, WithMapping
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        return Siswa::query()
            ->with(['kelas', 'jurusan'])
            ->when(!empty($this->filters['search']), function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('nisn', 'like', "%{$search}%")
                      ->orWhere('nis', 'like', "%{$search}%")
                      ->orWhere('barcode_code', 'like', "%{$search}%");
                });
            })
            ->when(!empty($this->filters['kelas_id']), fn($q) => $q->where('kelas_id', $this->filters['kelas_id']))
            ->when(!empty($this->filters['jurusan_id']), fn($q) => $q->where('jurusan_id', $this->filters['jurusan_id']))
            ->latest();
    }

    public function headings(): array
    {
        return [
            'NISN',
            'NIS',
            'Nama',
            'Jenis Kelamin',
            'Kelas',
            'Jurusan',
            'Barcode Code',
            'No HP Ortu',
            'Status',
        ];
    }

    public function map($siswa): array
    {
        return [
            "'" . $siswa->nisn, // Menggunakan prefix "'" agar format string/nomor tidak hilang 0 di depan
            "'" . ($siswa->nis ?? ''),
            $siswa->nama,
            $siswa->jenis_kelamin,
            $siswa->kelas?->nama ?? '',
            $siswa->jurusan?->nama ?? '',
            "'" . $siswa->barcode_code,
            "'" . ($siswa->no_hp_ortu ?? ''),
            ucfirst($siswa->status),
        ];
    }
}