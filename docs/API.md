# Dokumentasi API PLANTion

API ini dipakai oleh halaman utama PLANTion (peta gambar lahan, hasil analisis, riwayat, profil) dan bisa dipanggil sendiri dari Postman, `curl`, atau aplikasi lain. Semua jawaban berupa JSON.

## Ringkasan

| Hal | Keterangan |
|---|---|
| Base URL | `http://127.0.0.1:8000` (saat `php artisan serve`) |
| Format | `Content-Type: application/json`, kirim juga `Accept: application/json` |
| Autentikasi | **Sesi + cookie** (bukan token). Masuk lewat `POST /login`, lalu cookie `plantion_session` dikirim otomatis |
| Perlindungan CSRF | Semua `POST`/`PUT`/`DELETE` wajib menyertakan header `X-CSRF-TOKEN` (atau field `_token`) |
| Batas waktu sesi | 30 menit tanpa aktivitas. Bila "Ingat saya" dicentang, cookie `plantion_remember` memulihkan sesi (30 hari) |
| Zona waktu | `Asia/Jakarta` |

### Cara memanggil dari `curl`

```bash
# 1. Ambil halaman login untuk mendapat cookie sesi dan token CSRF
curl -s -c jar.txt http://127.0.0.1:8000/login -o login.html
TOKEN=$(grep -o 'name="_token" value="[^"]*"' login.html | head -1 | sed 's/.*value="//;s/"//')

# 2. Masuk (akun contoh dari seeder: petani@plantion.test / password123)
curl -s -b jar.txt -c jar.txt -X POST http://127.0.0.1:8000/login \
  -d "_token=$TOKEN" -d "email=petani@plantion.test" -d "password=password123"

# 3. Panggil API. Untuk POST/PUT/DELETE kirim token CSRF terbaru
curl -s -b jar.txt http://127.0.0.1:8000/api/lahan -H "Accept: application/json"
```

> Di Postman: panggil `GET /login`, salin nilai cookie `XSRF-TOKEN` atau meta `csrf-token` ke header `X-CSRF-TOKEN`, lalu `POST /login`. Cookie tersimpan otomatis.

### Format kesalahan

| Kode | Arti | Contoh isi |
|---|---|---|
| `401` | Belum masuk atau sesi berakhir | `{"pesan": "Silakan masuk terlebih dahulu."}` |
| `403` | Bukan admin | halaman/JSON "Forbidden" |
| `404` | Data tidak ada atau milik pengguna lain | `{"pesan": "Lahan tidak ditemukan."}` |
| `419` | Token CSRF hilang atau kedaluwarsa | muat ulang halaman |
| `422` | Data tidak valid | `{"message": "...", "errors": {"nama_lahan": ["Nama lahan wajib diisi."]}}` atau `{"pesan": "Garis batas lahan tidak boleh saling bersilangan."}` |
| `429` | Terlalu banyak permintaan (rate limit) | |
| `503` | Layanan data iklim/cuaca (Open-Meteo) sedang tidak tersedia | `{"pesan": "Data cuaca sedang tidak tersedia..."}` |

---

## Format bentuk lahan (GeoJSON)

Batas lahan dikirim sebagai **GeoJSON `Polygon`**. Urutan koordinat adalah **`[longitude, latitude]`**. Titik pertama dan terakhir boleh sama (otomatis ditutup).

```json
{
  "type": "Polygon",
  "coordinates": [[
    [107.5601, -7.1802],
    [107.5622, -7.1802],
    [107.5622, -7.1823],
    [107.5601, -7.1823],
    [107.5601, -7.1802]
  ]]
}
```

Aturan yang dicek server: minimal 3 sudut dan maksimal 500 sudut, garis tidak boleh saling bersilangan, luas antara **0,01 ha** dan **100.000 ha**. Server menghitung sendiri **luas (hektare)** dan **titik tengah** dari bentuk ini (rumus luas permukaan bola), sehingga klien tidak perlu mengirim luas, latitude, atau longitude.

---

## 1. Analisis lahan (inti aplikasi)

### `POST /api/analisis` — analisis tanpa menyimpan

