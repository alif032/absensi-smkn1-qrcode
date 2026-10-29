<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KonsentrasiKeahlian extends Model
{
    protected $fillable = ['kode', 'nama', 'program_keahlian_id', 'ketua_id'];

    public function programKeahlian()
    {
        return $this->belongsTo(ProgramKeahlian::class, 'program_keahlian_id');
    }
    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'konsentrasi_keahlian_id');
    }

    public function ketua()
    {
        return $this->belongsTo(Pegawai::class, 'ketua_id');
    }
}