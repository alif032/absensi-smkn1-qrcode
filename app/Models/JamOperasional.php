<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JamOperasional extends Model
{
    protected $fillable = [
        'hari', 
        'jam_masuk', 
        'jam_pulang', 
        'jam_batas_pulang',
        'jam_evaluasi',
        'toleransi_terlambat_menit', 
        'is_libur'
    ];

    protected $casts = [
        'is_libur' => 'boolean',
        'toleransi_terlambat_menit' => 'integer',
    ];
}