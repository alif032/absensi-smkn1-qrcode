<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Absensi extends Model
{
    protected $table = 'absensis';

    protected $fillable = [
        'siswa_id',
        'waktu_masuk',
        'waktu_pulang',
        'status',
        'menit_terlambat',
        'alasan',
        'diubah_oleh',
    ];

    protected $casts = [
        'waktu_masuk'  => 'datetime',
        'waktu_pulang' => 'datetime',
    ];

    /**
     * Otomatis memformat output JSON/Inertia menjadi "YYYY-MM-DD HH:MM:SS"
     * tanpa huruf T dan Z.
     */
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function diubahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }
}