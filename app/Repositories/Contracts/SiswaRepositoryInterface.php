<?php

namespace App\Repositories\Contracts;

use App\Models\Siswa;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface SiswaRepositoryInterface
{
    public function getPaginated(array $filters = []): LengthAwarePaginator; // Ambil daftar data siswa (dengan filter & pagination)
    public function findById(int $id): ?Siswa; // Cari detail siswa berdasarkan ID
    public function findByNisn(string $nisn): ?Siswa; // Cari detail siswa berdasarkan NISN
    public function create(array $data): Siswa; // Tambah data siswa baru
    public function update(int $id, array $data): bool; // Edit/update data siswa berdasarkan ID
    public function delete(int $id): bool; // Hapus data siswa berdasarkan ID
    public function importExcel($file): bool;
    public function importExcelCollection(\Illuminate\Support\Collection $rows): int;
    public function importProgramKeahlianCollection(\Illuminate\Support\Collection $rows): int;
    public function importPegawaiCollection(\Illuminate\Support\Collection $rows): int;
    public function importWorkbookFile($file): array;
    public function resetMasterData(): void;
}