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
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('kode_pegawai', 30)->unique();
            $table->string('nama');
            $table->string('status_pegawai', 50)->nullable();
            $table->string('tipe_pegawai', 50)->nullable();
            $table->timestamps();
        });

        Schema::table('program_keahlians', function (Blueprint $table) {
            $table->foreignId('kaprog_id')->nullable()->after('nama')->constrained('pegawais')->nullOnDelete();
        });

        Schema::table('konsentrasi_keahlians', function (Blueprint $table) {
            $table->foreignId('ketua_id')->nullable()->after('nama')->constrained('pegawais')->nullOnDelete();
        });

        Schema::table('kelas', function (Blueprint $table) {
            $table->foreignId('wali_kelas_id')->nullable()->after('nama')->constrained('pegawais')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wali_kelas_id');
        });

        Schema::table('konsentrasi_keahlians', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ketua_id');
        });

        Schema::table('program_keahlians', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kaprog_id');
        });

        Schema::dropIfExists('pegawais');
    }
};