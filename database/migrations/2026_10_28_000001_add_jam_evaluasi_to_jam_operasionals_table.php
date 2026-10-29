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
        Schema::table('jam_operasionals', function (Blueprint $table) {
            $table->time('jam_evaluasi')->default('22:00:00')->after('jam_batas_pulang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jam_operasionals', function (Blueprint $table) {
            $table->dropColumn('jam_evaluasi');
        });
    }
};