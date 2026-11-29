<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Tanaman - PLANTion Admin</title>
@include('partials.font')
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin-page">
<div class="admin-wrap narrow">
  <header class="page-head">
    <div>
      @if ($tanaman)
        <h1>Ubah Data Tanaman</h1>
      @else
        <h1>Tambah Tanaman</h1>
      @endif
      <p class="muted">Isi rentang nilai yang dianggap sesuai untuk tanaman ini.</p>
    </div>
  </header>

  @if ($errors->any())
    <div class="alert bad">
      @foreach ($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
    </div>
  @endif

  <form class="glass" method="POST" action="@if ($tanaman){{ route('admin.tanaman.perbarui', $tanaman->id) }}@else{{ route('admin.tanaman.simpan') }}@endif">
    @csrf
    @if ($tanaman)
      @method('PUT')
    @endif

    <div class="two-cols">
      <div>
        <label for="nama">Nama tanaman</label>
        <input id="nama" name="nama" value="{{ old('nama', $tanaman->nama ?? '') }}" required>
      </div>
      <div>
        <label for="slug">Kode (huruf kecil, tanpa spasi)</label>
        <input id="slug" name="slug" value="{{ old('slug', $tanaman->slug ?? '') }}" required>
      </div>
    </div>

    <label for="deskripsi">Deskripsi singkat</label>
    <input id="deskripsi" name="deskripsi" value="{{ old('deskripsi', $tanaman->deskripsi ?? '') }}" required>

    <div class="two-cols">
      <div><label for="suhu_min">Suhu minimum (°C)</label><input id="suhu_min" name="suhu_min" type="number" step="0.1" value="{{ old('suhu_min', $tanaman->suhu_min ?? '') }}" required></div>
      <div><label for="suhu_max">Suhu maksimum (°C)</label><input id="suhu_max" name="suhu_max" type="number" step="0.1" value="{{ old('suhu_max', $tanaman->suhu_max ?? '') }}" required></div>
      <div><label for="hujan_min">Hujan tahunan minimum (mm)</label><input id="hujan_min" name="hujan_min" type="number" step="1" value="{{ old('hujan_min', $tanaman->hujan_min ?? '') }}" required></div>
      <div><label for="hujan_max">Hujan tahunan maksimum (mm)</label><input id="hujan_max" name="hujan_max" type="number" step="1" value="{{ old('hujan_max', $tanaman->hujan_max ?? '') }}" required></div>
      <div><label for="elevasi_min">Ketinggian minimum (mdpl)</label><input id="elevasi_min" name="elevasi_min" type="number" step="1" value="{{ old('elevasi_min', $tanaman->elevasi_min ?? '') }}" required></div>
      <div><label for="elevasi_max">Ketinggian maksimum (mdpl)</label><input id="elevasi_max" name="elevasi_max" type="number" step="1" value="{{ old('elevasi_max', $tanaman->elevasi_max ?? '') }}" required></div>
      <div><label for="ph_min">pH tanah minimum</label><input id="ph_min" name="ph_min" type="number" step="0.1" value="{{ old('ph_min', $tanaman->ph_min ?? '') }}" required></div>
      <div><label for="ph_max">pH tanah maksimum</label><input id="ph_max" name="ph_max" type="number" step="0.1" value="{{ old('ph_max', $tanaman->ph_max ?? '') }}" required></div>
      <div><label for="hujan_harian_ideal">Hujan harian ideal untuk tanam (mm)</label><input id="hujan_harian_ideal" name="hujan_harian_ideal" type="number" step="0.1" value="{{ old('hujan_harian_ideal', $tanaman->hujan_harian_ideal ?? '') }}" required></div>
      <div><label for="hujan_harian_maks">Hujan harian batas tunda tanam (mm)</label><input id="hujan_harian_maks" name="hujan_harian_maks" type="number" step="0.1" value="{{ old('hujan_harian_maks', $tanaman->hujan_harian_maks ?? '') }}" required></div>
    </div>

    <label for="elevasi_mutlak_maks">Batas mutlak ketinggian (mdpl, kosongkan jika tidak ada)</label>
    <input id="elevasi_mutlak_maks" name="elevasi_mutlak_maks" type="number" step="1" value="{{ old('elevasi_mutlak_maks', $tanaman->elevasi_mutlak_maks ?? '') }}">

    <label for="sumber">Sumber / referensi data</label>
    <input id="sumber" name="sumber" value="{{ old('sumber', $tanaman->sumber ?? '') }}">

    <div class="actions">
      <button class="btn-main" type="submit">Simpan</button>
      <a class="btn-small" href="{{ route('admin.index', ['tab' => 'tanaman']) }}">Batal</a>
    </div>
  </form>
</div>
</body>
</html>