Boleh dipakai pengunjung yang belum masuk (bisa dimatikan dengan `PLANTION_TAMU_BOLEH_ANALISIS=false` di `.env`; bila dimatikan, tamu mendapat `401`). Batas 30 permintaan per menit.

**Body**

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `poligon` | GeoJSON Polygon | ya | Bentuk lahan |
| `ph_tanah` | angka 0–14 | tidak | Bila diisi, pH ikut dinilai |

**Jawaban `200`**

```json
{
  "lahan": {
    "luas": 1.34,
    "latitude": -7.18125,
    "longitude": 107.56115,
    "elevasi": 1423,
    "ph_tanah": null,
    "poligon": { "type": "Polygon", "coordinates": [[...]] }
  },
  "iklim": { "suhu_rata": 19.8, "hujan_tahunan": 2310.4, "elevasi": 1423 },
  "kesesuaian": [
    {
      "tanaman_id": 2,
      "tanaman": "Teh",
      "slug": "teh",
      "persen": 100,
      "kategori": "S1",
      "label": "Sangat Sesuai",
      "faktor": [
        { "nama": "Suhu rata-rata", "nilai": 19.8, "satuan": "°C", "rentang": "13 - 25", "sesuai": true }
      ],
      "faktor_sesuai": ["Suhu rata-rata", "Curah hujan tahunan", "Ketinggian"],
      "faktor_pembatas": [],
      "pembatas_mutlak": false,
      "penjelasan": "Lahan Anda sangat sesuai untuk Teh. ...",
      "ai_penjelasan": null
    }
  ],
  "rekomendasi": [
    {
      "tanaman_id": 2,
      "tanaman": "Teh",
      "slug": "teh",
      "skor": 3,
      "status": "hijau",
      "label": "Disarankan Menanam",
      "override": null,
      "faktor": [
        { "nama": "Suhu", "sesuai": true, "hari_sesuai": 7, "total_hari": 7, "syarat": "13 - 25 °C" }
      ],
      "saat_ini": { "suhu": 21.3, "hujan": 0, "cuaca": "Berawan" },
      "penjelasan": "Cuaca 7 hari ke depan cocok untuk menanam Teh. ...",
      "ai_penjelasan": null
    }
  ],
  "prakiraan": {
    "saat_ini": { "suhu": 21.3, "hujan": 0, "cuaca": "Berawan" },
    "hari": [
      { "tanggal": "2026-11-16", "suhu_min": 15.1, "suhu_max": 24.3, "hujan": 2.1, "peluang": 40, "kode": 3, "cuaca": "Berawan" }
    ]
  },
  "ai_tersedia": false,
  "tersimpan": false
}
```

`kesesuaian` sudah terurut dari persen tertinggi. `kategori`: `S1` ≥ 80%, `S2` ≥ 60%, `S3` ≥ 40%, `N` di bawahnya (atau melewati batas mutlak ketinggian, mis. mangrove di atas 10 mdpl). `status` waktu tanam: `hijau`, `kuning`, `merah`. `ai_penjelasan` terisi hanya jika `GEMINI_API_KEY` diatur.

### `POST /api/analisis/simpan` — analisis lalu simpan *(wajib masuk)*

Sama dengan di atas, tetapi lahan disimpan sebagai lahan baru beserta riwayat kesesuaian dan rekomendasinya. Elevasi diisi otomatis.

| Field | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `poligon` | GeoJSON Polygon | ya | |
| `ph_tanah` | angka 0–14 | tidak | |
| `nama_lahan` | teks ≤ 100 | tidak | Bila kosong: `Lahan <tanggal>` |
| `lokasi` | teks ≤ 200 | tidak | Bila kosong: koordinat titik tengah |

**Jawaban `201`**: sama dengan `/api/analisis`, dengan `tersimpan: true` dan `lahan` berisi data lahan tersimpan (`id`, `nama_lahan`, `lokasi`, `luas`, `latitude`, `longitude`, `elevasi`, `ph_tanah`, `poligon`, `tanggal`).

### `POST /api/lahan/{id}/analisis` — analisis ulang lahan tersimpan *(wajib masuk)*

