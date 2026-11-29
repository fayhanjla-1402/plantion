<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user == null || $user->role != 'admin') {
            if ($request->expectsJson()) {
                return response()->json(['pesan' => 'Anda tidak punya akses ke halaman ini.'], 403);
            }
            abort(403, 'Anda tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
