<?php

namespace App\Services;

use App\Models\JenisTanaman;
use App\Support\Geo;
use RuntimeException;

/**
 * Satu kali analisis untuk satu bentuk lahan:
 * luas dan titik tengah dari poligon, data iklim + prakiraan dari Open-Meteo,
 * lalu kesesuaian dan waktu tanam untuk SEMUA tanaman sekaligus.
 */
class AnalisisLahanService
{
    private $cuaca;
    private $kesesuaian;
    private $penanaman;
    private $gemini;

    public function __construct(
        OpenMeteoService $cuaca,
        SuitabilityService $kesesuaian,
        PlantingService $penanaman,
        GeminiService $gemini
    ) {
        $this->cuaca = $cuaca;
        $this->kesesuaian = $kesesuaian;
        $this->penanaman = $penanaman;
        $this->gemini = $gemini;
    }

    /**
     * @param array      $cincin   hasil Geo::cincin()
     * @param float|null $ph       pH tanah (opsional)
     * @param string     $namaLahan dipakai untuk konteks penjelasan AI
     * @throws RuntimeException bila data iklim atau cuaca tidak bisa diambil
     */
    public function jalankan($cincin, $ph, $namaLahan = 'Lahan')
    {
        $daftarTanaman = JenisTanaman::orderBy('nama')->get();
        if ($daftarTanaman->count() == 0) {
            throw new RuntimeException('Belum ada data tanaman. Hubungi admin.');
        }

        [$latitude, $longitude] = Geo::titikTengah($cincin);
        $luas = round(Geo::luasHektare($cincin), 2);

        $iklim = $this->cuaca->ambilIklim($latitude, $longitude);
        $prakiraan = $this->cuaca->ambilPrakiraan($latitude, $longitude);

        $daftarKesesuaian = [];
        $daftarRekomendasi = [];
        foreach ($daftarTanaman as $tanaman) {
            $daftarKesesuaian[] = $this->kesesuaian->hitung(
                $tanaman,
                $iklim['suhu_rata'],
                $iklim['hujan_tahunan'],
                $iklim['elevasi'],
                $ph
            );

            $rekomendasi = $this->penanaman->hitung($tanaman, $prakiraan);
            $rekomendasi['slug'] = $tanaman->slug;
            $daftarRekomendasi[] = $rekomendasi;
        }

        usort($daftarKesesuaian, function ($a, $b) {
            return $b['persen'] <=> $a['persen'];
        });

        $penjelasanAi = $this->gemini->jelaskanAnalisis(
            ['nama' => $namaLahan, 'luas_hektare' => $luas, 'ph_tanah_diisi' => $ph !== null],
            $iklim,
            $daftarKesesuaian,
            $daftarRekomendasi
        );

        $adaAi = false;
        foreach ($daftarKesesuaian as $i => $item) {
            $teks = $this->ambilTeksAi($penjelasanAi, $item['slug'], $item['tanaman'], 'kesesuaian');
            $daftarKesesuaian[$i]['ai_penjelasan'] = $teks;
            $adaAi = $adaAi || $teks !== null;
        }
        foreach ($daftarRekomendasi as $i => $item) {
            $teks = $this->ambilTeksAi($penjelasanAi, $item['slug'], $item['tanaman'], 'waktu_tanam');
            $daftarRekomendasi[$i]['ai_penjelasan'] = $teks;
            $adaAi = $adaAi || $teks !== null;
        }

        return [
            'lahan' => [
                'luas' => $luas,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'elevasi' => $iklim['elevasi'],
                'ph_tanah' => $ph,
                'poligon' => Geo::geojson($cincin),
            ],
            'iklim' => $iklim,
            'kesesuaian' => $daftarKesesuaian,
            'rekomendasi' => $daftarRekomendasi,
            'prakiraan' => [
                'saat_ini' => $prakiraan['saat_ini'],
                'hari' => $prakiraan['hari'],
            ],
            'ai_tersedia' => $adaAi,
        ];
    }

    private function ambilTeksAi($penjelasanAi, $slug, $nama, $jenis)
    {
        if (!is_array($penjelasanAi)) {
            return null;
        }
        foreach ([$slug, $nama] as $kunci) {
            if (isset($penjelasanAi[$kunci][$jenis]) && is_string($penjelasanAi[$kunci][$jenis])) {
                return $penjelasanAi[$kunci][$jenis];
            }
        }
        return null;
    }
}
