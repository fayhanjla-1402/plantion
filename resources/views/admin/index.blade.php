<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Admin - PLANTion</title>
@include('partials.font')
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin-page">
<div class="admin-wrap">
  <header class="page-head">
    <div>
      <a class="brand" href="{{ route('admin.index') }}">PLANTion Admin</a>
      <p class="muted">Masuk sebagai {{ Auth::user()->name }}</p>
    </div>
    <div class="actions">
      <a class="btn-small" href="{{ route('home') }}">Buka Aplikasi</a>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn-small" type="submit">Keluar</button>
      </form>
    </div>
  </header>

  @if (session('status'))
    <div class="alert ok">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert bad">{{ $errors->first() }}</div>
  @endif

  <div class="tabs" id="tabs">
    <button type="button" class="tab aktif" data-tab="statistik">Statistik</button>
    <button type="button" class="tab" data-tab="pengguna">Pengguna</button>
    <button type="button" class="tab" data-tab="tanaman">Data Tanaman</button>
    <button type="button" class="tab" data-tab="pemeriksaan">Pemeriksaan</button>
    <button type="button" class="tab" data-tab="api">Status API</button>
  </div>

  <section class="tab-isi" id="tab-statistik">
    <div class="grid stats five">
      <div class="glass stat"><span class="muted">Pengguna</span><strong>{{ $statistik['pengguna'] }}</strong></div>
      <div class="glass stat"><span class="muted">Petani</span><strong>{{ $statistik['petani'] }}</strong></div>
      <div class="glass stat"><span class="muted">Lahan</span><strong>{{ $statistik['lahan'] }}</strong></div>
      <div class="glass stat"><span class="muted">Cek kesesuaian</span><strong>{{ $statistik['kesesuaian'] }}</strong></div>
      <div class="glass stat"><span class="muted">Cek waktu tanam</span><strong>{{ $statistik['rekomendasi'] }}</strong></div>
    </div>
  </section>

  <section class="tab-isi" id="tab-pengguna" hidden>
    <div class="glass tabel-scroll">
      <table class="table">
        <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Bergabung</th><th></th></tr></thead>
        <tbody>
        @foreach ($pengguna as $item)
          <tr>
            <td>{{ $item->name }}</td>
            <td>{{ $item->email }}</td>
            <td>
              @if ($item->id == Auth::id())
                {{ $item->role }} (Anda)
              @else
                <form class="baris-form" method="POST" action="{{ route('admin.peran', $item->id) }}">
                  @csrf
                  @method('PUT')
                  <select name="role">
                    <option value="petani" @selected($item->role == 'petani')>petani</option>
                    <option value="admin" @selected($item->role == 'admin')>admin</option>
                  </select>
                  <button class="btn-small" type="submit">Simpan</button>
                </form>
              @endif
            </td>
            <td>{{ $item->created_at->format('d/m/Y') }}</td>
            <td>
              @if ($item->id != Auth::id())
                <form method="POST" action="{{ route('admin.pengguna.hapus', $item->id) }}" onsubmit="return confirm('Hapus pengguna ini beserta lahannya?');">
                  @csrf
                  @method('DELETE')
                  <button class="btn-small danger" type="submit">Hapus</button>
                </form>
              @endif
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <section class="tab-isi" id="tab-tanaman" hidden>
    <div class="actions"><a class="btn-main" href="{{ route('admin.tanaman.baru') }}">Tambah Tanaman</a></div>
    <div class="glass tabel-scroll">
      <table class="table">
        <thead><tr><th>Tanaman</th><th>Suhu (°C)</th><th>Hujan (mm/th)</th><th>Elevasi (mdpl)</th><th>pH</th><th>Sumber</th><th></th></tr></thead>
        <tbody>
        @foreach ($tanaman as $item)
          <tr>
            <td>{{ $item->nama }}</td>
            <td>{{ (float) $item->suhu_min }} - {{ (float) $item->suhu_max }}</td>
            <td>{{ (float) $item->hujan_min }} - {{ (float) $item->hujan_max }}</td>
            <td>{{ (float) $item->elevasi_min }} - {{ (float) $item->elevasi_max }}</td>
            <td>{{ (float) $item->ph_min }} - {{ (float) $item->ph_max }}</td>
            <td class="kecil">{{ \Illuminate\Support\Str::limit($item->sumber, 60) }}</td>
            <td class="aksi-sel">
              <a class="btn-small" href="{{ route('admin.tanaman.edit', $item->id) }}">Ubah</a>
              <form method="POST" action="{{ route('admin.tanaman.hapus', $item->id) }}" onsubmit="return confirm('Hapus tanaman ini?');">
                @csrf
                @method('DELETE')
                <button class="btn-small danger" type="submit">Hapus</button>
              </form>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <section class="tab-isi" id="tab-pemeriksaan" hidden>
    <div class="glass tabel-scroll">
      <table class="table">
        <thead><tr><th>Waktu</th><th>Pengguna</th><th>Lahan</th><th>Tanaman</th><th>Jenis</th><th>Hasil</th></tr></thead>
        <tbody>
        @forelse ($pemeriksaan as $item)
          <tr>
            <td>{{ $item['tanggal'] }}</td>
            <td>{{ $item['pengguna'] }}</td>
            <td>{{ $item['lahan'] }}</td>
            <td>{{ $item['tanaman'] }}</td>
            <td>{{ $item['jenis'] }}</td>
            <td>{{ $item['hasil'] }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="muted">Belum ada pemeriksaan.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="tab-isi" id="tab-api" hidden>
    <div class="glass">
      <button type="button" class="btn-main" id="tombolCekApi">Cek Status Sekarang</button>
      <dl class="details" id="hasilApi">
        <dt>Open-Meteo</dt><dd>-</dd>
        <dt>Gemini AI</dt><dd>-</dd>
        <dt>Peta</dt><dd>-</dd>
      </dl>
    </div>
  </section>
</div>

<script>
var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
var daftarTab = document.querySelectorAll('.tab');
var daftarIsi = document.querySelectorAll('.tab-isi');

function bukaTab(nama) {
  for (var i = 0; i < daftarTab.length; i++) {
    if (daftarTab[i].getAttribute('data-tab') == nama) {
      daftarTab[i].classList.add('aktif');
    } else {
      daftarTab[i].classList.remove('aktif');
    }
  }
  for (var j = 0; j < daftarIsi.length; j++) {
    daftarIsi[j].hidden = (daftarIsi[j].id != 'tab-' + nama);
  }
}

for (var k = 0; k < daftarTab.length; k++) {
  daftarTab[k].addEventListener('click', function () {
    bukaTab(this.getAttribute('data-tab'));
  });
}

var tabAwal = new URLSearchParams(window.location.search).get('tab');
if (tabAwal != null) {
  bukaTab(tabAwal);
}

document.getElementById('tombolCekApi').addEventListener('click', async function () {
  var tombol = this;
  tombol.disabled = true;
  tombol.textContent = 'Memeriksa...';
  try {
    var respon = await fetch('{{ route('admin.status') }}', { headers: { 'Accept': 'application/json' } });
    var data = await respon.json();
    document.getElementById('hasilApi').innerHTML =
      '<dt>Open-Meteo</dt><dd>' + data.open_meteo + '</dd>' +
      '<dt>Gemini AI</dt><dd>' + data.gemini + '</dd>' +
      '<dt>Peta</dt><dd>' + data.peta + '</dd>';
  } catch (error) {
    alert('Gagal memeriksa status.');
  }
  tombol.disabled = false;
  tombol.textContent = 'Cek Status Sekarang';
});
</script>
</body>
</html>
