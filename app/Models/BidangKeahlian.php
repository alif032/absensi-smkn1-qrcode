<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BidangKeahlian extends Model
{
    protected $fillable = ['nama'];

    public function programKeahlians()
    {
        return $this->hasMany(ProgramKeahlian::class, 'bidang_keahlian_id');
    }
}
