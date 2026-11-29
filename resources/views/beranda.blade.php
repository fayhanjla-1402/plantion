<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>PLANTion | Analisis Kesesuaian Lahan dan Waktu Tanam</title>
<meta name="description" content="Gambar batas lahan di peta satelit. Luas dihitung otomatis, lalu kopi, teh, dan mangrove dinilai terhadap iklim lokasinya.">
@include('partials.font')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/geoman/leaflet-geoman.css') }}">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<link rel="stylesheet" href="{{ asset('css/beranda.css') }}">
<noscript><style>.reveal{opacity:1!important;transform:none!important}</style></noscript>
</head>
<body class="beranda">

@php
  $tautan = [
    ['label' => 'Beranda', 'id' => 'beranda'],
    ['label' => 'Riwayat', 'id' => 'riwayat'],
    ['label' => 'Tanaman', 'id' => 'tanaman'],
    ['label' => 'FAQ', 'id' => 'faq'],
  ];
@endphp

<div class="site-header" id="nav">
  <header class="kepala" id="kepala">
    <nav class="kepala-dalam" aria-label="Navigasi utama">
      <a class="brand" href="#beranda">PLANTion</a>
      <ul class="kepala-tautan" id="navTautan" style="list-style:none;margin:0;padding:0">
        @foreach ($tautan as $t)
          <li><a href="#{{ $t['id'] }}" data-spy="{{ $t['id'] }}">{{ $t['label'] }}</a></li>
        @endforeach
      </ul>
      <div class="kepala-akun">
        @if ($pengguna)
          <div class="akun" id="akun">
            <button type="button" class="akun-tombol" id="akunTombol" aria-haspopup="true" aria-expanded="false">{{ $pengguna['nama'] }}</button>
            <div class="akun-menu" id="akunMenu" hidden>
              <button type="button" data-aksi="profil">Profil dan Kata Sandi</button>
              <a href="#riwayat">Riwayat Lahan</a>
              @if ($pengguna['role'] === 'admin')
                <a href="{{ route('admin.index') }}">Halaman Admin</a>
              @endif
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar</button>
              </form>
            </div>
          </div>
        @else
          <a class="kepala-masuk" href="{{ route('login') }}">Masuk</a>
        @endif
        <button type="button" class="burger" id="navBurger" aria-label="Buka menu" aria-expanded="false">
          <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
      </div>
    </nav>
    <div class="menu-panel" id="menuPanel">
      @foreach ($tautan as $t)
        <a href="#{{ $t['id'] }}" data-spy="{{ $t['id'] }}">{{ $t['label'] }}</a>
      @endforeach
      @unless ($pengguna)
        <a href="{{ route('register') }}">Daftar</a>
      @endunless
    </div>
  </header>
</div>

<main>
<section class="hero" id="beranda">
  <div class="hero-bg" aria-hidden="true"></div>
  <div class="hero-isi">
    <div class="hero-atas">
      <div class="hero-tengah">
        <h1 class="reveal" id="atas">Gambar Lahan dan Temukan Tanaman yang Cocok</h1>
        <div class="cta reveal" style="--d:.1s">
          <a class="cta-kaca" href="#riwayat">Lihat Riwayat Lahan</a>
          <button type="button" class="cta-hijau" id="ctaGambar">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
            Gambar Lahan di Peta
          </button>
        </div>
      </div>
    </div>

    <div class="peta-seksi" id="peta">
      <div class="peta-tinggi reveal" style="--d:.3s">
        <div class="bingkai" id="kartuPeta" data-basemap="satelit">
          <div id="petaEl" class="peta-el" role="application" aria-label="Peta untuk menggambar lahan"></div>

          <div class="lapis" role="group" aria-label="Jenis peta">
            <button type="button" class="aktif" id="btnSatelit" aria-pressed="true">Satelit</button>
            <button type="button" id="btnPeta" aria-pressed="false">Peta</button>
          </div>

          <div class="cari">
            <input type="search" id="cariLokasi" placeholder="Cari desa, kecamatan, atau tempat" autocomplete="off" aria-label="Cari lokasi">
            <button type="button" class="btn-small" id="tombolCari">Cari</button>
            <ul class="cari-hasil" id="hasilCari" hidden></ul>
          </div>

          <button type="button" class="kotak-alat" id="btnLayar" aria-label="Layar penuh" title="Layar penuh">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>
          </button>

          <div class="status-peta" aria-live="polite">
            <p id="catatanPeta">Belum ada lahan yang digambar.</p>
            <p class="koordinat angka" id="koordinatKursor">Arahkan kursor ke peta</p>
          </div>

          <div class="petunjuk" id="petunjuk">
            Perbesar peta ke lokasi lahan, tekan <b>Gambar Lahan</b>, lalu ketuk titik sudut lahannya. Tutup bentuknya dengan mengeklik titik pertama.
          </div>

          <div class="peta-alat">
            <button type="button" class="btn-main" id="btnGambar"><span>Gambar Lahan</span></button>
            <button type="button" class="btn-small" id="btnUbahBentuk" hidden>Ubah Bentuk</button>
            <button type="button" class="btn-small" id="btnHapus" hidden>Hapus Gambar</button>
            <button type="button" class="btn-small" id="btnLokasi">Lokasi Saya</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="seksi" id="hasil" hidden>
  <h2 class="judul-seksi">Hasil Analisis Lahan</h2>

  @unless ($pengguna)
    <div class="ajakan" id="ajakanMasuk">
      <p><b>Hasil ini belum tersimpan.</b> Masuk atau daftar supaya lahan dan hasilnya masuk ke riwayat Anda.</p>
      <div class="actions" style="margin:0">
        <a class="btn-small" href="{{ route('login') }}">Masuk</a>
        <a class="btn-main" href="{{ route('register') }}">Daftar</a>
      </div>
    </div>
  @endunless

  <div class="kartu-besar">
    <div class="lembar">
      <div class="data-lahan" id="ringkasLahan"></div>
      <div class="peringkat">
        <h3>Kesesuaian Lahan</h3>
        <div id="daftarKesesuaian"></div>
      </div>
    </div>
  </div>

  <div class="kartu-besar">
    <h3 class="sub-judul">Waktu Tanam, 7 Hari ke Depan</h3>
    <div id="kartuCuaca"></div>
    <div id="daftarRekomendasi"></div>
  </div>
