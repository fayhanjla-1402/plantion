<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiService
{
    private $aturan = 'Kamu adalah Asisten Pertanian untuk petani Indonesia. Jelaskan hasil analisis dengan bahasa Indonesia yang sangat sederhana, ramah, dan singkat (3 sampai 4 kalimat). Gunakan hanya data yang diberikan. Jangan mengarang angka pengukuran, jangan mengubah skor atau status yang sudah dihitung sistem, dan jangan terdengar terlalu yakin jika data tidak lengkap (misalnya pH tanah tidak diisi). Beri 1 atau 2 saran sederhana. Jawab hanya dalam format JSON yang diminta.';

    public function tersedia()
    {
        $kunci = config('plantion.gemini_key');
        return $kunci != null && $kunci != '';
    }

    public function jelaskanKesesuaian($lahan, $dataIklim, $daftarHasil)
    {
        $ringkas = [];
        foreach ($daftarHasil as $hasil) {
            $ringkas[] = [
                'kode' => $hasil['slug'],
                'tanaman' => $hasil['tanaman'],
                'persen_kesesuaian' => $hasil['persen'],
                'kategori' => $hasil['kategori'] . ' - ' . $hasil['label'],
                'faktor_sesuai' => $hasil['faktor_sesuai'],
                'faktor_pembatas' => $hasil['faktor_pembatas'],
                'pembatas_mutlak' => $hasil['pembatas_mutlak'],
                'rincian' => $hasil['faktor'],
            ];
        }

        $instruksi = 'Jelaskan hasil kesesuaian lahan untuk setiap tanaman. Balas JSON berbentuk {"kode_tanaman": "penjelasan"} dengan satu kunci untuk setiap kode tanaman.';

        return $this->panggil($instruksi, [
            'lahan' => $lahan->nama_lahan,
            'lokasi' => $lahan->lokasi,
            'data_lingkungan' => $dataIklim,
            'ph_tanah_diisi' => $lahan->ph_tanah !== null,
            'hasil' => $ringkas,
        ]);
    }

    public function jelaskanRekomendasi($lahan, $hasil, $hari)
    {
        $instruksi = 'Jelaskan rekomendasi waktu tanam. Balas JSON berbentuk {"penjelasan": "teks"}.';

        $hasilAi = $this->panggil($instruksi, [
            'lahan' => $lahan->nama_lahan,
            'tanaman' => $hasil['tanaman'],
            'skor_sistem' => $hasil['skor'],
            'status_sistem' => $hasil['label'],
            'alasan_tunda' => $hasil['override'],
            'faktor' => $hasil['faktor'],
            'prakiraan_harian' => $hari,
        ]);

        if ($hasilAi === null || !isset($hasilAi['penjelasan'])) {
            return null;
        }
        return $hasilAi['penjelasan'];
    }

    /**
     * Satu panggilan untuk semua tanaman: penjelasan kesesuaian lahan dan penjelasan waktu tanam.
     * Mengembalikan ['kode_tanaman' => ['kesesuaian' => '...', 'waktu_tanam' => '...']] atau null.
     */
    public function jelaskanAnalisis($ringkasanLahan, $dataIklim, $daftarKesesuaian, $daftarRekomendasi)
    {
        $rekomendasiPerKode = [];
        foreach ($daftarRekomendasi as $rek) {
            $rekomendasiPerKode[$rek['slug']] = $rek;
        }

        $ringkas = [];
        foreach ($daftarKesesuaian as $kes) {
            $rek = $rekomendasiPerKode[$kes['slug']] ?? null;
            $ringkas[] = [
                'kode' => $kes['slug'],
                'tanaman' => $kes['tanaman'],
                'persen_kesesuaian' => $kes['persen'],
                'kategori' => $kes['kategori'] . ' - ' . $kes['label'],
                'faktor_sesuai' => $kes['faktor_sesuai'],
                'faktor_pembatas' => $kes['faktor_pembatas'],
                'pembatas_mutlak' => $kes['pembatas_mutlak'],
                'skor_waktu_tanam' => $rek['skor'] ?? null,
                'status_waktu_tanam' => $rek['label'] ?? null,
                'alasan_tunda' => $rek['override'] ?? null,
                'faktor_waktu_tanam' => $rek['faktor'] ?? null,
            ];
        }

        $instruksi = 'Jelaskan hasil analisis lahan untuk setiap tanaman: satu penjelasan tentang kesesuaian lahan dan satu penjelasan tentang waktu tanam. Balas JSON berbentuk {"kode_tanaman": {"kesesuaian": "teks", "waktu_tanam": "teks"}} dengan satu kunci untuk setiap kode tanaman.';

        return $this->panggil($instruksi, [
            'lahan' => $ringkasanLahan,
            'data_lingkungan' => $dataIklim,
            'hasil' => $ringkas,
        ]);
    }

    public function cekStatus()
    {
        if (!$this->tersedia()) {
            return 'belum diatur';
        }
        try {
            $respon = Http::timeout(10)
                ->withHeaders(['x-goog-api-key' => config('plantion.gemini_key')])
                ->get('https://generativelanguage.googleapis.com/v1beta/models', ['pageSize' => 1]);
            if ($respon->successful()) {
                return 'aktif';
            }
            return 'gagal (kunci tidak valid atau kuota habis)';
        } catch (Throwable $error) {
            return 'tidak bisa dihubungi';
        }
    }

    private function panggil($instruksi, $data)
    {
        if (!$this->tersedia()) {
            return null;
        }

        try {
            $alamat = 'https://generativelanguage.googleapis.com/v1beta/models/' . config('plantion.gemini_model') . ':generateContent';

            $respon = Http::timeout(30)
                ->withHeaders(['x-goog-api-key' => config('plantion.gemini_key')])
                ->post($alamat, [
                    'systemInstruction' => ['parts' => [['text' => $this->aturan]]],
                    'contents' => [
                        ['role' => 'user', 'parts' => [['text' => $instruksi . "\n\nDATA:\n" . json_encode($data, JSON_UNESCAPED_UNICODE)]]],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if ($respon->failed()) {
                Log::warning('Gemini gagal. Status ' . $respon->status() . ': ' . $respon->body());
                return null;
            }

            $teks = $respon->json('candidates.0.content.parts.0.text');
            $hasil = json_decode($teks, true);
            if (!is_array($hasil)) {
                Log::warning('Gemini membalas bukan JSON: ' . $respon->body());
                return null;
            }
            return $hasil;
        } catch (Throwable $error) {
            Log::warning('Gemini error: ' . $error->getMessage());
            return null;
        }
    }
}
