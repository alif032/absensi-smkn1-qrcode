<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('program_keahlians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bidang_keahlian_id')->constrained('bidang_keahlians')->cascadeOnDelete();
            $table->string('kode', 10)->unique(); // Contoh: TO, PPLG
            $table->string('nama'); // Contoh: Teknik Otomotif
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('program_keahlians');
    }
};
