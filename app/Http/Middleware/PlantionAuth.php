<?php

namespace App\Http\Middleware;

use App\Services\RememberService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlantionAuth
{
    private $remember;

    public function __construct(RememberService $remember)
    {
        $this->remember = $remember;
    }

    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            $berhasil = $this->remember->loginDariCookie($request);
            if (!$berhasil) {
                return $this->tolak($request, 'Silakan masuk terlebih dahulu.');
            }
        } else {
            $batas = ((int) config('plantion.session_timeout')) * 60;
            $terakhir = $request->session()->get('aktivitas_terakhir');

            if ($terakhir != null && (time() - $terakhir) > $batas) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                $berhasil = $this->remember->loginDariCookie($request);
                if (!$berhasil) {
                    return $this->tolak($request, 'Sesi berakhir karena lama tidak aktif. Silakan masuk lagi.');
                }
            }
        }

        $request->session()->put('aktivitas_terakhir', time());

        return $next($request);
    }

    private function tolak($request, $pesan)
    {
        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], 401);
        }
        return redirect()->route('login')->with('pesan', $pesan);
    }
}
