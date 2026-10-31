<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;
use App\Models\TahunAjaran;
use App\Models\Siswa;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DasborController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isIctAdmin = $user->hasRole('ICT') || $user->can('ict.admin'); 

        // 1. Statistik Absensi Lengkap Hari Ini
        $hariIni = Carbon::today();
        $stat = Absensi::whereDate('waktu_masuk', $hariIni)
            ->select(
                DB::raw("COUNT(*) as total_masuk"),
                DB::raw("SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir_tepat_waktu"),
                DB::raw("SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat"),
                DB::raw("SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin"),
                DB::raw("SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit"),
                DB::raw("SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa"),
                DB::raw("SUM(CASE WHEN waktu_pulang IS NOT NULL THEN 1 ELSE 0 END) as sudah_pulang"),
                DB::raw("SUM(CASE WHEN waktu_pulang IS NULL THEN 1 ELSE 0 END) as belum_pulang")
            )
            ->first();

        $statistik = [
            'total_masuk' => (int) ($stat->total_masuk ?? 0),
            'hadir_tepat_waktu' => (int) ($stat->hadir_tepat_waktu ?? 0),
            'terlambat' => (int) ($stat->terlambat ?? 0),
            'izin' => (int) ($stat->izin ?? 0),
            'sakit' => (int) ($stat->sakit ?? 0),
            'alpa' => (int) ($stat->alpa ?? 0),
            'sudah_pulang' => (int) ($stat->sudah_pulang ?? 0),
            'belum_pulang' => (int) ($stat->belum_pulang ?? 0),
        ];

        // 2. Ambil Tahun Ajaran yang sedang Aktif Berjalan (is_active = true)
        $tahunAktif = TahunAjaran::where('is_active', true)->get();

        if ($tahunAktif->isEmpty()) {
            $tahunAktif = TahunAjaran::orderBy('id', 'DESC')->limit(1)->get();
        }

        // 3. Hitung Demografi Status Siswa (Tanpa Lulus di Grafik Utama, Lulus Dipisah)
        $grafikStatusSiswa = $tahunAktif->map(function ($tahun) {
            
            $pkl = Siswa::where('status', 'pkl')->orWhereNotNull('tempat_pkl')->count();
            $aktif = Siswa::where('status', 'aktif')->whereNull('tempat_pkl')->count();
            $pindah = Siswa::where('status', 'pindah')->count();
            $mengundurkan_diri = Siswa::where('status', 'like', '%undur%')->count();
            $keluar = Siswa::whereIn('status', ['keluar', 'do'])->count();

            // Total siswa Lulus dipisah tersendiri
            $totalLulus = Siswa::whereIn('status', ['lulus', 'tamat'])->count();

            return [
                'tahun_ajaran' => $tahun->nama . ' (' . $tahun->semester . ')',
                'aktif' => $aktif,
                'pkl' => $pkl,
                'pindah' => $pindah,
                'mengundurkan_diri' => $mengundurkan_diri,
                'keluar' => $keluar,
                'total_lulus' => $totalLulus, // Kita pisahkan variabel lulusnya di sini
            ];
        })->values();

        // 4. Grafik Tren Absensi Harian (7 Hari Terakhir)
        $grafikAbsensiHarian = Absensi::select(
                DB::raw('DATE(waktu_masuk) as tanggal'),
                DB::raw("SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir"),
                DB::raw("SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat"),
                DB::raw("SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin"),
                DB::raw("SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit"),
                DB::raw("SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa")
            )
            ->where('waktu_masuk', '>=', Carbon::now()->subDays(7))
            ->groupBy('tanggal')
            ->orderBy('tanggal', 'ASC')
            ->get();

        return Inertia::render('Dasbor/Index', [
            'statistik' => $statistik,
            'isIctAdmin' => $isIctAdmin,
            'grafikStatusSiswa' => $grafikStatusSiswa,
            'grafikAbsensiHarian' => $grafikAbsensiHarian,
        ]);
    }
}