</section>

<section class="seksi" id="tanaman">
  <h2 class="judul-seksi reveal">Tanaman yang Dinilai</h2>
  <div class="deret-tanaman">
    @foreach ($tanaman as $i => $item)
      <article class="tanaman reveal" style="--d:{{ $i * 0.1 }}s">
        <div class="foto" @if ($item['gambar']) style="background-image:url('{{ $item['gambar'] }}')" @endif role="img" aria-label="Foto {{ $item['nama'] }}"></div>
        <div class="teks">
          <h3>{{ $item['nama'] }}</h3>
          <p>{{ $item['deskripsi'] }}</p>
        </div>
      </article>
    @endforeach
  </div>
</section>

<section class="seksi" id="riwayat">
  <h2 class="judul-seksi reveal">Riwayat Lahan</h2>
  <div class="riwayat-isi reveal" style="--d:.1s">
    @if ($pengguna)
      <p class="ringkas-riwayat" id="statPribadi"></p>
      <div class="actions" style="margin-bottom: 20px;">
          <button type="button" class="btn-main" id="btnTambahLahan">
              + Tambah Lahan
          </button>
      </div>
      <div class="tabs" id="tabRiwayat">
          <button type="button" class="tab aktif" data-tab="lahan">Lahan Saya</button>
          <button type="button" class="tab" data-tab="log">Log Pemeriksaan</button>
      </div>
      <div id="isiLahan"></div>
      <div id="isiLog" hidden></div>
    @else
      <p class="ringkas-riwayat">Lahan yang pernah Anda cari tersimpan di sini.</p>
      <div class="kosong">
        <p>Masuk untuk menyimpan lahan yang Anda gambar. Setiap lahan tersimpan bersama bentuk, hasil kesesuaian, dan rekomendasi waktu tanamnya, jadi bisa dibuka lagi kapan saja.</p>
        <div class="actions">
          <a class="btn-main" href="{{ route('login') }}">Masuk</a>
          <a class="btn-small" href="{{ route('register') }}">Buat Akun</a>
        </div>
      </div>
    @endif
  </div>
</section>

