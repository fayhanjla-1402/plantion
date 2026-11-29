<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KesesuaianLog;
use App\Models\LokasiLahan;
use App\Models\RekomendasiLog;
use App\Models\RiwayatCuaca;
use App\Services\AnalisisLahanService;
use App\Support\Geo;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class AnalisisController extends Controller
{
    /**
     * Analisis tanpa menyimpan. Boleh dipakai pengunjung yang belum masuk
     * (kecuali PLANTION_TAMU_BOLEH_ANALISIS=false).
     */
    public function publik(Request $request, AnalisisLahanService $analisis)
    {
        if (!Auth::check() && !config('plantion.tamu_boleh_analisis')) {
            return response()->json(['pesan' => 'Silakan masuk untuk menganalisis lahan.'], 401);
        }

        $data = Validasi::buat($request->all(), [
            'poligon' => 'required|array',
            'ph_tanah' => 'nullable|numeric|between:0,14',
        ])->validate();

        $ph = $this->bacaPh($data['ph_tanah'] ?? null);

        try {
            $cincin = Geo::cincin($data['poligon']);
            $hasil = $analisis->jalankan($cincin, $ph);
        } catch (InvalidArgumentException $error) {
            return response()->json(['pesan' => $error->getMessage()], 422);
        } catch (RuntimeException $error) {
            return response()->json(['pesan' => $error->getMessage()], 503);
        }

        $hasil['tersimpan'] = false;
        return response()->json($hasil);
    }

    /** Analisis lalu simpan sebagai lahan baru + riwayat. Khusus pengguna yang sudah masuk. */
    public function simpan(Request $request, AnalisisLahanService $analisis)
    {
        $data = Validasi::buat($request->all(), [
            'poligon' => 'required|array',
            'ph_tanah' => 'nullable|numeric|between:0,14',
            'nama_lahan' => 'nullable|string|max:100',
            'lokasi' => 'nullable|string|max:200',
        ])->validate();

        $ph = $this->bacaPh($data['ph_tanah'] ?? null);
        $nama = trim((string) ($data['nama_lahan'] ?? ''));
        if ($nama == '') {
            $nama = 'Lahan ' . now()->locale('id')->translatedFormat('d M Y, H:i');
        }

        try {
            $cincin = Geo::cincin($data['poligon']);
            $hasil = $analisis->jalankan($cincin, $ph, $nama);
        } catch (InvalidArgumentException $error) {
            return response()->json(['pesan' => $error->getMessage()], 422);
        } catch (RuntimeException $error) {
            return response()->json(['pesan' => $error->getMessage()], 503);
        }

        $lokasi = trim((string) ($data['lokasi'] ?? ''));
        if ($lokasi == '') {
            $lokasi = sprintf('%.5f, %.5f', $hasil['lahan']['latitude'], $hasil['lahan']['longitude']);
        }

        $lahan = DB::transaction(function () use ($hasil, $nama, $lokasi, $ph) {
            $lahan = LokasiLahan::create([
                'user_id' => Auth::id(),
                'nama_lahan' => $nama,
                'lokasi' => $lokasi,
                'luas' => $hasil['lahan']['luas'],
                'latitude' => $hasil['lahan']['latitude'],
                'longitude' => $hasil['lahan']['longitude'],
                'elevasi' => $hasil['lahan']['elevasi'],
                'ph_tanah' => $ph,
                'poligon' => $hasil['lahan']['poligon'],
            ]);
            $this->simpanRiwayat($lahan, $hasil);
            return $lahan;
        });

        $hasil['lahan'] = $lahan->fresh()->keApi();
        $hasil['tersimpan'] = true;
        return response()->json($hasil, 201);
    }

    /**
     * Analisis ulang untuk lahan yang sudah tersimpan: pH baru dan/atau bentuk baru.
     * Tanpa 'poligon' dipakai bentuk yang tersimpan.
     */
    public function ulang(Request $request, $id, AnalisisLahanService $analisis)
    {
        $lahan = LokasiLahan::where('id', $id)->where('user_id', Auth::id())->first();
        if ($lahan == null) {
            return response()->json(['pesan' => 'Lahan tidak ditemukan.'], 404);
        }

        $data = Validasi::buat($request->all(), [
            'poligon' => 'nullable|array',
            'ph_tanah' => 'nullable|numeric|between:0,14',
        ])->validate();

        $ph = $lahan->ph_tanah;
        if ($request->has('ph_tanah')) {
            $ph = $this->bacaPh($data['ph_tanah'] ?? null);
        }

        $poligon = $data['poligon'] ?? $lahan->poligon;
        if ($poligon == null) {
            return response()->json(['pesan' => 'Lahan ini belum punya batas gambar. Gambar ulang lahannya di peta.'], 422);
        }

        try {
            $cincin = Geo::cincin($poligon);
            $hasil = $analisis->jalankan($cincin, $ph, $lahan->nama_lahan);
        } catch (InvalidArgumentException $error) {
            return response()->json(['pesan' => $error->getMessage()], 422);
        } catch (RuntimeException $error) {
            return response()->json(['pesan' => $error->getMessage()], 503);
        }

        DB::transaction(function () use ($lahan, $hasil, $ph) {
            $lahan->update([
                'luas' => $hasil['lahan']['luas'],
                'latitude' => $hasil['lahan']['latitude'],
                'longitude' => $hasil['lahan']['longitude'],
                'elevasi' => $hasil['lahan']['elevasi'],
                'ph_tanah' => $ph,
                'poligon' => $hasil['lahan']['poligon'],
            ]);
            $this->simpanRiwayat($lahan, $hasil);
        });

        $hasil['lahan'] = $lahan->fresh()->keApi();
        $hasil['tersimpan'] = true;
        return response()->json($hasil);
    }

    private function bacaPh($nilai)
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }
        return (float) $nilai;
    }

    private function simpanRiwayat($lahan, $hasil)
    {
        foreach ($hasil['kesesuaian'] as $item) {
            $rincian = $item;
            unset($rincian['ai_penjelasan']);

            KesesuaianLog::create([
                'user_id' => Auth::id(),
                'lokasi_lahan_id' => $lahan->id,
                'jenis_tanaman_id' => $item['tanaman_id'],
                'nama_lahan' => $lahan->nama_lahan,
                'nama_tanaman' => $item['tanaman'],
                'slug_tanaman' => $item['slug'],
                'suhu_rata' => $hasil['iklim']['suhu_rata'],
                'hujan_tahunan' => $hasil['iklim']['hujan_tahunan'],
                'elevasi' => $hasil['iklim']['elevasi'],
                'ph_tanah' => $hasil['lahan']['ph_tanah'],
                'persen' => $item['persen'],
                'kategori' => $item['kategori'],
                'hasil' => $rincian,
                'ai_penjelasan' => $item['ai_penjelasan'],
            ]);
        }

        foreach ($hasil['rekomendasi'] as $item) {
            $rincian = $item;
            unset($rincian['ai_penjelasan']);

            $log = RekomendasiLog::create([
                'user_id' => Auth::id(),
                'lokasi_lahan_id' => $lahan->id,
                'jenis_tanaman_id' => $item['tanaman_id'],
                'nama_lahan' => $lahan->nama_lahan,
                'nama_tanaman' => $item['tanaman'],
                'skor' => $item['skor'],
                'status' => $item['status'],
                'ringkasan' => $rincian,
                'ai_penjelasan' => $item['ai_penjelasan'],
            ]);

            foreach ($hasil['prakiraan']['hari'] as $hari) {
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
        }
    }
}
