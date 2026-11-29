<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KesesuaianLog extends Model
{
    protected $table = 'kesesuaian_log';

    protected $guarded = [];

    protected $casts = [
        'hasil' => 'array',
    ];

    public function keApi()
    {
        $data = $this->hasil;
        $data['log_id'] = $this->id;
        $data['ai_penjelasan'] = $this->ai_penjelasan;
        $data['nama_lahan'] = $this->nama_lahan;
        $data['lahan_id'] = $this->lokasi_lahan_id;
        $data['tanggal'] = $this->created_at->locale('id')->translatedFormat('d M Y, H:i');
        $data['data'] = [
            'suhu_rata' => $this->suhu_rata,
            'hujan_tahunan' => $this->hujan_tahunan,
            'elevasi' => $this->elevasi,
            'ph_tanah' => $this->ph_tanah,
        ];
        return $data;
    }
}
