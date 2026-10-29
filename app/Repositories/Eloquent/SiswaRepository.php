<?php

namespace App\Repositories\Eloquent;

use App\Models\Siswa;
use App\Repositories\Contracts\SiswaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SiswaRepository implements SiswaRepositoryInterface
{
    public function getPaginated(array $filters = []): LengthAwarePaginator
    {
        return Siswa::with(['kelas.konsentrasiKeahlian'])
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('nisn', 'like', "%{$search}%")
                      ->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->when(!empty($filters['kelas_id']), function ($query) use ($filters) {
                $query->where('kelas_id', $filters['kelas_id']);
            })
            ->when(!empty($filters['konsentrasi_keahlian_id']), function ($query) use ($filters) {
                $query->whereHas('kelas', function ($q) use ($filters) {
                    $q->where('konsentrasi_keahlian_id', $filters['konsentrasi_keahlian_id']);
                });
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();
    }

    public function findById(int $id): ?Siswa
    {
        return Siswa::with(['kelas.konsentrasiKeahlian.programKeahlian', 'absensi'])->find($id);
    }

    public function findByNisn(string $nisn): ?Siswa
    {
        return Siswa::where('nisn', $nisn)->first();
    }

    public function create(array $data): Siswa
    {
        return Siswa::create($data);
    }

    public function update(int $id, array $data): bool
    {
        $siswa = Siswa::findOrFail($id);
        return $siswa->update($data);
    }

    public function delete(int $id): bool
    {
        $siswa = Siswa::findOrFail($id);
        return $siswa->delete();
    }

    public function importExcel($file): bool
    {
        $filePath = $file->getRealPath();
        $handle = fopen($filePath, 'r');
        
        // Lewati baris header
        fgetcsv($handle, 1000, ',');

        DB::transaction(function () use ($handle) {
            while (($row = fgetcsv($handle, 1000, ',')) !== FALSE) {
                if (!empty($row[0])) { // Asumsi kolom 0 adalah NISN
                    Siswa::updateOrCreate(
                        ['nisn' => $row[0]],
                        [
                            'nis'           => $row[1] ?? null,
                            'nama'          => $row[2] ?? '',
                            'kelas_id'      => $row[3] ?? null,
                            'jenis_kelamin' => $row[4] ?? 'L',
                            'tempat_lahir'  => $row[5] ?? '-',
                            'tanggal_lahir' => $row[6] ?? '2000-01-01',
                            'agama'         => $row[7] ?? 'Islam',
                            'no_hp_ortu'    => $row[8] ?? null,
                            'status'        => 'aktif',
                        ]
                    );
                }
            }
            fclose($handle);
        });

        return true;
    }
}