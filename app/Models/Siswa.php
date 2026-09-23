<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class Siswa extends Model
{
    protected $fillable = [
        'kelas_id',
        'jurusan_id',
        'nisn',
        'nis',
        'barcode_code',
        'nama',
        'jenis_kelamin',
        'no_hp_ortu',
        'status'
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    public function absensiHariIni(): HasOne
    {
        return $this->hasOne(Absensi::class)->whereDate('waktu_masuk', Carbon::today());
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(RekapPelanggaran::class);
    }

    public function penangananBk(): HasMany
    {
        return $this->hasMany(PenangananBk::class);
    }
}