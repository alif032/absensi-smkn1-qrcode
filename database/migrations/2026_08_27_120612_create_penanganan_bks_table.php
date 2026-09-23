<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('penanganan_bks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('guru_bk_id')->constrained('users');
            $table->date('tanggal_sesi');
            $table->text('keluhan_masalah');
            $table->text('solusi_tindak_lanjut');
            $table->enum('status_kasus', ['proses', 'selesai', 'sp1', 'sp2', 'sp3'])->default('proses');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penanganan_bks');
    }
};
