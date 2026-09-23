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
        return Siswa::with(['kelas', 'jurusan'])
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('nisn', 'like', "%{$search}%")
                      ->orWhere('nis', 'like', "%{$search}%")
                      ->orWhere('barcode_code', 'like', "%{$search}%");
                });
            })
            ->when(!empty($filters['kelas_id']), function ($query) use ($filters) {
                $query->where('kelas_id', $filters['kelas_id']);
            })
            ->when(!empty($filters['jurusan_id']), function ($query) use ($filters) {
                $query->where('jurusan_id', $filters['jurusan_id']);
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();
    }

    public function findById(int $id): ?Siswa
    {
        return Siswa::with(['kelas', 'jurusan', 'absensi'])->find($id);
    }

    public function findByBarcode(string $barcodeCode): ?Siswa
    {
        return Siswa::where('barcode_code', $barcodeCode)->first();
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
        
        // Lewati baris header jika ada
        fgetcsv($handle, 1000, ',');

        DB::transaction(function () use ($handle) {
            while (($row = fgetcsv($handle, 1000, ',')) !== FALSE) {
                if (!empty($row[0])) {
                    Siswa::updateOrCreate(
                        ['nisn' => $row[0]],
                        [
                            'nama'          => $row[1] ?? '',
                            'kelas_id'      => $row[2] ?? null,
                            'jurusan_id'    => $row[3] ?? null,
                            'barcode_code'  => !empty($row[4]) ? $row[4] : $row[0],
                            'jenis_kelamin' => $row[5] ?? 'L',
                        ]
                    );
                }
            }
            fclose($handle);
        });

        return true;
    }
}