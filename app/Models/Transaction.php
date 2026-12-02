<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = ['external_id', 'transaction_date', 'channel', 'sub_channel', 'payment_method', 'customer_name', 'employee_name', 'partner_name', 'nama_mitra_loket', 'status_loket', 'keterangan_mitra_loket', 'product_name', 'quantity', 'gross_amount', 'discount_amount', 'net_amount', 'source_row'];

    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'source_row' => 'array'];
    }
}
