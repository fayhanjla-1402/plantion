<?php

namespace App\Services;

class SuitabilityService
{
    public function hitung($tanaman, $suhu, $hujan, $elevasi, $ph)
    {
        $faktor = [];
        $faktor[] = $this->buatFaktor('Suhu rata-rata', $suhu, '°C', $tanaman->suhu_min, $tanaman->suhu_max);
        $faktor[] = $this->buatFaktor('Curah hujan tahunan', $hujan, 'mm', $tanaman->hujan_min, $tanaman->hujan_max);
        $faktor[] = $this->buatFaktor('Ketinggian tempat', $elevasi, 'mdpl', $tanaman->elevasi_min, $tanaman->elevasi_max);
        if ($ph !== null) {
            $faktor[] = $this->buatFaktor('pH tanah', $ph, '', $tanaman->ph_min, $tanaman->ph_max);
        }

        $jumlahSesuai = 0;
        $namaSesuai = [];
        $namaPembatas = [];
        foreach ($faktor as $item) {
            if ($item['sesuai']) {
                $jumlahSesuai = $jumlahSesuai + 1;
                $namaSesuai[] = $item['nama'];
            } else {
                $namaPembatas[] = $item['nama'];
            }
        }

        $persen = (int) round(($jumlahSesuai / count($faktor)) * 100);
        $kategori = $this->tentukanKategori($persen);

        $mutlak = false;
        if ($tanaman->elevasi_mutlak_maks !== null && $elevasi > (float) $tanaman->elevasi_mutlak_maks) {
            $mutlak = true;
            $kategori = 'N';
        }

        return [
            'tanaman_id' => $tanaman->id,
            'tanaman' => $tanaman->nama,
            'slug' => $tanaman->slug,
            'persen' => $persen,
            'kategori' => $kategori,
            'label' => $this->labelKategori($kategori),
            'faktor' => $faktor,
            'faktor_sesuai' => $namaSesuai,
            'faktor_pembatas' => $namaPembatas,
            'pembatas_mutlak' => $mutlak,
            'penjelasan' => $this->buatPenjelasan($tanaman, $kategori, $namaPembatas, $mutlak, $elevasi),
        ];
    }

    private function buatFaktor($nama, $nilai, $satuan, $min, $max)
    {
        $min = (float) $min;
        $max = (float) $max;
        $sesuai = false;
        if ($nilai >= $min && $nilai <= $max) {
            $sesuai = true;
        }

        return [
            'nama' => $nama,
            'nilai' => round($nilai, 1),
            'satuan' => $satuan,
            'sesuai' => $sesuai,
            'rentang' => $min . ' - ' . $max,
        ];
    }

    private function tentukanKategori($persen)
    {
        if ($persen >= 80) {
            return 'S1';
        }
        if ($persen >= 60) {
            return 'S2';
        }
        if ($persen >= 40) {
            return 'S3';
        }
        return 'N';
    }

    public function labelKategori($kategori)
    {
        if ($kategori == 'S1') {
            return 'Sangat Sesuai';
        }
        if ($kategori == 'S2') {
            return 'Cukup Sesuai';
        }
        if ($kategori == 'S3') {
            return 'Kurang Sesuai';
        }
        return 'Tidak Sesuai';
    }

    private function buatPenjelasan($tanaman, $kategori, $pembatas, $mutlak, $elevasi)
    {
        $nama = $tanaman->nama;
        $daftar = strtolower(implode(', ', $pembatas));

        if ($mutlak) {
            return 'Ketinggian lahan (' . round($elevasi) . ' mdpl) melebihi batas ' . round($tanaman->elevasi_mutlak_maks) . ' mdpl untuk ' . $nama . '. Tanaman ini hanya cocok di daerah pesisir, jadi lahan ini dinyatakan tidak sesuai walaupun suhu dan hujannya cocok.';
        }
        if ($kategori == 'S1') {
            return 'Lahan Anda sangat sesuai untuk ' . $nama . '. Semua faktor yang diperiksa berada dalam rentang yang cocok.';
        }
        if ($kategori == 'S2') {
            return 'Lahan Anda cukup sesuai untuk ' . $nama . '. Perhatikan faktor berikut karena bisa menurunkan hasil panen: ' . $daftar . '.';
        }
        if ($kategori == 'S3') {
            return 'Lahan Anda kurang sesuai untuk ' . $nama . '. Faktor yang menjadi penghambat: ' . $daftar . '. Hasil panen kemungkinan rendah kecuali kondisi ini bisa diperbaiki.';
        }
        return 'Lahan Anda tidak sesuai untuk ' . $nama . '. Faktor yang menjadi penghambat: ' . $daftar . '.';
    }
}
