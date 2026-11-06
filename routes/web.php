<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers as Controllers;
use App\Http\Controllers\Akademik as AkademikControllers;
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

// 1. Route Registrasi Perangkat Baru (Pos Satpam)
Route::prefix('perangkat-scanner')->name('scanner.device.')->group(function () {
    Route::get('/daftar', [Controllers\ScannerDeviceController::class, 'showRegisterForm'])->name('register');
    Route::post('/daftar', [Controllers\ScannerDeviceController::class, 'storeRegister'])->name('store');
    Route::get('/pending', [Controllers\ScannerDeviceController::class, 'pendingNotice'])->name('pending');
});

// 2. Route Utama Pemindai (Wajib membawa Cookie Device Approved)
Route::middleware(['device.approved'])->prefix('pemindai')->name('pemindai.')->group(function () {
    Route::redirect('/', '/pemindai/masuk')->name('index');

    Route::get('/masuk', [Controllers\PemindaiController::class, 'indexMasuk'])->name('masuk');
    Route::post('/masuk/proses', [Controllers\PemindaiController::class, 'prosesMasuk'])
        ->middleware('throttle:240,1')
        ->name('masuk.proses');

    Route::get('/pulang', [Controllers\PemindaiController::class, 'indexPulang'])->name('pulang');
    Route::post('/pulang/proses', [Controllers\PemindaiController::class, 'prosesPulang'])
        ->middleware('throttle:240,1')
        ->name('pulang.proses');
});

