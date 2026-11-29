<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Hitungan bentuk lahan (poligon).
 * Format masukan: GeoJSON Polygon, urutan koordinat [longitude, latitude].
 */
class Geo
{
    const JARI_JARI_BUMI = 6378137.0;
    const MAKS_TITIK = 500;
    const LUAS_MIN_HEKTARE = 0.01;
    const LUAS_MAKS_HEKTARE = 100000;

    /**
     * Memeriksa poligon dari pengguna, lalu mengembalikan cincin titik [[lng, lat], ...]
     * tanpa titik penutup. Melempar InvalidArgumentException bila bentuknya tidak layak.
     */
    public static function cincin($poligon)
    {
        if (!is_array($poligon) || ($poligon['type'] ?? null) !== 'Polygon'
            || !isset($poligon['coordinates'][0]) || !is_array($poligon['coordinates'][0])) {
            throw new InvalidArgumentException('Bentuk lahan tidak valid. Gambarlah sebuah area di peta.');
        }

        $cincin = [];
        foreach ($poligon['coordinates'][0] as $titik) {
            if (!is_array($titik) || count($titik) < 2 || !is_numeric($titik[0]) || !is_numeric($titik[1])) {
                throw new InvalidArgumentException('Koordinat lahan tidak valid.');
            }
            $lng = (float) $titik[0];
            $lat = (float) $titik[1];
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                throw new InvalidArgumentException('Koordinat lahan di luar jangkauan peta.');
            }

            $terakhir = end($cincin);
            if ($terakhir !== false && $terakhir[0] == $lng && $terakhir[1] == $lat) {
                continue;
            }
            $cincin[] = [$lng, $lat];
        }

        $jumlah = count($cincin);
        if ($jumlah > 1 && $cincin[0] == $cincin[$jumlah - 1]) {
            array_pop($cincin);
        }

        if (count($cincin) < 3) {
            throw new InvalidArgumentException('Lahan minimal punya 3 titik sudut.');
        }
        if (count($cincin) > self::MAKS_TITIK) {
            throw new InvalidArgumentException('Titik sudut lahan terlalu banyak (maksimal ' . self::MAKS_TITIK . ').');
        }
        if (self::bersilangan($cincin)) {
            throw new InvalidArgumentException('Garis batas lahan tidak boleh saling bersilangan.');
        }

        $hektare = self::luasHektare($cincin);
        if ($hektare < self::LUAS_MIN_HEKTARE) {
            throw new InvalidArgumentException('Area terlalu kecil. Luas minimal ' . self::LUAS_MIN_HEKTARE . ' hektare.');
        }
        if ($hektare > self::LUAS_MAKS_HEKTARE) {
            throw new InvalidArgumentException('Area terlalu luas. Luas maksimal ' . number_format(self::LUAS_MAKS_HEKTARE, 0, ',', '.') . ' hektare.');
        }

        return $cincin;
    }

    /** Luas permukaan bumi (meter persegi) untuk poligon [[lng, lat], ...]. */
    public static function luasMeterPersegi($cincin)
    {
        $jumlahTitik = count($cincin);
        $total = 0.0;
        for ($i = 0; $i < $jumlahTitik; $i++) {
            $a = $cincin[$i];
            $b = $cincin[($i + 1) % $jumlahTitik];
            $total += deg2rad($b[0] - $a[0]) * (2 + sin(deg2rad($a[1])) + sin(deg2rad($b[1])));
        }
        return abs($total * self::JARI_JARI_BUMI * self::JARI_JARI_BUMI / 2);
    }

    public static function luasHektare($cincin)
    {
        return self::luasMeterPersegi($cincin) / 10000;
    }

    /** Titik tengah poligon: [latitude, longitude]. */
    public static function titikTengah($cincin)
    {
        $jumlahTitik = count($cincin);
        $asalX = $cincin[0][0];
        $asalY = $cincin[0][1];

        $luas2 = 0.0;
        $cx = 0.0;
        $cy = 0.0;
        for ($i = 0; $i < $jumlahTitik; $i++) {
            $x0 = $cincin[$i][0] - $asalX;
            $y0 = $cincin[$i][1] - $asalY;
            $x1 = $cincin[($i + 1) % $jumlahTitik][0] - $asalX;
            $y1 = $cincin[($i + 1) % $jumlahTitik][1] - $asalY;
            $silang = $x0 * $y1 - $x1 * $y0;
            $luas2 += $silang;
            $cx += ($x0 + $x1) * $silang;
            $cy += ($y0 + $y1) * $silang;
        }

        if (abs($luas2) < 1e-14) {
            $jumlahX = 0.0;
            $jumlahY = 0.0;
            foreach ($cincin as $titik) {
                $jumlahX += $titik[0];
                $jumlahY += $titik[1];
            }
            return [round($jumlahY / $jumlahTitik, 7), round($jumlahX / $jumlahTitik, 7)];
        }

        $lng = $asalX + $cx / (3 * $luas2);
        $lat = $asalY + $cy / (3 * $luas2);
        return [round($lat, 7), round($lng, 7)];
    }

    /** Bentuk GeoJSON Polygon (cincin ditutup) dari cincin titik. */
    public static function geojson($cincin)
    {
        $tertutup = $cincin;
        $tertutup[] = $cincin[0];
        return ['type' => 'Polygon', 'coordinates' => [$tertutup]];
    }

    private static function bersilangan($cincin)
    {
        $jumlahTitik = count($cincin);
        for ($i = 0; $i < $jumlahTitik; $i++) {
            $a = $cincin[$i];
            $b = $cincin[($i + 1) % $jumlahTitik];
            for ($j = $i + 1; $j < $jumlahTitik; $j++) {
                if ($j == ($i + 1) % $jumlahTitik || ($j + 1) % $jumlahTitik == $i) {
                    continue;
                }
                $p = $cincin[$j];
                $q = $cincin[($j + 1) % $jumlahTitik];
                if (self::garisBerpotongan($a, $b, $p, $q)) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function arah($a, $b, $c)
    {
        return ($b[0] - $a[0]) * ($c[1] - $a[1]) - ($b[1] - $a[1]) * ($c[0] - $a[0]);
    }

    private static function garisBerpotongan($a, $b, $p, $q)
    {
        $d1 = self::arah($p, $q, $a);
        $d2 = self::arah($p, $q, $b);
        $d3 = self::arah($a, $b, $p);
        $d4 = self::arah($a, $b, $q);
        return (($d1 > 0 && $d2 < 0) || ($d1 < 0 && $d2 > 0)) && (($d3 > 0 && $d4 < 0) || ($d3 < 0 && $d4 > 0));
    }
}
