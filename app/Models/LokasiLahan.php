<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LokasiLahan extends Model
{
    protected $table = 'lokasi_lahan';

    protected $guarded = [];

    protected $casts = [
        'luas' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
        'elevasi' => 'float',
        'ph_tanah' => 'float',
        'poligon' => 'array',
    ];

    public function keApi()
    {
        return [
            'id' => $this->id,
            'nama_lahan' => $this->nama_lahan,
            'lokasi' => $this->lokasi,
            'luas' => $this->luas,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'elevasi' => $this->elevasi,
            'ph_tanah' => $this->ph_tanah,
            'poligon' => $this->poligon,
            'tanggal' => $this->created_at->locale('id')->translatedFormat('d M Y, H:i'),
        ];
    }
}
