@extends('layouts.auth')
@section('title', 'Daftar')
@section('content')
<h1>Buat akun baru</h1>
<p class="muted">Mulai periksa tanaman yang cocok untuk lahan Anda.</p>

@if ($errors->any())
  <div class="alert bad">
    @foreach ($errors->all() as $error)
      <div>{{ $error }}</div>
    @endforeach
  </div>
@endif

<form method="POST" action="{{ route('register.store') }}">
  @csrf
  <label for="name">Nama lengkap</label>
  <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">

  <label for="email">Email</label>
  <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">

  <label for="password">Kata sandi (minimal 8 karakter)</label>
  <input id="password" type="password" name="password" required autocomplete="new-password">

  <label for="password_confirmation">Ulangi kata sandi</label>
  <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

  <button class="btn-main" type="submit">Daftar</button>
</form>
<p class="muted small">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
@endsection
