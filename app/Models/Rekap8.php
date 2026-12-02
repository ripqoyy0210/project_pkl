<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rekap8 extends Model
{
    protected $fillable = ['no', 'sub_chanel', 'nama_mitra_loket', 'realisasi_2025', 'realisasi_2026', 'gap', 'target', 'growth', 'achievement', 'keterangan', 'kantor', 'status'];
}
