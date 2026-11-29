<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KesesuaianLog;
use App\Models\LokasiLahan;
use App\Models\RekomendasiLog;
use App\Services\OpenMeteoService;
use App\Support\Geo;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Throwable;

class LahanController extends Controller
{
    private function cariLahan($id)
    {
        return LokasiLahan::where('id', $id)->where('user_id', Auth::id())->first();
    }

    private function tidakAda()
    {
        return response()->json(['pesan' => 'Lahan tidak ditemukan.'], 404);
    }

    /** Daftar lahan milik pengguna, lengkap dengan ringkasan hasil terbaik. */
    public function index()
    {
        $daftar = LokasiLahan::where('user_id', Auth::id())->latest('id')->get();

        $keluaran = [];
        foreach ($daftar as $lahan) {
            $item = $lahan->keApi();
            $item['ringkasan'] = $this->ringkasan($lahan->id);
            $keluaran[] = $item;
        }
        return response()->json($keluaran);
    }

    public function show($id)
    {
        $lahan = $this->cariLahan($id);
        if ($lahan == null) {
            return $this->tidakAda();
        }

        $item = $lahan->keApi();
        $item['ringkasan'] = $this->ringkasan($lahan->id);
        return response()->json($item);
    }

    /**
     * Tambah lahan tanpa analisis. Kirim 'poligon' (GeoJSON) agar luas dan titik tengah dihitung otomatis,
     * atau kirim luas + latitude + longitude untuk lahan berupa titik.
     */
    public function store(Request $request, OpenMeteoService $cuaca)
    {
        $data = Validasi::buat($request->all(), [
            'nama_lahan' => 'required|string|max:100',
            'lokasi' => 'nullable|string|max:200',
            'ph_tanah' => 'nullable|numeric|between:0,14',
            'poligon' => 'nullable|array',
            'luas' => 'required_without:poligon|numeric|min:0.01|max:100000',
            'latitude' => 'required_without:poligon|numeric|between:-90,90',
            'longitude' => 'required_without:poligon|numeric|between:-180,180',
        ])->validate();

        $simpan = [
            'user_id' => Auth::id(),
            'nama_lahan' => $data['nama_lahan'],
            'ph_tanah' => $data['ph_tanah'] ?? null,
        ];

        try {
            $simpan = array_merge($simpan, $this->bentukLahan($data));
        } catch (InvalidArgumentException $error) {
            return response()->json(['pesan' => $error->getMessage()], 422);
        }

        $lokasi = trim((string) ($data['lokasi'] ?? ''));
        if ($lokasi == '') {
            $lokasi = sprintf('%.5f, %.5f', $simpan['latitude'], $simpan['longitude']);
        }
        $simpan['lokasi'] = $lokasi;
        $simpan['elevasi'] = $this->cariElevasi($cuaca, $simpan['latitude'], $simpan['longitude']);

        $lahan = LokasiLahan::create($simpan);
        return response()->json($lahan->fresh()->keApi(), 201);
    }

    /**
     * Ubah lahan. Semua kolom bersifat opsional: kirim hanya yang berubah
     * (mis. nama_lahan untuk mengganti nama, atau poligon baru untuk mengubah bentuk).
     */
    public function update(Request $request, $id, OpenMeteoService $cuaca)
    {
        $lahan = $this->cariLahan($id);
        if ($lahan == null) {
            return $this->tidakAda();
        }

        $data = Validasi::buat($request->all(), [
            'nama_lahan' => 'sometimes|required|string|max:100',
            'lokasi' => 'sometimes|nullable|string|max:200',
            'ph_tanah' => 'sometimes|nullable|numeric|between:0,14',
            'poligon' => 'sometimes|nullable|array',
            'luas' => 'sometimes|numeric|min:0.01|max:100000',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
        ])->validate();

        $ubah = [];
        foreach (['nama_lahan', 'ph_tanah'] as $kolom) {
            if (array_key_exists($kolom, $data)) {
                $ubah[$kolom] = $data[$kolom];
            }
        }
        if (!empty($data['lokasi'])) {
            $ubah['lokasi'] = $data['lokasi'];
        }

        try {
            if (!empty($data['poligon'])) {
                $ubah = array_merge($ubah, $this->bentukLahan($data));
                $ubah['elevasi'] = $this->cariElevasi($cuaca, $ubah['latitude'], $ubah['longitude']);
            } elseif (isset($data['latitude']) && isset($data['longitude'])) {
                $geser = abs($data['latitude'] - $lahan->latitude) > 0.0000001
                    || abs($data['longitude'] - $lahan->longitude) > 0.0000001;
                $ubah['latitude'] = $data['latitude'];
                $ubah['longitude'] = $data['longitude'];
                if (isset($data['luas'])) {
                    $ubah['luas'] = $data['luas'];
                }
                if ($geser) {
                    $ubah['elevasi'] = $this->cariElevasi($cuaca, $data['latitude'], $data['longitude']);
                }
            } elseif (isset($data['luas'])) {
                $ubah['luas'] = $data['luas'];
            }
        } catch (InvalidArgumentException $error) {
            return response()->json(['pesan' => $error->getMessage()], 422);
        }

        $lahan->update($ubah);

        if (isset($ubah['nama_lahan'])) {
            KesesuaianLog::where('lokasi_lahan_id', $lahan->id)->update(['nama_lahan' => $ubah['nama_lahan']]);
            RekomendasiLog::where('lokasi_lahan_id', $lahan->id)->update(['nama_lahan' => $ubah['nama_lahan']]);
        }

        return response()->json($lahan->fresh()->keApi());
    }

