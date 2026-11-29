<?php

namespace App\Services;

class PlantingService
{
    public function hitung($tanaman, $prakiraan)
    {
        $hari = $prakiraan['hari'];
        $total = count($hari);

        $suhuSesuai = 0;
        $hujanSesuai = 0;
        $peluangSesuai = 0;

        foreach ($hari as $item) {
            $rata = ($item['suhu_max'] + $item['suhu_min']) / 2;
            if ($rata >= (float) $tanaman->suhu_min && $rata <= (float) $tanaman->suhu_max) {
                $suhuSesuai = $suhuSesuai + 1;
            }
            if ($item['hujan'] <= (float) $tanaman->hujan_harian_ideal) {
                $hujanSesuai = $hujanSesuai + 1;
            }
            if ($item['peluang'] <= 60) {
                $peluangSesuai = $peluangSesuai + 1;
            }
        }

        $faktor = [];
        $faktor[] = $this->buatFaktor('Suhu', $suhuSesuai, $total, 'Suhu rata-rata harian ' . (float) $tanaman->suhu_min . ' - ' . (float) $tanaman->suhu_max . ' °C');
        $faktor[] = $this->buatFaktor('Curah hujan', $hujanSesuai, $total, 'Hujan harian paling banyak ' . (float) $tanaman->hujan_harian_ideal . ' mm');
        $faktor[] = $this->buatFaktor('Peluang hujan', $peluangSesuai, $total, 'Peluang hujan paling tinggi 60%');

        $skor = 0;
        foreach ($faktor as $item) {
            if ($item['sesuai']) {
                $skor = $skor + 1;
            } else {
                $skor = $skor - 1;
            }
        }

        $override = null;
        $batas = min(3, $total);
        for ($i = 0; $i < $batas; $i++) {
            if ($override === null && $hari[$i]['hujan'] > (float) $tanaman->hujan_harian_maks) {
                $override = 'Dalam 3 hari ke depan ada hujan sangat lebat (lebih dari ' . (float) $tanaman->hujan_harian_maks . ' mm per hari), melebihi batas aman untuk ' . $tanaman->nama . '.';
            }
            if ($override === null && $hari[$i]['peluang'] >= 80) {
                $override = 'Dalam 3 hari ke depan peluang hujan sangat tinggi (80% atau lebih).';
            }
        }

        $status = 'merah';
        if ($override === null) {
            if ($skor >= 2) {
                $status = 'hijau';
            } elseif ($skor >= 0) {
                $status = 'kuning';
            }
        }

        return [
            'tanaman_id' => $tanaman->id,
            'tanaman' => $tanaman->nama,
            'skor' => $skor,
            'status' => $status,
            'label' => $this->labelStatus($status),
            'override' => $override,
            'faktor' => $faktor,
            'saat_ini' => $prakiraan['saat_ini'],
            'penjelasan' => $this->buatPenjelasan($tanaman->nama, $status, $override),
        ];
    }

    private function buatFaktor($nama, $jumlahSesuai, $total, $syarat)
    {
        $sesuai = false;
        if ($total > 0 && ($jumlahSesuai / $total) >= 0.6) {
            $sesuai = true;
        }

        return [
            'nama' => $nama,
            'sesuai' => $sesuai,
            'hari_sesuai' => $jumlahSesuai,
            'total_hari' => $total,
            'syarat' => $syarat,
        ];
    }

    public function labelStatus($status)
    {
        if ($status == 'hijau') {
            return 'Disarankan Menanam';
        }
        if ($status == 'kuning') {
            return 'Pertimbangkan Waktu Tanam';
        }
        return 'Tunda Menanam';
    }

    private function buatPenjelasan($nama, $status, $override)
    {
        if ($override !== null) {
            return $override . ' Sebaiknya tunda menanam dan cek prakiraan lagi dalam beberapa hari.';
        }
        if ($status == 'hijau') {
            return 'Cuaca 7 hari ke depan cocok untuk menanam ' . $nama . '. Suhu dan hujan berada dalam batas yang aman.';
        }
        if ($status == 'kuning') {
            return 'Cuaca untuk ' . $nama . ' cukup baik tetapi belum ideal. Lihat prakiraan harian dan pilih hari dengan hujan paling ringan.';
        }
        return 'Cuaca 7 hari ke depan kurang cocok untuk menanam ' . $nama . '. Sebaiknya tunda dan cek lagi nanti.';
    }
}
