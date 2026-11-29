<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KesesuaianLog;
use App\Models\RekomendasiLog;
use Illuminate\Support\Facades\Auth;

class RiwayatController extends Controller
{
    public function index()
    {
        $userId = Auth::id();
        $daftar = [];

        $kesesuaian = KesesuaianLog::where('user_id', $userId)->latest()->take(100)->get();
        foreach ($kesesuaian as $log) {
            $daftar[] = [
                'jenis' => 'kesesuaian',
                'id' => $log->id,
                'waktu' => $log->created_at->timestamp,
                'tanggal' => $log->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                'lahan' => $log->nama_lahan,
                'tanaman' => $log->nama_tanaman,
                'persen' => $log->persen,
                'kategori' => $log->kategori,
                'status' => null,
                'label' => null,
            ];
        }

        $rekomendasi = RekomendasiLog::where('user_id', $userId)->latest()->take(100)->get();
        foreach ($rekomendasi as $log) {
            $daftar[] = [
                'jenis' => 'rekomendasi',
                'id' => $log->id,
                'waktu' => $log->created_at->timestamp,
                'tanggal' => $log->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                'lahan' => $log->nama_lahan,
                'tanaman' => $log->nama_tanaman,
                'persen' => null,
                'kategori' => null,
                'status' => $log->status,
                'label' => $log->ringkasan['label'],
            ];
        }

        $jumlah = count($daftar);
        for ($i = 0; $i < $jumlah - 1; $i++) {
            for ($j = 0; $j < $jumlah - $i - 1; $j++) {
                if ($daftar[$j]['waktu'] < $daftar[$j + 1]['waktu']) {
                    $sementara = $daftar[$j];
                    $daftar[$j] = $daftar[$j + 1];
                    $daftar[$j + 1] = $sementara;
                }
            }
        }

        return response()->json($daftar);
    }

    public function kesesuaian($id)
    {
        $log = KesesuaianLog::where('id', $id)->where('user_id', Auth::id())->first();
        if ($log == null) {
            return response()->json(['pesan' => 'Data tidak ditemukan.'], 404);
        }
        return response()->json($log->keApi());
    }

    public function rekomendasi($id)
    {
        $log = RekomendasiLog::with('cuaca')->where('id', $id)->where('user_id', Auth::id())->first();
        if ($log == null) {
            return response()->json(['pesan' => 'Data tidak ditemukan.'], 404);
        }
        return response()->json($log->keApi());
    }
}
