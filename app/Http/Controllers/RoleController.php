<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Kamus pemetaan (mapping) Permission teknis ke Label Bahasa Indonesia yang mudah dipahami pihak sekolah.
     *
     * @return array<string, array{label: string, group: string, description: string}>
     */
    private function permissionCatalog(): array
    {
        return [
            'monitoring.view' => [
                'group'       => '1. Presensi & Monitoring Harian',
                'label'       => 'Melihat Dasbor & Statistik Kehadiran',
                'description' => 'Mengakses halaman dasbor utama untuk memantau grafik dan ringkasan kehadiran harian.',
            ],
            'attendance.view' => [
                'group'       => '1. Presensi & Monitoring Harian',
                'label'       => 'Melihat Daftar & Rekap Presensi Siswa',
                'description' => 'Melihat tabel kehadiran siswa harian serta mengunduh laporan rekap Excel.',
            ],
            'attendance.edit' => [
                'group'       => '1. Presensi & Monitoring Harian',
                'label'       => 'Mengubah Status Presensi Siswa (Izin / Sakit / Alpa)',
                'description' => 'Mengubah status kehadiran siswa secara manual dan memberikan izin pulang lebih awal.',
            ],
            'checkout_violation.view' => [
                'group'       => '1. Presensi & Monitoring Harian',
                'label'       => 'Melihat & Mengevaluasi Catatan Tidak Absen Pulang',
                'description' => 'Mengakses daftar siswa yang hadir pagi namun tidak melakukan scan pulang hingga batas waktu.',
            ],
            'scan.operate' => [
                'group'       => '1. Presensi & Monitoring Harian',
                'label'       => 'Mengoperasikan Pemindai Barcode Gerbang',
                'description' => 'Hak akses khusus petugas operator untuk membuka modul pemindai kartu pelajar.',
            ],
            'students.manage' => [
                'group'       => '2. Data Master Siswa & Impor Excel',
                'label'       => 'Mengelola Data Master Siswa & Impor Excel',
                'description' => 'Menambah, mengubah, menghapus data siswa serta mengunggah file Excel di Pusat Impor.',
            ],
            'classes.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengakses Menu Utama Akademik & Kelas',
                'description' => 'Izin induk untuk membuka grup menu Akademik & Kelas di navigasi samping.',
            ],
            'bidang-keahlian.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Bidang Keahlian',
                'description' => 'Menambah, mengubah, dan menghapus data master Bidang Keahlian sekolah.',
            ],
            'program-keahlian.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Program Keahlian',
                'description' => 'Menambah, mengubah, dan menghapus data Program Keahlian beserta kode PK.',
            ],
            'konsentrasi-keahlian.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Konsentrasi Keahlian (Jurusan)',
                'description' => 'Menambah, mengubah, dan menghapus spesialisasi jurusan/konsentrasi keahlian.',
            ],
            'kelas.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Daftar Kelas / Rombel',
                'description' => 'Menambah, mengubah, dan menghapus rombongan belajar tingkat X, XI, dan XII.',
            ],
            'tahun-ajaran.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Tahun Ajaran & Semester',
                'description' => 'Mengatur tahun ajaran dan semester yang sedang aktif berjalan.',
            ],
            'riwayat-kelas.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Kenaikan & Riwayat Kelas Siswa',
                'description' => 'Memproses perpindahan atau kenaikan kelas siswa antar tahun ajaran.',
            ],
            'alumni.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Buku Induk Alumni (Siswa Lulus)',
                'description' => 'Melihat dan memperbarui arsip rekam jejak siswa yang telah menyelesaikan studi (Lulus).',
            ],
            'pkl.manage' => [
                'group'       => '3. Struktur Akademik & Keahlian',
                'label'       => 'Mengelola Penempatan PKL / Magang Siswa',
                'description' => 'Mendaftarkan siswa aktif ke instansi PKL/magang dan menarik kembali siswa ke kelas.',
            ],
            'pegawai.manage' => [
                'group'       => '4. Kepegawaian & Penugasan Jabatan',
                'label'       => 'Mengelola Data Pegawai & Penugasan Jabatan',
                'description' => 'Mengelola direktori guru/pegawai serta menetapkan Kaprog, Ketua Konsentrasi, dan Wali Kelas.',
            ],
            'users.manage' => [
                'group'       => '5. Administrasi Sistem & Keamanan',
                'label'       => 'Mengelola Akun Pengguna (User)',
                'description' => 'Membuat akun login baru, mereset password, dan mengatur role pengguna.',
            ],
            'roles.manage' => [
                'group'       => '5. Administrasi Sistem & Keamanan',
                'label'       => 'Mengelola Peran (Role) & Hak Akses',
                'description' => 'Mengatur pembagian izin fitur untuk masing-masing jabatan di sekolah.',
            ],
            'settings.manage' => [
                'group'       => '5. Administrasi Sistem & Keamanan',
                'label'       => 'Mengelola Pengaturan Jam Operasional & Cron',
                'description' => 'Mengatur jam batas masuk, jam buka pulang, toleransi terlambat, dan jam evaluasi malam.',
            ],
        ];
    }

    public function index()
    {
        $catalog = $this->permissionCatalog();

        return Inertia::render('Role/Index', [
            'roles' => Role::with('permissions')->get()->map(function ($role) {
                return [
                    'id'          => $role->id,
                    'name'        => $role->name,
                    'permissions' => $role->permissions->pluck('name'),
                ];
            }),
            'permissions' => Permission::all(['id', 'name'])->map(function ($perm) use ($catalog) {
                $meta = $catalog[$perm->name] ?? [
                    'group'       => '6. Izin Lainnya',
                    'label'       => ucwords(str_replace(['.', '-', '_'], ' ', $perm->name)),
                    'description' => 'Izin akses modul ' . $perm->name,
                ];

                return [
                    'id'          => $perm->id,
                    'name'        => $perm->name,
                    'label'       => $meta['label'],
                    'group'       => $meta['group'],
                    'description' => $meta['description'],
                ];
            }),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role = Role::create(['name' => $validated['name']]);

        if (!empty($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        return redirect()->back()->with('success', 'Role baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->update(['name' => $validated['name']]);
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()->back()->with('success', 'Role & Permission berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);

        if (in_array($role->name, ['superadmin', 'admin_ict', 'kaprog', 'ketua_konsentrasi', 'wali_kelas'])) {
            return redirect()->back()->with('error', 'Role struktural/sistem bawaan tidak dapat dihapus.');
        }

        $role->delete();

        return redirect()->back()->with('success', 'Role berhasil dihapus.');
    }
}