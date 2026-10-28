<?php

namespace App\Repositories\Contracts;

use App\Models\Absensi;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AbsensiRepositoryInterface
{
    public function getAbsensiHariIni(array $filters = []): LengthAwarePaginator;
    public function catatBarcodeMasuk(string $barcodeCode): array;
    public function catatBarcodePulang(string $barcodeCode): array;
    public function updateStatusManual(int $siswaId, string $status, ?string $alasan, bool $pulangAwal = false): bool;
    public function getStatistikHariIni(): array;
    public function getLogTerbaru(int $limit = 5): Collection;
    public function getRekapAbsensi(array $filters = []): Collection;
    public function getRekapLaporan(string $startDate, string $endDate): Collection;
    public function evaluasiPresensiHarian(?string $tanggal = null): array;
    public function getCatatanTidakAbsenPulang(array $filters = []): LengthAwarePaginator;
}