<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JenisTanaman;
use App\Models\LokasiLahan;
use App\Models\RekomendasiLog;
use App\Models\RiwayatCuaca;
use App\Services\GeminiService;
use App\Services\OpenMeteoService;
use App\Services\PlantingService;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class RekomendasiController extends Controller
{
    public function proses(
        Request $request,
        OpenMeteoService $cuaca,
        PlantingService $penanaman,
        GeminiService $gemini
    ) {
        Validasi::buat($request->all(), [
            'lahan_id' => 'required|integer',
            'tanaman_id' => 'required|integer',
        ])->validate();

        $lahan = LokasiLahan::where('id', $request->input('lahan_id'))->where('user_id', Auth::id())->first();
        if ($lahan == null) {
            return response()->json(['pesan' => 'Lahan tidak ditemukan.'], 404);
        }

        $tanaman = JenisTanaman::find($request->input('tanaman_id'));
        if ($tanaman == null) {
            return response()->json(['pesan' => 'Tanaman tidak ditemukan.'], 404);
        }

        try {
            $prakiraan = $cuaca->ambilPrakiraan($lahan->latitude, $lahan->longitude);
        } catch (Throwable $error) {
            return response()->json(['pesan' => $error->getMessage()], 503);
        }

        $hasil = $penanaman->hitung($tanaman, $prakiraan);
        $teksAi = $gemini->jelaskanRekomendasi($lahan, $hasil, $prakiraan['hari']);

        $log = RekomendasiLog::create([
            'user_id' => Auth::id(),
            'lokasi_lahan_id' => $lahan->id,
            'jenis_tanaman_id' => $tanaman->id,
            'nama_lahan' => $lahan->nama_lahan,
            'nama_tanaman' => $tanaman->nama,
            'skor' => $hasil['skor'],
            'status' => $hasil['status'],
            'ringkasan' => $hasil,
            'ai_penjelasan' => $teksAi,
        ]);

        foreach ($prakiraan['hari'] as $hari) {
            RiwayatCuaca::create([
                'rekomendasi_log_id' => $log->id,
                'tanggal' => $hari['tanggal'],
                'suhu_min' => $hari['suhu_min'],
                'suhu_max' => $hari['suhu_max'],
                'hujan' => $hari['hujan'],
                'peluang_hujan' => $hari['peluang'],
                'cuaca' => $hari['cuaca'],
                'kode_cuaca' => $hari['kode'],
            ]);
        }

        $log->load('cuaca');
        return response()->json($log->keApi());
    }
}
