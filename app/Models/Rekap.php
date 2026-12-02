<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rekap extends Model
{
    protected $fillable = ['chanel', 'sub_chanel', 'nama_mitra_loket', 'weekly', 'year_to_date', 'target', 'growth', 'achievement', 'target_2026', 'rekap_file', 'kantor'];
}
