<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramKeahlian extends Model
{
    protected $fillable = ['kode', 'nama', 'bidang_keahlian_id', 'kaprog_id'];

    public function bidangKeahlian()
    {
        return $this->belongsTo(BidangKeahlian::class, 'bidang_keahlian_id');
    }
    public function konsentrasiKeahlians()
    {
        return $this->hasMany(KonsentrasiKeahlian::class, 'program_keahlian_id');
    }

    public function kaprog()
    {
        return $this->belongsTo(Pegawai::class, 'kaprog_id');
    }
}