@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
<h1>Selamat datang kembali</h1>
<p class="muted">Masuk untuk mengelola lahan dan rencana tanam Anda.</p>

@if (session('pesan'))
  <div class="alert bad">{{ session('pesan') }}</div>
@endif
@if ($errors->any())
  <div class="alert bad">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('login') }}">
  @csrf
  <label for="email">Email</label>
  <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">

  <label for="password">Kata sandi</label>
  <input id="password" type="password" name="password" required autocomplete="current-password">

  <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini</label>

  <button class="btn-main" type="submit">Masuk</button>
</form>
<p class="muted small">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
@endsection
