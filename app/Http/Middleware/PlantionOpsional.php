<?php

namespace App\Http\Middleware;

use App\Services\RememberService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Seperti PlantionAuth, tetapi tidak menolak pengunjung yang belum masuk.
 * Dipakai untuk halaman utama dan analisis tanpa simpan: bila sesi atau cookie "ingat saya"
 * masih berlaku pengguna dikenali, bila tidak ia diperlakukan sebagai tamu.
 */
class PlantionOpsional
{
    private $remember;

    public function __construct(RememberService $remember)
    {
        $this->remember = $remember;
    }

    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            $this->remember->loginDariCookie($request);
        } else {
            $batas = ((int) config('plantion.session_timeout')) * 60;
            $terakhir = $request->session()->get('aktivitas_terakhir');

            if ($terakhir != null && (time() - $terakhir) > $batas) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $this->remember->loginDariCookie($request);
            }
        }

        if (Auth::check()) {
            $request->session()->put('aktivitas_terakhir', time());
        }

        return $next($request);
    }
}