    public function destroy($id)
    {
        $lahan = $this->cariLahan($id);
        if ($lahan == null) {
            return $this->tidakAda();
        }

        $lahan->delete();
        return response()->json(['pesan' => 'Lahan dihapus.']);
    }

    /**
     * Hasil analisis terakhir untuk satu lahan (kesesuaian + waktu tanam semua tanaman),
     * dalam bentuk yang sama dengan hasil POST /api/analisis.
     */
    public function hasil($id)
    {
        $lahan = $this->cariLahan($id);
        if ($lahan == null) {
            return $this->tidakAda();
        }

        $logKesesuaian = KesesuaianLog::where('lokasi_lahan_id', $lahan->id)->orderByDesc('id')->get()->unique('slug_tanaman')->values();
        if ($logKesesuaian->count() == 0) {
            return response()->json(['pesan' => 'Lahan ini belum pernah dianalisis.'], 404);
        }
        $logRekomendasi = RekomendasiLog::with('cuaca')->where('lokasi_lahan_id', $lahan->id)->orderByDesc('id')->get()->unique('nama_tanaman')->values();

        $kesesuaian = [];
        foreach ($logKesesuaian as $log) {
            $kesesuaian[] = $log->keApi();
        }
        usort($kesesuaian, function ($a, $b) {
            return $b['persen'] <=> $a['persen'];
        });

        $rekomendasi = [];
        foreach ($logRekomendasi as $log) {
            $rekomendasi[] = $log->keApi();
        }

        $pertama = $logKesesuaian->first();
        $prakiraan = ['saat_ini' => null, 'hari' => []];
        if (count($rekomendasi) > 0) {
            $prakiraan = [
                'saat_ini' => $rekomendasi[0]['saat_ini'] ?? null,
                'hari' => $rekomendasi[0]['hari'],
            ];
        }

        $adaAi = false;
        foreach (array_merge($kesesuaian, $rekomendasi) as $item) {
            if (!empty($item['ai_penjelasan'])) {
                $adaAi = true;
            }
        }

        return response()->json([
            'lahan' => $lahan->keApi(),
            'iklim' => [
                'suhu_rata' => (float) $pertama->suhu_rata,
                'hujan_tahunan' => (float) $pertama->hujan_tahunan,
                'elevasi' => (float) $pertama->elevasi,
            ],
            'kesesuaian' => $kesesuaian,
            'rekomendasi' => $rekomendasi,
            'prakiraan' => $prakiraan,
            'ai_tersedia' => $adaAi,
            'tersimpan' => true,
            'waktu_hasil' => $pertama->created_at->locale('id')->translatedFormat('d M Y, H:i'),
        ]);
    }

    public function elevasi(Request $request, OpenMeteoService $cuaca)
    {
        Validasi::buat($request->all(), [
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ])->validate();

        try {
            $nilai = $cuaca->ambilElevasi($request->query('lat'), $request->query('lon'));
        } catch (Throwable $error) {
            return response()->json(['pesan' => 'Ketinggian belum bisa diambil.'], 503);
        }

        return response()->json(['elevasi' => $nilai]);
    }

    /** Luas, titik tengah, dan poligon dari masukan (poligon digambar, atau titik biasa). */
    private function bentukLahan($data)
    {
        if (!empty($data['poligon'])) {
            $cincin = Geo::cincin($data['poligon']);
            [$latitude, $longitude] = Geo::titikTengah($cincin);
            return [
                'luas' => round(Geo::luasHektare($cincin), 2),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'poligon' => Geo::geojson($cincin),
            ];
        }

        return [
            'luas' => $data['luas'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'poligon' => null,
        ];
    }

    private function ringkasan($lahanId)
    {
        $logs = KesesuaianLog::where('lokasi_lahan_id', $lahanId)->orderByDesc('id')->get();
        if ($logs->count() == 0) {
            return null;
        }

        $terbaru = $logs->unique('slug_tanaman')->values();
        $terbaik = $terbaru->sortByDesc('persen')->first();

        return [
            'tanaman' => $terbaik->nama_tanaman,
            'persen' => $terbaik->persen,
            'kategori' => $terbaik->kategori,
            'jumlah_pemeriksaan' => $logs->count(),
            'terakhir' => $logs->first()->created_at->locale('id')->translatedFormat('d M Y, H:i'),
        ];
    }

    private function cariElevasi($cuaca, $latitude, $longitude)
    {
        try {
            return $cuaca->ambilElevasi($latitude, $longitude);
        } catch (Throwable $error) {
            return null;
        }
    }
}
