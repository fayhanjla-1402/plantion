/* PLANTion - halaman utama: gambar lahan, hasil analisis, riwayat, profil. */
var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
var KONFIG = window.PLANTION || {};
var pengguna = KONFIG.pengguna || null;

var S = {
  lahanId: null,      // id lahan tersimpan yang sedang dibuka (null = gambar baru)
  lahanTarget: null,  // lahan lama yang batasnya sedang digambar ulang
  bentuk: null,       // hasil PetaLahan.bacaLapisan()
  hasil: null,        // hasil analisis terakhir
  ph: null,
  mengedit: false,
  basi: false,        // bentuk diubah setelah analisis
  tab: 'lahan'
};
var sedangHapus = false;

/* ---------- Fungsi bantu ---------- */

function esc(teks) {
  if (teks === null || teks === undefined) {
    return '';
  }
  return String(teks)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function ambil(id) {
  return document.getElementById(id);
}

function angka(nilai, desimal) {
  if (nilai === null || nilai === undefined || nilai === '') {
    return '-';
  }
  return Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: desimal === undefined ? 1 : desimal });
}

async function kirim(metode, alamat, data) {
  var opsi = {
    method: metode,
    headers: {
      'Accept': 'application/json',
      'X-CSRF-TOKEN': CSRF,
      'X-Requested-With': 'XMLHttpRequest'
    }
  };
  if (data !== undefined) {
    opsi.headers['Content-Type'] = 'application/json';
    opsi.body = JSON.stringify(data);
  }

  var respon = await fetch(alamat, opsi);
  var isi = null;
  try {
    isi = await respon.json();
  } catch (error) {
    isi = null;
  }

  if (respon.status === 401) {
    var galat401 = new Error((isi && isi.pesan) || 'Silakan masuk terlebih dahulu.');
    galat401.status = 401;
    throw galat401;
  }
  if (respon.status === 419) {
    throw new Error('Halaman sudah kedaluwarsa. Silakan muat ulang halaman.');
  }
  if (!respon.ok) {
    var pesan = 'Terjadi kesalahan. Silakan coba lagi.';
    if (isi && isi.errors) {
      var semua = [];
      for (var kunci in isi.errors) {
        semua.push(isi.errors[kunci][0]);
      }
      pesan = semua.join(' ');
    } else if (isi && isi.pesan) {
      pesan = isi.pesan;
    }
    throw new Error(pesan);
  }
  return isi;
}

var waktuPesan = null;
function tampilPesan(teks, jenis) {
  var kotak = ambil('pesan');
  kotak.textContent = teks;
  kotak.className = 'toast';
  if (jenis == 'bad') {
    kotak.classList.add('bad');
  }
  kotak.hidden = false;
  clearTimeout(waktuPesan);
  waktuPesan = setTimeout(function () {
    kotak.hidden = true;
  }, 5500);
}

function tampilMemuat(teks) {
  ambil('teksMemuat').textContent = teks;
  ambil('memuat').hidden = false;
}

function sembunyiMemuat() {
  ambil('memuat').hidden = true;
}

function atasiError(error) {
  sembunyiMemuat();
  if (error && error.status === 401 && !pengguna) {
    tampilPesan('Analisis hanya untuk pengguna yang sudah masuk. Silakan masuk atau daftar dulu.', 'bad');
    return;
  }
  if (error && error.status === 401) {
    tampilPesan('Sesi Anda berakhir. Memuat ulang halaman…', 'bad');
    setTimeout(function () { window.location.reload(); }, 1500);
    return;
  }
  tampilPesan(error.message || 'Terjadi kesalahan.', 'bad');
}

function jalankanBar(induk) {
  var daftar = induk.querySelectorAll('.js-bar');
  var batang = induk.querySelectorAll('.tinggi i[data-tinggi]');
  setTimeout(function () {
    for (var i = 0; i < daftar.length; i++) {
      daftar[i].style.width = daftar[i].getAttribute('data-width') + '%';
    }
    for (var j = 0; j < batang.length; j++) {
      batang[j].style.height = batang[j].getAttribute('data-tinggi') + '%';
    }
  }, 60);
}

function namaHari(tanggal) {
  var objek = new Date(tanggal + 'T00:00:00');
  return objek.toLocaleDateString('id-ID', { weekday: 'short' });
}

function tanggalPendek(tanggal) {
  var objek = new Date(tanggal + 'T00:00:00');
  return objek.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}

function gambarTanaman(slug) {
  var daftar = KONFIG.tanaman || [];
  for (var i = 0; i < daftar.length; i++) {
    if (daftar[i].slug == slug) {
      return daftar[i].gambar;
    }
  }
  return null;
}

