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
            ->with(['kelas.konsentrasiKeahlian.programKeahlian'])
            ->when(!empty($this->filters['search']), function ($query) {
                $search = $this->filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('nisn', 'like', "%{$search}%")
                      ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->when(!empty($this->filters['kelas_id']), fn($q) => $q->where('kelas_id', $this->filters['kelas_id']))
            ->latest();
    }

    public function headings(): array
    {
        return [
            'NISN',
            'NIS',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Agama',
            'Kelas',
            'Konsentrasi Keahlian',
            'No. HP Ortu',
            'Status',
        ];
    }

    public function map($siswa): array
    {
        return [
            "'" . $siswa->nisn, // Mencegah angka 0 di depan NISN terpotong di Excel
            "'" . ($siswa->nis ?? ''),
            $siswa->nama,
            $siswa->jenis_kelamin === 'L' ? 'Laki-Laki' : 'Perempuan',
            $siswa->tempat_lahir,
            $siswa->tanggal_lahir,
            $siswa->agama,
            $siswa->kelas?->nama ?? '',
            $siswa->kelas?->konsentrasiKeahlian?->nama ?? '',
            "'" . ($siswa->no_hp_ortu ?? ''),
            ucfirst($siswa->status),
        ];
    }
}