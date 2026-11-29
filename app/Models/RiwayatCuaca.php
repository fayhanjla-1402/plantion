<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatCuaca extends Model
{
    protected $table = 'riwayat_cuaca';

    protected $guarded = [];

    protected $casts = [
        'tanggal' => 'date',
    ];
}