Memakai bentuk yang tersimpan, atau bentuk baru bila `poligon` dikirim (luas, titik tengah, dan elevasi ikut diperbarui). `ph_tanah` yang dikirim menggantikan nilai lama; kirim `null` untuk mengosongkan. Setiap panggilan menambah riwayat pemeriksaan. Jawaban `200` berbentuk sama seperti di atas.

---

## 2. Lahan (CRUD) — *wajib masuk*

Pengguna hanya bisa mengakses lahan miliknya sendiri.

| Metode | Alamat | Fungsi |
|---|---|---|
| `GET` | `/api/lahan` | **Read** daftar lahan (terbaru dulu) + ringkasan hasil terbaik |
| `GET` | `/api/lahan/{id}` | **Read** satu lahan |
| `GET` | `/api/lahan/{id}/hasil` | Hasil analisis terakhir lahan (bentuk sama dengan `/api/analisis`) |
| `POST` | `/api/lahan` | **Create** lahan tanpa analisis |
| `PUT` | `/api/lahan/{id}` | **Update** sebagian atau seluruh data |
| `DELETE` | `/api/lahan/{id}` | **Delete** lahan beserta riwayatnya |
| `GET` | `/api/elevasi?lat=..&lon=..` | Ketinggian titik (mdpl), mis. `{"elevasi": 1423}` |

### `POST /api/lahan`

Dua cara membuat lahan:

```json
{ "nama_lahan": "Kebun Utara", "poligon": { "type": "Polygon", "coordinates": [[...]] }, "ph_tanah": 6.2 }
```

atau lahan berupa titik (gaya lama):

```json
{ "nama_lahan": "Kebun Titik", "luas": 2.5, "latitude": -7.18, "longitude": 107.56 }
```

| Field | Aturan |
|---|---|
| `nama_lahan` | wajib, ≤ 100 karakter |
| `lokasi` | opsional, ≤ 200 karakter |
| `ph_tanah` | opsional, 0–14 |
| `poligon` | GeoJSON Polygon. Bila ada, `luas` dan titik tengah dihitung otomatis |
| `luas`, `latitude`, `longitude` | wajib bila tidak ada `poligon` (`luas` 0,01–100.000 ha) |

**Jawaban `201`**

```json
{
  "id": 7, "nama_lahan": "Kebun Utara", "lokasi": "-7.18125, 107.56115",
  "luas": 1.34, "latitude": -7.18125, "longitude": 107.56115,
  "elevasi": 1423, "ph_tanah": 6.2, "poligon": { "type": "Polygon", "coordinates": [[...]] },
  "tanggal": "16 Nov 2026, 10:21"
}
```

### `PUT /api/lahan/{id}`

Semua field opsional, kirim hanya yang berubah. Mengganti `nama_lahan` ikut memperbarui nama di riwayat. Mengirim `poligon` baru memperbarui luas, titik tengah, dan elevasi.

```json
{ "nama_lahan": "Kebun Utara (baru)", "ph_tanah": 5.8 }
```

### `GET /api/lahan`

Setiap item memiliki tambahan `ringkasan` (atau `null` bila belum pernah dianalisis):

```json
{ "tanaman": "Teh", "persen": 100, "kategori": "S1", "jumlah_pemeriksaan": 3, "terakhir": "16 Nov 2026, 10:21" }
```

---

## 3. Tanaman

### `GET /api/tanaman` *(wajib masuk)*

```json
[{ "id": 1, "nama": "Kopi", "slug": "kopi", "deskripsi": "..." }]
```

Admin mengelola data tanaman (nama, rentang suhu/hujan/ketinggian/pH, dll.) lewat halaman `/admin`.

---

## 4. Pemeriksaan per tanaman (versi lama, tetap tersedia) — *wajib masuk*

Dipakai bila hanya ingin memeriksa satu lahan tersimpan terhadap satu tanaman.

