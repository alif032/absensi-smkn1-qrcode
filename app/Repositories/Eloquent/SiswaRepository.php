<?php

namespace App\Repositories\Eloquent;

use App\Models\Siswa;
use App\Repositories\Contracts\SiswaRepositoryInterface;
use App\Support\AcademicScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SiswaRepository implements SiswaRepositoryInterface
{
    public function getPaginated(array $filters = []): LengthAwarePaginator
    {
        // Default tampilkan hanya siswa 'aktif' kecuali user memilih 'semua' atau status spesifik
        $statusFilter = $filters['status'] ?? 'aktif';

        $query = Siswa::with(['kelas.konsentrasiKeahlian.programKeahlian']);
        AcademicScope::applyToSiswa($query);

        return $query
            ->when($statusFilter !== 'semua', function ($query) use ($statusFilter) {
                $query->where('status', $statusFilter);
            })
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = trim($filters['search']);
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%")
                        ->orWhere('nis', 'like', "%{$search}%")
                        ->orWhereHas('kelas', function ($kQuery) use ($search) {
                            $kQuery->where('nama', 'like', "%{$search}%")
                                ->orWhereHas('konsentrasiKeahlian', function ($kkQuery) use ($search) {
                                    $kkQuery->where('nama', 'like', "%{$search}%")
                                        ->orWhere('kode', 'like', "%{$search}%")
                                        ->orWhereHas('programKeahlian', function ($pkQuery) use ($search) {
                                            $pkQuery->where('nama', 'like', "%{$search}%")
                                                ->orWhere('kode', 'like', "%{$search}%");
                                        });
                                });
                        });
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
            ->orderBy('nama', 'asc')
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
        $this->importWorkbookFile($file);
        return true;
    }

    /**
     * Memproses 1 file Excel (bisa berisi 1 sheet atau banyak sheet sekaligus).
     */
    public function importWorkbookFile($file): array
    {
        $allSheets = \Maatwebsite\Excel\Facades\Excel::toArray(new \App\Imports\MasterDataImport, $file);

        $programSheets = [];
        $siswaSheets = [];
        $pegawaiSheets = [];

        foreach ($allSheets as $sheetRows) {
            if (empty($sheetRows) || count($sheetRows) < 2) {
                continue;
            }

            $sheetType = $this->detectSheetType($sheetRows);

            if ($sheetType === 'program') {
                $programSheets[] = $sheetRows;
            } elseif ($sheetType === 'siswa') {
                $siswaSheets[] = $sheetRows;
            } elseif ($sheetType === 'pegawai') {
                $pegawaiSheets[] = $sheetRows;
            }
        }

        $this->importAnomalies = [];

        $summary = [
            'program_count' => 0,
            'rombel_count' => 0,
            'siswa_count' => 0,
            'pegawai_count' => 0,
            'anomalies' => [],
        ];

        // 1. Jalankan Sheet Program & Konsentrasi Keahlian TERLEBIH DAHULU agar seluruh Rombel X, XI, XII terbentuk
        foreach ($programSheets as $rows) {
            $summary['program_count'] += $this->importProgramKeahlianCollection(collect($rows));
        }

        // 2. Jalankan seluruh Sheet Siswa
        foreach ($siswaSheets as $rows) {
            $summary['siswa_count'] += $this->importExcelCollection(collect($rows));
        }

        // 3. Simpan seluruh baris Sheet Pegawai ke tabel `pegawais`
        foreach ($pegawaiSheets as $rows) {
            $summary['pegawai_count'] += $this->importPegawaiCollection(collect($rows));
        }

        $summary['rombel_count'] = \App\Models\Kelas::count();
        $summary['anomalies'] = $this->importAnomalies;

        return $summary;
    }

    /**
     * Menyimpan catatan baris anomali (misal NISN kosong atau duplikat di Excel)
     */
    protected array $importAnomalies = [];

    /**
     * Reset / Kosongkan seluruh data master (Siswa, Kelas, Konsentrasi, Program, Bidang, Pegawai) untuk uji ulang bersih.
     */
    public function resetMasterData(): void
    {
        DB::transaction(function () {
            \App\Models\RekapPelanggaran::query()->delete();
            \App\Models\Absensi::query()->delete();
            \App\Models\RiwayatKelasSiswa::query()->delete();
            Siswa::query()->delete();
            \App\Models\Kelas::query()->delete();
            \App\Models\KonsentrasiKeahlian::query()->delete();
            \App\Models\ProgramKeahlian::query()->delete();
            \App\Models\BidangKeahlian::query()->delete();
            \App\Models\Pegawai::query()->delete();
        });
    }

    /**
     * Mendeteksi tipe sheet dengan memindai 10 baris pertama.
     */
    protected function detectSheetType(array $sheetRows): ?string
    {
        $maxScan = min(10, count($sheetRows));
        $combinedTokens = [];

        for ($i = 0; $i < $maxScan; $i++) {
            $row = $sheetRows[$i] ?? [];
            if (!is_array($row)) {
                continue;
            }
            foreach ($row as $cell) {
                $val = strtolower(trim(preg_replace('/\s+/', ' ', (string) $cell)));
                if ($val !== '') {
                    $combinedTokens[] = $val;
                }
            }
        }

        $joined = ' | ' . implode(' | ', $combinedTokens) . ' | ';

        if (
            str_contains($joined, 'bidang keahlian') ||
            str_contains($joined, 'program keahlian') ||
            str_contains($joined, 'kode pk') ||
            str_contains($joined, 'kode kk') ||
            str_contains($joined, 'kompetensi keahlian') ||
            str_contains($joined, 'konsentrasi keahlian')
        ) {
            return 'program';
        }

        if (
            str_contains($joined, 'kode pegawai') ||
            str_contains($joined, 'tipe pegawai') ||
            str_contains($joined, 'status pegawai') ||
            str_contains($joined, 'nama lengkap dengan gelar')
        ) {
            return 'pegawai';
        }

        if (
            in_array('nisn', $combinedTokens, true) ||
            (in_array('nis', $combinedTokens, true) && (in_array('nama', $combinedTokens, true) || str_contains($joined, 'jenis kelamin')))
        ) {
            return 'siswa';
        }

        return null;
    }

    /**
     * Impor Program Keahlian, Konsentrasi Keahlian, dan Rombel sesuai aturan SMK:
     * - Kelas X (10)  : Penamaan mengikuti KODE PROGRAM KEAHLIAN (Kode PK), misal: X TM 1..5, X TO 1..4, X TPFL 1..3, X PPLG 1..2
     * - Kelas XI & XII: Penamaan mengikuti KODE KONSENTRASI KEAHLIAN (Kode KK), misal: XI TP 1..4, XI DGM 1..2, XI TPL 1..3, XI RPL 1..2
     */
    public function importProgramKeahlianCollection(\Illuminate\Support\Collection $rows): int
    {
        $rowsArray = $rows->toArray();
        $maxScan = min(10, count($rowsArray));

        $colMap = [
            'bidang' => null,
            'program' => null,
            'kode_pk' => null,
            'konsentrasi' => null,
            'kode_kk' => null,
            'x' => null,
            'xi' => null,
            'xii' => null,
        ];

        $firstHeaderRow = null;
        $lastHeaderRow = 0;

        // Pindai hanya pada area header (maksimal 3 baris sejak baris 'Bidang Keahlian' ditemukan)
        for ($r = 0; $r < $maxScan; $r++) {
            if ($firstHeaderRow !== null && $r > $firstHeaderRow + 2) {
                break;
            }

            $row = is_array($rowsArray[$r]) ? $rowsArray[$r] : $rowsArray[$r]->toArray();
            foreach ($row as $c => $cell) {
                $val = strtolower(trim(preg_replace('/\s+/', ' ', (string) $cell)));
                if ($val === '') {
                    continue;
                }

                if ($colMap['bidang'] === null && str_contains($val, 'bidang keahlian')) {
                    $colMap['bidang'] = $c;
                    $firstHeaderRow ??= $r;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                } elseif ($colMap['program'] === null && str_contains($val, 'program keahlian')) {
                    $colMap['program'] = $c;
                    $firstHeaderRow ??= $r;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                } elseif ($colMap['kode_pk'] === null && (str_contains($val, 'kode pk') || $val === 'kode program')) {
                    $colMap['kode_pk'] = $c;
                    $firstHeaderRow ??= $r;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                } elseif ($colMap['konsentrasi'] === null && (str_contains($val, 'kompetensi') || str_contains($val, 'konsentrasi'))) {
                    $colMap['konsentrasi'] = $c;
                    $firstHeaderRow ??= $r;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                } elseif ($colMap['kode_kk'] === null && (str_contains($val, 'kode kk') || $val === 'kode konsentrasi')) {
                    $colMap['kode_kk'] = $c;
                    $firstHeaderRow ??= $r;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                } elseif ($colMap['x'] === null && in_array($val, ['x', '10', 'kelas x', 'kelas 10'], true)) {
                    $colMap['x'] = $c;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                } elseif ($colMap['xi'] === null && in_array($val, ['xi', '11', 'kelas xi', 'kelas 11'], true)) {
                    $colMap['xi'] = $c;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                } elseif ($colMap['xii'] === null && in_array($val, ['xii', '12', 'kelas xii', 'kelas 12'], true)) {
                    $colMap['xii'] = $c;
                    $lastHeaderRow = max($lastHeaderRow, $r);
                }
            }
        }

        $importedCount = 0;

        DB::transaction(function () use ($rowsArray, $colMap, $lastHeaderRow, &$importedCount) {
            $lastBidang = 'Teknologi dan Rekayasa';
            $lastProgram = '';
            $lastKodePk = '';

            // Counter urutan rombel Kelas X per Kode PK (agar jika 1 Program Keahlian punya 2 Konsentrasi seperti TM -> TP & DGM, nomor kelas X berlanjut: X TM 1..5)
            $rombelXCounterByPk = [];

            for ($r = $lastHeaderRow + 1; $r < count($rowsArray); $r++) {
                $row = is_array($rowsArray[$r]) ? $rowsArray[$r] : $rowsArray[$r]->toArray();

                $rawBidang = $colMap['bidang'] !== null ? trim((string) ($row[$colMap['bidang']] ?? '')) : '';
                $rawProgram = $colMap['program'] !== null ? trim((string) ($row[$colMap['program']] ?? '')) : '';
                $rawKodePk = $colMap['kode_pk'] !== null ? trim((string) ($row[$colMap['kode_pk']] ?? '')) : '';
                $namaKonsentrasi = $colMap['konsentrasi'] !== null ? trim((string) ($row[$colMap['konsentrasi']] ?? '')) : '';
                $kodeKk = $colMap['kode_kk'] !== null ? strtoupper(trim((string) ($row[$colMap['kode_kk']] ?? ''))) : '';

                // Lewati baris total (Σ) di bagian bawah tabel (di mana nama konsentrasi & kode KK kosong)
                if ($namaKonsentrasi === '' && $kodeKk === '') {
                    continue;
                }

                // Carry-forward untuk sel vertikal yang di-merge di Excel
                if ($rawBidang !== '') {
                    $lastBidang = $rawBidang;
                }
                if ($rawProgram !== '') {
                    $lastProgram = $rawProgram;
                }
                if ($rawKodePk !== '') {
                    $lastKodePk = strtoupper($rawKodePk);
                }

                if ($kodeKk === '') {
                    $kodeKk = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $namaKonsentrasi), 0, 15));
                }

                $kodePkFinal = $lastKodePk !== ''
                    ? substr($lastKodePk, 0, 10)
                    : substr($kodeKk, 0, 10);

                $namaProgramFinal = $lastProgram !== '' ? $lastProgram : $namaKonsentrasi;

                // 1. Upsert Bidang Keahlian
                $bidang = \App\Models\BidangKeahlian::firstOrCreate([
                    'nama' => $lastBidang ?: 'Teknologi dan Rekayasa',
                ]);

                // 2. Upsert Program Keahlian
                $program = \App\Models\ProgramKeahlian::updateOrCreate(
                    ['kode' => $kodePkFinal],
                    [
                        'bidang_keahlian_id' => $bidang->id,
                        'nama' => $namaProgramFinal,
                    ]
                );

                // 3. Upsert Konsentrasi Keahlian
                $konsentrasi = \App\Models\KonsentrasiKeahlian::updateOrCreate(
                    ['kode' => substr($kodeKk, 0, 15)],
                    [
                        'program_keahlian_id' => $program->id,
                        'nama' => $namaKonsentrasi ?: $kodeKk,
                    ]
                );

                // 4A. Generate Rombel TINGKAT X (Menggunakan KODE PK, contoh: X TM 1..5, X TPFL 1..3, X PPLG 1..2)
                $jumlahX = $colMap['x'] !== null ? (int) ($row[$colMap['x']] ?? 0) : 0;
                if (!isset($rombelXCounterByPk[$kodePkFinal])) {
                    $rombelXCounterByPk[$kodePkFinal] = 0;
                }
                for ($i = 1; $i <= $jumlahX; $i++) {
                    $rombelXCounterByPk[$kodePkFinal]++;
                    $nomorRombelX = $rombelXCounterByPk[$kodePkFinal];
                    $namaKelasX = "X {$kodePkFinal} {$nomorRombelX}";

                    \App\Models\Kelas::updateOrCreate(
                        [
                            'tingkat' => 'X',
                            'nama' => $namaKelasX,
                        ],
                        [
                            'konsentrasi_keahlian_id' => $konsentrasi->id,
                        ]
                    );
                }

                // 4B. Generate Rombel TINGKAT XI & XII (Menggunakan KODE KK, contoh: XI TP 1..4, XII TPL 1..3)
                foreach (['xi' => 'XI', 'xii' => 'XII'] as $colKey => $tingkatLabel) {
                    $colIdx = $colMap[$colKey];
                    $jumlahRombel = $colIdx !== null ? (int) ($row[$colIdx] ?? 0) : 0;

                    for ($i = 1; $i <= $jumlahRombel; $i++) {
                        $namaKelas = "{$tingkatLabel} {$kodeKk} {$i}";
                        \App\Models\Kelas::updateOrCreate(
                            [
                                'tingkat' => $tingkatLabel,
                                'nama' => $namaKelas,
                            ],
                            [
                                'konsentrasi_keahlian_id' => $konsentrasi->id,
                            ]
                        );
                    }
                }

                $importedCount++;
            }
        });

        return $importedCount;
    }

    public function importExcelCollection(\Illuminate\Support\Collection $rows): int
    {
        $rowsArray = $rows->toArray();
        $maxScan = min(10, count($rowsArray));

        $headerRowIdx = null;
        $colMap = [
            'nis' => null,
            'nisn' => null,
            'kelas' => null,
            'nama' => null,
            'jk' => null,
            'tempat_lahir' => null,
            'tanggal_lahir' => null,
            'agama' => null,
            'no_hp_ortu' => null,
            'status' => null,
        ];

        for ($r = 0; $r < $maxScan; $r++) {
            $row = is_array($rowsArray[$r]) ? $rowsArray[$r] : $rowsArray[$r]->toArray();
            $normalized = array_map(fn($v) => strtolower(trim(preg_replace('/\s+/', ' ', (string) $v))), $row);

            if (in_array('nisn', $normalized, true) || (in_array('nis', $normalized, true) && in_array('nama', $normalized, true))) {
                $headerRowIdx = $r;
                foreach ($normalized as $c => $val) {
                    if ($val === 'nisn') {
                        $colMap['nisn'] = $c;
                    } elseif ($val === 'nis' || $val === 'no induk') {
                        $colMap['nis'] = $c;
                    } elseif (in_array($val, ['kelas', 'rombel', 'nama kelas'], true)) {
                        $colMap['kelas'] = $c;
                    } elseif (in_array($val, ['nama', 'nama lengkap', 'nama siswa'], true)) {
                        $colMap['nama'] = $c;
                    } elseif (in_array($val, ['jenis kelamin', 'jk', 'l/p', 'gender', 'kelamin'], true)) {
                        $colMap['jk'] = $c;
                    } elseif (str_contains($val, 'tempat lahir') || $val === 'tmp lahir') {
                        $colMap['tempat_lahir'] = $c;
                    } elseif (str_contains($val, 'tanggal lahir') || $val === 'tgl lahir') {
                        $colMap['tanggal_lahir'] = $c;
                    } elseif ($val === 'agama') {
                        $colMap['agama'] = $c;
                    } elseif (str_contains($val, 'hp') || str_contains($val, 'telepon') || str_contains($val, 'ortu')) {
                        $colMap['no_hp_ortu'] = $c;
                    } elseif (str_contains($val, 'status') || in_array($val, ['ket', 'keterangan', 'mutasi'], true)) {
                        $colMap['status'] = $c;
                    }
                }
                break;
            }
        }

        if ($headerRowIdx === null) {
            return 0;
        }

        $importedCount = 0;
        $dataRows = array_slice($rowsArray, $headerRowIdx + 1);

        $kelasCache = [];
        foreach (\App\Models\Kelas::all() as $k) {
            $kelasCache[strtoupper(trim($k->nama))] = $k->id;
        }

        // Lacak NISN yang sudah diproses di dalam file Excel ini untuk mendeteksi jika ada 2 siswa berbeda dengan NISN ganda di Excel
        $seenNisnInExcel = [];

        foreach (array_chunk($dataRows, 400) as $chunkIdx => $chunk) {
            DB::transaction(function () use ($chunk, $chunkIdx, $headerRowIdx, $colMap, &$kelasCache, &$importedCount, &$seenNisnInExcel) {
                foreach ($chunk as $offset => $rawRow) {
                    $excelRowNumber = $headerRowIdx + 2 + ($chunkIdx * 400) + $offset;
                    $row = is_array($rawRow) ? $rawRow : $rawRow->toArray();

                    $nama = $colMap['nama'] !== null ? trim((string) ($row[$colMap['nama']] ?? '')) : '';
                    $rawNisn = $colMap['nisn'] !== null ? trim(ltrim((string) ($row[$colMap['nisn']] ?? ''), "'")) : '';
                    $rawNis = $colMap['nis'] !== null ? trim(ltrim((string) ($row[$colMap['nis']] ?? ''), "'")) : '';

                    // Lewati jika baris benar-benar kosong seluruhnya atau merupakan pengulangan baris header
                    if ($nama === '' && $rawNisn === '' && $rawNis === '') {
                        continue;
                    }
                    if (strtolower($nama) === 'nama' && strtolower($rawNisn) === 'nisn') {
                        continue;
                    }

                    // SANITY CHECK: Tolak baris anomali/rusak di mana kolom Nama tidak mengandung huruf alfabet
                    // atau nilai Nama sama persis dengan nilai NISN / NIS
                    if (
                        !preg_match('/[a-zA-Z]{2,}/', $nama) ||
                        ($rawNisn !== '' && $nama === $rawNisn) ||
                        ($rawNis !== '' && $nama === $rawNis)
                    ) {
                        $this->importAnomalies[] = "Baris Excel #{$excelRowNumber} dilewati: Data korup/bukan nama siswa valid (Nama tertulis: '{$nama}').";
                        continue;
                    }

                    // Bersihkan karakter strip '-' atau spasi pada NISN & NIS
                    $cleanNisn = preg_replace('/[^A-Za-z0-9]/', '', $rawNisn);
                    $cleanNis = preg_replace('/[^A-Za-z0-9]/', '', $rawNis);

                    $nisn = substr($cleanNisn, 0, 10);
                    $nis = substr($cleanNis, 0, 10);

                    if ($nisn === '' && $nis !== '') {
                        $nisn = $nis;
                    }

                    // Jika siswa punya Nama valid di Excel tapi NISN & NIS kosong (atau berisi '-'), buatkan NISN sementara agar TIDAK TERLEWAT
                    if ($nisn === '') {
                        $nisn = 'TMP' . str_pad((string) $excelRowNumber, 7, '0', STR_PAD_LEFT);
                        $this->importAnomalies[] = "Baris Excel #{$excelRowNumber} ({$nama}): Kolom NISN kosong, diberikan kode sementara {$nisn}.";
                    }

                    // Cek apakah NISN ini sudah dipakai oleh siswa LAIN di baris Excel sebelumnya (NISN ganda di Excel)
                    if (isset($seenNisnInExcel[$nisn]) && strtolower($seenNisnInExcel[$nisn]) !== strtolower($nama)) {
                        $nisnAsli = $nisn;
                        $nisn = 'DUP' . str_pad((string) $excelRowNumber, 7, '0', STR_PAD_LEFT);
                        $this->importAnomalies[] = "Baris Excel #{$excelRowNumber} ({$nama}): NISN {$nisnAsli} bentrok/ganda dengan {$seenNisnInExcel[$nisnAsli]}, disimpan dengan kode {$nisn}.";
                    } else {
                        $seenNisnInExcel[$nisn] = $nama;
                    }

                    $nisNullable = $nis !== '' ? $nis : null;
                    if ($nisNullable !== null) {
                        $conflictNis = Siswa::where('nis', $nisNullable)->where('nisn', '!=', $nisn)->exists();
                        if ($conflictNis) {
                            $nisNullable = null;
                        }
                    }

                    $namaKelasRaw = $colMap['kelas'] !== null ? trim((string) ($row[$colMap['kelas']] ?? '')) : '';
                    $kelasId = $this->resolveOrCreateKelasId($namaKelasRaw, $kelasCache);

                    $rawJk = $colMap['jk'] !== null ? strtoupper(trim((string) ($row[$colMap['jk']] ?? 'L'))) : 'L';
                    $jenisKelamin = (str_starts_with($rawJk, 'P') || str_starts_with($rawJk, 'W')) ? 'P' : 'L';

                    $tempatLahir = $colMap['tempat_lahir'] !== null ? trim((string) ($row[$colMap['tempat_lahir']] ?? '-')) : '-';
                    if ($tempatLahir === '') {
                        $tempatLahir = '-';
                    }

                    $agama = $colMap['agama'] !== null ? trim((string) ($row[$colMap['agama']] ?? 'Islam')) : 'Islam';
                    if ($agama === '') {
                        $agama = 'Islam';
                    }

                    $tanggalLahir = '2008-01-01';
                    if ($colMap['tanggal_lahir'] !== null && !empty($row[$colMap['tanggal_lahir']])) {
                        $rawTgl = $row[$colMap['tanggal_lahir']];
                        if (is_numeric($rawTgl)) {
                            try {
                                $tanggalLahir = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $rawTgl)->format('Y-m-d');
                            } catch (\Throwable) {
                                $tanggalLahir = '2008-01-01';
                            }
                        } else {
                            $parsed = strtotime((string) $rawTgl);
                            if ($parsed !== false) {
                                $tanggalLahir = date('Y-m-d', $parsed);
                            }
                        }
                    }

                    // Klasifikasi Cerdas Status Siswa (Mendeteksi kalimat seperti "Pindah ke SMK X...", dll.)
                    $rawStatusText = $colMap['status'] !== null ? trim((string) ($row[$colMap['status']] ?? '')) : '';
                    $statusFinal = $this->classifyStudentStatus($rawStatusText);

                    $noHpOrtu = $colMap['no_hp_ortu'] !== null ? trim(ltrim((string) ($row[$colMap['no_hp_ortu']] ?? ''), "'")) : null;

                    Siswa::updateOrCreate(
                        ['nisn' => $nisn],
                        [
                            'kelas_id' => $kelasId,
                            'nis' => $nisNullable,
                            'nama' => $nama !== '' ? $nama : "Siswa {$nisn}",
                            'jenis_kelamin' => $jenisKelamin,
                            'tempat_lahir' => substr($tempatLahir, 0, 100),
                            'tanggal_lahir' => $tanggalLahir,
                            'agama' => substr($agama, 0, 20),
                            'no_hp_ortu' => $noHpOrtu !== '' ? substr((string) $noHpOrtu, 0, 20) : null,
                            'status' => $statusFinal,
                        ]
                    );

                    $importedCount++;
                }
            });
        }

        return $importedCount;
    }

    /**
     * Smart Classifier untuk mengubah kalimat keterangan di kolom Status Excel menjadi enum database yang tepat.
     * Contoh: "Pindah ke SMK Negeri 2..." -> 'pindah' (Otomatis tidak muncul di daftar absen aktif).
     */
    protected function classifyStudentStatus(string $rawStatus): string
    {
        $clean = strtolower(trim($rawStatus));

        if ($clean === '' || $clean === '-' || $clean === 'aktif' || $clean === 'active') {
            return 'aktif';
        }

        // 1. Deteksi kata kunci PKL / Magang / Prakerin
        if (preg_match('/(pkl|magang|prakerin|praktik\s*kerja)/i', $clean)) {
            return 'pkl';
        }

        // 2. Deteksi kata kunci Lulus
        if (preg_match('/(lulus|tamat)/i', $clean)) {
            return 'lulus';
        }

        // 3. Deteksi kata kunci Pindah / Mutasi (Contoh: "Pindah ke SMK...")
        if (preg_match('/(pindah|mutasi)/i', $clean)) {
            return 'pindah';
        }

        // 4. Deteksi kata kunci Mengundurkan Diri / Berhenti
        if (preg_match('/(undur|mengundurkan|berhenti)/i', $clean)) {
            return 'mengundurkan diri';
        }

        // 5. Deteksi kata kunci Keluar / DO / Non-Aktif / Meninggal
        if (preg_match('/(keluar|drop\s*out|\bdo\b|dikeluarkan|non\s*aktif|tidak\s*aktif|meninggal|wafat)/i', $clean)) {
            return 'keluar';
        }

        // 6. Jika kolom status berisi kalimat panjang selain di atas (misal nama sekolah tujuan), kategorikan sebagai 'pindah'
        return 'pindah';
    }

    /**
     * Mencocokkan nama kelas dari Excel atau membuatnya otomatis sesuai aturan tingkat (X = PK, XI/XII = KK).
     */
    protected function resolveOrCreateKelasId(string $namaKelasRaw, array &$kelasCache): int
    {
        $cleanNama = strtoupper(trim(preg_replace('/\s+/', ' ', str_replace(['-', '_'], ' ', $namaKelasRaw))));

        if ($cleanNama !== '' && isset($kelasCache[$cleanNama])) {
            return $kelasCache[$cleanNama];
        }

        $normalizedRoman = preg_replace(['/^10\b/', '/^11\b/', '/^12\b/'], ['X', 'XI', 'XII'], $cleanNama);
        if ($normalizedRoman !== '' && isset($kelasCache[$normalizedRoman])) {
            $kelasCache[$cleanNama] = $kelasCache[$normalizedRoman];
            return $kelasCache[$normalizedRoman];
        }

        // Validasi format kelas SMK: Harus diawali X, XI, atau XII diikuti Kode Jurusan huruf
        if (!preg_match('/^(XII|XI|X)\s+([A-Z]+)\s*(\d*)$/', $normalizedRoman, $matches)) {
            // Jika nama kelas di Excel rusak/tidak valid, hubungkan ke kelas pertama yang ada tanpa membuat kelas/program baru
            return reset($kelasCache) ?: (\App\Models\Kelas::first()?->id ?? 1);
        }

        $tingkat = $matches[1];
        $kodeJurusan = $matches[2];

        // Untuk Kelas X, utamakan mencari berdasarkan Kode Program Keahlian (Kode PK)
        $konsentrasi = null;
        if ($tingkat === 'X') {
            $program = \App\Models\ProgramKeahlian::where('kode', $kodeJurusan)->first();
            if ($program) {
                $konsentrasi = \App\Models\KonsentrasiKeahlian::where('program_keahlian_id', $program->id)->first();
            }
        }

        if (!$konsentrasi) {
            $konsentrasi = \App\Models\KonsentrasiKeahlian::where('kode', $kodeJurusan)->first();
        }

        if (!$konsentrasi) {
            $program = \App\Models\ProgramKeahlian::where('kode', $kodeJurusan)->first();
            if ($program) {
                $konsentrasi = \App\Models\KonsentrasiKeahlian::where('program_keahlian_id', $program->id)->first();
            }
        }

        // Jika kode jurusan tetap tidak ditemukan di master keahlian, jangan buat Program UMUM baru
        if (!$konsentrasi) {
            return reset($kelasCache) ?: (\App\Models\Kelas::first()?->id ?? 1);
        }

        $kelasBaru = \App\Models\Kelas::firstOrCreate(
            [
                'tingkat' => $tingkat,
                'nama' => $normalizedRoman,
            ],
            [
                'konsentrasi_keahlian_id' => $konsentrasi->id,
            ]
        );

        $kelasCache[$cleanNama] = $kelasBaru->id;
        $kelasCache[$normalizedRoman] = $kelasBaru->id;

        return $kelasBaru->id;
    }

    /**
     * Mengimpor data Pegawai dari sheet Excel ke tabel `pegawais` menggunakan updateOrCreate.
     */
    public function importPegawaiCollection(\Illuminate\Support\Collection $rows): int
    {
        $rowsArray = $rows->toArray();
        $headerRowIdx = null;
        $maxScan = min(10, count($rowsArray));

        $colMap = [
            'kode_pegawai' => null,
            'nama' => null,
            'status_pegawai' => null,
            'tipe_pegawai' => null,
        ];

        for ($r = 0; $r < $maxScan; $r++) {
            $row = is_array($rowsArray[$r]) ? $rowsArray[$r] : $rowsArray[$r]->toArray();
            $normalized = array_map(fn($v) => strtolower(trim(preg_replace('/\s+/', ' ', (string) $v))), $row);

            $joined = implode(' | ', $normalized);
            if (
                str_contains($joined, 'kode pegawai') ||
                str_contains($joined, 'status pegawai') ||
                str_contains($joined, 'tipe pegawai')
            ) {
                $headerRowIdx = $r;
                foreach ($normalized as $c => $val) {
                    if (str_contains($val, 'kode pegawai') || $val === 'kode' || $val === 'nip') {
                        $colMap['kode_pegawai'] = $c;
                    } elseif (str_contains($val, 'nama')) {
                        $colMap['nama'] = $c;
                    } elseif (str_contains($val, 'status')) {
                        $colMap['status_pegawai'] = $c;
                    } elseif (str_contains($val, 'tipe') || str_contains($val, 'jenis') || str_contains($val, 'jabatan')) {
                        $colMap['tipe_pegawai'] = $c;
                    }
                }
                break;
            }
        }

        if ($headerRowIdx === null) {
            return 0;
        }

        // Fallback posisi kolom standar jika header punya variasi nama
        $colMap['kode_pegawai'] ??= 0;
        $colMap['nama'] ??= 1;
        $colMap['status_pegawai'] ??= 2;
        $colMap['tipe_pegawai'] ??= 3;

        $importedCount = 0;
        $dataRows = array_slice($rowsArray, $headerRowIdx + 1);

        DB::transaction(function () use ($dataRows, $colMap, $headerRowIdx, &$importedCount) {
            foreach ($dataRows as $offset => $rawRow) {
                $row = is_array($rawRow) ? $rawRow : $rawRow->toArray();

                $kodePegawai = trim(ltrim((string) ($row[$colMap['kode_pegawai']] ?? ''), "'"));
                $nama = trim((string) ($row[$colMap['nama']] ?? ''));
                $statusPegawai = trim((string) ($row[$colMap['status_pegawai']] ?? ''));
                $tipePegawai = trim((string) ($row[$colMap['tipe_pegawai']] ?? ''));

                if ($kodePegawai === '' && $nama === '') {
                    continue;
                }

                if (strtolower($kodePegawai) === 'kode pegawai' || strtolower($nama) === 'nama') {
                    continue;
                }

                if ($kodePegawai === '') {
                    $excelRowNum = $headerRowIdx + 2 + $offset;
                    $kodePegawai = 'PGW-' . str_pad((string) $excelRowNum, 4, '0', STR_PAD_LEFT);
                }

                \App\Models\Pegawai::updateOrCreate(
                    ['kode_pegawai' => substr($kodePegawai, 0, 30)],
                    [
                        'nama' => $nama !== '' ? $nama : "Pegawai {$kodePegawai}",
                        'status_pegawai' => $statusPegawai !== '' ? substr($statusPegawai, 0, 50) : null,
                        'tipe_pegawai' => $tipePegawai !== '' ? substr($tipePegawai, 0, 50) : null,
                    ]
                );

                $importedCount++;
            }
        });

        return $importedCount;
    }
}