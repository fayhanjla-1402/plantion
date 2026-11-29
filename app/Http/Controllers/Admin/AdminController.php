<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisTanaman;
use App\Models\KesesuaianLog;
use App\Models\LokasiLahan;
use App\Models\RekomendasiLog;
use App\Models\User;
use App\Services\GeminiService;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Throwable;

class AdminController extends Controller
{
    public function index()
    {
        $statistik = [
            'pengguna' => User::count(),
            'petani' => User::where('role', 'petani')->count(),
            'lahan' => LokasiLahan::count(),
            'kesesuaian' => KesesuaianLog::count(),
            'rekomendasi' => RekomendasiLog::count(),
        ];

        $pengguna = User::orderBy('id')->get();
        $tanaman = JenisTanaman::orderBy('nama')->get();

        $pemeriksaan = [];
        $daftarKesesuaian = KesesuaianLog::latest()->take(15)->get();
        foreach ($daftarKesesuaian as $log) {
            $pemeriksaan[] = [
                'waktu' => $log->created_at->timestamp,
                'tanggal' => $log->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                'pengguna' => $this->namaPengguna($log->user_id),
                'lahan' => $log->nama_lahan,
                'tanaman' => $log->nama_tanaman,
                'jenis' => 'Kesesuaian',
                'hasil' => $log->persen . '% (' . $log->kategori . ')',
            ];
        }
        $daftarRekomendasi = RekomendasiLog::latest()->take(15)->get();
        foreach ($daftarRekomendasi as $log) {
            $pemeriksaan[] = [
                'waktu' => $log->created_at->timestamp,
                'tanggal' => $log->created_at->locale('id')->translatedFormat('d M Y, H:i'),
                'pengguna' => $this->namaPengguna($log->user_id),
                'lahan' => $log->nama_lahan,
                'tanaman' => $log->nama_tanaman,
                'jenis' => 'Waktu tanam',
                'hasil' => $log->ringkasan['label'],
            ];
        }
        $pemeriksaan = $this->urutkanWaktu($pemeriksaan);

        return view('admin.index', [
            'statistik' => $statistik,
            'pengguna' => $pengguna,
            'tanaman' => $tanaman,
            'pemeriksaan' => $pemeriksaan,
        ]);
    }

    private function namaPengguna($userId)
    {
        $user = User::find($userId);
        if ($user == null) {
            return '-';
        }
        return $user->name;
    }

    private function urutkanWaktu($daftar)
    {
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
        return array_slice($daftar, 0, 20);
    }

    public function ubahRole(Request $request, $id)
    {
        Validasi::buat($request->all(), ['role' => 'required|in:petani,admin'])->validate();

        if ($id == Auth::id()) {
            return back()->withErrors(['pesan' => 'Anda tidak bisa mengubah peran akun sendiri.']);
        }

        $user = User::findOrFail($id);
        $user->role = $request->input('role');
        $user->save();

        return back()->with('status', 'Peran pengguna diperbarui.');
    }

    public function hapusUser($id)
    {
        if ($id == Auth::id()) {
            return back()->withErrors(['pesan' => 'Anda tidak bisa menghapus akun sendiri.']);
        }

        $user = User::findOrFail($id);
        $user->delete();

        return back()->with('status', 'Pengguna dihapus.');
    }

    public function tanamanBaru()
    {
        return view('admin.tanaman_form', ['tanaman' => null]);
    }

    public function simpanTanaman(Request $request)
    {
        $data = $this->validasiTanaman($request, null);
        JenisTanaman::create($data);

        return redirect()->route('admin.index', ['tab' => 'tanaman'])->with('status', 'Tanaman ditambahkan.');
    }

    public function editTanaman($id)
    {
        $tanaman = JenisTanaman::findOrFail($id);
        return view('admin.tanaman_form', ['tanaman' => $tanaman]);
    }

    public function perbaruiTanaman(Request $request, $id)
    {
        $tanaman = JenisTanaman::findOrFail($id);
        $data = $this->validasiTanaman($request, $tanaman->id);
        $tanaman->update($data);

        return redirect()->route('admin.index', ['tab' => 'tanaman'])->with('status', 'Data tanaman diperbarui.');
    }

    public function hapusTanaman($id)
    {
        $tanaman = JenisTanaman::findOrFail($id);
        $tanaman->delete();

        return redirect()->route('admin.index', ['tab' => 'tanaman'])->with('status', 'Tanaman dihapus. Riwayat lama tetap tersimpan.');
    }

    private function validasiTanaman($request, $idSaatIni)
    {
        $aturanNama = Rule::unique('jenis_tanaman', 'nama');
        $aturanSlug = Rule::unique('jenis_tanaman', 'slug');
        if ($idSaatIni !== null) {
            $aturanNama = $aturanNama->ignore($idSaatIni);
            $aturanSlug = $aturanSlug->ignore($idSaatIni);
        }

        $data = Validasi::buat($request->all(), [
            'nama' => ['required', 'string', 'max:60', $aturanNama],
            'slug' => ['required', 'alpha_dash', 'max:50', $aturanSlug],
            'deskripsi' => 'required|string|max:500',
            'suhu_min' => 'required|numeric',
            'suhu_max' => 'required|numeric|gte:suhu_min',
            'hujan_min' => 'required|numeric|min:0',
            'hujan_max' => 'required|numeric|gte:hujan_min',
            'elevasi_min' => 'required|numeric',
            'elevasi_max' => 'required|numeric|gte:elevasi_min',
            'ph_min' => 'required|numeric|between:0,14',
            'ph_max' => 'required|numeric|between:0,14|gte:ph_min',
            'elevasi_mutlak_maks' => 'nullable|numeric',
            'hujan_harian_ideal' => 'required|numeric|min:0',
            'hujan_harian_maks' => 'required|numeric|gte:hujan_harian_ideal',
            'sumber' => 'nullable|string|max:1000',
        ])->validate();

        return $data;
    }

    public function statusApi(GeminiService $gemini)
    {
        $openMeteo = 'tidak bisa dihubungi';
        try {
            $respon = Http::timeout(10)->get('https://api.open-meteo.com/v1/elevation', [
                'latitude' => -6.9,
                'longitude' => 107.6,
            ]);
            if ($respon->successful()) {
                $openMeteo = 'aktif';
            } else {
                $openMeteo = 'gagal';
            }
        } catch (Throwable $error) {
            $openMeteo = 'tidak bisa dihubungi';
        }

        $peta = 'Leaflet + Esri World Imagery / OpenStreetMap';

        return response()->json([
            'open_meteo' => $openMeteo,
            'gemini' => $gemini->cekStatus(),
            'peta' => $peta,
        ]);
    }
}
