<?php

namespace App\Services\Akademik;

use App\Models\Kelas;
use App\Models\RiwayatKelasSiswa;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class CohortSyncService
{
    /**
     * In-Memory Request Cache untuk mempercepat proses Impor ribuan baris Excel secara drastis.
     */
    protected static ?TahunAjaran $cachedActiveTahun = null;

    /** @var array<int, TahunAjaran> */
    protected static array $cachedTahunById = [];

    /** @var array<int, Kelas> */
    protected static array $cachedKelasById = [];

    /** @var array<int, bool> */
    protected static array $cachedHasPriorHistoryByTahun = [];

    /**
     * Reset cache memori (dipanggil jika data kelas/tahun ajaran baru dibuat di tengah proses impor).
     */
    public static function flushCache(): void
    {
        self::$cachedActiveTahun = null;
        self::$cachedTahunById = [];
        self::$cachedKelasById = [];
        self::$cachedHasPriorHistoryByTahun = [];
    }

    /**
     * Ambil Tahun Ajaran yang sedang aktif berjalan (dengan In-Memory Cache).
     */
    public static function getActiveTahunAjaran(): ?TahunAjaran
    {
        if (self::$cachedActiveTahun !== null) {
            return self::$cachedActiveTahun;
        }

        self::$cachedActiveTahun = TahunAjaran::where('is_active', true)->first()
            ?? TahunAjaran::orderBy('nama', 'desc')->first();

        if (self::$cachedActiveTahun) {
            self::$cachedTahunById[self::$cachedActiveTahun->id] = self::$cachedActiveTahun;
        }

        return self::$cachedActiveTahun;
    }

    public static function getTahunById(?int $id): ?TahunAjaran
    {
        if (! $id) {
            return self::getActiveTahunAjaran();
        }

        if (! isset(self::$cachedTahunById[$id])) {
            $found = TahunAjaran::find($id);
            if ($found) {
                self::$cachedTahunById[$id] = $found;
            }
        }

        return self::$cachedTahunById[$id] ?? self::getActiveTahunAjaran();
    }

    public static function getKelasById(?int $kelasId): ?Kelas
    {
        if (! $kelasId) {
            return null;
        }

        if (empty(self::$cachedKelasById)) {
            $allKelas = Kelas::with(['waliKelas', 'konsentrasiKeahlian'])->get();
            foreach ($allKelas as $k) {
                self::$cachedKelasById[$k->id] = $k;
            }
        }

        if (! isset(self::$cachedKelasById[$kelasId])) {
            $found = Kelas::with(['waliKelas', 'konsentrasiKeahlian'])->find($kelasId);
            if ($found) {
                self::$cachedKelasById[$kelasId] = $found;
            }
        }

        return self::$cachedKelasById[$kelasId] ?? null;
    }

    protected static function hasHistoryBeforeTahun(int $activeTahunId): bool
    {
        if (! isset(self::$cachedHasPriorHistoryByTahun[$activeTahunId])) {
            self::$cachedHasPriorHistoryByTahun[$activeTahunId] = RiwayatKelasSiswa::where('tahun_ajaran_id', '!=', $activeTahunId)->exists();
        }

        return self::$cachedHasPriorHistoryByTahun[$activeTahunId];
    }

    /**
     * Ekstrak 4 digit tahun awal dari string Tahun Ajaran (contoh: "2026/2027" -> 2026).
     */
    public static function extractStartYear(?string $namaTahunAjaran): int
    {
        if ($namaTahunAjaran && preg_match('/(\d{4})/', $namaTahunAjaran, $matches)) {
            return (int) $matches[1];
        }

        return (int) date('Y');
    }

    /**
     * Konversi tingkat kelas ('X', 'XI', 'XII') menjadi angka numerik (10, 11, 12).
     */
    public static function tingkatToNumeric(?string $tingkat): int
    {
        return match (strtoupper(trim((string) $tingkat))) {
            'X', '10'   => 10,
            'XI', '11'  => 11,
            'XII', '12' => 12,
            default     => 0,
        };
    }

    /**
     * Hook otomatis sebelum Siswa disimpan (creating / updating).
     * Selalu mengacu pada Tahun Ajaran Aktif untuk impor/data baru, mengunci angkatan,
     * dan mendeteksi Siswa Pindahan secara otomatis tanpa perlu memilih mode impor.
     */
    public static function handleBeforeSave(Siswa $siswa): void
    {
        $activeTahun = self::getActiveTahunAjaran();
        if (! $activeTahun) {
            return;
        }

        $kelasBaru = self::getKelasById($siswa->kelas_id ? (int) $siswa->kelas_id : null);
        $tingkatBaru = $kelasBaru ? strtoupper(trim($kelasBaru->tingkat)) : 'X';
        $numBaru = self::tingkatToNumeric($tingkatBaru);

        // 1. KASUS SISWA BARU (CREATING - Baik saat Impor Awal maupun Siswa Baru/Pindahan di Tahun Ajaran Baru)
        if (! $siswa->exists) {
            $siswa->tahun_ajaran_id = $activeTahun->id;

            if (empty($siswa->angkatan)) {
                $siswa->angkatan = Siswa::hitungAngkatanDariTingkat($tingkatBaru, $activeTahun->nama);
            }

            // Deteksi Otomatis Siswa Pindahan:
            // Jika sistem sudah memiliki histori dari tahun ajaran sebelumnya, lalu ada siswa yang baru pertama kali
            // masuk ke sistem langsung di Kelas XI atau Kelas XII, tandai otomatis sebagai kemungkinan Siswa Pindahan!
            if (in_array($numBaru, [11, 12], true) && empty($siswa->catatan_mutasi)) {
                if (self::hasHistoryBeforeTahun($activeTahun->id)) {
                    $tingkatSebelumnya = $numBaru === 11 ? 'X' : 'X/XI';
                    $siswa->catatan_mutasi = "Siswa tidak memiliki data riwayat di Kelas {$tingkatSebelumnya} (kemungkinan siswa pindahan masuk di Tingkat {$tingkatBaru} pada T.A. {$activeTahun->nama}).";
                }
            }

            return;
        }

        // 2. KASUS SISWA LAMA DIPERBARUI (UPDATING - Termasuk Kenaikan Kelas Otomatis saat Impor Excel)
        $oldKelasId = $siswa->getOriginal('kelas_id');
        $oldTahunId = $siswa->getOriginal('tahun_ajaran_id') ?: $activeTahun->id;

        if (empty($siswa->angkatan)) {
            $siswa->angkatan = Siswa::hitungAngkatanDariTingkat($tingkatBaru, $activeTahun->nama);
        }

        // Selalu sinkronkan tahun_ajaran_id siswa ke Tahun Ajaran yang sedang aktif berjalan
        // jika terjadi perubahan kelas atau jika tahun ajaran aktif telah berganti
        if ($oldKelasId != $siswa->kelas_id || $oldTahunId != $activeTahun->id) {
            $siswa->tahun_ajaran_id = $activeTahun->id;
        }

        // Pastikan riwayat pada tahun ajaran lama sudah ter-snapshot sebelum siswa berpindah kelas/tahun
        if ($oldKelasId && ($oldKelasId != $siswa->kelas_id || $oldTahunId != $siswa->tahun_ajaran_id)) {
            $adaSnapshotLama = RiwayatKelasSiswa::where('siswas_id', $siswa->id)
                ->where('tahun_ajaran_id', $oldTahunId)
                ->exists();

            if (! $adaSnapshotLama) {
                $kelasLama = self::getKelasById((int) $oldKelasId);
                if ($kelasLama) {
                    RiwayatKelasSiswa::simpanSnapshot(
                        $siswa->id,
                        (int) $oldTahunId,
                        $kelasLama,
                        'aktif',
                        'Rekam jejak otomatis sebelum kenaikan/mutasi kelas'
                    );
                }
            }
        }
    }

    /**
     * Hook otomatis setelah Siswa disimpan (created / updated).
     */
    public static function handleAfterSave(Siswa $siswa, bool $wasRecentlyCreated, array $original = []): void
    {
        if (request()->attributes->get('skip_auto_riwayat_snapshot') === true) {
            return;
        }

        $activeTahun = self::getActiveTahunAjaran();
        $tahunAjaranId = $siswa->tahun_ajaran_id ?: $activeTahun?->id;
        if (! $tahunAjaranId || ! $siswa->kelas_id) {
            return;
        }

        $kelasSekarang = self::getKelasById((int) $siswa->kelas_id);
        if (! $kelasSekarang) {
            return;
        }

        $tahunSekarang = self::getTahunById((int) $tahunAjaranId);

        // 1. Jika Siswa Baru Pertama Kali Dibuat
        if ($wasRecentlyCreated) {
            $statusAwal = match ($siswa->status) {
                'lulus'  => 'lulus',
                'pindah' => 'pindah',
                'pkl'    => 'pkl',
                default  => 'aktif',
            };

            RiwayatKelasSiswa::simpanSnapshot(
                $siswa->id,
                (int) $tahunAjaranId,
                $kelasSekarang,
                $statusAwal,
                $siswa->catatan_mutasi ?: null
            );

            return;
        }

        $oldKelasId = $original['kelas_id'] ?? $siswa->kelas_id;
        $oldTahunId = $original['tahun_ajaran_id'] ?? $tahunAjaranId;
        $oldStatus = $original['status'] ?? $siswa->status;

        if ($oldKelasId == $siswa->kelas_id && $oldTahunId == $tahunAjaranId && $oldStatus == $siswa->status) {
            return;
        }

        $kelasLama = self::getKelasById($oldKelasId ? (int) $oldKelasId : null);
        $tahunLama = self::getTahunById($oldTahunId ? (int) $oldTahunId : null);

        $numLama = self::tingkatToNumeric($kelasLama?->tingkat);
        $numBaru = self::tingkatToNumeric($kelasSekarang->tingkat);

        $startYrLama = self::extractStartYear($tahunLama?->nama);
        $startYrBaru = self::extractStartYear($tahunSekarang?->nama);

        // 2. KASUS PERGANTIAN TAHUN AJARAN (Misal dari 2026/2027 ke 2027/2028)
        if ($oldTahunId && (int) $oldTahunId !== (int) $tahunAjaranId) {
            if ($numLama > 0 && $numBaru > $numLama && $kelasLama) {
                // Finalisasi Tahun Ajaran Lama menjadi 'naik_kelas'
                RiwayatKelasSiswa::finalisasiPeriodeLama(
                    $siswa->id,
                    (int) $oldTahunId,
                    $kelasLama,
                    'naik_kelas',
                    "Naik kelas ke {$kelasSekarang->nama} pada T.A. {$tahunSekarang?->nama}"
                );

                // Buka Tahun Ajaran Baru yang sedang berjalan sebagai 'aktif' (Aktif di Kelas)
                RiwayatKelasSiswa::simpanSnapshot(
                    $siswa->id,
                    (int) $tahunAjaranId,
                    $kelasSekarang,
                    $siswa->status === 'lulus' ? 'lulus' : 'aktif',
                    null
                );

                return;
            }

            if ($startYrBaru > $startYrLama && $numBaru === $numLama && $kelasLama) {
                // Finalisasi Tahun Ajaran Lama menjadi 'tinggal_kelas'
                $catatanTinggalLama = "Tinggal kelas di Tingkat {$kelasLama->tingkat} pada akhir T.A. {$tahunLama?->nama} (Mengulang di {$kelasSekarang->nama})";

                RiwayatKelasSiswa::finalisasiPeriodeLama(
                    $siswa->id,
                    (int) $oldTahunId,
                    $kelasLama,
                    'tinggal_kelas',
                    $catatanTinggalLama
                );

                // Buka Tahun Ajaran Baru sebagai 'aktif' dengan keterangan mengulang
                $catatanTahunBaru = "Mengulang pembelajaran di Tingkat {$kelasSekarang->tingkat} ({$kelasSekarang->nama}) pada T.A. {$tahunSekarang?->nama}";

                if (empty($siswa->catatan_mutasi) || str_contains((string) $siswa->catatan_mutasi, 'Tinggal kelas') || str_contains((string) $siswa->catatan_mutasi, 'Mengulang')) {
                    DB::table('siswas')->where('id', $siswa->id)->update([
                        'catatan_mutasi' => $catatanTahunBaru,
                    ]);
                }

                RiwayatKelasSiswa::simpanSnapshot(
                    $siswa->id,
                    (int) $tahunAjaranId,
                    $kelasSekarang,
                    'aktif',
                    $catatanTahunBaru
                );

                return;
            }
        }

        // 3. KASUS DI TAHUN AJARAN YANG SAMA (Kelulusan, Pindah Sekolah, atau Mutasi Rombel Setara)
        $existingRow = RiwayatKelasSiswa::where('siswas_id', $siswa->id)
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->first();

        $statusPembelajaran = $existingRow?->status_pembelajaran ?? 'aktif';
        $catatanRiwayat = $existingRow?->catatan;

        if ($siswa->status === 'lulus') {
            $statusPembelajaran = 'lulus';
            $catatanRiwayat = "Lulus (Angkatan {$siswa->angkatan}) pada T.A. {$tahunSekarang?->nama}";
        } elseif ($siswa->status === 'pindah') {
            $statusPembelajaran = 'pindah';
        } elseif ($siswa->status === 'pkl') {
            $statusPembelajaran = 'pkl';
        } elseif ($oldKelasId != $siswa->kelas_id && $numLama > 0 && $numBaru > $numLama) {
            // Jika pengguna menaikkan kelas tanpa mengganti tahun ajaran, cari riwayat tahun sebelumnya berdasarkan nama tahun ajaran
            $namaTahunSekarang = $tahunSekarang?->nama ?? '';
            $prevRiwayat = RiwayatKelasSiswa::where('siswas_id', $siswa->id)
                ->whereHas('tahunAjaran', fn ($tq) => $tq->where('nama', '<', $namaTahunSekarang))
                ->orderBy(
                    TahunAjaran::select('nama')
                        ->whereColumn('tahun_ajarans.id', 'riwayat_kelas_siswas.tahun_ajaran_id')
                        ->limit(1),
                    'desc'
                )
                ->first();

            if ($prevRiwayat && $kelasLama) {
                RiwayatKelasSiswa::finalisasiPeriodeLama(
                    $siswa->id,
                    (int) $prevRiwayat->tahun_ajaran_id,
                    $kelasLama,
                    'naik_kelas',
                    "Naik kelas ke {$kelasSekarang->nama} pada T.A. {$tahunSekarang?->nama}"
                );
            }

            $statusPembelajaran = 'aktif';
            $catatanRiwayat = null;
        } elseif ($oldKelasId != $siswa->kelas_id && $numBaru === $numLama) {
            $statusPembelajaran = 'aktif';
            $catatanRiwayat = "Mutasi rombel setara dari {$kelasLama?->nama} ke {$kelasSekarang->nama}";
        }

        RiwayatKelasSiswa::simpanSnapshot(
            $siswa->id,
            (int) $tahunAjaranId,
            $kelasSekarang,
            $statusPembelajaran,
            $catatanRiwayat
        );
    }
}