<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers as Controllers;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Halaman Depan / Landing Page (Dapat Diakses Siapa Saja)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'appVersion' => config('app.version', '1.0.0'),
        'features' => [
            ['title' => 'Fast Performance', 'desc' => 'Optimized using Vue 3 and Vite.'],
            ['title' => 'Secure Auth', 'desc' => 'Built-in authentication and route guards.'],
        ],
    ]);
});

/*
|--------------------------------------------------------------------------
| 1. Redirect Pasca-Login (Berdasarkan ROLE Utama)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->get('/dashboard', function () {
    $pengguna = auth()->user();

    // Petugas Gerbang / Operator -> Langsung ke Kamera Pemindai
    if ($pengguna->hasRole('operator')) {
        return redirect()->route('pemindai.index');
    }

    // Dasbor Utama (Superadmin, Admin ICT, Kesiswaan, BK)
    if ($pengguna->hasAnyRole(['superadmin', 'admin_ict', 'kesiswaan', 'bk'])) {
        return redirect()->route('dasbor.index');
    }

    // Role Lainnya (Jika Ada) -> Bisa Ditambahkan Sesuai Kebutuhan
    if ($pengguna->roles()->count() > 0) {
        return redirect()->route('dasbor.index');
    }

    abort(403, 'Akun Anda belum memiliki Role yang diizinkan masuk ke sistem.');
})->name('dashboard');

/*
|--------------------------------------------------------------------------
| 2. Pintu Masuk Utama (Role Guard) & Fitur (Permission Guard)
|--------------------------------------------------------------------------
*/
Route::middleware([
    'auth'
])->group(function () {

    // --- DASBOR ---
    Route::middleware('permission:monitoring.view')->prefix('dasbor')->name('dasbor.')->group(function () {
        Route::get('/', [Controllers\DasborController::class, 'index'])->name('index');
    });

    // --- PEMINDAI GERBANG ---
    Route::middleware('permission:scan.operate')->prefix('pemindai')->name('pemindai.')->group(function () {
        Route::get('/', [Controllers\PemindaiController::class, 'index'])->name('index');
        Route::post('/proses', [Controllers\PemindaiController::class, 'prosesBarcode'])->name('proses');
    });

    // --- MANAJEMEN PRESENSI & LOG ---
    Route::middleware('permission:attendance.view')->prefix('absensi')->name('absensi.')->group(function () {
        Route::get('/', [Controllers\AbsensiController::class, 'index'])->name('index');
        Route::post('/ambil-data', [Controllers\AbsensiController::class, 'getData'])->name('ambil-data');
        Route::get('/export-excel', [Controllers\AbsensiController::class, 'exportExcel'])->name('export-excel');
        
        // Agar wali kelas bisa mengubah status absensi siswa di kelasnya, kita beri permission khusus "attendance.edit"
        Route::post('/perbarui-status', [Controllers\AbsensiController::class, 'updateStatusManual'])->middleware('permission:attendance.edit')->name('perbarui-status');
        });

    // --- CATATAN TIDAK ABSEN PULANG (EVALUASI OTOMATIS & MANUAL) ---
    Route::middleware('permission:checkout_violation.view')->prefix('catatan-pulang')->name('catatan-pulang.')->group(function () {
        Route::get('/', [Controllers\CatatanPulangController::class, 'index'])->name('index');
        Route::post('/evaluasi', [Controllers\CatatanPulangController::class, 'evaluasiManual'])->name('evaluasi');
    });

    // --- DATA MASTER SISWA ---
    Route::middleware('permission:students.manage')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/', [Controllers\SiswaController::class, 'index'])->name('index');
        Route::post('/daftar-data', [Controllers\SiswaController::class, 'listData'])->name('daftar-data');
        Route::post('/simpan', [Controllers\SiswaController::class, 'store'])->name('simpan');
        Route::put('/perbarui/{id}', [Controllers\SiswaController::class, 'update'])->name('perbarui');
        Route::delete('/hapus/{id}', [Controllers\SiswaController::class, 'destroy'])->name('hapus');
        Route::get('/export-excel', [Controllers\SiswaController::class, 'exportExcel'])->name('export-excel');
    });

    // --- DATA MASTER KELAS & JURUSAN ---
    Route::middleware('permission:classes.manage')->prefix('kelas-jurusan')->name('kelas-jurusan.')->group(function () {
        Route::get('/', [Controllers\KelasJurusanController::class, 'index'])->name('index');
        Route::post('/jurusan', [Controllers\KelasJurusanController::class, 'saveJurusan'])->name('simpan-jurusan');
        Route::post('/kelas', [Controllers\KelasJurusanController::class, 'saveKelas'])->name('simpan-kelas');
        Route::delete('/kelas/{id}', [Controllers\KelasJurusanController::class, 'deleteKelas'])->name('hapus-kelas');
    });

    // --- KELOLA USER & ROLE ---
    Route::middleware('permission:users.manage')->prefix('user')->name('user.')->group(function () {
        Route::get('/', [Controllers\UserController::class, 'index'])->name('index');
        Route::post('/', [Controllers\UserController::class, 'store'])->name('store');
        Route::put('/{id}', [Controllers\UserController::class, 'update'])->name('update');
        Route::delete('/{id}', [Controllers\UserController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('permission:roles.manage')->prefix('role')->name('role.')->group(function () {
        Route::get('/', [Controllers\RoleController::class, 'index'])->name('index');
        Route::post('/', [Controllers\RoleController::class, 'store'])->name('store');
        Route::put('/{id}', [Controllers\RoleController::class, 'update'])->name('update');
        Route::delete('/{id}', [Controllers\RoleController::class, 'destroy'])->name('destroy');
    });

    // --- PENGATURAN JAM OPERASIONAL ---
    Route::middleware('permission:settings.manage')->prefix('pengaturan-jam')->name('pengaturan-jam.')->group(function () {
        Route::get('/', [Controllers\PengaturanJamController::class, 'index'])->name('index');
        Route::post('/perbarui', [Controllers\PengaturanJamController::class, 'updateRules'])->name('perbarui');
    });
});

/*
|--------------------------------------------------------------------------
| 3. Setelan Profil & Akun
|--------------------------------------------------------------------------
*/
require __DIR__ . '/settings.php';