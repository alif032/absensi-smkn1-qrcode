<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Perbarui ENUM kolom status pada tabel siswas agar mendukung 'lulus' dan 'pkl' tanpa menghapus data yang sudah ada
        DB::statement("ALTER TABLE `siswas` MODIFY COLUMN `status` ENUM('aktif', 'mengundurkan diri', 'pindah', 'keluar', 'lulus', 'pkl') NOT NULL DEFAULT 'aktif'");

        // Perbarui ENUM kolom status_pembelajaran pada tabel riwayat_kelas_siswas
        DB::statement("ALTER TABLE `riwayat_kelas_siswas` MODIFY COLUMN `status_pembelajaran` ENUM('aktif', 'naik_kelas', 'tinggal_kelas', 'lulus', 'pindah', 'pkl') NOT NULL DEFAULT 'aktif'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `siswas` MODIFY COLUMN `status` ENUM('aktif', 'mengundurkan diri', 'pindah', 'keluar', 'lulus', 'pkl') NOT NULL DEFAULT 'aktif'");
    }
};