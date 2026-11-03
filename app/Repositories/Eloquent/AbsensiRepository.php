<?php

namespace App\Repositories\Eloquent;

use App\Models\Absensi;
use App\Models\RekapPelanggaran;
use App\Models\Siswa;
use App\Repositories\Contracts\AbsensiRepositoryInterface;
use App\Repositories\Contracts\JamOperasionalRepositoryInterface;
use App\Support\AcademicScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AbsensiRepository implements AbsensiRepositoryInterface
{
    public function __construct(
        protected JamOperasionalRepositoryInterface $jamRepo
    ) {
    }

    public function getAbsensiHariIni(array $filters = []): LengthAwarePaginator
    {
        $query = Siswa::with(['kelas.konsentrasiKeahlian.programKeahlian', 'absensiHariIni'])
            ->where('status', 'aktif');

        AcademicScope::applyToSiswa($query);

        return $query
            ->when(!empty($filters['kelas_id']), function ($q) use ($filters) {
                $q->where('kelas_id', $filters['kelas_id']);
            })
            ->when(!empty($filters['search']), function ($q) use ($filters) {
                $search = trim((string) $filters['search']);
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('nisn', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%');
                });
            })
            ->when(!empty($filters['status']), function ($q) use ($filters) {
                if ($filters['status'] === 'belum_absen') {
                    $q->whereDoesntHave('absensiHariIni');
                } else {
                    $q->whereHas('absensiHariIni', function ($sub) use ($filters) {
                        $sub->where('status', $filters['status']);
                    });
                }
            })
            ->orderBy('nama', 'asc')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();
    }

    public function catatBarcodeMasuk(string $barcodeCode): array
    {
        $infoLibur = \App\Models\HariLibur::cekHariLibur();
        if ($infoLibur !== null) {
            return [
                'success' => false,
                'message' => "Presensi ditutup: Hari ini adalah {$infoLibur['label']}!",
                'data'    => null,
            ];
        }

        $cleanCode = trim($barcodeCode);

        // Dicari berdasarkan NISN atau NIS karena kolom barcode_code sudah tidak ada di migrasi baru
        /** @var Siswa|null $siswa */
        $siswa = Siswa::with(['kelas.konsentrasiKeahlian.programKeahlian'])
            ->where('nisn', $cleanCode)
            ->orWhere('nis', $cleanCode)
            ->first();

        if (!$siswa) {
            return [
                'success' => false,
                'message' => 'NISN / NIS tidak terdaftar di database!',
                'data' => null
            ];
        }

        if ($siswa->status !== 'aktif') {
            return [
                'success' => false,
                'message' => "Siswa {$siswa->nama} berstatus " . strtoupper($siswa->status) . "!",
                'data' => ['siswa' => $siswa]
            ];
        }

        $hariIni = Carbon::today();
        $sekarang = Carbon::now();

        $sudahAbsen = Absensi::with(['siswa.kelas.konsentrasiKeahlian.programKeahlian'])
            ->where('siswa_id', $siswa->id)
            ->whereDate('waktu_masuk', $hariIni)
            ->first();

        if ($sudahAbsen) {
            $jamMasukText = Carbon::parse($sudahAbsen->waktu_masuk)->format('H:i');
            return [
                'success' => false,
                'message' => "{$siswa->nama} sudah absen masuk hari ini pada pukul {$jamMasukText}!",
                'data' => $sudahAbsen,
            ];
        }

        $pengaturan = $this->jamRepo->getPengaturan();

        [$jam, $menit] = explode(':', $pengaturan->jam_masuk);
        $jamMasukSetting = Carbon::today()->setTime((int) $jam, (int) $menit, 0);

        $toleransiMenit = (int) $pengaturan->toleransi_terlambat_menit;
        $jamBatasToleransi = $jamMasukSetting->copy()->addMinutes($toleransiMenit);

        $menitTerlambat = 0;
        $status = 'hadir';

        if ($sekarang->gt($jamBatasToleransi)) {
            $status = 'terlambat';
            $menitTerlambat = (int) $jamMasukSetting->diffInMinutes($sekarang);
        }

        $idAbsensiBaru = Absensi::insertGetId([
            'siswa_id' => $siswa->id,
            'waktu_masuk' => $sekarang,
            'status' => $status,
            'menit_terlambat' => $menitTerlambat,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        $absensiFinal = Absensi::with(['siswa.kelas.konsentrasiKeahlian.programKeahlian'])->find($idAbsensiBaru);

        $pesan = $status === 'terlambat'
            ? "Presensi Masuk {$siswa->nama} Berhasil (Terlambat {$menitTerlambat} Menit)"
            : "Presensi Masuk {$siswa->nama} Berhasil (Tepat Waktu)";

        return [
            'success' => true,
            'message' => $pesan,
            'data' => $absensiFinal,
        ];
    }

    public function catatBarcodePulang(string $barcodeCode): array
    {
        $infoLibur = \App\Models\HariLibur::cekHariLibur();
        if ($infoLibur !== null) {
            return [
                'success' => false,
                'message' => "Presensi pulang ditutup: Hari ini adalah {$infoLibur['label']}!",
                'data'    => null,
            ];
        }

        $cleanCode = trim($barcodeCode);

        /** @var Siswa|null $siswa */
        $siswa = Siswa::with(['kelas.konsentrasiKeahlian.programKeahlian'])
            ->where('nisn', $cleanCode)
            ->orWhere('nis', $cleanCode)
            ->first();

        if (!$siswa) {
            return [
                'success' => false,
                'message' => 'NISN / NIS tidak terdaftar!',
                'data' => null
            ];
        }

        if ($siswa->status !== 'aktif') {
            return [
                'success' => false,
                'message' => "Siswa {$siswa->nama} berstatus " . strtoupper($siswa->status) . "!",
                'data' => ['siswa' => $siswa]
            ];
        }

        $hariIni = Carbon::today();
        $sekarang = Carbon::now();

        $pengaturan = $this->jamRepo->getPengaturan();

        [$jamMulai, $menitMulai] = explode(':', $pengaturan->jam_pulang);
        $jamMulaiPulang = Carbon::today()->setTime((int) $jamMulai, (int) $menitMulai, 0);

        [$jamBatas, $menitBatas] = explode(':', $pengaturan->jam_batas_pulang);
        $jamBatasPulang = Carbon::today()->setTime((int) $jamBatas, (int) $menitBatas, 0);

        if ($sekarang->lt($jamMulaiPulang)) {
            $jamPulangFormatted = $jamMulaiPulang->format('H:i');
            return [
                'success' => false,
                'message' => "Belum waktunya absen pulang! Dibuka pukul {$jamPulangFormatted}.",
                'data' => ['siswa' => $siswa],
            ];
        }

        if ($sekarang->gt($jamBatasPulang)) {
            $jamBatasFormatted = $jamBatasPulang->format('H:i');
            return [
                'success' => false,
                'message' => "Waktu absen pulang ditutup pukul {$jamBatasFormatted}.",
                'data' => ['siswa' => $siswa],
            ];
        }

        $absensiQuery = Absensi::where('siswa_id', $siswa->id)
            ->whereDate('waktu_masuk', $hariIni);

        $absensi = $absensiQuery->first();

        if (!$absensi) {
            return [
                'success' => false,
                'message' => "{$siswa->nama} belum melakukan absen masuk hari ini!",
                'data' => ['siswa' => $siswa],
            ];
        }

        if ($absensi->waktu_pulang !== null) {
            $jamPulangText = Carbon::parse($absensi->waktu_pulang)->format('H:i');
            $absensi->loadMissing(['siswa.kelas.konsentrasiKeahlian.programKeahlian']);
            return [
                'success' => false,
                'message' => "{$siswa->nama} sudah absen pulang pada pukul {$jamPulangText}!",
                'data' => $absensi,
            ];
        }

        $absensiQuery->update(['waktu_pulang' => $sekarang]);

        $absensiFinal = Absensi::with(['siswa.kelas.konsentrasiKeahlian.programKeahlian'])->find($absensi->id);

        return [
            'success' => true,
            'message' => "Presensi Pulang {$siswa->nama} Berhasil pada pukul " . $sekarang->format('H:i'),
            'data' => $absensiFinal,
        ];
    }

    public function updateStatusManual(int $siswaId, string $status, ?string $alasan, bool $pulangAwal = false): bool
    {
        if (! AcademicScope::canEditSiswa($siswaId)) {
            abort(403, 'Anda hanya diizinkan mengubah status absensi siswa di kelas binaan Anda sendiri.');
        }

        $hariIni = Carbon::today();
        $infoLibur = \App\Models\HariLibur::cekHariLibur($hariIni);
        if ($infoLibur !== null) {
            abort(422, "Perubahan status presensi tidak dapat dilakukan karena hari ini adalah {$infoLibur['label']}.");
        }

        $absensi = Absensi::where('siswa_id', $siswaId)
            ->whereDate('waktu_masuk', $hariIni)
            ->first();

        if (!$absensi) {
            $absensi = new Absensi();
            $absensi->siswa_id = $siswaId;
            $absensi->waktu_masuk = Carbon::now();
        }

        $absensi->status = $status;
        $absensi->alasan = $alasan;
        $absensi->diubah_oleh = auth()->id();

        // Jika siswa sudah absen pagi dan diizinkan pulang lebih awal (sakit di sekolah / lomba)
        if ($pulangAwal && $absensi->waktu_masuk !== null && $absensi->waktu_pulang === null) {
            $absensi->waktu_pulang = Carbon::now();
        }

        return $absensi->save();
    }

    public function getRekapAbsensi(array $filters = []): Collection
    {
        $query = Absensi::with(['siswa.kelas.konsentrasiKeahlian.programKeahlian']);
        AcademicScope::applyToAbsensi($query);

        return $query
            ->when(!empty($filters['start_date']), fn($q) => $q->whereDate('waktu_masuk', '>=', $filters['start_date']))
            ->when(!empty($filters['end_date']), fn($q) => $q->whereDate('waktu_masuk', '<=', $filters['end_date']))
            ->latest('waktu_masuk')
            ->get();
    }

    public function getStatistikHariIni(): array
    {
        $hariIni = Carbon::today();

        $query = Absensi::whereDate('waktu_masuk', $hariIni);
        AcademicScope::applyToAbsensi($query);

        $stat = $query
            ->selectRaw("
                COUNT(*) as total_masuk,
                SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir_tepat_waktu,
                SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat,
                SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin,
                SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit,
                SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa,
                SUM(CASE WHEN waktu_pulang IS NOT NULL THEN 1 ELSE 0 END) as sudah_pulang,
                SUM(CASE WHEN waktu_pulang IS NULL THEN 1 ELSE 0 END) as belum_pulang
            ")
            ->first();

        return [
            'total_masuk' => (int) ($stat->total_masuk ?? 0),
            'hadir_tepat_waktu' => (int) ($stat->hadir_tepat_waktu ?? 0),
            'terlambat' => (int) ($stat->terlambat ?? 0),
            'izin' => (int) ($stat->izin ?? 0),
            'sakit' => (int) ($stat->sakit ?? 0),
            'alpa' => (int) ($stat->alpa ?? 0),
            'sudah_pulang' => (int) ($stat->sudah_pulang ?? 0),
            'belum_pulang' => (int) ($stat->belum_pulang ?? 0),
        ];
    }

    public function getLogTerbaru(int $limit = 5): Collection
    {
        $query = Absensi::with(['siswa.kelas.konsentrasiKeahlian.programKeahlian']);
        AcademicScope::applyToAbsensi($query);

        return $query
            ->latest('updated_at')
            ->limit($limit)
            ->get();
    }

    public function getRekapLaporan(string $startDate, string $endDate): Collection
    {
        return Siswa::with([
            'kelas.konsentrasiKeahlian.programKeahlian',
            'absensi' => function ($q) use ($startDate, $endDate) {
                $q->whereBetween('waktu_masuk', [$startDate, $endDate]);
            }
        ])->get();
    }

    public function evaluasiPresensiHarian(?string $tanggal = null): array
    {
        $targetDate = $tanggal ? Carbon::parse($tanggal)->startOfDay() : Carbon::today();
        $pengaturan = $this->jamRepo->getPengaturan();

        // Lewati evaluasi jika hari Sabtu, Minggu, atau sedang diset libur di pengaturan
        if ($targetDate->isSaturday() || $targetDate->isSunday() || $pengaturan->is_libur) {
            return [
                'success' => false,
                'message' => 'Evaluasi otomatis dilewati karena hari libur atau akhir pekan (Sabtu/Minggu).',
                'total_alpa_baru' => 0,
                'total_tidak_pulang' => 0,
            ];
        }

        $totalAlpaBaru = 0;
        $totalTidakPulang = 0;

        DB::transaction(function () use ($targetDate, $pengaturan, &$totalAlpaBaru, &$totalTidakPulang) {
            $sekarang = Carbon::now();
            $waktuAcuanAlpa = $targetDate->copy()->setTimeFromTimeString($pengaturan->jam_batas_pulang);

            // 1. AUTO-ALPA (Non-Destructive: Hanya siswa aktif yang belum punya record absensi sama sekali pada tanggal tersebut)
            $siswaBelumAbsenIds = Siswa::where('status', 'aktif')
                ->whereDoesntHave('absensi', function ($q) use ($targetDate) {
                    $q->whereDate('waktu_masuk', $targetDate);
                })
                ->pluck('id');

            if ($siswaBelumAbsenIds->isNotEmpty()) {
                $dataAlpa = $siswaBelumAbsenIds->map(fn ($id) => [
                    'siswa_id' => $id,
                    'waktu_masuk' => $waktuAcuanAlpa,
                    'waktu_pulang' => null,
                    'status' => 'alpa',
                    'menit_terlambat' => 0,
                    'alasan' => 'Otomatis dicatat Alpa oleh sistem (tidak melakukan presensi hingga batas akhir).',
                    'diubah_oleh' => null,
                    'created_at' => $sekarang,
                    'updated_at' => $sekarang,
                ])->all();

                Absensi::insert($dataAlpa);
                $totalAlpaBaru = count($dataAlpa);
            }

            // 2. DETEKSI TIDAK ABSEN PULANG (Hanya siswa yang hadir/terlambat pagi tetapi waktu_pulang masih kosong)
            $absensiTanpaPulang = Absensi::whereDate('waktu_masuk', $targetDate)
                ->whereIn('status', ['hadir', 'terlambat'])
                ->whereNotNull('waktu_masuk')
                ->whereNull('waktu_pulang')
                ->get();

            $jamBatasText = Carbon::parse($pengaturan->jam_batas_pulang)->format('H:i');

            foreach ($absensiTanpaPulang as $absen) {
                $jamMasukText = Carbon::parse($absen->waktu_masuk)->format('H:i');
                $catatan = "Tercatat absen masuk pukul {$jamMasukText} ({$absen->status}), namun tidak melakukan absen pulang hingga batas waktu ({$jamBatasText}).";

                $pelanggaran = RekapPelanggaran::firstOrCreate(
                    [
                        'absensi_id' => $absen->id,
                        'jenis_pelanggaran' => 'Tidak Absen Pulang',
                    ],
                    [
                        'siswa_id' => $absen->siswa_id,
                        'poin' => 0,
                        'catatan' => $catatan,
                    ]
                );

                if ($pelanggaran->wasRecentlyCreated) {
                    $totalTidakPulang++;
                }
            }
        });

        return [
            'success' => true,
            'message' => "Evaluasi selesai: {$totalTidakPulang} catatan tidak absen pulang baru dan {$totalAlpaBaru} siswa otomatis dicatat Alpa.",
            'total_alpa_baru' => $totalAlpaBaru,
            'total_tidak_pulang' => $totalTidakPulang,
        ];
    }

    public function getCatatanTidakAbsenPulang(array $filters = []): LengthAwarePaginator
    {
        $query = RekapPelanggaran::with(['siswa.kelas.konsentrasiKeahlian', 'absensi'])
            ->where('jenis_pelanggaran', 'Tidak Absen Pulang');

        AcademicScope::applyToAbsensi($query);

        return $query
            ->when(!empty($filters['tanggal']), function ($query) use ($filters) {
                $query->whereHas('absensi', function ($q) use ($filters) {
                    $q->whereDate('waktu_masuk', $filters['tanggal']);
                });
            })
            ->when(!empty($filters['kelas_id']), function ($query) use ($filters) {
                $query->whereHas('siswa', function ($q) use ($filters) {
                    $q->where('kelas_id', $filters['kelas_id']);
                });
            })
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $search = trim((string) $filters['search']);
                $query->whereHas('siswa', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('nama', 'like', "%{$search}%")
                            ->orWhere('nisn', 'like', "%{$search}%");
                    });
                });
            })
            ->latest()
            ->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();
    }
}