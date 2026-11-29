<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenMeteoService
{
    public function ambilElevasi($latitude, $longitude)
    {
        $respon = Http::timeout(15)->get('https://api.open-meteo.com/v1/elevation', [
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);

        if ($respon->failed()) {
            throw new RuntimeException('Ketinggian tempat belum bisa diambil.');
        }

        $data = $respon->json();
        return $data['elevation'][0];
    }

    public function ambilIklim($latitude, $longitude)
    {
        $tahun = date('Y') - 1;

        $respon = Http::timeout(40)->get('https://archive-api.open-meteo.com/v1/archive', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'start_date' => $tahun . '-01-01',
            'end_date' => $tahun . '-12-31',
            'daily' => 'temperature_2m_mean,precipitation_sum',
            'timezone' => 'auto',
        ]);

        if ($respon->failed()) {
            throw new RuntimeException('Data iklim sedang tidak bisa diambil. Silakan coba lagi sebentar lagi.');
        }

        $data = $respon->json();
        $suhuHarian = $data['daily']['temperature_2m_mean'];
        $hujanHarian = $data['daily']['precipitation_sum'];

        $jumlahSuhu = 0;
        $banyakSuhu = 0;
        foreach ($suhuHarian as $nilai) {
            if ($nilai !== null) {
                $jumlahSuhu = $jumlahSuhu + $nilai;
                $banyakSuhu = $banyakSuhu + 1;
            }
        }

        $jumlahHujan = 0;
        foreach ($hujanHarian as $nilai) {
            if ($nilai !== null) {
                $jumlahHujan = $jumlahHujan + $nilai;
            }
        }

        if ($banyakSuhu == 0) {
            throw new RuntimeException('Data iklim untuk lokasi ini tidak tersedia.');
        }

        return [
            'suhu_rata' => round($jumlahSuhu / $banyakSuhu, 2),
            'hujan_tahunan' => round($jumlahHujan, 2),
            'elevasi' => $data['elevation'],
        ];
    }

    public function ambilPrakiraan($latitude, $longitude)
    {
        $respon = Http::timeout(30)->get('https://api.open-meteo.com/v1/forecast', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,precipitation,weather_code',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max',
            'forecast_days' => 7,
            'timezone' => 'auto',
        ]);

        if ($respon->failed()) {
            throw new RuntimeException('Data cuaca sedang tidak tersedia. Silakan coba lagi sebentar lagi.');
        }

        $data = $respon->json();
        $harian = $data['daily'];

        $hari = [];
        $jumlah = count($harian['time']);
        for ($i = 0; $i < $jumlah; $i++) {
            $peluang = $harian['precipitation_probability_max'][$i];
            if ($peluang === null) {
                $peluang = 0;
            }
            $hujan = $harian['precipitation_sum'][$i];
            if ($hujan === null) {
                $hujan = 0;
            }
            $kode = $harian['weather_code'][$i];

            $hari[] = [
                'tanggal' => $harian['time'][$i],
                'suhu_min' => $harian['temperature_2m_min'][$i],
                'suhu_max' => $harian['temperature_2m_max'][$i],
                'hujan' => $hujan,
                'peluang' => $peluang,
                'kode' => $kode,
                'cuaca' => $this->namaCuaca($kode),
            ];
        }

        return [
            'saat_ini' => [
                'suhu' => $data['current']['temperature_2m'],
                'hujan' => $data['current']['precipitation'],
                'cuaca' => $this->namaCuaca($data['current']['weather_code']),
            ],
            'hari' => $hari,
        ];
    }

    public function namaCuaca($kode)
    {
        if ($kode === null) {
            return 'Tidak diketahui';
        }
        if ($kode == 0) {
            return 'Cerah';
        }
        if ($kode <= 3) {
            return 'Berawan';
        }
        if ($kode == 45 || $kode == 48) {
            return 'Berkabut';
        }
        if ($kode >= 51 && $kode <= 57) {
            return 'Gerimis';
        }
        if ($kode >= 61 && $kode <= 67) {
            return 'Hujan';
        }
        if ($kode >= 80 && $kode <= 82) {
            return 'Hujan deras';
        }
        if ($kode >= 95) {
            return 'Hujan petir';
        }
        return 'Berawan';
    }
}
