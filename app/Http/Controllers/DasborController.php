<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\AcademicScope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DasborController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isIctAdmin = $user->hasAnyRole(['superadmin', 'admin_ict']);

        // 1. Statistik Absensi Lengkap Hari Ini (Terintegrasi Data Scoping RBAC)
        $hariIni = Carbon::today();
        $absensiHariIniQuery = Absensi::whereDate('waktu_masuk', $hariIni);
        AcademicScope::applyToAbsensi($absensiHariIniQuery, $user);

        $stat = $absensiHariIniQuery
            ->select(
                DB::raw('COUNT(*) as total_masuk'),
                DB::raw("SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir_tepat_waktu"),
                DB::raw("SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat"),
                DB::raw("SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin"),
                DB::raw("SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit"),
                DB::raw("SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa"),
                DB::raw('SUM(CASE WHEN waktu_pulang IS NOT NULL THEN 1 ELSE 0 END) as sudah_pulang'),
                DB::raw('SUM(CASE WHEN waktu_pulang IS NULL THEN 1 ELSE 0 END) as belum_pulang')
            )
            ->first();

        $statistik = [
            'total_masuk'       => (int) ($stat->total_masuk ?? 0),
            'hadir_tepat_waktu' => (int) ($stat->hadir_tepat_waktu ?? 0),
            'terlambat'         => (int) ($stat->terlambat ?? 0),
            'izin'              => (int) ($stat->izin ?? 0),
            'sakit'             => (int) ($stat->sakit ?? 0),
            'alpa'              => (int) ($stat->alpa ?? 0),
            'sudah_pulang'      => (int) ($stat->sudah_pulang ?? 0),
            'belum_pulang'      => (int) ($stat->belum_pulang ?? 0),
        ];

        // 2. Ambil Tahun Ajaran yang sedang Aktif Berjalan (is_active = true)
        $tahunAktif = TahunAjaran::where('is_active', true)->get();

        if ($tahunAktif->isEmpty()) {
            $tahunAktif = TahunAjaran::orderBy('id', 'DESC')->limit(1)->get();
        }

        // 3. Hitung Demografi Status Siswa dalam 1 Query Agregasi Tunggal (Bebas N+1 & Ter-Scope)
        $siswaStatQuery = Siswa::query();
        AcademicScope::applyToSiswa($siswaStatQuery, $user);

        $demografi = $siswaStatQuery
            ->select(
                DB::raw("SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) as aktif"),
                DB::raw("SUM(CASE WHEN status = 'pkl' THEN 1 ELSE 0 END) as pkl"),
                DB::raw("SUM(CASE WHEN status = 'pindah' THEN 1 ELSE 0 END) as pindah"),
                DB::raw("SUM(CASE WHEN status = 'mengundurkan diri' THEN 1 ELSE 0 END) as mengundurkan_diri"),
                DB::raw("SUM(CASE WHEN status = 'keluar' THEN 1 ELSE 0 END) as keluar"),
                DB::raw("SUM(CASE WHEN status = 'lulus' THEN 1 ELSE 0 END) as total_lulus")
            )
            ->first();

        $grafikStatusSiswa = $tahunAktif->map(function ($tahun) use ($demografi) {
            return [
                'tahun_ajaran'      => $tahun->semester ? "{$tahun->nama} ({$tahun->semester})" : $tahun->nama,
                'aktif'             => (int) ($demografi->aktif ?? 0),
                'pkl'               => (int) ($demografi->pkl ?? 0),
                'pindah'            => (int) ($demografi->pindah ?? 0),
                'mengundurkan_diri' => (int) ($demografi->mengundurkan_diri ?? 0),
                'keluar'            => (int) ($demografi->keluar ?? 0),
                'total_lulus'       => (int) ($demografi->total_lulus ?? 0),
            ];
        })->values();

        // 4. Grafik Tren Absensi Harian (7 Hari Terakhir - Ter-Scope sesuai Jabatan)
        $trenQuery = Absensi::query()
            ->where('waktu_masuk', '>=', Carbon::now()->subDays(7)->startOfDay());
        AcademicScope::applyToAbsensi($trenQuery, $user);

        $grafikAbsensiHarian = $trenQuery
            ->select(
                DB::raw('DATE(waktu_masuk) as tanggal'),
                DB::raw("SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir"),
                DB::raw("SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat"),
                DB::raw("SUM(CASE WHEN status = 'izin' THEN 1 ELSE 0 END) as izin"),
                DB::raw("SUM(CASE WHEN status = 'sakit' THEN 1 ELSE 0 END) as sakit"),
                DB::raw("SUM(CASE WHEN status = 'alpa' THEN 1 ELSE 0 END) as alpa")
            )
            ->groupBy('tanggal')
            ->orderBy('tanggal', 'ASC')
            ->get();

        return Inertia::render('Dasbor/Index', [
            'statistik'           => $statistik,
            'isIctAdmin'          => $isIctAdmin,
            'grafikStatusSiswa'   => $grafikStatusSiswa,
            'grafikAbsensiHarian' => $grafikAbsensiHarian,
        ]);
    }
}