| Metode | Alamat | Body | Keterangan |
|---|---|---|---|
| `POST` | `/api/kesesuaian` | `{"lahan_id": 7, "tanaman_id": 1}` atau `"tanaman_id": "semua"` | Hitung kesesuaian dan simpan ke riwayat |
| `POST` | `/api/rekomendasi` | `{"lahan_id": 7, "tanaman_id": 1}` | Hitung rekomendasi waktu tanam 7 hari dan simpan |

---

## 5. Riwayat — *wajib masuk*

| Metode | Alamat | Keterangan |
|---|---|---|
| `GET` | `/api/riwayat` | Gabungan 100 pemeriksaan kesesuaian dan 100 rekomendasi terbaru |
| `GET` | `/api/riwayat/kesesuaian/{id}` | Detail satu pemeriksaan kesesuaian |
| `GET` | `/api/riwayat/rekomendasi/{id}` | Detail satu rekomendasi (termasuk cuaca harian) |
| `GET` | `/api/beranda` | Ringkasan akun: jumlah lahan, jumlah pemeriksaan, rekomendasi terakhir, cuaca lahan pertama |

Contoh item `GET /api/riwayat`:

```json
{ "jenis": "kesesuaian", "id": 41, "tanggal": "16 Nov 2026, 10:21", "lahan": "Kebun Utara",
  "tanaman": "Teh", "persen": 100, "kategori": "S1", "status": null, "label": null }
```

---

## 6. Profil — *wajib masuk*

| Metode | Alamat | Body |
|---|---|---|
| `GET` | `/api/profil` | — |
| `PUT` | `/api/profil` | `{"name": "Budi", "email": "budi@contoh.id"}` |
| `PUT` | `/api/profil/sandi` | `{"sandi_lama": "...", "sandi_baru": "...", "sandi_baru_confirmation": "..."}` (minimal 8 karakter) |

Mengganti kata sandi menghapus semua cookie "ingat saya" milik pengguna di perangkat lain.

---

## 7. Autentikasi (halaman web, bukan JSON)

| Metode | Alamat | Body (form) | Keterangan |
|---|---|---|---|
| `POST` | `/daftar` | `name`, `email`, `password`, `password_confirmation` | Buat akun (peran `petani`) dan langsung masuk. Batas 10/menit |
| `POST` | `/login` | `email`, `password`, `remember` (opsional) | Masuk. Admin diarahkan ke `/admin`. Batas 10/menit |
| `POST` | `/keluar` | — | Keluar, sesi dan cookie ingat-saya dihapus |

---

## 8. Admin — *wajib masuk sebagai admin (selain itu `403`)*

Halaman `/admin` (statistik, pengguna, data tanaman, pemeriksaan, status API). Endpoint pendukung:

| Metode | Alamat | Fungsi |
|---|---|---|
| `GET` | `/admin/status-api` | JSON status layanan Gemini AI dan Open-Meteo |
| `PUT` | `/admin/pengguna/{id}/peran` | Ubah peran `petani`/`admin` |
| `DELETE` | `/admin/pengguna/{id}` | Hapus pengguna beserta lahannya |
| `POST` | `/admin/tanaman` | Tambah tanaman |
| `PUT` | `/admin/tanaman/{id}` | Ubah tanaman |
| `DELETE` | `/admin/tanaman/{id}` | Hapus tanaman |

---

## Sumber data dan penilaian

- **Ketinggian, iklim, prakiraan cuaca**: [Open-Meteo](https://open-meteo.com) (tanpa kunci API). Iklim dihitung dari data setahun terakhir pada titik tengah lahan.
- **Kesesuaian**: setiap faktor (suhu rata-rata, curah hujan tahunan, ketinggian, pH bila diisi) dibandingkan dengan rentang cocok tanaman. Persen = faktor sesuai ÷ faktor yang dinilai.
- **Waktu tanam**: prakiraan 7 hari dinilai pada faktor suhu, curah hujan, dan peluang hujan; sebuah faktor "aman" bila minimal 60% hari sesuai. Hujan lebat atau peluang hujan ≥ 80% pada 3 hari pertama otomatis menjadi **Tunda Menanam**.
- **Penjelasan AI** (opsional): Google Gemini, hanya menjelaskan hasil. Angka dan kategori selalu dihitung oleh sistem.
