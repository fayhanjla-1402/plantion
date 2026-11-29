<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JenisTanaman;
use App\Models\KesesuaianLog;
use App\Models\LokasiLahan;
use App\Services\GeminiService;
use App\Services\OpenMeteoService;
use App\Services\SuitabilityService;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class KesesuaianController extends Controller
{
    public function proses(
        Request $request,
        OpenMeteoService $cuaca,
        SuitabilityService $kesesuaian,
        GeminiService $gemini
    ) {
        Validasi::buat($request->all(), [
            'lahan_id' => 'required|integer',
            'tanaman_id' => 'required',
        ])->validate();

        $lahan = LokasiLahan::where('id', $request->input('lahan_id'))->where('user_id', Auth::id())->first();
        if ($lahan == null) {
            return response()->json(['pesan' => 'Lahan tidak ditemukan.'], 404);
        }

        if ($request->input('tanaman_id') == 'semua') {
            $daftarTanaman = JenisTanaman::orderBy('nama')->get();
        } else {
            $daftarTanaman = JenisTanaman::where('id', $request->input('tanaman_id'))->get();
        }
        if ($daftarTanaman->count() == 0) {
            return response()->json(['pesan' => 'Tanaman tidak ditemukan.'], 404);
        }

        try {
            $iklim = $cuaca->ambilIklim($lahan->latitude, $lahan->longitude);
        } catch (Throwable $error) {
            return response()->json(['pesan' => $error->getMessage()], 503);
        }

        if ($lahan->elevasi === null) {
            $lahan->update(['elevasi' => $iklim['elevasi']]);
        }

        $ph = null;
        if ($lahan->ph_tanah !== null) {
            $ph = (float) $lahan->ph_tanah;
        }

        $daftarHasil = [];
        foreach ($daftarTanaman as $tanaman) {
            $daftarHasil[] = $kesesuaian->hitung($tanaman, $iklim['suhu_rata'], $iklim['hujan_tahunan'], $iklim['elevasi'], $ph);
        }

        $daftarHasil = $this->urutkan($daftarHasil);

        $penjelasanAi = $gemini->jelaskanKesesuaian($lahan, $iklim, $daftarHasil);

        $keluaran = [];
        foreach ($daftarHasil as $hasil) {
            $teksAi = null;
            if ($penjelasanAi !== null) {
                if (isset($penjelasanAi[$hasil['slug']]) && is_string($penjelasanAi[$hasil['slug']])) {
                    $teksAi = $penjelasanAi[$hasil['slug']];
                } elseif (isset($penjelasanAi[$hasil['tanaman']]) && is_string($penjelasanAi[$hasil['tanaman']])) {
                    $teksAi = $penjelasanAi[$hasil['tanaman']];
                }
            }

            $log = KesesuaianLog::create([
                'user_id' => Auth::id(),
                'lokasi_lahan_id' => $lahan->id,
                'jenis_tanaman_id' => $hasil['tanaman_id'],
                'nama_lahan' => $lahan->nama_lahan,
                'nama_tanaman' => $hasil['tanaman'],
                'slug_tanaman' => $hasil['slug'],
                'suhu_rata' => $iklim['suhu_rata'],
                'hujan_tahunan' => $iklim['hujan_tahunan'],
                'elevasi' => $iklim['elevasi'],
                'ph_tanah' => $ph,
                'persen' => $hasil['persen'],
                'kategori' => $hasil['kategori'],
                'hasil' => $hasil,
                'ai_penjelasan' => $teksAi,
            ]);

            $keluaran[] = $log->keApi();
        }

        return response()->json([
            'hasil' => $keluaran,
            'ai_tersedia' => $penjelasanAi !== null,
        ]);
    }

    private function urutkan($daftar)
    {
        $jumlah = count($daftar);
        for ($i = 0; $i < $jumlah - 1; $i++) {
            for ($j = 0; $j < $jumlah - $i - 1; $j++) {
                if ($daftar[$j]['persen'] < $daftar[$j + 1]['persen']) {
                    $sementara = $daftar[$j];
                    $daftar[$j] = $daftar[$j + 1];
                    $daftar[$j + 1] = $sementara;
                }
            }
        }
        return $daftar;
    }
}
