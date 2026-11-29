<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekomendasiLog extends Model
{
    protected $table = 'rekomendasi_log';

    protected $guarded = [];

    protected $casts = [
        'ringkasan' => 'array',
    ];

    public function cuaca()
    {
        return $this->hasMany(RiwayatCuaca::class, 'rekomendasi_log_id')->orderBy('tanggal');
    }

    public function keApi()
    {
        $data = $this->ringkasan;
        $data['log_id'] = $this->id;
        $data['ai_penjelasan'] = $this->ai_penjelasan;
        $data['nama_lahan'] = $this->nama_lahan;
        $data['lahan_id'] = $this->lokasi_lahan_id;
        $data['tanggal'] = $this->created_at->locale('id')->translatedFormat('d M Y, H:i');

        $hari = [];
        foreach ($this->cuaca as $baris) {
            $hari[] = [
                'tanggal' => $baris->tanggal->format('Y-m-d'),
                'suhu_min' => $baris->suhu_min,
                'suhu_max' => $baris->suhu_max,
                'hujan' => $baris->hujan,
                'peluang' => $baris->peluang_hujan,
                'cuaca' => $baris->cuaca,
            ];
        }
        $data['hari'] = $hari;
        return $data;
    }
}
