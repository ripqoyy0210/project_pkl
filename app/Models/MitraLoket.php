<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MitraLoket extends Model
{
    protected $fillable = ['nama_mitra_loket', 'status_loket', 'keterangan_mitra_loket'];
}
