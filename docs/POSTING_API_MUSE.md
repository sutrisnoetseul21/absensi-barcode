# Panduan Integrasi Posting API — SMPN 3 Kedungreja (untuk Muse)

Dokumen ini menjelaskan cara mengirim postingan otomatis (**berita**, **pengumuman**, dan **galeri**) dari layanan eksternal (Muse) ke website `https://smpn3kedungreja.sch.id`.

> **Catatan Keamanan:** Dokumen ini sengaja tidak mencantumkan token asli. Token hanya disimpan di file `.env` server dan dikirim melalui saluran aman terpisah.

---

## 1. Informasi Umum

| Parameter | Nilai |
| :--- | :--- |
| **Base URL** | `https://smpn3kedungreja.sch.id` |
| **Autentikasi** | Header `Authorization: Bearer <POSTING_API_TOKEN>` |
| **Content-Type** | `multipart/form-data` (wajib saat mengirim file gambar) |
| **Accept Header** | `Accept: application/json` |
| **Rate Limit** | Maksimal **30 request / menit** per IP |
| **Status Publikasi** | Langsung **published** (`is_published = true`, `published_at = now()`) |
| **Slug** | Dibuat otomatis & unik dari `title` (untuk `berita` dan `pengumuman`) |

---

## 2. Daftar Endpoint

| Method | Endpoint | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/api/posts/ping` | Cek konektivitas dan validitas Bearer token |
| `POST` | `/api/posts` | Membuat postingan baru (`berita`, `pengumuman`, atau `galeri`) |

---

## 3. Aturan Gambar & Kompresi Otomatis

- **Format diterima:** `jpg`, `jpeg`, `png`, `webp`.
- **Batas ukuran upload:** maksimal **10 MB** per gambar.
- **Jumlah gambar galeri:** maksimal **20 gambar** dalam satu request.
- **Kompresi otomatis di server:**
  - `berita` / `pengumuman`: lebar maksimal **800 px** (folder `storage/web-artikel/`).
  - `galeri`: lebar maksimal **1200 px** (folder `storage/web-galeri/`).
  - Semua gambar dikonversi ke **JPEG** mulai kualitas **80**. Jika hasil masih >= 1 MB, kualitas diturunkan bertahap (**70 → 60 → 50**); jika di kualitas 50 masih >= 1 MB, dimensi dikecilkan bertahap hingga ukuran akhir **di bawah 1 MB**.

---

## 4. Spesifikasi Request per `type`

### A. `type = berita`
Menyimpan ke tabel `web_artikels` dengan `tipe = berita`.

| Field | Wajib? | Tipe | Keterangan |
| :--- | :---: | :--- | :--- |
| `type` | Ya | string | Isi `berita` |
| `title` | Ya | string | Judul berita (maks 255 karakter) |
| `content` atau `caption` | Ya (salah satu) | string | Isi berita. Teks polos dengan baris baru (`\n`) otomatis diformat ke paragraf HTML; HTML juga diterima. |
| `image` | Tidak | file | Thumbnail berita (maks 10 MB) |
| `meta_description` | Tidak | string | Ringkasan SEO maks 160 karakter (otomatis diambil dari isi jika kosong) |

### B. `type = pengumuman`
Menyimpan ke tabel `web_artikels` dengan `tipe = pengumuman`.

| Field | Wajib? | Tipe | Keterangan |
| :--- | :---: | :--- | :--- |
| `type` | Ya | string | Isi `pengumuman` |
| `title` | Ya | string | Judul pengumuman (maks 255 karakter) |
| `content` atau `caption` | Ya (salah satu) | string | Isi pengumuman |
| `image` | Tidak | file | Gambar/poster pengumuman (maks 10 MB) |
| `meta_description` | Tidak | string | Ringkasan SEO maks 160 karakter (opsional) |

> **Catatan URL Pengumuman:** Di website `smpn3kedungreja.sch.id`, daftar pengumuman tampil di `/pengumuman`, sedangkan halaman detail berita maupun pengumuman sama-sama menggunakan pola `/berita/{slug}`. URL yang dikembalikan API pada field `url` dapat langsung dibuka di browser.

### C. `type = galeri`
Menyimpan ke tabel `web_galeris` (1 gambar = 1 baris foto galeri).

| Field | Wajib? | Tipe | Keterangan |
| :--- | :---: | :--- | :--- |
| `type` | Ya | string | Isi `galeri` |
| `title` | Ya | string | Judul kegiatan/foto (maks 255 karakter) |
| `caption` atau `content` | Tidak | string | Keterangan foto (maks 1000 karakter) |
| `image` atau `images[]` | Ya (min. 1) | file / array of files | Bisa kirim 1 file via `image`, atau banyak file via `images[]` (atau `image[]`), maks 20 file @ 10 MB |

---

## 5. Contoh `curl`

### 1) Tes Token (`GET /api/posts/ping`)
```bash
curl -X GET "https://smpn3kedungreja.sch.id/api/posts/ping" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json"
```

### 2) Kirim Berita (`POST /api/posts`)
```bash
curl -X POST "https://smpn3kedungreja.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=berita" \
  -F "title=Upacara Hari Pendidikan Nasional 2026" \
  -F "content=SMPN 3 Kedungreja melaksanakan upacara bendera dalam rangka memperingati Hari Pendidikan Nasional dengan penuh khidmat." \
  -F "image=@/path/to/foto-berita.jpg"
