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
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konsentrasi_keahlian_id')->constrained('konsentrasi_keahlians')->cascadeOnDelete();
            $table->string('tingkat', 5); // X, XI, XII
            $table->string('nama'); // Contoh: 10 TKR 1, 11 RPL 2
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