<section class="faq" id="faq">
  <div class="faq-isi">
    <div class="reveal" data-variant="left">
      <h2>Pertanyaan yang Sering Ditanyakan</h2>
      <p class="faq-teks">Jawaban singkat seputar cara menggambar lahan, membaca hasil, dan data yang dipakai.</p>
    </div>
    <div class="faq-daftar">
      @php
        $faq = [
          ['q' => 'Apa itu PLANTion?', 'a' => 'PLANTion membantu petani menilai apakah lahannya cocok untuk kopi, teh, atau mangrove. Anda cukup menggambar batas lahan di peta, lalu sistem menghitung luasnya dan menilai kecocokan tanaman dari iklim dan ketinggian lokasi itu.'],
          ['q' => 'Bagaimana cara menggambar lahan?', 'a' => 'Perbesar peta sampai lahan Anda terlihat (atau cari nama desanya), tekan Gambar Lahan, ketuk titik-titik sudut lahan di peta satelit, lalu tutup bentuknya dengan mengeklik titik pertama. Luas dihitung otomatis. Bentuknya masih bisa diubah lewat Ubah Bentuk, dan hasil langsung muncul di bawah peta.'],
          ['q' => 'Data apa yang dipakai untuk menilai?', 'a' => 'Suhu rata-rata, curah hujan setahun, dan ketinggian lokasi diambil dari Open-Meteo, lalu dicocokkan dengan syarat tumbuh tiap tanaman. Jika Anda mengisi pH tanah, nilainya ikut dinilai.'],
          ['q' => 'Apa arti S1, S2, S3, dan N?', 'a' => 'S1 berarti sangat sesuai (skor 80 ke atas), S2 cukup sesuai (60 ke atas), S3 sesuai marginal (40 ke atas), dan N berarti tidak sesuai. Skor dihitung dari berapa banyak faktor lahan yang masuk rentang cocok.'],
          ['q' => 'Apakah harus masuk dulu?', 'a' => 'Tidak untuk mencoba: tamu boleh menggambar dan melihat hasil. Namun hasil tamu tidak disimpan. Masuk atau daftar supaya lahan, hasil kesesuaian, dan rekomendasi waktu tanam tersimpan di riwayat.'],
          ['q' => 'Mengapa mangrove bisa tidak sesuai?', 'a' => 'Mangrove hanya tumbuh di daerah pesisir. Jika ketinggian lahan melewati batas 10 mdpl, lahan dinyatakan tidak sesuai walaupun suhu dan curah hujannya cocok.'],
        ];
      @endphp
      @foreach ($faq as $i => $f)
        <div class="reveal" style="--d:{{ $i * 0.07 }}s">
          <div class="faq-kartu">
            <h3>
              <button type="button" class="faq-tanya" aria-expanded="false" aria-controls="faq-panel-{{ $i }}" id="faq-btn-{{ $i }}">
                {{ $f['q'] }}
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
              </button>
            </h3>
            <div class="faq-jawab" id="faq-panel-{{ $i }}" role="region" aria-labelledby="faq-btn-{{ $i }}">
              <div><p>{{ $f['a'] }}</p></div>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </div>
</section>
</main>

<div class="penutup">
  <section class="ajakan-akhir" id="ajakan">
    <div>
      <h2 class="reveal"><span>Lahan terukur, keputusan tanam lebih tepat.</span><span>Mulai gambar lahanmu sekarang.</span></h2>
      <a class="reveal" style="--d:.15s" href="#peta" id="ctaAkhir">Gambar Lahan di Peta</a>
    </div>
  </section>

  <footer class="kaki" id="site-footer">
    <div class="kaki-isi">
      <div class="kaki-kolom">
        <div><a class="brand" href="#beranda">PLANTion</a></div>
        <nav aria-label="Menu">
          <h3>Menu</h3>
          <ul>
            @foreach ($tautan as $t)
              <li><a href="#{{ $t['id'] }}">{{ $t['label'] }}</a></li>
            @endforeach
          </ul>
        </nav>
        <nav aria-label="Akun">
          <h3>Akun</h3>
          <ul>
            @if ($pengguna)
              @if ($pengguna['role'] === 'admin')
                <li><a href="{{ route('admin.index') }}">Halaman Admin</a></li>
              @endif
            @else
              <li><a href="{{ route('login') }}">Masuk</a></li>
              <li><a href="{{ route('register') }}">Daftar</a></li>
            @endif
            <li><a href="#riwayat">Riwayat Lahan</a></li>
          </ul>
        </nav>
      </div>
      <div class="kaki-bawah">
        <p>© PLANTion {{ date('Y') }}. Hasil analisis bersifat indikatif dan tidak menggantikan saran penyuluh pertanian.</p>
      </div>
    </div>
  </footer>
</div>

<div class="modal" id="modal" hidden>
  <div class="modal-isi" id="modalIsi" role="dialog" aria-modal="true"></div>
</div>
<div class="memuat" id="memuat" hidden>
  <div class="spinner"></div>
  <div id="teksMemuat">Memproses…</div>
</div>
<div class="toast" id="pesan" role="status" aria-live="polite" hidden></div>

<script>
    window.PLANTION = @json($konfigJs);
</script>

<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script src="{{ asset('vendor/geoman/leaflet-geoman.min.js') }}"></script>
<script src="{{ asset('js/peta.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>

<script>
    document.getElementById('btnTambahLahan')?.addEventListener('click', function () {
        document.getElementById('peta').scrollIntoView({
            behavior: 'smooth'
        });

        setTimeout(function () {
            document.getElementById('btnGambar').click();
        }, 500);
    });
</script>
</body>
</html>
</body>
</html>
