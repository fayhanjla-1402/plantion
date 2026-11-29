<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

class Validasi
{
    public static function buat($data, $aturan)
    {
        $pesan = [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format :attribute tidak valid.',
            'unique' => ':attribute sudah dipakai.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'numeric' => ':attribute harus berupa angka.',
            'integer' => ':attribute tidak valid.',
            'string' => ':attribute harus berupa teks.',
            'alpha_dash' => ':attribute hanya boleh huruf, angka, strip, dan garis bawah.',
            'in' => ':attribute tidak valid.',
            'array' => ':attribute tidak valid.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
            'min.numeric' => ':attribute minimal :min.',
            'max.numeric' => ':attribute maksimal :max.',
            'between.numeric' => ':attribute harus antara :min dan :max.',
            'gte' => ':attribute tidak boleh lebih kecil dari nilai minimumnya.',
        ];

        $nama = [
            'name' => 'Nama',
            'email' => 'Email',
            'password' => 'Kata sandi',
            'sandi_lama' => 'Kata sandi lama',
            'sandi_baru' => 'Kata sandi baru',
            'nama_lahan' => 'Nama lahan',
            'lokasi' => 'Lokasi',
            'luas' => 'Luas lahan',
            'latitude' => 'Garis lintang',
            'longitude' => 'Garis bujur',
            'ph_tanah' => 'pH tanah',
            'poligon' => 'Batas lahan',
            'lahan_id' => 'Lahan',
            'tanaman_id' => 'Tanaman',
            'role' => 'Peran',
            'nama' => 'Nama tanaman',
            'slug' => 'Kode tanaman',
        ];

        return Validator::make($data, $aturan, $pesan, $nama);
    }
}
