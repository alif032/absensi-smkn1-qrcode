<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cache permission Spatie agar data terbaru langsung terbaca
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ----------------------------------------------------------------------
        // 1. Buat Daftar Permission (Hak Akses Spesifik)
        // ----------------------------------------------------------------------
        $permissions = [
            'scan.operate',        // Pemindai gerbang / scanner NISN
            'monitoring.view',   // Akses melihat dasbor & statistik
            'attendance.view',     // Lihat Absensi
            'attendance.edit',       // Edit status absensi (izin, sakit, alpa, dll.)
            'checkout_violation.view', // Lihat catatan siswa tidak absen pulang
            'students.manage',     // Kelola data master siswa
            'classes.manage',      // Kelola data master kelas & jurusan
            'users.manage',        // Kelola akun pengguna
            'roles.manage',        // Kelola role & permission (Spatie)
            'settings.manage',     // Kelola jam operasional presensi
            'bidang-keahlian.manage', // Kelola bidang keahlian
            'program-keahlian.manage', // Kelola program keahlian
            'konsentrasi-keahlian.manage', // Kelola konsentrasi keahlian
            'kelas.manage', // Kelola kelas / rombel
            'tahun-ajaran.manage', // Kelola tahun ajaran
            'riwayat-kelas.manage', // Kelola riwayat kelas siswa
            'pegawai.manage', // Kelola data master pegawai & penugasan jabatan
            'alumni.manage', // Lihat daftar alumni (siswa yang sudah lulus)
            'pkl.manage', // Lihat daftar siswa yang sedang PKL (Praktik Kerja Lapangan)
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ----------------------------------------------------------------------
        // 2. Buat Role & Hubungkan dengan Permission
        // ----------------------------------------------------------------------

        // Role: Superadmin (Akses Penuh Seluruh Sistem)
        $roleSuperAdmin = Role::firstOrCreate(['name' => 'superadmin']);
        $roleSuperAdmin->syncPermissions(Permission::all());

        // Role: Admin ICT (Manajemen Master Data, Sistem, & Monitoring)
        $roleIct = Role::firstOrCreate(['name' => 'admin_ict']);
        $roleIct->syncPermissions([
            'monitoring.view',
            'attendance.view',
            'checkout_violation.view',
            'students.manage',
            'classes.manage',
            'bidang-keahlian.manage',
            'program-keahlian.manage',
            'konsentrasi-keahlian.manage',
            'kelas.manage',
            'tahun-ajaran.manage',
            'riwayat-kelas.manage',
            'pegawai.manage',
            'alumni.manage',
            'pkl.manage',
            'users.manage',
            'roles.manage',
            'settings.manage',
        ]);

        // Role: Operator Gerbang (Hanya Mode Pemindai)
        $roleOperator = Role::firstOrCreate(['name' => 'operator']);
        $roleOperator->syncPermissions([
            'scan.operate',
        ]);

        // Role: Waka Kesiswaan 
        $roleKesiswaan = Role::firstOrCreate(['name' => 'kesiswaan']);
        $roleKesiswaan->syncPermissions([
            'monitoring.view',
            'attendance.view',
            'checkout_violation.view',
            'students.manage',
            'classes.manage',
            'riwayat-kelas.manage',
            'alumni.manage',
            'pkl.manage',
        ]);

        // Role: Guru BK 
        $roleBk = Role::firstOrCreate(['name' => 'bk']);
        $roleBk->syncPermissions([
            'monitoring.view',
            'attendance.view',
            'students.manage',
        ]);

        // Role: Wali Kelas (Hanya Bisa Mengubah Status Absensi Siswa di Kelasnya)
        $roleWaliKelas = Role::firstOrCreate(['name' => 'wali_kelas']);
        $roleWaliKelas->syncPermissions([
            'monitoring.view',
            'attendance.view',
            'attendance.edit',
            'checkout_violation.view',
        ]);

        // Role: Ketua Program Keahlian (Kaprog - Melihat Seluruh Kelas & Siswa di Program Keahliannya)
        $roleKaprog = Role::firstOrCreate(['name' => 'kaprog']);
        $roleKaprog->syncPermissions([
            'monitoring.view',
            'attendance.view',
            'checkout_violation.view',
            'pkl.manage',
        ]);

        // Role: Ketua Konsentrasi Keahlian (Melihat Seluruh Kelas & Siswa di Konsentrasi Keahliannya)
        $roleKetuaKonsentrasi = Role::firstOrCreate(['name' => 'ketua_konsentrasi']);
        $roleKetuaKonsentrasi->syncPermissions([
            'monitoring.view',
            'attendance.view',
            'checkout_violation.view',
            'pkl.manage',
        ]);

        // ----------------------------------------------------------------------
        // 3. Buat Akun Pengguna Uji Coba (Akun Default)
        // ----------------------------------------------------------------------

        // User: Superadmin (Akses Penuh)
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@smkn1.sch.id'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password123'),
            ]
        );
        $superAdmin->assignRole($roleSuperAdmin);
        
        // User: Admin ICT
        $admin = User::firstOrCreate(
            ['email' => 'admin.ict@smkn1.sch.id'],
            [
                'name' => 'Admin ICT',
                'password' => Hash::make('password123'),
            ]
        );
        $admin->assignRole($roleIct);

        // User: Operator Gerbang
        $operator = User::firstOrCreate(
            ['email' => 'operator@smkn1.sch.id'],
            [
                'name' => 'Petugas Gerbang',
                'password' => Hash::make('password123'),
            ]
        );
        $operator->assignRole($roleOperator);

        // User: Waka Kesiswaan
        $kesiswaan = User::firstOrCreate(
            ['email' => 'kesiswaan@smkn1.sch.id'],
            [
                'name' => 'Waka Kesiswaan',
                'password' => Hash::make('password123'),
            ]
        );
        $kesiswaan->assignRole($roleKesiswaan);

        // User: Guru BK
        $guruBk = User::firstOrCreate(
            ['email' => 'bk@smkn1.sch.id'],
            [
                'name' => 'Guru BK',
                'password' => Hash::make('password123'),
            ]
        );
        $guruBk->assignRole($roleBk);

        // User: Wali Kelas
        $waliKelas = User::firstOrCreate(
            ['email' => 'wali.kelas@smkn1.sch.id'],
            [
                'name' => 'Wali Kelas',
                'password' => Hash::make('password123'),
            ]
        );
        $waliKelas->assignRole($roleWaliKelas);
    }
}
