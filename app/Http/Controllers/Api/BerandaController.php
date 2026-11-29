<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KesesuaianLog;
use App\Models\LokasiLahan;
use App\Models\RekomendasiLog;
use App\Services\OpenMeteoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Throwable;

class BerandaController extends Controller
{
    public function index(OpenMeteoService $cuaca)
    {
        $userId = Auth::id();

        $jumlahLahan = LokasiLahan::where('user_id', $userId)->count();
        $jumlahPemeriksaan = KesesuaianLog::where('user_id', $userId)->count();

        $rekomendasi = RekomendasiLog::where('user_id', $userId)->latest()->first();
        $rekomendasiTerakhir = null;
        if ($rekomendasi != null) {
            $rekomendasiTerakhir = [
                'status' => $rekomendasi->status,
                'label' => $rekomendasi->ringkasan['label'],
                'tanaman' => $rekomendasi->nama_tanaman,
                'lahan' => $rekomendasi->nama_lahan,
            ];
        }

        $terbaru = [];
        $daftarLog = KesesuaianLog::where('user_id', $userId)->latest()->take(5)->get();
        foreach ($daftarLog as $log) {
            $terbaru[] = [
                'id' => $log->id,
                'tanggal' => $log->created_at->locale('id')->translatedFormat('d M Y'),
                'lahan' => $log->nama_lahan,
                'tanaman' => $log->nama_tanaman,
                'persen' => $log->persen,
                'kategori' => $log->kategori,
            ];
        }

        $lahan = LokasiLahan::where('user_id', $userId)->oldest()->first();
        $dataCuaca = null;
        if ($lahan != null) {
            $dataCuaca = $this->ambilCuaca($cuaca, $lahan);
        }

        return response()->json([
            'nama' => Auth::user()->name,
            'jumlah_lahan' => $jumlahLahan,
            'jumlah_pemeriksaan' => $jumlahPemeriksaan,
            'rekomendasi_terakhir' => $rekomendasiTerakhir,
            'pemeriksaan_terbaru' => $terbaru,
            'cuaca' => $dataCuaca,
        ]);
    }

    private function ambilCuaca($cuaca, $lahan)
    {
        $kunci = 'cuaca_lahan_' . $lahan->id;
        $tersimpan = Cache::get($kunci);
        if ($tersimpan != null) {
            return $tersimpan;
        }

        try {
            $prakiraan = $cuaca->ambilPrakiraan($lahan->latitude, $lahan->longitude);
        } catch (Throwable $error) {
            return null;
        }

        $hasil = [
            'lahan' => $lahan->nama_lahan,
            'saat_ini' => $prakiraan['saat_ini'],
            'hari' => array_slice($prakiraan['hari'], 0, 4),
        ];

        Cache::put($kunci, $hasil, now()->addMinutes(30));
        return $hasil;
    }
}