/*
|--------------------------------------------------------------------------
| 1. Redirect Pasca-Login (Berdasarkan ROLE Utama)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->get('/dashboard', function () {
    $pengguna = auth()->user();

    // Dasbor Utama (Superadmin, Admin ICT, Kesiswaan, BK)
    if ($pengguna->hasAnyRole(['superadmin', 'admin_ict', 'kesiswaan', 'bk'])) {
        return redirect()->route('dasbor.index');
    }

    // Role Lainnya (Kaprog, Ketua Konsentrasi, Wali Kelas, dll.)
    if ($pengguna->roles()->count() > 0) {
        return redirect()->route('dasbor.index');
    }

    return redirect()->route('auth.unauthorized');
})->name('dashboard');

Route::middleware('auth')->get('/akses-belum-aktif', function () {
    $pengguna = auth()->user();

    // Jika ternyata akun sudah diberi role oleh Admin, langsung arahkan kembali ke dasbor
    if ($pengguna && $pengguna->roles()->count() > 0) {
        return redirect()->route('dasbor.index');
    }

    return Inertia::render('auth/Unauthorized');
})->name('auth.unauthorized');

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
        Route::post('/evaluasi', [Controllers\CatatanPulangController::class, 'evaluasiManual'])
            ->middleware(\App\Http\Middleware\EnsureHariEfektif::class)
            ->name('evaluasi');
    });

    // --- DATA MASTER SISWA ---
    Route::middleware('permission:students.manage')->prefix('siswa')->name('siswa.')->group(function () {
        Route::get('/', [Controllers\SiswaController::class, 'index'])->name('index');
        Route::post('/daftar-data', [Controllers\SiswaController::class, 'listData'])->name('daftar-data');
        Route::post('/simpan', [Controllers\SiswaController::class, 'store'])->name('simpan');
        Route::put('/perbarui/{id}', [Controllers\SiswaController::class, 'update'])->name('perbarui');
        Route::patch('/kontak-ortu/{id}', [Controllers\SiswaController::class, 'updateKontakOrtu'])->name('kontak-ortu');
        Route::delete('/hapus/{id}', [Controllers\SiswaController::class, 'destroy'])->name('hapus');
        Route::get('/export-excel', [Controllers\SiswaController::class, 'exportExcel'])->name('export-excel');
    });

    // --- PUSAT IMPOR DATA MASTER EXCEL (MULTI-SHEET / TERPISAH) ---
    Route::middleware('permission:students.manage')->prefix('master-impor')->name('master-impor.')->group(function () {
        Route::get('/', [Controllers\MasterImporController::class, 'index'])->name('index');
        Route::post('/proses', [Controllers\MasterImporController::class, 'prosesImpor'])->name('proses');
        Route::get('/simulasi-kenaikan', [Controllers\MasterImporController::class, 'unduhSimulasiKenaikan'])->name('simulasi-kenaikan');
        Route::post('/reset', [Controllers\MasterImporController::class, 'resetData'])->name('reset');
    });

    // --- AKADEMIK & KELAS (Dropdown Menu & CRUD Lengkap dengan Permission Terpisah) ---
    Route::middleware('permission:classes.manage')->prefix('akademik')->name('akademik.')->group(function () {

        // 1. Bidang Keahlian
        Route::middleware('permission:bidang-keahlian.manage')->group(function () {
            Route::get('/bidang-keahlian', [Controllers\Akademik\BidangKeahlianController::class, 'index'])->name('bidang.index');
            Route::post('/bidang-keahlian', [Controllers\Akademik\BidangKeahlianController::class, 'store'])->name('bidang.store');
            Route::put('/bidang-keahlian/{id}', [Controllers\Akademik\BidangKeahlianController::class, 'update'])->name('bidang.update');
            Route::delete('/bidang-keahlian/{id}', [Controllers\Akademik\BidangKeahlianController::class, 'destroy'])->name('bidang.destroy');
        });

        // 2. Program Keahlian
        Route::middleware('permission:program-keahlian.manage')->group(function () {
            Route::get('/program-keahlian', [Controllers\Akademik\ProgramKeahlianController::class, 'index'])->name('program.index');
            Route::post('/program-keahlian', [Controllers\Akademik\ProgramKeahlianController::class, 'store'])->name('program.store');
            Route::put('/program-keahlian/{id}', [Controllers\Akademik\ProgramKeahlianController::class, 'update'])->name('program.update');
            Route::delete('/program-keahlian/{id}', [Controllers\Akademik\ProgramKeahlianController::class, 'destroy'])->name('program.destroy');
        });

        // 3. Konsentrasi Keahlian
        Route::middleware('permission:konsentrasi-keahlian.manage')->group(function () {
            Route::get('/konsentrasi-keahlian', [Controllers\Akademik\KonsentrasiKeahlianController::class, 'index'])->name('konsentrasi.index');
            Route::post('/konsentrasi-keahlian', [Controllers\Akademik\KonsentrasiKeahlianController::class, 'store'])->name('konsentrasi.store');
            Route::put('/konsentrasi-keahlian/{id}', [Controllers\Akademik\KonsentrasiKeahlianController::class, 'update'])->name('konsentrasi.update');
            Route::delete('/konsentrasi-keahlian/{id}', [Controllers\Akademik\KonsentrasiKeahlianController::class, 'destroy'])->name('konsentrasi.destroy');
        });

        // 4. Daftar Kelas / Rombel
        Route::middleware('permission:kelas.manage')->group(function () {
            Route::get('/kelas', [Controllers\Akademik\KelasController::class, 'index'])->name('kelas.index');
            Route::post('/kelas', [Controllers\Akademik\KelasController::class, 'store'])->name('kelas.store');
            Route::put('/kelas/{id}', [Controllers\Akademik\KelasController::class, 'update'])->name('kelas.update');
            Route::delete('/kelas/{id}', [Controllers\Akademik\KelasController::class, 'destroy'])->name('kelas.destroy');
        });

        // 5. Riwayat Kelas Siswa & Kenaikan Kelas
        Route::middleware('permission:riwayat-kelas.manage')->group(function () {
            Route::get('/riwayat-kelas', [Controllers\Akademik\RiwayatKelasController::class, 'index'])->name('riwayat.index');
            Route::get('/riwayat-kelas/get-siswa', [Controllers\Akademik\RiwayatKelasController::class, 'getSiswaByKelas'])->name('riwayat.get-siswa');
            Route::post('/riwayat-kelas/proses', [Controllers\Akademik\RiwayatKelasController::class, 'prosesKenaikan'])->name('riwayat.proses');
        });

        // 6. Alumni (Daftar Siswa yang Sudah Lulus)
        Route::middleware('permission:alumni.manage')->group(function () {
            Route::get('/alumni', [Controllers\Akademik\AlumniController::class, 'index'])->name('alumni.index');
            Route::get('/alumni/{id}', [Controllers\Akademik\AlumniController::class, 'show'])->name('alumni.show');
            Route::put('/alumni/{id}', [Controllers\Akademik\AlumniController::class, 'update'])->name('alumni.update');
            Route::delete('/alumni/{id}', [Controllers\Akademik\AlumniController::class, 'destroy'])->name('alumni.destroy');
        });

        // 7. PKL (Daftar Siswa yang Sedang PKL)
        Route::middleware('permission:pkl.manage')->group(function () {
            Route::get('/pkl', [Controllers\Akademik\PklController::class, 'index'])->name('pkl.index');
            Route::get('/pkl/search-siswa-aktif', [Controllers\Akademik\PklController::class, 'searchSiswaAktif'])->name('pkl.search-siswa-aktif');
            Route::post('/pkl/proses', [Controllers\Akademik\PklController::class, 'store'])->name('pkl.store');
            Route::delete('/pkl/{id}', [Controllers\Akademik\PklController::class, 'destroy'])->name('pkl.destroy');
        });

        // 8. Data Pegawai & Penugasan Jabatan (Kaprog, Ketua Konsentrasi, Wali Kelas)
        Route::middleware('permission:pegawai.manage')->group(function () {
            Route::get('/pegawai', [Controllers\Akademik\PegawaiController::class, 'index'])->name('pegawai.index');
            Route::post('/pegawai', [Controllers\Akademik\PegawaiController::class, 'store'])->name('pegawai.store');
            Route::put('/pegawai/{id}', [Controllers\Akademik\PegawaiController::class, 'update'])->name('pegawai.update');
            Route::delete('/pegawai/{id}', [Controllers\Akademik\PegawaiController::class, 'destroy'])->name('pegawai.destroy');
            Route::post('/pegawai/penugasan', [Controllers\Akademik\PegawaiController::class, 'assignJabatan'])->name('pegawai.assign');
        });
    });

    // Tahun Ajaran (Manajemen Tahun Ajaran & Semester)
    Route::middleware('permission:tahun-ajaran.manage')->group(function () {
        Route::get('/tahun-ajaran', [Controllers\TahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
        Route::post('/tahun-ajaran', [Controllers\TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
        Route::put('/tahun-ajaran/{id}', [Controllers\TahunAjaranController::class, 'update'])->name('tahun-ajaran.update');
        Route::delete('/tahun-ajaran/{id}', [Controllers\TahunAjaranController::class, 'destroy'])->name('tahun-ajaran.destroy');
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

    // --- MANAJEMEN KALENDER HARI LIBUR (NASIONAL & SEKOLAH) ---
    Route::middleware('permission:settings.manage')->prefix('hari-libur')->name('hari-libur.')->group(function () {
        Route::get('/', [Controllers\HariLiburController::class, 'index'])->name('index');
        Route::post('/', [Controllers\HariLiburController::class, 'store'])->name('store');
        Route::put('/{id}', [Controllers\HariLiburController::class, 'update'])->name('update');
        Route::delete('/{id}', [Controllers\HariLiburController::class, 'destroy'])->name('destroy');
    });

    // --- KELULUSAN MASSAL PER ANGKATAN (COHORT) & CATATAN MUTASI/HISTORI ---
    Route::middleware('permission:riwayat-kelas.manage')->prefix('akademik/riwayat-kelas')->name('akademik.riwayat-kelas.')->group(function () {
        Route::get('/kandidat-lulus', [Controllers\Akademik\RiwayatKelasController::class, 'getKandidatKelulusanAngkatan'])->name('kandidat-lulus');
        Route::post('/proses-kelulusan-angkatan', [Controllers\Akademik\RiwayatKelasController::class, 'prosesKelulusanAngkatan'])->name('proses-kelulusan-angkatan');
    });

    Route::middleware('permission:riwayat-kelas.manage|students.manage|attendance.edit')->group(function () {
        Route::patch('/akademik/riwayat-kelas/{id}/catatan', [Controllers\Akademik\RiwayatKelasController::class, 'updateCatatan'])->name('akademik.riwayat-kelas.catatan');
        Route::patch('/siswa/{id}/catatan-mutasi', [Controllers\SiswaController::class, 'updateCatatanMutasi'])->name('siswa.catatan-mutasi');
    });

    // --- MANAJEMEN PERANGKAT SCANNER ---
    Route::middleware('permission:devices.manage')->prefix('manajemen-perangkat')->name('admin.scanner.')->group(function () {
        Route::get('/', [Controllers\ScannerDeviceController::class, 'adminIndex'])->name('index');
        Route::post('/{id}/setujui', [Controllers\ScannerDeviceController::class, 'approve'])->name('approve');
        Route::post('/{id}/tolak', [Controllers\ScannerDeviceController::class, 'reject'])->name('reject');
        Route::delete('/{id}', [Controllers\ScannerDeviceController::class, 'destroy'])->name('destroy');
    });
});

/*
|--------------------------------------------------------------------------
| 3. Setelan Profil & Akun
|--------------------------------------------------------------------------
*/
require __DIR__ . '/settings.php';