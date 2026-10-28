<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatKelasSiswa extends Model
{
    protected $fillable = ['siswas_id', 'kelas_id', 'tahun_ajaran_id'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswas_id');
    }
    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }
    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }
}
