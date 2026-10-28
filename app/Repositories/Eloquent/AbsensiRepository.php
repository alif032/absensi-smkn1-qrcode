<?php

namespace App\Repositories\Eloquent;

use App\Models\Absensi;
use App\Models\RekapPelanggaran;
use App\Models\Siswa;
use App\Repositories\Contracts\AbsensiRepositoryInterface;
use App\Repositories\Contracts\JamOperasionalRepositoryInterface;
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
        // Berbasis Siswa aktif agar siswa yang tidak hadir / belum scan tetap muncul
        return Siswa::with(['kelas', 'jurusan', 'absensiHariIni'])
            ->where('status', 'aktif')
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $query->where('nama', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('nisn', 'like', '%' . $filters['search'] . '%');
            })
            ->when(!empty($filters['status']), function ($query) use ($filters) {
                if ($filters['status'] === 'belum_absen') {
                    // Siswa yang belum punya record absensi sama sekali hari ini
                    $query->whereDoesntHave('absensiHariIni');
                } else {
                    // Filter berdasarkan status kehadiran di tabel absensis (hadir, terlambat, izin, sakit, alpa)
                    $query->whereHas('absensiHariIni', function ($q) use ($filters) {
                        $q->where('status', $filters['status']);
                    });
                }
            })
            ->orderBy('nama', 'asc')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function catatBarcodeMasuk(string $barcodeCode): array
    {
        $cleanBarcode = trim($barcodeCode);

        /** @var Siswa|null $siswa */
        $siswa = Siswa::with(['kelas', 'jurusan'])->where('barcode_code', $cleanBarcode)->first();

        if (!$siswa) {
            return [
                'success' => false,
                'message' => 'Barcode / NISN tidak terdaftar!',
                'data' => null
            ];
        }

        if ($siswa->status !== 'aktif') {
            return [
                'success' => false,
                'message' => "Siswa {$siswa->nama} dalam status " . strtoupper($siswa->status) . "!",
                'data' => ['siswa' => $siswa]
            ];
        }

        $hariIni = Carbon::today();
        $sekarang = Carbon::now();

        // Cek apakah sudah absen masuk hari ini
        $sudahAbsen = Absensi::with(['siswa.kelas', 'siswa.jurusan'])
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

        // Ambil Jam Operasional Dinamis dari Database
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

        // Simpan Presensi baru
        $idAbsensiBaru = Absensi::insertGetId([
            'siswa_id' => $siswa->id,
            'waktu_masuk' => $sekarang,
            'status' => $status,
            'menit_terlambat' => $menitTerlambat,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        $absensiFinal = Absensi::with(['siswa.kelas', 'siswa.jurusan'])->find($idAbsensiBaru);

        // TAMBAHKAN BARIS INI: Definisikan variabel $pesan sesuai statusnya
        $pesan = $status === 'terlambat'
            ? "Presensi Masuk {$siswa->nama} Berhasil (Terlambat {$menitTerlambat} Menit)"
            : "Presensi Masuk {$siswa->nama} Berhasil (Tepat Waktu)";

        // Tambahkan ini untuk melihat isinya di browser saat scan barcode:
        // dd($absensiFinal->toArray()); 

        return [
            'success' => true,
            'message' => $pesan, // Sekarang $pesan sudah dikenali
            'data' => $absensiFinal,
        ];
    }

    public function catatBarcodePulang(string $barcodeCode): array
    {
        $cleanBarcode = trim($barcodeCode);

        /** @var Siswa|null $siswa */
        $siswa = Siswa::with(['kelas', 'jurusan'])->where('barcode_code', $cleanBarcode)->first();

        if (!$siswa) {
            return [
                'success' => false,
                'message' => 'Barcode / NISN tidak terdaftar!',
                'data' => null
            ];
        }

        $hariIni = Carbon::today();
        $sekarang = Carbon::now();

        // Ambil Pengaturan Jam Operasional Dinamis dari Database
        $pengaturan = $this->jamRepo->getPengaturan();

        // Parse Jam Mulai & Batas Pulang
        [$jamMulai, $menitMulai] = explode(':', $pengaturan->jam_pulang);
        $jamMulaiPulang = Carbon::today()->setTime((int) $jamMulai, (int) $menitMulai, 0);

        [$jamBatas, $menitBatas] = explode(':', $pengaturan->jam_batas_pulang);
        $jamBatasPulang = Carbon::today()->setTime((int) $jamBatas, (int) $menitBatas, 0);

        // Validasi 1: Belum waktunya pulang
        if ($sekarang->lt($jamMulaiPulang)) {
            $jamPulangFormatted = $jamMulaiPulang->format('H:i');
            return [
                'success' => false,
                'message' => "Belum waktunya absen pulang! Absen pulang baru dibuka pukul {$jamPulangFormatted}.",
                'data' => ['siswa' => $siswa],
            ];
        }

        // Validasi 2: Sudah melewati batas akhir jam pulang
        if ($sekarang->gt($jamBatasPulang)) {
            $jamBatasFormatted = $jamBatasPulang->format('H:i');
            return [
                'success' => false,
                'message' => "Waktu absen pulang telah ditutup! Batas akhir absen pulang adalah pukul {$jamBatasFormatted}.",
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
            $absensi->loadMissing(['siswa.kelas', 'siswa.jurusan']);
            return [
                'success' => false,
                'message' => "{$siswa->nama} sudah melakukan absen pulang pada pukul {$jamPulangText}!",
                'data' => $absensi,
            ];
        }

        // Update menggunakan Query Builder murni agar terhindar dari error stdClass di IDE
        $absensiQuery->update(['waktu_pulang' => $sekarang]);

        // Ambil data segar beserta relasi
        $absensiFinal = Absensi::with(['siswa.kelas', 'siswa.jurusan'])->find($absensi->id);

        return [
            'success' => true,
            'message' => "Presensi Pulang {$siswa->nama} Berhasil pada pukul " . $sekarang->format('H:i'),
            'data' => $absensiFinal,
        ];
    }

    public function updateStatusManual(int $siswaId, string $status, ?string $alasan, bool $pulangAwal = false): bool
    {
        $hariIni = Carbon::today();

        // Cari apakah siswa sudah punya data absensi hari ini
        $absensi = Absensi::where('siswa_id', $siswaId)
            ->whereDate('waktu_masuk', $hariIni)
            ->first();

        if (!$absensi) {
            // Jika belum ada (misal siswa tidak hadir/mangkir lalu diubah jadi izin/sakit/hadir manual)
            $absensi = new Absensi();
            $absensi->siswa_id = $siswaId;
            $absensi->waktu_masuk = Carbon::now(); // atau dibiarkan null jika migrasi mengizinkan, tapi set waktu sekarang aman untuk acuan tanggal hari ini
        }

        $dataUpdate = [
            'status' => $status,
            'alasan' => $alasan,
            'diubah_oleh' => auth()->id(),
        ];

        // Jika siswa sudah absen pagi dan diizinkan pulang lebih awal (sakit di sekolah / lomba)
        if ($pulangAwal && $absensi->waktu_masuk !== null && $absensi->waktu_pulang === null) {
            $dataUpdate['waktu_pulang'] = Carbon::now();
        }

        return $absensi->update($dataUpdate);
    }

    public function getRekapAbsensi(array $filters = []): Collection
    {
        return Absensi::with(['siswa.kelas', 'siswa.jurusan'])
            ->when(!empty($filters['start_date']), fn($q) => $q->whereDate('waktu_masuk', '>=', $filters['start_date']))
            ->when(!empty($filters['end_date']), fn($q) => $q->whereDate('waktu_masuk', '<=', $filters['end_date']))
            ->latest('waktu_masuk')
            ->get();
    }

    public function getStatistikHariIni(): array
    {
        $hariIni = Carbon::today();
        $absensiHariIni = Absensi::whereDate('waktu_masuk', $hariIni)->get();

        return [
            'total_masuk' => $absensiHariIni->count(),
            'hadir_tepat_waktu' => $absensiHariIni->where('status', 'hadir')->count(),
            'terlambat' => $absensiHariIni->where('status', 'terlambat')->count(),
            'izin' => $absensiHariIni->where('status', 'izin')->count(),
            'sakit' => $absensiHariIni->where('status', 'sakit')->count(),
            'alpa' => $absensiHariIni->where('status', 'alpa')->count(),
            'sudah_pulang' => $absensiHariIni->whereNotNull('waktu_pulang')->count(),
            'belum_pulang' => $absensiHariIni->whereNull('waktu_pulang')->count(),
        ];
    }

    public function getLogTerbaru(int $limit = 5): Collection
    {
        return Absensi::with(['siswa.kelas', 'siswa.jurusan'])
            ->latest('updated_at')
            ->limit($limit)
            ->get();
    }

    public function getRekapLaporan(string $startDate, string $endDate): Collection
    {
        return Siswa::with([
            'kelas',
            'jurusan',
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
        return RekapPelanggaran::with(['siswa.kelas', 'siswa.jurusan', 'absensi'])
            ->where('jenis_pelanggaran', 'Tidak Absen Pulang')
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