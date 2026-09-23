<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenangananBk extends Model
{
    protected $fillable = [
        'siswa_id', 'guru_bk_id', 'tanggal_sesi', 
        'keluhan_masalah', 'solusi_tindak_lanjut', 'status_kasus'
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_bk_id');
    }
}