```

### 3) Kirim Pengumuman (`POST /api/posts`)
```bash
curl -X POST "https://smpn3kedungreja.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=pengumuman" \
  -F "title=Jadwal Pengambilan Rapor Semester Genap" \
  -F "caption=Diberitahukan kepada seluruh orang tua/wali murid bahwa pengambilan rapor dilaksanakan hari Sabtu pukul 08.00 WIB." \
  -F "image=@/path/to/poster-pengumuman.png"
```

### 4) Kirim Galeri — 1 Foto (`POST /api/posts`)
```bash
curl -X POST "https://smpn3kedungreja.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=galeri" \
  -F "title=Kegiatan Pramuka Mingguan" \
  -F "caption=Dokumentasi latihan rutin Pramuka kelas VII dan VIII." \
  -F "image=@/path/to/foto1.jpg"
```

### 5) Kirim Galeri — Banyak Foto (`POST /api/posts`)
```bash
curl -X POST "https://smpn3kedungreja.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=galeri" \
  -F "title=Lomba Kebersihan Kelas" \
  -F "caption=Suasana penilaian lomba kebersihan antar kelas." \
  -F "images[]=@/path/to/foto1.jpg" \
  -F "images[]=@/path/to/foto2.jpg" \
  -F "images[]=@/path/to/foto3.jpg"
```

---

## 6. Format Respons JSON

### Ping Sukses (`200 OK`)
```json
{
  "status": "ok",
  "message": "Posting API aktif dan token valid.",
  "timestamp": "2026-12-08T18:45:00+07:00"
}
```

### Postingan Berita / Pengumuman Sukses (`201 Created`)
```json
{
  "status": "success",
  "id": "9d8f3a12-1234-4abc-9def-0123456789ab",
  "type": "berita",
  "slug": "upacara-hari-pendidikan-nasional-2026",
  "title": "Upacara Hari Pendidikan Nasional 2026",
  "url": "https://smpn3kedungreja.sch.id/berita/upacara-hari-pendidikan-nasional-2026",
  "image_url": "https://smpn3kedungreja.sch.id/storage/web-artikel/abc123.jpg"
}
```

### Postingan Galeri Sukses (`201 Created`)
```json
{
  "status": "success",
  "id": "9d8f3b01-1234-4abc-9def-0123456789ab",
  "type": "galeri",
  "url": "https://smpn3kedungreja.sch.id/galeri",
  "count": 2,
  "items": [
    {
      "id": "9d8f3b01-1234-4abc-9def-0123456789ab",
      "title": "Lomba Kebersihan Kelas",
      "image_url": "https://smpn3kedungreja.sch.id/storage/web-galeri/foto1.jpg"
    },
    {
      "id": "9d8f3b02-1234-4abc-9def-0123456789ab",
      "title": "Lomba Kebersihan Kelas",
      "image_url": "https://smpn3kedungreja.sch.id/storage/web-galeri/foto2.jpg"
    }
  ]
}
```

### Error Autentikasi (`401 Unauthorized`)
```json
{
  "status": "error",
  "message": "Unauthorized. Bearer token tidak valid atau tidak disertakan."
}
```

### Error Validasi (`422 Unprocessable Entity`)
```json
{
  "status": "error",
  "message": "Validasi gagal. Periksa kembali data yang dikirim.",
  "errors": {
    "content": [
      "Field content atau caption wajib diisi untuk tipe berita."
    ]
  }
}
```

### Error Rate Limit (`429 Too Many Requests`)
Terjadi jika melebihi 30 request per menit dari IP yang sama. Tunggu hingga 1 menit sebelum mencoba kembali.

### Error Token Belum Diset di Server (`503 Service Unavailable`)
```json
{
  "status": "error",
  "message": "Posting API token belum dikonfigurasi di server."
}
```

---

## 7. Cara Membuat & Mengganti Token (untuk Admin Server)

1. **Generate token acak 64 karakter hex** di terminal server (atau komputer lokal):
   ```bash
   openssl rand -hex 32
   ```
   Alternatif menggunakan PHP:
   ```bash
   php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
   ```

2. **Pasang atau ganti di file `.env` server produksi:**
   ```dotenv
   POSTING_API_TOKEN=hasil_generate_token_64_karakter_di_sini
   ```

3. **Muat ulang cache konfigurasi Laravel** agar nilai `.env` terbaru langsung aktif:
   ```bash
   php artisan config:clear
   php artisan config:cache
   ```

4. **Verifikasi** dengan endpoint `GET /api/posts/ping` menggunakan token baru. Token lama otomatis langsung tidak berlaku begitu langkah 3 selesai.

