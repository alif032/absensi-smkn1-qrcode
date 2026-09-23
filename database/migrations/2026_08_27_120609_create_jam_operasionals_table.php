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
        Schema::create('jam_operasionals', function (Blueprint $table) {
            $table->id();
            $table->string('hari'); // Senin, Selasa, dst.
            $table->time('jam_masuk'); // Contoh: 06:30:00
            $table->time('jam_pulang'); // Contoh: 15:00:00
            $table->time('jam_batas_pulang'); // Contoh: 18:00:00
            $table->unsignedInteger('toleransi_terlambat_menit')->default(15);
            $table->boolean('is_libur')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jam_operasionals');
    }
};
