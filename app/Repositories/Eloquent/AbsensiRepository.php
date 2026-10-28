<?php

namespace App\Repositories\Eloquent;

use App\Models\Absensi;
use App\Models\Siswa;
use App\Repositories\Contracts\AbsensiRepositoryInterface;
use App\Repositories\Contracts\JamOperasionalRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class AbsensiRepository implements AbsensiRepositoryInterface
{
    public function __construct(
        protected JamOperasionalRepositoryInterface $jamRepo
    ) {
    }

    public function getAbsensiHariIni(array $filters = []): LengthAwarePaginator
    {
        return Siswa::with(['kelas.konsentrasiKeahlian.programKeahlian', 'absensiHariIni'])
            ->where('status', 'aktif')
            ->when(!empty($filters['search']), function ($query) use ($filters) {
                $query->where('nama', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('nisn', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('nis', 'like', '%' . $filters['search'] . '%');
            })
            ->when(!empty($filters['status']), function ($query) use ($filters) {
                if ($filters['status'] === 'belum_absen') {
                    $query->whereDoesntHave('absensiHariIni');
                } else {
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

    public function updateStatusManual(int $siswaId, string $status, ?string $alasan): bool
    {
        $hariIni = Carbon::today();

        $absensi = Absensi::where('siswa_id', $siswaId)
            ->whereDate('waktu_masuk', $hariIni)
            ->first();

        if (!$absensi) {
            $absensi = new Absensi();
            $absensi->siswa_id = $siswaId;
            $absensi->waktu_masuk = Carbon::now();
        }

        return $absensi->update([
            'status' => $status,
            'alasan' => $alasan,
            'diubah_oleh' => auth()->id(),
        ]);
    }

    public function getRekapAbsensi(array $filters = []): Collection
    {
        return Absensi::with(['siswa.kelas.konsentrasiKeahlian.programKeahlian'])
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
        return Absensi::with(['siswa.kelas.konsentrasiKeahlian.programKeahlian'])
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
}