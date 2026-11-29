<?php

namespace App\Services;

use App\Models\RememberToken;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class RememberService
{
    const NAMA_COOKIE = 'plantion_remember';

    public function isiSesi($request, $user)
    {
        $request->session()->put('user_id', $user->id);
        $request->session()->put('user_nama', $user->name);
        $request->session()->put('user_role', $user->role);
        $request->session()->put('aktivitas_terakhir', time());
    }

    public function buatToken($request, $user)
    {
        RememberToken::where('expires_at', '<', now())->delete();

        $token = Str::random(64);
        $hari = (int) config('plantion.remember_days');

        RememberToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'expires_at' => now()->addDays($hari),
        ]);

        Cookie::queue(cookie(self::NAMA_COOKIE, $token, $hari * 1440, '/', null, $request->isSecure(), true, false, 'lax'));
    }

    public function loginDariCookie($request)
    {
        $token = $request->cookie(self::NAMA_COOKIE);
        if ($token == null) {
            return false;
        }

        $baris = RememberToken::where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();

        if ($baris == null) {
            Cookie::queue(Cookie::forget(self::NAMA_COOKIE));
            return false;
        }

        $user = User::find($baris->user_id);
        if ($user == null) {
            $baris->delete();
            Cookie::queue(Cookie::forget(self::NAMA_COOKIE));
            return false;
        }

        $baris->delete();
        Auth::login($user);
        $request->session()->regenerate();
        $this->isiSesi($request, $user);
        $this->buatToken($request, $user);

        return true;
    }

    public function hapusToken($request)
    {
        $token = $request->cookie(self::NAMA_COOKIE);
        if ($token != null) {
            RememberToken::where('token_hash', hash('sha256', $token))->delete();
        }
        Cookie::queue(Cookie::forget(self::NAMA_COOKIE));
    }

    public function hapusSemuaToken($userId)
    {
        RememberToken::where('user_id', $userId)->delete();
    }
}
