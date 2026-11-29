<?php

namespace App\Http\Controllers;

use App\Models\JenisTanaman;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $tanaman = [];
        foreach (JenisTanaman::orderBy('nama')->get() as $item) {
            $tanaman[] = [
                'slug' => $item->slug,
                'nama' => $item->nama,
                'deskripsi' => $item->deskripsi ?? null,
                'gambar' => $this->cariGambar($item->slug),
            ];
        }

        return view('beranda', [
            'tanaman' => $tanaman,
            'pengguna' => $user ? ['nama' => $user->name, 'email' => $user->email, 'role' => $user->role] : null,
            'tamuBolehAnalisis' => (bool) config('plantion.tamu_boleh_analisis'),
            'konfigJs' => [
                'pengguna' => $user ? ['nama' => $user->name, 'role' => $user->role] : null,
                'tamuBolehAnalisis' => (bool) config('plantion.tamu_boleh_analisis'),
                'tanaman' => $tanaman,
            ],
        ]);
    }

    private function cariGambar($slug)
    {
        $nama = [$slug];
        if ($slug == 'teh') {
            $nama[] = 'tea';
        }
        foreach ($nama as $dasar) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $ekstensi) {
                if (file_exists(public_path('images/' . $dasar . '.' . $ekstensi))) {
                    return asset('images/' . $dasar . '.' . $ekstensi);
                }
            }
        }
        return null;
    }
}
