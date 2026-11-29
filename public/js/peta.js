/* Peta gambar lahan: Leaflet + Leaflet-Geoman.
   Pengguna menggambar poligon; luas dihitung dengan rumus bola (sama dengan hitungan di server). */
var PetaLahan = (function () {
  var JARI_JARI_BUMI = 6378137;
  var peta = null;
  var lapisDasar = null;
  var lapisLabel = null;
  var lapisLahan = null;
  var modeGambar = false;
  var panggilan = { selesai: null, berubah: null, hapus: null, mulai: null, kursor: null };

  // Sabang sampai Merauke, Miangas sampai Pulau Rote
  var BATAS_INDONESIA = [[-11.2, 94.8], [6.3, 141.2]];
  var WARNA_PATOK = '#E63A6E';
  var gayaLahan = { color: WARNA_PATOK, weight: 3, fillColor: WARNA_PATOK, fillOpacity: 0.2 };

  function hitungLuasM2(titik) {
    // titik: [[lat, lng], ...]
    var jumlah = titik.length;
    if (jumlah < 3) {
      return 0;
    }
    var total = 0;
    for (var i = 0; i < jumlah; i++) {
      var a = titik[i];
      var b = titik[(i + 1) % jumlah];
      total += (b[1] - a[1]) * Math.PI / 180 * (2 + Math.sin(a[0] * Math.PI / 180) + Math.sin(b[0] * Math.PI / 180));
    }
    return Math.abs(total * JARI_JARI_BUMI * JARI_JARI_BUMI / 2);
  }

  function titikDariLapisan(lapisan) {
    var cincin = lapisan.getLatLngs();
    if (cincin.length > 0 && Array.isArray(cincin[0])) {
      cincin = cincin[0];
    }
    var hasil = [];
    for (var i = 0; i < cincin.length; i++) {
      hasil.push([cincin[i].lat, cincin[i].lng]);
    }
    return hasil;
  }

  function geojsonDariTitik(titik) {
    var koordinat = [];
    for (var i = 0; i < titik.length; i++) {
      koordinat.push([Number(titik[i][1].toFixed(7)), Number(titik[i][0].toFixed(7))]);
    }
    koordinat.push(koordinat[0]);
    return { type: 'Polygon', coordinates: [koordinat] };
  }

  function bacaLapisan() {
    if (lapisLahan === null) {
      return null;
    }
    var titik = titikDariLapisan(lapisLahan);
    if (titik.length < 3) {
      return null;
    }
    var m2 = hitungLuasM2(titik);
    return { poligon: geojsonDariTitik(titik), luasM2: m2, luasHa: m2 / 10000, titik: titik };
  }

  function pasangLapisan(lapisan) {
    if (lapisLahan !== null) {
      peta.removeLayer(lapisLahan);
    }
    lapisLahan = lapisan;
    lapisLahan.on('pm:edit', function () {
      if (panggilan.berubah) {
        panggilan.berubah(bacaLapisan());
      }
    });
    lapisLahan.on('pm:dragend', function () {
      if (panggilan.berubah) {
        panggilan.berubah(bacaLapisan());
      }
    });
  }

  function atur(opsi) {
    panggilan.selesai = opsi.selesai || null;
    panggilan.berubah = opsi.berubah || null;
    panggilan.hapus = opsi.hapus || null;
    panggilan.mulai = opsi.mulai || null;
    panggilan.kursor = opsi.kursor || null;
  }

  function buat(idElemen) {
    peta = L.map(idElemen, { zoomControl: true, zoomSnap: 0.5, maxZoom: 20, worldCopyJump: true });
    peta.fitBounds(BATAS_INDONESIA);
    peta.zoomControl.setPosition('bottomleft');
    L.control.scale({ imperial: false, position: 'bottomleft', maxWidth: 120 }).addTo(peta);
    peta.on('mousemove', function (kejadian) {
      if (panggilan.kursor) {
        panggilan.kursor(kejadian.latlng.lat, kejadian.latlng.lng, peta.getZoom());
      }
    });

    setMode('satelit');

    try {
      peta.pm.setLang('id');
    } catch (error) {
      // bahasa Indonesia tidak ada: pakai bawaan
    }
    peta.pm.setGlobalOptions({
      allowSelfIntersection: false,
      snappable: false,
      pathOptions: gayaLahan,
      templineStyle: { color: WARNA_PATOK, weight: 3 },
      hintlineStyle: { color: WARNA_PATOK, weight: 3, dashArray: [6, 6] },
      markerStyle: { draggable: true }
    });

    peta.on('pm:create', function (kejadian) {
      if (kejadian.shape !== 'Polygon') {
        return;
      }
      modeGambar = false;
      var lapisan = kejadian.layer;
      pasangLapisan(lapisan);
      lapisan.setStyle(gayaLahan);
      lapisan.pm.enable({ allowSelfIntersection: false, snappable: false });
      document.getElementById(idElemen).classList.remove('sedang-menggambar');
      if (panggilan.selesai) {
        panggilan.selesai(bacaLapisan());
      }
    });

    peta.on('pm:drawend', function () {
      modeGambar = false;
      document.getElementById(idElemen).classList.remove('sedang-menggambar');
      if (panggilan.hapus === null) {
        return;
      }
    });

    return peta;
  }

  function setMode(mode) {
    if (lapisDasar !== null) {
      peta.removeLayer(lapisDasar);
    }
    if (lapisLabel !== null) {
      peta.removeLayer(lapisLabel);
      lapisLabel = null;
    }
    if (mode === 'satelit') {
      lapisDasar = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxNativeZoom: 18, maxZoom: 20, attribution: 'Tiles &copy; Esri, Maxar, Earthstar Geographics'
      });
      lapisLabel = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
        maxNativeZoom: 18, maxZoom: 20, opacity: 0.9
      });
    } else {
      lapisDasar = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxNativeZoom: 19, maxZoom: 20, attribution: '&copy; kontributor OpenStreetMap'
      });
    }
    lapisDasar.addTo(peta);
    lapisDasar.bringToBack();
    if (lapisLabel !== null) {
      lapisLabel.addTo(peta);
    }
  }

  function mulaiGambar() {
    if (lapisLahan !== null) {
      hapus(true);
    }
    modeGambar = true;
    document.getElementById(peta.getContainer().id).classList.add('sedang-menggambar');
    peta.pm.enableDraw('Polygon', {
      allowSelfIntersection: false,
      snappable: false,
      finishOn: null,
      pathOptions: gayaLahan,
      templineStyle: { color: WARNA_PATOK, weight: 3 },
      hintlineStyle: { color: WARNA_PATOK, weight: 3, dashArray: [6, 6] }
    });
    if (panggilan.mulai) {
      panggilan.mulai();
    }
  }

  function batalGambar() {
    if (modeGambar) {
      peta.pm.disableDraw();
      modeGambar = false;
      peta.getContainer().classList.remove('sedang-menggambar');
    }
  }

  function sedangMenggambar() {
    return modeGambar;
  }

  function hapus(diam) {
    batalGambar();
    if (lapisLahan !== null) {
      peta.removeLayer(lapisLahan);
      lapisLahan = null;
    }
    if (!diam && panggilan.hapus) {
      panggilan.hapus();
    }
  }

  function bukaEdit() {
    if (lapisLahan !== null) {
      lapisLahan.pm.enable({ allowSelfIntersection: false, snappable: false });
    }
  }

  function tutupEdit() {
    if (lapisLahan !== null) {
      lapisLahan.pm.disable();
    }
  }

  function tampilkanPoligon(geojson, bisaDiedit) {
    batalGambar();
    var koordinat = geojson.coordinates[0];
    var titik = [];
    for (var i = 0; i < koordinat.length - 1; i++) {
      titik.push([koordinat[i][1], koordinat[i][0]]);
    }
    var lapisan = L.polygon(titik, gayaLahan);
    lapisan.addTo(peta);
    pasangLapisan(lapisan);
    if (bisaDiedit) {
      bukaEdit();
    }
    peta.fitBounds(lapisan.getBounds(), { padding: [60, 60], maxZoom: 18 });
    return bacaLapisan();
  }

  function adaGambar() {
    return lapisLahan !== null;
  }

  function lokasiSaya(berhasil, gagal) {
    if (!navigator.geolocation) {
      gagal('Peramban Anda tidak mendukung penentuan lokasi.');
      return;
    }
    navigator.geolocation.getCurrentPosition(function (posisi) {
      peta.flyTo([posisi.coords.latitude, posisi.coords.longitude], 17, { duration: 1.2 });
      berhasil();
    }, function () {
      gagal('Lokasi tidak bisa diambil. Periksa izin lokasi di peramban Anda.');
    }, { enableHighAccuracy: true, timeout: 10000 });
  }

  function keTempat(batas) {
    if (batas && batas.length == 4) {
      peta.fitBounds([[batas[0], batas[2]], [batas[1], batas[3]]], { maxZoom: 17 });
    }
  }

  function keTitik(lat, lng, zoom) {
    peta.flyTo([lat, lng], zoom || 16, { duration: 1.2 });
  }

  async function cariTempat(kata) {
    var alamat = 'https://nominatim.openstreetmap.org/search?format=jsonv2&limit=6&accept-language=id&q=' + encodeURIComponent(kata);
    var respon = await fetch(alamat, { headers: { 'Accept': 'application/json' } });
    if (!respon.ok) {
      throw new Error('Pencarian lokasi sedang tidak tersedia.');
    }
    return await respon.json();
  }

  async function namaTempat(lat, lng) {
    try {
      var alamat = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=14&accept-language=id&lat=' + lat + '&lon=' + lng;
      var respon = await fetch(alamat, { headers: { 'Accept': 'application/json' } });
      if (!respon.ok) {
        return null;
      }
      var data = await respon.json();
      if (!data || !data.address) {
        return data && data.display_name ? data.display_name : null;
      }
      var a = data.address;
      var bagian = [a.village || a.suburb || a.hamlet || a.town || a.city_district, a.county || a.city || a.municipality, a.state];
      var bersih = [];
      for (var i = 0; i < bagian.length; i++) {
        if (bagian[i]) {
          bersih.push(bagian[i]);
        }
      }
      return bersih.length > 0 ? bersih.join(', ') : (data.display_name || null);
    } catch (error) {
      return null;
    }
  }

  function perbaruiUkuran() {
    if (peta) {
      setTimeout(function () { peta.invalidateSize(); }, 80);
    }
  }

  return {
    buat: buat,
    atur: atur,
    setMode: setMode,
    mulaiGambar: mulaiGambar,
    batalGambar: batalGambar,
    sedangMenggambar: sedangMenggambar,
    hapus: hapus,
    bukaEdit: bukaEdit,
    tutupEdit: tutupEdit,
    tampilkanPoligon: tampilkanPoligon,
    bacaLapisan: bacaLapisan,
    adaGambar: adaGambar,
    lokasiSaya: lokasiSaya,
    keTempat: keTempat,
    keTitik: keTitik,
    cariTempat: cariTempat,
    namaTempat: namaTempat,
    perbaruiUkuran: perbaruiUkuran,
    hitungLuasM2: hitungLuasM2
  };
})();
