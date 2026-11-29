<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\RememberService;
use App\Support\Validasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private $remember;

    public function __construct(RememberService $remember)
    {
        $this->remember = $remember;
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = Validasi::buat($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ])->validate();

        $berhasil = Auth::attempt(['email' => $data['email'], 'password' => $data['password']], false);

        if (!$berhasil) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();
        $this->remember->isiSesi($request, $user);

        if ($request->boolean('remember')) {
            $this->remember->buatToken($request, $user);
        }

        if ($user->role == 'admin') {
            return redirect()->route('admin.index');
        }
        return redirect()->route('home');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = Validasi::buat($request->all(), [
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ])->validate();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $user->refresh();
        Auth::login($user);
        $request->session()->regenerate();
        $this->remember->isiSesi($request, $user);

        return redirect()->route('home');
    }

    public function logout(Request $request)
    {
        $this->remember->hapusToken($request);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
