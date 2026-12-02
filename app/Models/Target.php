<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Target extends Model
{
    protected $fillable = ['chanel', 'sub_chanel', 'nama_mitra_loket', 'realisasi_2025', 'kenaikan_target', 'target_2026', 'daily', 'weekly', 'monthly', 'yearly', 'keterangan', 'kantor'];
}