function geser(idTujuan) {
  var elemen = ambil(idTujuan);
  if (elemen) {
    elemen.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

/* ---------- Render hasil ---------- */

function barisData(nama, nilai, kecil, utama) {
  return '<div class="baris' + (utama ? ' utama' : '') + '"><dt>' + nama + '</dt><dd>' + nilai + (kecil ? '<small>' + kecil + '</small>' : '') + '</dd></div>';
}

function renderRingkasan(h) {
  var lahan = h.lahan;
  var judul = lahan.nama_lahan ? esc(lahan.nama_lahan) : 'Lahan yang digambar';
  var simpan = h.tersimpan ?
    '<p class="simpan ya">Tersimpan di riwayat Anda</p>' :
    '<p class="simpan tidak">Belum tersimpan</p>';
  var ganti = '';
  if (S.lahanId) {
    ganti = '<div class="actions" style="margin:0 0 14px"><button type="button" class="btn-small" data-aksi="ganti-nama" data-id="' + esc(S.lahanId) + '">Ganti nama</button></div>';
  }

  var tombolSimpan = '';
  if (pengguna && !h.tersimpan) {
    tombolSimpan = '<div class="actions" style="margin:0 0 14px">' +
      '<button type="button" class="btn-main" id="btnSimpanLahan" data-aksi="simpan-lahan">Simpan Lahan</button>' +
      '</div>';
  }

  var luas = Number(lahan.luas);
  var m2 = Math.round(luas * 10000);
  var phNilai = (lahan.ph_tanah === null || lahan.ph_tanah === undefined) ? '' : lahan.ph_tanah;

  return '<h3>' + judul + '</h3>' + simpan + tombolSimpan + ganti +
    '<dl>' +
      barisData('Luas', angka(luas, 2) + ' ha', '≈ ' + angka(m2, 0) + ' m²', true) +
      barisData('Ketinggian', angka(h.iklim.elevasi, 0) + ' mdpl') +
      barisData('Suhu rata-rata', angka(h.iklim.suhu_rata, 1) + ' °C') +
      barisData('Hujan setahun', angka(h.iklim.hujan_tahunan, 0) + ' mm') +
      barisData('Titik tengah', Number(lahan.latitude).toFixed(5) + ', ' + Number(lahan.longitude).toFixed(5)) +
    '</dl>' +
    '<div class="ph"><div><label for="inputPh">pH tanah (boleh dikosongkan)</label>' +
    '<input id="inputPh" type="number" min="0" max="14" step="0.1" placeholder="0 sampai 14" value="' + esc(phNilai) + '"></div>' +
    '<button type="button" class="btn-main" id="btnHitungUlang">Hitung ulang</button></div>' +
    '<p class="basi" id="catatanBasi"></p>';
}

function chipDaftar(daftar, kelas) {
  if (!daftar || daftar.length == 0) {
    return '<span class="muted">Tidak ada</span>';
  }
  var hasil = '';
  for (var i = 0; i < daftar.length; i++) {
    hasil = hasil + '<span class="chip ' + kelas + '">' + esc(daftar[i]) + '</span>';
  }
  return hasil;
}

function kartuKesesuaian(h, urutan, tampilGambar) {
  var rincian = '';
  var faktor = h.faktor || [];
  for (var k = 0; k < faktor.length; k++) {
    var f = faktor[k];
    var tanda = f.sesuai ? '<span class="chip ok">Sesuai</span>' : '<span class="chip tidak">Di luar rentang</span>';
    rincian = rincian +
      '<div class="faktor"><span>' + esc(f.nama) + ': <b>' + esc(f.nilai) + ' ' + esc(f.satuan) + '</b></span>' +
      '<span class="muted">Rentang cocok ' + esc(f.rentang) + ' ' + esc(f.satuan) + '</span>' + tanda + '</div>';
  }

  var kotakAi = '';
  if (h.ai_penjelasan) {
    kotakAi = '<div class="kotak-ai"><b>Penjelasan asisten pertanian (AI)</b>' + esc(h.ai_penjelasan) + '</div>';
  }

  var peringatan = '';
  if (h.pembatas_mutlak) {
    peringatan = '<div class="catatan">Ketinggian lahan melewati batas mutlak tanaman ini, jadi lahan dinyatakan tidak sesuai.</div>';
  }

  var gambar = gambarTanaman(h.slug);
  var gaya = gambar ? ' style="background-image:url(\'' + esc(gambar) + '\')"' : '';
  var terbaik = (urutan === 0 && h.persen > 0 && tampilGambar) ? ' <span class="ket">paling cocok</span>' : '';

  return '<article class="baris-tanaman">' +
    '<div class="foto-kecil"' + gaya + ' role="img" aria-label="' + esc(h.tanaman) + '"></div>' +
    '<div><h4>' + esc(h.tanaman) + ' <span class="badge ' + esc(h.kategori) + '">' + esc(h.kategori) + ' ' + esc(h.label) + '</span>' + terbaik + '</h4></div>' +
    '<div class="persen">' + esc(h.persen) + '<small>%</small></div>' +
    '<div class="isi">' +
      '<div class="bar"><span class="js-bar ' + esc(h.kategori) + '" data-width="' + esc(h.persen) + '"></span></div>' +
      '<p class="label-kecil">Faktor yang sesuai</p><div class="chips">' + chipDaftar(h.faktor_sesuai, 'ok') + '</div>' +
      '<p class="label-kecil" style="margin-top:2px">Faktor penghambat</p><div class="chips">' + chipDaftar(h.faktor_pembatas, 'tidak') + '</div>' +
      peringatan +
      '<p>' + esc(h.penjelasan) + '</p>' +
      kotakAi +
      '<details><summary>Lihat rincian angka</summary>' + rincian + '</details>' +
    '</div></article>';
}

function barisCuaca(hari) {
  var terbesar = 10;
  for (var a = 0; a < hari.length; a++) {
    terbesar = Math.max(terbesar, Number(hari[a].hujan));
  }
  var isi = '';
  for (var i = 0; i < hari.length; i++) {
    var d = hari[i];
    var tinggi = Math.round(Number(d.hujan) / terbesar * 100);
    isi = isi + '<div class="hari"><b>' + esc(namaHari(d.tanggal)) + '</b>' +
      '<span class="kecil-teks">' + esc(tanggalPendek(d.tanggal)) + '</span>' +
      '<div class="tinggi"><i data-tinggi="' + tinggi + '"></i></div>' +
      '<span class="mm">' + angka(d.hujan, 1) + ' mm</span>' +
      '<span>' + angka(d.suhu_min, 0) + '–' + angka(d.suhu_max, 0) + ' °C</span>' +
      '<span class="kecil-teks">' + esc(d.peluang) + '% peluang hujan</span>' +
      '<span class="kecil-teks">' + esc(d.cuaca) + '</span></div>';
  }
  return '<div class="kalender">' + isi + '</div><p class="kunci-bar"><i></i>Tinggi batang menunjukkan curah hujan harian.</p>';
}

function renderCuaca(prakiraan) {
  var sekarang = '';
  if (prakiraan.saat_ini) {
    sekarang = '<div class="sekarang"><strong>' + angka(prakiraan.saat_ini.suhu, 1) + ' °C</strong>' +
      '<span>' + esc(prakiraan.saat_ini.cuaca) + ' di lahan Anda saat ini</span></div>';
  }
  return sekarang + barisCuaca(prakiraan.hari || []);
}

function kartuRekomendasi(r, kategoriLahan) {
  var faktor = '';
  var daftar = r.faktor || [];
  for (var i = 0; i < daftar.length; i++) {
    var f = daftar[i];
    var tanda = f.sesuai ? '<span class="chip ok">Aman</span>' : '<span class="chip tidak">Kurang cocok</span>';
    faktor = faktor + '<div class="faktor"><span><b>' + esc(f.nama) + '</b>: ' + esc(f.hari_sesuai) + ' dari ' + esc(f.total_hari) + ' hari sesuai</span>' +
      '<span class="muted">' + esc(f.syarat) + '</span>' + tanda + '</div>';
  }

  var kotakAi = '';
  if (r.ai_penjelasan) {
    kotakAi = '<div class="kotak-ai"><b>Penjelasan asisten pertanian (AI)</b>' + esc(r.ai_penjelasan) + '</div>';
  }
  var catatan = '';
  if (kategoriLahan == 'N') {
    catatan = '<div class="catatan">Lahan ini <b>tidak sesuai</b> untuk ' + esc(r.tanaman) + '. Penilaian waktu tanam di sini hanya melihat cuaca, bukan kecocokan lahan.</div>';
  }
  if (r.override) {
    catatan = catatan + '<div class="catatan">' + esc(r.override) + '</div>';
  }

  return '<article class="baris-waktu ' + esc(r.status) + '"><div class="tanda"></div><div>' +
    '<h4>' + esc(r.tanaman) + ' <span class="badge ' + esc(r.status) + '">' + esc(r.label) + '</span>' +
    ' <span class="ket">skor ' + esc(r.skor) + ' dari 3</span></h4>' +
    '<p>' + esc(r.penjelasan) + '</p>' + catatan +
    '<details><summary>Faktor penilaian</summary>' + faktor + '</details>' +
    kotakAi +
    '</div></article>';
}

function tampilkanHasil(h, geser_) {
  S.hasil = h;
  ambil('hasil').hidden = false;
  ambil('ringkasLahan').innerHTML = renderRingkasan(h);

  var kes = '';
  for (var i = 0; i < h.kesesuaian.length; i++) {
    kes = kes + kartuKesesuaian(h.kesesuaian[i], i, true);
  }
  ambil('daftarKesesuaian').innerHTML = kes;

  ambil('kartuCuaca').innerHTML = renderCuaca(h.prakiraan);

  var rek = '';
  for (var j = 0; j < h.kesesuaian.length; j++) {
    for (var m = 0; m < h.rekomendasi.length; m++) {
      if (h.rekomendasi[m].slug == h.kesesuaian[j].slug || h.rekomendasi[m].tanaman == h.kesesuaian[j].tanaman) {
        rek = rek + kartuRekomendasi(h.rekomendasi[m], h.kesesuaian[j].kategori);
        break;
      }
    }
  }
  ambil('daftarRekomendasi').innerHTML = rek;

  jalankanBar(ambil('hasil'));
  S.basi = false;
  S.ph = h.lahan.ph_tanah === undefined ? null : h.lahan.ph_tanah;

  if (geser_) {
    setTimeout(function () { geser('hasil'); }, 150);
  }
}

/* ---------- Gambar lahan dan analisis ---------- */

function perbaruiTombolPeta() {
  var ada = PetaLahan.adaGambar();
  ambil('btnHapus').hidden = !ada;
  ambil('btnUbahBentuk').hidden = !ada;
  ambil('btnUbahBentuk').textContent = S.mengedit ? 'Selesai Ubah' : 'Ubah Bentuk';
  ambil('petunjuk').hidden = ada;
  var tombol = ambil('btnGambar');
  tombol.classList.toggle('menggambar', PetaLahan.sedangMenggambar());
  tombol.querySelector('span').textContent = ada ? 'Gambar Ulang' : 'Gambar Lahan';
}

function perbaruiCatatan(tambahan) {
  var kotak = ambil('catatanPeta');
  if (!S.bentuk) {
    kotak.innerHTML = tambahan || 'Belum ada lahan yang digambar.';
    return;
  }
  var teks = 'Luas lahan <b>' + angka(S.bentuk.luasHa, 2) + ' ha</b> (' + angka(Math.round(S.bentuk.luasM2), 0) + ' m²), ' + S.bentuk.titik.length + ' titik sudut.';
  kotak.innerHTML = teks + (tambahan ? ' ' + tambahan : '');
}

function perbaruiLuas(bentuk) {
  perbaruiCatatan('');
}

function tanpaNull(nilai) {
  return nilai === '' || nilai === null || nilai === undefined ? null : Number(nilai);
}

function bacaPhInput() {
  var kolom = ambil('inputPh');
  if (!kolom) {
    return S.ph;
  }
  return tanpaNull(kolom.value);
}

function titikTengahKasar(titik) {
  var lat = 0;
  var lng = 0;
  for (var i = 0; i < titik.length; i++) {
    lat = lat + titik[i][0];
    lng = lng + titik[i][1];
  }
  return [lat / titik.length, lng / titik.length];
}

function tungguMaks(janji, ms) {
  return Promise.race([janji, new Promise(function (selesai) { setTimeout(function () { selesai(null); }, ms); })]);
}

async function analisis() {
  if (!S.bentuk) {
    tampilPesan('Gambar dulu lahan Anda di peta.', 'bad');
    return;
  }

  var ph = bacaPhInput();

  if (ph !== null && (isNaN(ph) || ph < 0 || ph > 14)) {
    tampilPesan('pH tanah harus di antara 0 dan 14.', 'bad');
    return;
  }

  tampilMemuat('Mengambil data iklim dan menghitung kesesuaian… (bisa beberapa detik)');

  try {
    var muatan = {
      poligon: S.bentuk.poligon,
      ph_tanah: ph
    };

    var data;

    if (pengguna && S.lahanId) {
      // Analisis ulang lahan yang sudah tersimpan
      data = await kirim('POST', '/api/lahan/' + S.lahanId + '/analisis', muatan);
    } else {
      // Analisis lahan baru tanpa menyimpan
      data = await kirim('POST', '/api/analisis', muatan);
    }

    sembunyiMemuat();
    tampilkanHasil(data, true);
    perbaruiCatatan('Hasil lengkapnya ada di bawah peta.');

    if (pengguna) {
      muatRiwayat();
    }
  } catch (error) {
    atasiError(error);
  }
}

async function simpanLahan() {
  if (!S.bentuk || !S.hasil) {
    tampilPesan('Belum ada hasil analisis untuk disimpan.', 'bad');
    return;
  }

  var tombol = ambil('btnSimpanLahan');

  if (tombol) {
    tombol.disabled = true;
    tombol.textContent = 'Menyimpan...';
  }

  tampilMemuat('Menyimpan lahan dan hasil analisis...');

  try {
    var ph = bacaPhInput();
    var pusat = titikTengahKasar(S.bentuk.titik);

    var tempat = await tungguMaks(
      PetaLahan.namaTempat(pusat[0], pusat[1]),
      4000
    );

    var muatan = {
      poligon: S.bentuk.poligon,
      ph_tanah: ph
    };

    if (tempat) {
      muatan.lokasi = tempat.substring(0, 200);
      muatan.nama_lahan = ('Lahan ' + tempat.split(',')[0]).substring(0, 100);
    }

    var data = await kirim('POST', '/api/analisis/simpan', muatan);

    S.lahanId = data.lahan.id;

    sembunyiMemuat();
    tampilkanHasil(data, false);
    perbaruiCatatan('Lahan berhasil disimpan ke riwayat Anda.');

    tampilPesan('Lahan dan hasil analisis berhasil disimpan.');
    muatRiwayat();

  } catch (error) {
    if (tombol) {
      tombol.disabled = false;
      tombol.textContent = 'Simpan Lahan';
    }

    atasiError(error);
  }
}

function saatSelesaiGambar(bentuk) {
  S.bentuk = bentuk;
  S.lahanId = S.lahanTarget || null;
  S.lahanTarget = null;
  S.mengedit = true;
  perbaruiLuas(bentuk);
  perbaruiTombolPeta();
  analisis();
}

function saatBentukBerubah(bentuk) {
  if (!bentuk) {
    return;
  }
  S.bentuk = bentuk;
  S.basi = true;
  perbaruiLuas(bentuk);
  var catatan = ambil('catatanBasi');
  if (catatan) {
    catatan.textContent = 'Bentuk lahan berubah. Tekan Hitung ulang untuk memperbarui hasil.';
  }
  perbaruiCatatan('Bentuk berubah. Tekan <b>Hitung ulang</b> di bawah peta untuk memperbarui hasil.');
}

function saatHapusGambar() {
  S.bentuk = null;
  S.lahanId = null;
  S.hasil = null;
  S.mengedit = false;
  perbaruiLuas(null);
  perbaruiTombolPeta();
  ambil('hasil').hidden = true;
  perbaruiCatatan('');
}

function bukaLahanDiPeta(hasil) {
  var bentuk = PetaLahan.tampilkanPoligon(hasil.lahan.poligon, false);
  S.bentuk = bentuk;
  S.lahanId = hasil.lahan.id;
  S.mengedit = false;
  perbaruiLuas(bentuk);
  perbaruiTombolPeta();
  tampilkanHasil(hasil, false);
  perbaruiCatatan('Menampilkan <b>' + esc(hasil.lahan.nama_lahan) + '</b> dari riwayat Anda.');
}

/* ---------- Pencarian lokasi ---------- */

async function cariLokasi() {
  var kata = ambil('cariLokasi').value.trim();
  var daftar = ambil('hasilCari');
  if (kata.length < 3) {
    tampilPesan('Ketik minimal 3 huruf untuk mencari lokasi.', 'bad');
    return;
  }
  try {
    var hasil = await PetaLahan.cariTempat(kata);
    var isi = '';
    for (var i = 0; i < hasil.length; i++) {
      isi = isi + '<li tabindex="0" data-i="' + i + '">' + esc(hasil[i].display_name) + '</li>';
    }
    if (isi == '') {
      isi = '<li class="kosong">Lokasi tidak ditemukan.</li>';
    }
    daftar.innerHTML = isi;
    daftar.hidden = false;
    daftar._hasil = hasil;
  } catch (error) {
    tampilPesan(error.message, 'bad');
  }
}

function pilihHasilCari(elemen) {
  var daftar = ambil('hasilCari');
  var indeks = elemen.getAttribute('data-i');
  if (indeks === null || !daftar._hasil) {
    return;
  }
  var tempat = daftar._hasil[Number(indeks)];
  daftar.hidden = true;
  ambil('cariLokasi').value = tempat.display_name.split(',').slice(0, 2).join(',');
  if (tempat.boundingbox) {
    PetaLahan.keTempat([Number(tempat.boundingbox[0]), Number(tempat.boundingbox[1]), Number(tempat.boundingbox[2]), Number(tempat.boundingbox[3])]);
  } else {
    PetaLahan.keTitik(Number(tempat.lat), Number(tempat.lon), 15);
  }
}

/* ---------- Riwayat ---------- */

function gambarBentuk(poligon) {
  if (!poligon || !poligon.coordinates) {
    return '<div class="tanpa">Belum ada gambar batas</div>';
  }
  var koordinat = poligon.coordinates[0];
  var minX = 1e9, maxX = -1e9, minY = 1e9, maxY = -1e9;
  for (var i = 0; i < koordinat.length; i++) {
    minX = Math.min(minX, koordinat[i][0]);
    maxX = Math.max(maxX, koordinat[i][0]);
    minY = Math.min(minY, koordinat[i][1]);
    maxY = Math.max(maxY, koordinat[i][1]);
  }
  var lebar = Math.max(maxX - minX, 1e-9);
  var tinggi = Math.max(maxY - minY, 1e-9);
  var skala = 100 / Math.max(lebar * Math.cos(((minY + maxY) / 2) * Math.PI / 180), tinggi);
  var titik = '';
  for (var j = 0; j < koordinat.length; j++) {
    var x = (koordinat[j][0] - minX) * Math.cos(((minY + maxY) / 2) * Math.PI / 180) * skala;
    var y = (maxY - koordinat[j][1]) * skala;
    titik = titik + x.toFixed(1) + ',' + y.toFixed(1) + ' ';
  }
  var lebarPx = lebar * Math.cos(((minY + maxY) / 2) * Math.PI / 180) * skala;
  var tinggiPx = tinggi * skala;
  return '<svg viewBox="-6 -6 ' + (lebarPx + 12).toFixed(1) + ' ' + (tinggiPx + 12).toFixed(1) + '" preserveAspectRatio="xMidYMid meet" aria-hidden="true">' +
    '<polygon points="' + titik + '" fill="rgba(230,58,110,.25)" stroke="#E63A6E" stroke-width="2.5" stroke-linejoin="round"/></svg>';
}

function kartuLahan(l) {
  var ringkas = '<div class="terbaik muted">Belum pernah dianalisis</div>';
  if (l.ringkasan) {
    ringkas = '<div class="terbaik">Paling cocok: <b>' + esc(l.ringkasan.tanaman) + '</b> ' +
      '<span class="badge ' + esc(l.ringkasan.kategori) + '">' + esc(l.ringkasan.persen) + '%</span></div>' +
      '<div class="meta">Dicek terakhir ' + esc(l.ringkasan.terakhir) + ', ' + esc(l.ringkasan.jumlah_pemeriksaan) + ' pemeriksaan</div>';
  }
  var tombolBuka = l.poligon ?
    '<button type="button" class="btn-small" data-aksi="buka-lahan" data-id="' + esc(l.id) + '">Lihat di peta</button>' :
    '<button type="button" class="btn-small" data-aksi="gambar-ulang" data-id="' + esc(l.id) + '">Gambar batas</button>';

  return '<article class="kartu-lahan"><div class="bentuk">' + gambarBentuk(l.poligon) + '</div><div>' +
    '<h3>' + esc(l.nama_lahan) + '</h3>' +
    '<div class="meta">' + esc(l.lokasi) + '</div>' +
    '<div class="meta">' + angka(l.luas, 2) + ' ha' + (l.elevasi !== null ? ', ' + angka(l.elevasi, 0) + ' mdpl' : '') + ', ' + esc(l.tanggal) + '</div>' +
    ringkas +
    '</div><div class="actions">' + tombolBuka +
    '<button type="button" class="btn-small" data-aksi="ganti-nama" data-id="' + esc(l.id) + '">Ganti nama</button>' +
    '<button type="button" class="btn-small danger" data-aksi="hapus-lahan" data-id="' + esc(l.id) + '">Hapus</button>' +
    '</div></article>';
}

function gambarStat(beranda) {
  var terakhir = beranda.rekomendasi_terakhir;
  var kalimat = '<b>' + esc(beranda.jumlah_lahan) + '</b> lahan tersimpan, <b>' + esc(beranda.jumlah_pemeriksaan) + '</b> pemeriksaan kesesuaian.';
  if (terakhir) {
    kalimat = kalimat + ' Rekomendasi terakhir: <b>' + esc(terakhir.label) + '</b> untuk ' + esc(terakhir.tanaman) + ' di ' + esc(terakhir.lahan) + '.';
  }
  return kalimat;
}

function gambarLog(daftar) {
  if (daftar.length == 0) {
    return '<div class="kosong"><p>Belum ada pemeriksaan.</p></div>';
  }
  var baris = '';
  for (var i = 0; i < daftar.length; i++) {
    var d = daftar[i];
    var jenis = d.jenis == 'kesesuaian' ? 'Kesesuaian' : 'Waktu tanam';
    var hasil = d.jenis == 'kesesuaian' ?
      '<span class="badge ' + esc(d.kategori) + '">' + esc(d.kategori) + ' ' + esc(d.persen) + '%</span>' :
      '<span class="badge ' + esc(d.status) + '">' + esc(d.label) + '</span>';
    baris = baris + '<tr class="klik" tabindex="0" data-aksi="detail-log" data-jenis="' + esc(d.jenis) + '" data-id="' + esc(d.id) + '">' +
      '<td>' + esc(d.tanggal) + '</td><td>' + esc(d.lahan) + '</td><td>' + esc(d.tanaman) + '</td><td>' + jenis + '</td><td>' + hasil + '</td></tr>';
  }
  return '<div class="tabel-scroll"><table class="table"><thead><tr><th>Waktu</th><th>Lahan</th><th>Tanaman</th><th>Jenis</th><th>Hasil</th></tr></thead><tbody>' + baris + '</tbody></table></div>';
}

async function muatRiwayat() {
  if (!pengguna) {
    return;
  }
  try {
    var hasil = await Promise.all([kirim('GET', '/api/lahan'), kirim('GET', '/api/beranda'), kirim('GET', '/api/riwayat')]);
    var lahan = hasil[0];

    var kartu = '';
    for (var i = 0; i < lahan.length; i++) {
      kartu = kartu + kartuLahan(lahan[i]);
    }
    if (kartu == '') {
      kartu = '<div class="kosong"><p>Belum ada lahan tersimpan. Gambar lahan pertama Anda di peta, lalu simpan lahan.</p>' +
        '<div class="actions"><a class="btn-main" href="#peta">Gambar lahan</a></div></div>';
    }
    ambil('isiLahan').innerHTML = lahan.length > 0 ? '<div class="daftar-lahan">' + kartu + '</div>' : kartu;
    ambil('statPribadi').innerHTML = gambarStat(hasil[1]);
    ambil('isiLog').innerHTML = gambarLog(hasil[2]);
  } catch (error) {
    if (error.status !== 401) {
      tampilPesan(error.message, 'bad');
    }
  }
}

async function bukaLahanTersimpan(id) {
  tampilMemuat('Membuka lahan…');
  try {
    var data = await kirim('GET', '/api/lahan/' + id + '/hasil');
    sembunyiMemuat();
    bukaLahanDiPeta(data);
    geser('peta');
    setTimeout(function () { geser('hasil'); }, 900);
  } catch (error) {
    atasiError(error);
  }
}

async function gambarUlangLahan(id) {
  try {
    var data = await kirim('GET', '/api/lahan/' + id);
    PetaLahan.hapus(true);
    PetaLahan.keTitik(data.latitude, data.longitude, 15);
    S.lahanTarget = Number(id);
    geser('peta');
    tampilPesan('Lahan ini belum punya gambar batas. Gambar batasnya di peta, hasil baru akan menggantikan data lama.');
    PetaLahan.mulaiGambar();
    perbaruiTombolPeta();
  } catch (error) {
    atasiError(error);
  }
}

/* ---------- Modal ---------- */

function bukaModal(isi, sempit) {
  var kotak = ambil('modalIsi');
  kotak.className = 'modal-isi' + (sempit ? ' sempit' : '');
  kotak.innerHTML = isi;
  ambil('modal').hidden = false;
  document.body.style.overflow = 'hidden';
  jalankanBar(kotak);
}

function tutupModal() {
  ambil('modal').hidden = true;
  document.body.style.overflow = '';
}

async function bukaDetailLog(jenis, id) {
  tampilMemuat('Membuka detail…');
  try {
    var data = await kirim('GET', '/api/riwayat/' + jenis + '/' + id);
    sembunyiMemuat();
    var isi = '<button type="button" class="btn-small" data-aksi="tutup-modal">Tutup</button>';
    isi = isi + '<p class="muted" style="margin-bottom:12px">' + esc(data.nama_lahan) + ' · ' + esc(data.tanggal) + '</p>';
    if (jenis == 'kesesuaian') {
      isi = isi + kartuKesesuaian(data, 1, false);
    } else {
      isi = isi + kartuRekomendasi(data, null);
      if (data.hari && data.hari.length > 0) {
        isi = isi + '<div class="glass" style="margin-top:14px">' + barisCuaca(data.hari) + '</div>';
      }
    }
    bukaModal(isi, false);
  } catch (error) {
    atasiError(error);
  }
}

function bukaModalNama(id) {
  var nama = '';
  var kartu = document.querySelector('[data-aksi="ganti-nama"][data-id="' + id + '"]');
  if (S.hasil && S.hasil.lahan && String(S.hasil.lahan.id) == String(id)) {
    nama = S.hasil.lahan.nama_lahan;
  } else if (kartu) {
    var judul = kartu.closest('.kartu-lahan');
    if (judul) {
      nama = judul.querySelector('h3').textContent;
    }
  }
  bukaModal('<h3>Ganti nama lahan</h3>' +
    '<form id="formNama" data-id="' + esc(id) + '"><label for="namaBaru">Nama lahan</label>' +
    '<input id="namaBaru" type="text" maxlength="100" required value="' + esc(nama) + '">' +
    '<div class="actions"><button class="btn-main" type="submit" style="margin:0">Simpan</button>' +
    '<button type="button" class="btn-small" data-aksi="tutup-modal">Batal</button></div></form>', true);
  setTimeout(function () { ambil('namaBaru').focus(); }, 50);
}

async function simpanNama(kejadian) {
  kejadian.preventDefault();
  var id = kejadian.target.getAttribute('data-id');
  try {
    var data = await kirim('PUT', '/api/lahan/' + id, { nama_lahan: ambil('namaBaru').value.trim() });
    tutupModal();
    tampilPesan('Nama lahan diperbarui.');
    if (S.hasil && S.hasil.lahan && String(S.hasil.lahan.id) == String(id)) {
      S.hasil.lahan.nama_lahan = data.nama_lahan;
      ambil('ringkasLahan').innerHTML = renderRingkasan(S.hasil);
    }
    muatRiwayat();
  } catch (error) {
    tampilPesan(error.message, 'bad');
  }
}

function bukaModalHapus(id) {
  bukaModal('<h3>Hapus lahan ini?</h3><p class="muted">Lahan beserta seluruh riwayat analisisnya akan dihapus dan tidak bisa dikembalikan.</p>' +
    '<div class="actions"><button type="button" class="btn-main" style="margin:0;background:var(--n)" data-aksi="konfirmasi-hapus" data-id="' + esc(id) + '">Ya, hapus</button>' +
    '<button type="button" class="btn-small" data-aksi="tutup-modal">Batal</button></div>', true);
}

async function hapusLahan(id) {
  if (sedangHapus) {
    return;
  }

  sedangHapus = true;

  var tombol = document.querySelector('[data-aksi="konfirmasi-hapus"]');

  if (tombol) {
    tombol.disabled = true;
    tombol.textContent = 'Menghapus...';
  }

  try {
    await kirim('DELETE', '/api/lahan/' + id);

    tutupModal();
    tampilPesan('Lahan berhasil dihapus.');

    if (S.lahanId !== null && String(S.lahanId) == String(id)) {
      PetaLahan.hapus(false);
    }

    muatRiwayat();

  } catch (error) {
    tampilPesan(error.message, 'bad');
  } finally {
    sedangHapus = false;
  }
}

async function bukaProfil() {
  try {
    var p = await kirim('GET', '/api/profil');
    bukaModal('<button type="button" class="btn-small" data-aksi="tutup-modal">Tutup</button><h3>Profil</h3>' +
      '<p class="muted">Bergabung sejak ' + esc(p.bergabung) + '</p>' +
      '<form id="formProfil"><label for="profNama">Nama</label><input id="profNama" required maxlength="100" value="' + esc(p.name) + '">' +
      '<label for="profEmail">Email</label><input id="profEmail" type="email" required value="' + esc(p.email) + '">' +
      '<button class="btn-main" type="submit">Simpan profil</button></form>' +
      '<hr style="border:0;border-top:1px solid rgba(23,23,23,.1);margin:1.5rem 0 .5rem">' +
      '<h3>Ganti kata sandi</h3>' +
      '<form id="formSandi"><label for="sandiLama">Kata sandi lama</label><input id="sandiLama" type="password" required autocomplete="current-password">' +
      '<label for="sandiBaru">Kata sandi baru (minimal 8 karakter)</label><input id="sandiBaru" type="password" required minlength="8" autocomplete="new-password">' +
      '<label for="sandiUlang">Ulangi kata sandi baru</label><input id="sandiUlang" type="password" required autocomplete="new-password">' +
      '<button class="btn-main" type="submit">Ganti kata sandi</button></form>', true);
  } catch (error) {
    atasiError(error);
  }
}

async function simpanProfil(kejadian) {
  kejadian.preventDefault();
  try {
    var data = await kirim('PUT', '/api/profil', { name: ambil('profNama').value, email: ambil('profEmail').value });
    tampilPesan(data.pesan);
    var nama = ambil('profNama').value;
    var tampil = document.querySelector('.akun-nama');
    if (tampil) {
      tampil.textContent = nama;
    }
    var avatar = document.querySelector('.avatar');
    if (avatar) {
      avatar.textContent = nama.charAt(0).toUpperCase();
    }
  } catch (error) {
    tampilPesan(error.message, 'bad');
  }
}

async function gantiSandi(kejadian) {
  kejadian.preventDefault();
  try {
    var data = await kirim('PUT', '/api/profil/sandi', {
      sandi_lama: ambil('sandiLama').value,
      sandi_baru: ambil('sandiBaru').value,
      sandi_baru_confirmation: ambil('sandiUlang').value
    });
    ambil('formSandi').reset();
    tampilPesan(data.pesan + ' Anda perlu masuk lagi di perangkat lain.');
  } catch (error) {
    tampilPesan(error.message, 'bad');
  }
}

/* ---------- Pemasangan ---------- */

function pindahTab(nama) {
  S.tab = nama;
  var tombol = document.querySelectorAll('#tabRiwayat .tab');
  for (var i = 0; i < tombol.length; i++) {
    tombol[i].classList.toggle('aktif', tombol[i].getAttribute('data-tab') == nama);
  }
  ambil('isiLahan').hidden = nama != 'lahan';
  ambil('isiLog').hidden = nama != 'log';
}

function layarPenuh() {
  var kartu = ambil('kartuPeta');
  var nyala = kartu.classList.toggle('layar-penuh');
  document.body.classList.toggle('map-fullscreen', nyala);
  document.body.style.overflow = nyala ? 'hidden' : '';
  PetaLahan.perbaruiUkuran();
}

function pasangPeta() {
  PetaLahan.buat('petaEl');
  PetaLahan.atur({
    selesai: saatSelesaiGambar,
    berubah: saatBentukBerubah,
    hapus: saatHapusGambar,
    mulai: perbaruiTombolPeta,
    kursor: function (lat, lng, zoom) {
      ambil('koordinatKursor').textContent = lat.toFixed(5) + ', ' + lng.toFixed(5) + '   zoom ' + zoom;
    }
  });

  ambil('btnGambar').addEventListener('click', function () {
    if (PetaLahan.sedangMenggambar()) {
      PetaLahan.batalGambar();
    } else {
      S.lahanId = null;
      S.lahanTarget = null;
      PetaLahan.mulaiGambar();
      S.bentuk = null;
      S.hasil = null;
      ambil('hasil').hidden = true;
      perbaruiLuas(null);
      ambil('petunjuk').hidden = false;
    }
    perbaruiTombolPeta();
  });

  ambil('btnHapus').addEventListener('click', function () {
    PetaLahan.hapus(false);
  });

  ambil('btnUbahBentuk').addEventListener('click', function () {
    S.mengedit = !S.mengedit;
    if (S.mengedit) {
      PetaLahan.bukaEdit();
    } else {
      PetaLahan.tutupEdit();
    }
    perbaruiTombolPeta();
  });

  ambil('btnLokasi').addEventListener('click', function () {
    PetaLahan.lokasiSaya(function () {}, function (pesan) { tampilPesan(pesan, 'bad'); });
  });

  function pilihLapis(mode) {
    PetaLahan.setMode(mode);
    ambil('btnSatelit').classList.toggle('aktif', mode == 'satelit');
    ambil('btnPeta').classList.toggle('aktif', mode == 'peta');
    ambil('btnSatelit').setAttribute('aria-pressed', mode == 'satelit' ? 'true' : 'false');
    ambil('btnPeta').setAttribute('aria-pressed', mode == 'peta' ? 'true' : 'false');
    ambil('kartuPeta').setAttribute('data-basemap', mode);
  }
  ambil('btnSatelit').addEventListener('click', function () { pilihLapis('satelit'); });
  ambil('btnPeta').addEventListener('click', function () { pilihLapis('peta'); });
  ambil('btnLayar').addEventListener('click', layarPenuh);

  ambil('tombolCari').addEventListener('click', cariLokasi);
  ambil('cariLokasi').addEventListener('keydown', function (kejadian) {
    if (kejadian.key == 'Enter') {
      kejadian.preventDefault();
      cariLokasi();
    }
  });
  ambil('hasilCari').addEventListener('click', function (kejadian) {
    var item = kejadian.target.closest('li');
    if (item) {
      pilihHasilCari(item);
    }
  });
  ambil('hasilCari').addEventListener('keydown', function (kejadian) {
    if (kejadian.key == 'Enter') {
      var item = kejadian.target.closest('li');
      if (item) {
        pilihHasilCari(item);
      }
    }
  });
  perbaruiTombolPeta();
}

/* ---------- Tampilan: navbar melayang, scroll spy, muncul saat digulir, hitung naik, FAQ ---------- */

function kurangGerak() {
  return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function pasangTampilan() {
  var header = ambil('nav');
  var kepala = ambil('kepala');
  var burger = ambil('navBurger');
  var tautanSpy = document.querySelectorAll('[data-spy]');
  var kunci = null;

  function perbaruiHeader() {
    var buka = kepala.classList.contains('menu-buka');
    header.classList.toggle('melayang', window.scrollY > 12 || buka);
  }

  function setAktif(id) {
    for (var i = 0; i < tautanSpy.length; i++) {
      var aktif = tautanSpy[i].getAttribute('data-spy') == id;
      tautanSpy[i].classList.toggle('aktif', aktif);
      if (aktif) {
        tautanSpy[i].setAttribute('aria-current', 'page');
      } else {
        tautanSpy[i].removeAttribute('aria-current');
      }
    }
  }

  function hitungAktif() {
    if (kunci) {
      return;
    }
    var daftar = ['beranda', 'riwayat', 'tanaman', 'faq'];
    var garis = window.innerHeight * 0.35;
    var terpilih = 'beranda';
    for (var i = 0; i < daftar.length; i++) {
      var el = document.getElementById(daftar[i]);
      if (el && el.getBoundingClientRect().top <= garis) {
        terpilih = daftar[i];
      }
    }
    // urutan di halaman: beranda, tanaman, (hasil), riwayat, faq
    var urut = ['beranda', 'tanaman', 'riwayat', 'faq'];
    var terbawah = 'beranda';
    for (var j = 0; j < urut.length; j++) {
      var e2 = document.getElementById(urut[j]);
      if (e2 && e2.getBoundingClientRect().top <= garis) {
        terbawah = urut[j];
      }
    }
    setAktif(terbawah || terpilih);
  }

  var rafId = 0;
  function jadwalkan() {
    if (!rafId) {
      rafId = window.requestAnimationFrame(function () {
        rafId = 0;
        perbaruiHeader();
        hitungAktif();
      });
    }
  }
  window.addEventListener('scroll', jadwalkan, { passive: true });
  window.addEventListener('resize', jadwalkan);
  ['wheel', 'touchstart', 'keydown'].forEach(function (nama) {
    window.addEventListener(nama, function () { kunci = null; }, { passive: true });
  });
  for (var t = 0; t < tautanSpy.length; t++) {
    tautanSpy[t].addEventListener('click', function (kejadian) {
      kunci = kejadian.currentTarget.getAttribute('data-spy');
      setAktif(kunci);
      kepala.classList.remove('menu-buka');
      burger.setAttribute('aria-expanded', 'false');
      perbaruiHeader();
    });
  }
  burger.addEventListener('click', function () {
    var buka = kepala.classList.toggle('menu-buka');
    burger.setAttribute('aria-expanded', buka ? 'true' : 'false');
    burger.setAttribute('aria-label', buka ? 'Tutup menu' : 'Buka menu');
    perbaruiHeader();
  });
  perbaruiHeader();
  hitungAktif();

  // Tombol ajakan: gulir ke peta lalu mulai menggambar
  ambil('ctaGambar').addEventListener('click', function () {
    geser('peta');
    setTimeout(function () {
      if (!PetaLahan.sedangMenggambar()) {
        ambil('btnGambar').click();
      }
    }, 450);
  });
  ambil('ctaAkhir').addEventListener('click', function (kejadian) {
    kejadian.preventDefault();
    ambil('ctaGambar').click();
  });

  // Muncul pelan saat digulir (hanya sekali)
  var munculan = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window) || kurangGerak()) {
    for (var m = 0; m < munculan.length; m++) {
      munculan[m].setAttribute('data-in', 'true');
    }
  } else {
    var pengamat = new IntersectionObserver(function (daftar) {
      for (var i = 0; i < daftar.length; i++) {
        if (daftar[i].isIntersecting) {
          daftar[i].target.setAttribute('data-in', 'true');
          pengamat.unobserve(daftar[i].target);
        }
      }
    }, { threshold: 0.01, rootMargin: '0px 0px 8% 0px' });
    for (var n = 0; n < munculan.length; n++) {
      pengamat.observe(munculan[n]);
    }
  }

  // FAQ: satu kartu terbuka dalam satu waktu
  var tanya = document.querySelectorAll('.faq-tanya');
  for (var q = 0; q < tanya.length; q++) {
    tanya[q].addEventListener('click', function (kejadian) {
      var tombol = kejadian.currentTarget;
      var kartu = tombol.closest('.faq-kartu');
      var buka = !kartu.classList.contains('buka');
      var semua = document.querySelectorAll('.faq-kartu');
      for (var k = 0; k < semua.length; k++) {
        semua[k].classList.remove('buka');
        semua[k].querySelector('.faq-tanya').setAttribute('aria-expanded', 'false');
      }
      if (buka) {
        kartu.classList.add('buka');
        tombol.setAttribute('aria-expanded', 'true');
      }
    });
  }
}

function pasangUmum() {
  pasangTampilan();

  var tombolAkun = ambil('akunTombol');
  if (tombolAkun) {
    tombolAkun.addEventListener('click', function () {
      var menu = ambil('akunMenu');
      menu.hidden = !menu.hidden;
      tombolAkun.setAttribute('aria-expanded', menu.hidden ? 'false' : 'true');
    });
  }

  document.addEventListener('click', function (kejadian) {
    var menu = ambil('akunMenu');
    if (menu && !menu.hidden && !kejadian.target.closest('#akun')) {
      menu.hidden = true;
    }
    var hasilCari = ambil('hasilCari');
    if (!hasilCari.hidden && !kejadian.target.closest('.cari')) {
      hasilCari.hidden = true;
    }

    var tombol = kejadian.target.closest('[data-aksi]');
    if (tombol) {
      var aksi = tombol.getAttribute('data-aksi');
      var id = tombol.getAttribute('data-id');
      if (aksi == 'simpan-lahan') {
        simpanLahan();
      } else if (aksi == 'profil') {
        if (menu) {
          menu.hidden = true;
        }
        bukaProfil();
      } else if (aksi == 'tutup-modal') {
        tutupModal();
      } else if (aksi == 'buka-lahan') {
        bukaLahanTersimpan(id);
      } else if (aksi == 'gambar-ulang') {
        gambarUlangLahan(id);
      } else if (aksi == 'ganti-nama') {
        bukaModalNama(id);
      } else if (aksi == 'hapus-lahan') {
        bukaModalHapus(id);
      } else if (aksi == 'konfirmasi-hapus') {
        hapusLahan(id);
      } else if (aksi == 'detail-log') {
        bukaDetailLog(tombol.getAttribute('data-jenis'), id);
      }
      return;
    }

    if (kejadian.target.id == 'btnHitungUlang') {
      analisis();
    }
    if (kejadian.target == ambil('modal')) {
      tutupModal();
    }
    var tab = kejadian.target.closest('#tabRiwayat .tab');
    if (tab) {
      pindahTab(tab.getAttribute('data-tab'));
    }
  });

  document.addEventListener('keydown', function (kejadian) {
    if (kejadian.key == 'Escape') {
      if (!ambil('modal').hidden) {
        tutupModal();
      } else if (ambil('kartuPeta').classList.contains('layar-penuh')) {
        layarPenuh();
      } else if (PetaLahan.sedangMenggambar()) {
        PetaLahan.batalGambar();
        perbaruiTombolPeta();
      }
    }
    if (kejadian.key == 'Enter' && kejadian.target.matches && kejadian.target.matches('tr.klik')) {
      kejadian.target.click();
    }
  });

  document.addEventListener('submit', function (kejadian) {
    var id = kejadian.target.id;
    if (id == 'formNama') {
      simpanNama(kejadian);
    } else if (id == 'formProfil') {
      simpanProfil(kejadian);
    } else if (id == 'formSandi') {
      gantiSandi(kejadian);
    }
  });
}

document.addEventListener('DOMContentLoaded', function () {
  pasangUmum();
  pasangPeta();
  muatRiwayat();
  if (!KONFIG.tamuBolehAnalisis && !pengguna) {
    ambil('catatanPeta').innerHTML = 'Masuk dulu untuk menganalisis lahan. <a href="/login">Masuk</a> atau <a href="/daftar">daftar</a>.';
  }
});
