<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RememberService;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function show()
    {
        $user = Auth::user();
        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'bergabung' => $user->created_at->locale('id')->translatedFormat('d F Y'),
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $data = Validasi::buat($request->all(), [
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        ])->validate();

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->save();

        return response()->json(['pesan' => 'Profil disimpan.']);
    }

    public function sandi(Request $request, RememberService $remember)
    {
        $user = Auth::user();

        $data = Validasi::buat($request->all(), [
            'sandi_lama' => 'required',
            'sandi_baru' => 'required|string|min:8|confirmed',
        ])->validate();

        if (!Hash::check($data['sandi_lama'], $user->password)) {
            return response()->json([
                'pesan' => 'Kata sandi lama salah.',
                'errors' => ['sandi_lama' => ['Kata sandi lama salah.']],
            ], 422);
        }

        $user->password = Hash::make($data['sandi_baru']);
        $user->save();

        $remember->hapusSemuaToken($user->id);

        return response()->json(['pesan' => 'Kata sandi diganti.']);
    }
}
