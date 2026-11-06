<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScannerDevice extends Model
{
    protected $fillable = ['name', 'token', 'status'];
}
