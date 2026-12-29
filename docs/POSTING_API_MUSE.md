# Panduan Integrasi Posting & Web API (untuk Muse — Multi-Website)

Dokumen ini menjelaskan cara mengirim serta mengelola postingan otomatis (**berita**, **pengumuman**, **prestasi**, dan **galeri**), profil beranda, serta konten website sekolah dari **satu layanan Muse ke banyak website sekolah** berbasis aplikasi ini.

> **Konsep Multi-Website:** Setiap website sekolah memiliki `BASE_URL` dan `POSTING_API_TOKEN` masing-masing di file `.env` server-nya. Di sisi Muse, cukup simpan daftar konfigurasi `(base_url, token)` per sekolah target — seluruh endpoint, format request, dan responsnya identik di semua website.
>
> **Catatan Keamanan:** Dokumen ini sengaja tidak mencantumkan token asli. Token hanya disimpan di file `.env` masing-masing server dan dikirim melalui saluran aman terpisah.

---

## 1. Informasi Umum

| Parameter | Nilai |
| :--- | :--- |
| **Base URL** | `https://{DOMAIN_SEKOLAH}` *(contoh: `https://sekolah-anda.sch.id`, sesuai domain tiap website)* |
| **Autentikasi** | Header `Authorization: Bearer <POSTING_API_TOKEN>` *(token unik per website)* |
| **Content-Type** | `multipart/form-data` (wajib saat mengirim file gambar/PDF) |
| **Accept Header** | `Accept: application/json` |
| **Rate Limit** | Maksimal **30 request / menit** per IP per website |
| **Status Publikasi** | Langsung **published** (`is_published = true`, `published_at = now()`) |
| **Slug** | Dibuat otomatis & unik dari `title` (untuk `berita`, `pengumuman`, dan `prestasi`) |
| **Panduan Web & Raw `.md`** | `https://{DOMAIN_SEKOLAH}/panduan-api-muse` (HTML) • `https://{DOMAIN_SEKOLAH}/panduan-api-muse/raw` (Markdown mentah) |
| **Buku Panduan Aplikasi** | `https://{DOMAIN_SEKOLAH}/panduan` |

Contoh pemetaan multi-website di sisi Muse:
```json
{
  "sekolah_1": { "base_url": "https://smpn-satu.sch.id", "token": "<TOKEN_SEKOLAH_1>" },
  "sekolah_2": { "base_url": "https://smpn-dua.sch.id", "token": "<TOKEN_SEKOLAH_2>" }
}
```

---

## 2. Daftar Endpoint

| Method | Endpoint | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/api/posts/ping` | Cek konektivitas dan validitas Bearer token |
| `GET` | `/api/posts` | Daftar postingan (filter `type`, `search`, `per_page`, `page`) |
| `GET` | `/api/posts/{id}` | Detail satu postingan berdasarkan UUID |
| `POST` | `/api/posts` | Membuat postingan baru (`berita`, `pengumuman`, `prestasi`, atau `galeri`) |
| `PUT` / `PATCH` / `POST` | `/api/posts/{id}` | Mengedit postingan (judul, konten/caption, gambar, atau status publikasi) |
| `DELETE` | `/api/posts/{id}` | Menghapus (soft-delete) satu postingan berdasarkan UUID |
| `GET` | `/api/profil` | Membaca profil sekolah & pengaturan beranda (kepala sekolah, sambutan, profil singkat, visi, misi, tujuan, sosmed, banner) |
| `PUT` | `/api/profil/visi-misi` | Mengubah `visi`, `misi` (array), dan `tujuan` (array, opsional) |
| `PATCH` / `POST` | `/api/profil/pengaturan` | Pembaruan parsial pengaturan beranda & `nama_kepala_sekolah` (JSON atau `multipart/form-data` untuk upload gambar) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/sarpras` (+ `/{id}`) | CRUD sarana & prasarana sekolah (mendukung upload `foto` < 1 MB) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/pilar-keunggulan` (+ `/{id}`) | CRUD pilar keunggulan beranda (`color_theme`, `icon`, `is_active`) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/statistik` (+ `/{id}`) | CRUD kartu angka statistik beranda (`value`, `label`, `icon`, `order`) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/akses-cepat` (+ `/{id}`) | CRUD tombol/kartu akses cepat (`title`, `url`, `color_class`, `is_active`) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/menu-aplikasi` (+ `/{id}`) | CRUD dropdown menu Aplikasi di navbar web (`name`, `url`, `icon`, `icon_color`, `is_active`, `order`) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/halaman-akademik` (+ `/{id}`) | CRUD halaman akademik (`/akademik/{slug}`, mendukung upload `file_pdf`) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/halaman-layanan` (+ `/{id}`) | CRUD halaman layanan publik (`/layanan-publik/{slug}`, `biaya`, `waktu_layanan`, `file_pdf`) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/faq` (+ `/{id}`) | CRUD daftar pertanyaan umum (`/faq`, filter `?kategori=`) |
| `GET/POST/PUT/PATCH/DELETE` | `/api/web/microsite` (+ `/{id}`) | CRUD tautan microsite sekolah (`/akademik/microsite`) |
| `GET` / `PATCH` | `/api/web/direktori-guru` (+ `/{id}`) | Lihat daftar guru (`id`, `nama`, `microsite_url`, `foto_url`) & ubah `microsite_url` dan/atau upload `foto` guru |
| `GET` / `PATCH` | `/api/web/direktori-siswa` (+ `/{id}`) | Lihat daftar siswa aktif (`id`, `nama`, `kelas`, `foto_url` — tanpa data sensitif) & upload `foto` siswa |
| `GET` | `/api/web/cari-siswa` | Cari siswa berdasarkan `?nisn=`, `?nis=`, atau `?nama=` (`nama`, `kelas`, `nis`, `nisn`) |
| `GET` | `/api/web/cari-guru` | Cari guru berdasarkan `?nip=`, `?email=`, atau `?nama=` (`nama`, `nip`, `email`) |
| `GET` | `/api/web/tugas-guru` | Lihat tugas mengajar (mapel & kelas) serta status wali kelas guru pada tahun ajaran aktif |
| `POST` | `/api/web/ganti-password-siswa` | Ganti password login siswa berdasarkan `nisn` dan `password_baru` (min 8 karakter) |
| `POST` | `/api/web/ganti-password-guru` | Ganti password login guru berdasarkan `nip` dan `password_baru` (min 8 karakter) |
| `GET` / `POST` | `/api/setup/tahun-ajaran` | Lihat daftar Tahun Ajaran & tambah 1 TA berikutnya berstatus `arsip` *(wajib sakelar kenaikan kelas ON)* |
| `GET` | `/api/setup/naik-kelas/kandidat` | Ringkasan kelas, warning kelas akhir belum lulus, & kandidat siswa naik kelas |
| `GET` | `/api/setup/naik-kelas/template` | Unduh file Excel `.xlsx` Template Naik Kelas resmi (6 kolom + sheet Daftar Kelas) |
| `POST` | `/api/setup/naik-kelas` | Simulasi (`dry_run=true`) & eksekusi (`dry_run=false`, `confirm=true`) naik kelas via JSON atau upload `.xlsx` *(wajib sakelar ON)* |
| `GET/POST/PATCH` | `/api/setup/kelas` (+ `/{id}`) | Kelola master kelas (tanpa hapus, tingkat otomatis sesuai jenjang sekolah) |
| `GET/POST/PATCH/DELETE` | `/api/setup/jabatan` (+ `/{id}`) | Kelola master jabatan (jabatan inti sistem & yang terpakai tidak bisa dihapus) |
| `GET/POST/PATCH/DELETE` | `/api/setup/mapel` (+ `/{id}`) | Kelola master mata pelajaran (mapel terpakai tidak bisa dihapus) |

---

## 3. Aturan Gambar & Kompresi Otomatis

- **Format diterima:** `jpg`, `jpeg`, `png`, `webp`.
- **Batas ukuran upload:** maksimal **10 MB** per gambar.
- **Jumlah gambar galeri:** maksimal **20 gambar** dalam satu request.
- **Kompresi otomatis di server:**
  - `berita` / `pengumuman` / `prestasi`: lebar maksimal **800 px** (folder `storage/web-artikel/`).
  - `galeri`: lebar maksimal **1200 px** (folder `storage/web-galeri/`).
  - Pengaturan profil (`hero_image` maks 1920 px, `foto_kepsek` maks 600 px, `struktur_organisasi` maks 1600 px) di folder `storage/web-profil/`.
  - `sarpras`: lebar maksimal **800 px** (folder `storage/web-sarpras/`).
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

> **Catatan URL Pengumuman & Prestasi:** Di setiap website sekolah, daftar pengumuman tampil di `/pengumuman` dan daftar prestasi di `/prestasi`, sedangkan halaman detail berita, pengumuman, maupun prestasi sama-sama menggunakan pola `/berita/{slug}`. URL yang dikembalikan API pada field `url` dapat langsung dibuka di browser.

### C. `type = prestasi`
Menyimpan ke tabel `web_artikels` dengan `tipe = prestasi`. Field sama dengan `berita` (`title`, `content` atau `caption`, `image` opsional, `meta_description` opsional).

### D. `type = galeri`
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
curl -X GET "https://domain-sekolah.sch.id/api/posts/ping" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json"
```

### 2) Kirim Berita (`POST /api/posts`)
```bash
curl -X POST "https://domain-sekolah.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=berita" \
  -F "title=Upacara Hari Pendidikan Nasional 2026" \
  -F "content=Sekolah melaksanakan upacara bendera dalam rangka memperingati Hari Pendidikan Nasional dengan penuh khidmat." \
  -F "image=@/path/to/foto-berita.jpg"
```

### 3) Kirim Pengumuman (`POST /api/posts`)
```bash
curl -X POST "https://domain-sekolah.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=pengumuman" \
  -F "title=Jadwal Pengambilan Rapor Semester Genap" \
  -F "caption=Diberitahukan kepada seluruh orang tua/wali murid bahwa pengambilan rapor dilaksanakan hari Sabtu pukul 08.00 WIB." \
  -F "image=@/path/to/poster-pengumuman.png"
```

### 4) Kirim Galeri — 1 Foto (`POST /api/posts`)
```bash
curl -X POST "https://domain-sekolah.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=galeri" \
  -F "title=Kegiatan Pramuka Mingguan" \
  -F "caption=Dokumentasi latihan rutin Pramuka kelas VII dan VIII." \
  -F "image=@/path/to/foto1.jpg"
```

### 5) Kirim Galeri — Banyak Foto (`POST /api/posts`)
```bash
curl -X POST "https://domain-sekolah.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=galeri" \
  -F "title=Lomba Kebersihan Kelas" \
  -F "caption=Suasana penilaian lomba kebersihan antar kelas." \
  -F "images[]=@/path/to/foto1.jpg" \
  -F "images[]=@/path/to/foto2.jpg" \
  -F "images[]=@/path/to/foto3.jpg"
```

### 6) Kirim Prestasi (`POST /api/posts`)
```bash
curl -X POST "https://domain-sekolah.sch.id/api/posts" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "type=prestasi" \
  -F "title=Juara 1 Lomba OSN IPA Tingkat Kabupaten" \
  -F "content=Selamat kepada ananda atas diraihnya Juara 1 OSN IPA tingkat kabupaten tahun 2026." \
  -F "image=@/path/to/piala-osn.jpg"
```

### 7) Lihat Daftar, Edit & Hapus Postingan (`GET`, `PUT`/`PATCH`/`POST`, `DELETE`)
```bash
# Daftar postingan (filter opsional: ?type=berita|pengumuman|prestasi|galeri&search=...&per_page=15&page=1)
curl -X GET "https://domain-sekolah.sch.id/api/posts?type=berita&per_page=10" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json"

# Edit teks/judul lewat PATCH JSON
curl -X PATCH "https://domain-sekolah.sch.id/api/posts/{id}" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"title": "Judul Revisi Terbaru", "content": "Isi artikel yang sudah diperbaiki."}'

# Edit + ganti gambar (pakai POST multipart ke /api/posts/{id})
curl -X POST "https://domain-sekolah.sch.id/api/posts/{id}" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "title=Judul Revisi dengan Foto Baru" \
  -F "image=@/path/to/foto-baru.jpg"

# Hapus postingan (soft-delete)
curl -X DELETE "https://domain-sekolah.sch.id/api/posts/{id}" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json"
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
  "url": "https://domain-sekolah.sch.id/berita/upacara-hari-pendidikan-nasional-2026",
  "image_url": "https://domain-sekolah.sch.id/storage/web-artikel/abc123.jpg"
}
```

### Postingan Galeri Sukses (`201 Created`)
```json
{
  "status": "success",
  "id": "9d8f3b01-1234-4abc-9def-0123456789ab",
  "type": "galeri",
  "url": "https://domain-sekolah.sch.id/galeri",
  "count": 2,
  "items": [
    {
      "id": "9d8f3b01-1234-4abc-9def-0123456789ab",
      "title": "Lomba Kebersihan Kelas",
      "image_url": "https://domain-sekolah.sch.id/storage/web-galeri/foto1.jpg"
    },
    {
      "id": "9d8f3b02-1234-4abc-9def-0123456789ab",
      "title": "Lomba Kebersihan Kelas",
      "image_url": "https://domain-sekolah.sch.id/storage/web-galeri/foto2.jpg"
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

## 7. API Profil Sekolah & Pengaturan Beranda (Tahap 1)

Menggunakan Bearer token (`Authorization: Bearer <POSTING_API_TOKEN>`) dan rate limit yang sama (`30 request / menit`).

### A. `GET /api/profil` — Baca Profil & Pengaturan Beranda
Mengembalikan data profil yang tampil di beranda maupun halaman `/profil`.

**Contoh `curl`:**
```bash
curl -X GET "https://domain-sekolah.sch.id/api/profil" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json"
```

**Contoh Respons (`200 OK`):**
```json
{
  "status": "success",
  "data": {
    "nama_sekolah": "SMP Negeri Contoh",
    "school_npsn": "20300548",
    "school_level": "SMP",
    "school_status": "negeri",
    "school_address": "Jl. Pendidikan No. 1",
    "kota": "Cilacap",
    "school_email": "info@sekolah-anda.sch.id",
    "school_phone": "(0280) 123456",
    "nama_kepala_sekolah": "Nama Kepala Sekolah, S.Pd., M.Pd.",
    "principal_nip": "197001011998022001",
    "school_logo_url": "https://domain-sekolah.sch.id/storage/school-assets/logo.png",
    "district_logo_url": null,
    "web_template": "classic",
    "available_templates": [
      { "key": "classic", "name": "Klasik Modern (Default)", "tagline": "...", "description": "..." }
    ],
    "theme_primary": "#0284c7",
    "theme_secondary": "#0369a1",
    "theme_accent": "#10b981",
    "theme_warning": "#f59e0b",
    "theme_danger": "#ef4444",
    "theme_info": "#0ea5e9",
    "sambutan": "Assalamu'alaikum warahmatullahi wabarakatuh...",
    "kutipan_kepsek": "Mewujudkan generasi berprestasi dan berkarakter.",
    "profil_singkat": "SMP Negeri Contoh adalah...",
    "visi": "Terwujudnya Lulusan yang Beriman...",
    "misi": [
      "Melaksanakan pembelajaran yang aktif dan bermakna.",
      "Mengembangkan karakter religius dan berwawasan lingkungan."
    ],
    "tujuan": [
      "Meningkatkan prestasi akademik dan nonakademik."
    ],
    "running_text": "Penerimaan Murid Baru Tahun Ajaran 2026/2027 telah dibuka.",
    "running_text_speed": 20,
    "running_text_speed_mobile": 30,
    "link_youtube": "https://youtube.com/@...",
    "link_tiktok": null,
    "link_ig": "https://instagram.com/...",
    "link_fb": null,
    "stat_tenaga_kependidikan": 12,
    "posisi_foto_kepsek": "top",
    "hero_image_url": "https://domain-sekolah.sch.id/storage/web-profil/hero.jpg",
    "foto_kepsek_url": "https://domain-sekolah.sch.id/storage/web-profil/kepsek.jpg",
    "struktur_organisasi_url": null,
    "url_beranda": "https://domain-sekolah.sch.id",
    "url_profil": "https://domain-sekolah.sch.id/profil"
  }
}
```

### B. `PUT /api/profil/visi-misi` — Ubah Visi, Misi & Tujuan
- `Content-Type: application/json`
- Field:
  - `visi` (**wajib**, string, maks 2000 karakter) — satu kalimat visi sekolah.
  - `misi` (**wajib**, array of string, minimal 1 butir, maks 1000 karakter per butir).
  - `tujuan` (*opsional*, array of string) — jika tidak dikirim, tujuan lama dipertahankan; jika dikirim `[]`, tujuan dikosongkan.

**Contoh `curl`:**
```bash
curl -X PUT "https://domain-sekolah.sch.id/api/profil/visi-misi" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "visi": "Terwujudnya Lulusan yang Beriman dan Bertakwa kepada Tuhan Yang Maha Esa, Unggul dalam Prestasi, Sehat, Kreatif, dan Berwawasan Lingkungan.",
    "misi": [
      "Menumbuhkan penghayatan terhadap ajaran agama sehingga menjadi sumber kearifan dalam bertindak.",
      "Melaksanakan pembelajaran dan bimbingan secara efektif untuk mengoptimalkan potensi peserta didik.",
      "Mengembangkan budaya bersih, sehat, kreatif, dan peduli lingkungan sekolah."
    ],
    "tujuan": [
      "Terwujudnya peserta didik yang berakhlak mulia dan taat beribadah.",
      "Meningkatnya capaian prestasi akademik maupun nonakademik siswa."
    ]
  }'
```

**Contoh Respons Sukses (`200 OK`):**
```json
{
  "status": "success",
  "message": "Visi dan misi sekolah berhasil diperbarui.",
  "url": "https://domain-sekolah.sch.id#visi-misi",
  "data": { "...": "struktur sama dengan GET /api/profil" }
}
```

### C. `PATCH /api/profil/pengaturan` — Pembaruan Parsial Pengaturan Beranda & Kepala Sekolah
Hanya field yang dikirim yang akan diubah (field lain tidak ikut berubah).

- Untuk perubahan teks/JSON gunakan `PATCH /api/profil/pengaturan` dengan `Content-Type: application/json`.
- Untuk upload gambar (`hero_image`, `foto_kepsek`, `struktur_organisasi`, maks 10 MB, otomatis dikompres `< 1 MB`), gunakan `POST /api/profil/pengaturan` dengan `multipart/form-data` *(karena keterbatasan PHP parsing `multipart` pada method `PATCH`)*.

**Field yang didukung (semua opsional, minimal 1 field dikirim):**
- `school_npsn` / `npsn` (string, maks 30 karakter — tampil di footer web publik & kartu ujian)
- `school_address` (string, maks 500 karakter), `kota` (string, maks 100 karakter)
- `school_email` (email valid), `school_phone` (string, maks 50 karakter)
- `nama_kepala_sekolah` (string, mengubah `principal_name` di `school_settings`), `principal_nip` (string, maks 50 karakter)
- `school_logo`, `district_logo` (file gambar maks 2 MB via `POST` multipart)
- `web_template` (string — salah satu dari `classic`, `editorial`, `corporate`, `showcase`, `academy`, `teladan`; daftar lengkap tampil di `GET /api/profil` → `available_templates`)
- `theme_primary`, `theme_secondary`, `theme_accent`, `theme_warning`, `theme_danger`, `theme_info` (kode warna hex `#RRGGBB`, misal `#0284c7`)
- `sambutan` / `sambutan_kepsek` (string, plain text paragraf atau HTML)
- `kutipan_kepsek` (string, maks 1000 karakter)
- `profil_singkat` (string)
- `visi` (string), `misi` (array of string), `tujuan` (array of string)
- `running_text` (string)
- `running_text_speed` (integer `5`–`180` detik, kecepatan running text di tampilan web/desktop; makin besar angkanya makin pelan, default `20`)
- `running_text_speed_mobile` (integer `5`–`180` detik, kecepatan running text khusus layar HP `< 768px`; makin besar angkanya makin pelan, default `30`)
- `link_youtube`, `link_tiktok`, `link_ig`, `link_fb` (URL valid)
- `stat_tenaga_kependidikan` (integer >= 0)
- `posisi_foto_kepsek` (string, contoh `top`, `center`, `bottom`, atau persentase `25%`)
- `hero_image`, `foto_kepsek`, `struktur_organisasi` (file gambar via `POST` multipart)

> **Catatan Keamanan:** Mengubah `school_name` / `nama_sekolah`, `school_level`, dan `school_status` **dilarang melalui API** (read-only di `GET /api/profil`; jika dikirim di `PATCH/POST /api/profil/pengaturan` akan ditolak `422`).

**Contoh `curl` Update Nama Kepala Sekolah & Running Text:**
```bash
curl -X PATCH "https://domain-sekolah.sch.id/api/profil/pengaturan" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "nama_kepala_sekolah": "Nama Kepala Sekolah, S.Pd., M.Pd.",
    "running_text": "Selamat datang di Portal Resmi Sekolah.",
    "running_text_speed": 25,
    "running_text_speed_mobile": 40
  }'
```

**Contoh `curl` Upload Foto Kepala Sekolah / Hero Banner (`POST` multipart):**
```bash
curl -X POST "https://domain-sekolah.sch.id/api/profil/pengaturan" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "foto_kepsek=@/path/to/foto-kepsek.jpg" \
  -F "posisi_foto_kepsek=top"
```

---

## 8. API Komponen Beranda Dinamis (Tahap 3)

Semua endpoint di bawah prefix `/api/web` memakai header `Authorization: Bearer <POSTING_API_TOKEN>`, `Accept: application/json`, dan rate limit `30 request / menit`.

### A. Sarana Prasarana (`/api/web/sarpras`)
- `GET /api/web/sarpras` *(opsional `?search=`)*
- `POST /api/web/sarpras` *(JSON atau `multipart/form-data` jika kirim `foto`)*
- `GET /api/web/sarpras/{id}` *(UUID)*
- `PUT` / `PATCH` / `POST /api/web/sarpras/{id}` *(gunakan `POST` multipart jika mengganti `foto`)*
- `DELETE /api/web/sarpras/{id}` *(soft-delete)*

**Field:** `nama_fasilitas` (**wajib**), `deskripsi` (*opsional*, maks 255), `icon` (*opsional*, default `fas fa-check-circle`), `color` (*opsional*, default `text-slate-500`), `urutan` (*opsional*, integer >= 0), `foto` (*opsional*, gambar maks 10 MB, otomatis dikompres `< 1 MB`).

```bash
curl -X POST "https://domain-sekolah.sch.id/api/web/sarpras" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "nama_fasilitas=Laboratorium Komputer" \
  -F "deskripsi=Dilengkapi 32 unit PC dan jaringan internet berkecepatan tinggi." \
  -F "icon=fas fa-desktop" \
  -F "foto=@/path/to/lab-komputer.jpg"
```

### B. Pilar Keunggulan (`/api/web/pilar-keunggulan`)
- `GET /api/web/pilar-keunggulan` *(opsional `?active_only=1&search=`)*
- `POST /api/web/pilar-keunggulan`
- `GET /api/web/pilar-keunggulan/{id}` *(UUID)*
- `PUT` / `PATCH /api/web/pilar-keunggulan/{id}`
- `DELETE /api/web/pilar-keunggulan/{id}`

**Field:** `title` (**wajib**), `tag` (*opsional*), `desc` (*opsional*, maks 1000), `icon` (*opsional*, default `fas fa-star`), `color_theme` (`blue`, `emerald`, `amber`, `teal`, `purple`, `rose`, `indigo`, default `blue`), `link` (*opsional* URL), `urutan` (integer >= 0), `is_active` (boolean, default `true`).

```bash
curl -X POST "https://domain-sekolah.sch.id/api/web/pilar-keunggulan" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "title": "Sekolah Adiwiyata",
    "tag": "Lingkungan",
    "desc": "Membudayakan sekolah hijau, bersih, dan peduli lingkungan.",
    "icon": "fas fa-leaf",
    "color_theme": "emerald",
    "is_active": true
  }'
```

### C. Statistik Beranda (`/api/web/statistik`)
- `GET /api/web/statistik` *(opsional `?search=`)*
- `POST /api/web/statistik`
- `GET /api/web/statistik/{id}` *(ID integer)*
- `PUT` / `PATCH /api/web/statistik/{id}`
- `DELETE /api/web/statistik/{id}`

**Field:** `value` (**wajib**, misal `"850+"` atau `"A"`), `label` (**wajib**, misal `"Siswa Aktif"`), `icon` (*opsional*, default `fas fa-chart-bar`), `order` (integer >= 0).

### D. Akses Cepat (`/api/web/akses-cepat`)
- `GET /api/web/akses-cepat` *(opsional `?active_only=1&search=`)*
- `POST /api/web/akses-cepat`
- `GET /api/web/akses-cepat/{id}` *(ID integer)*
- `PUT` / `PATCH /api/web/akses-cepat/{id}`
- `DELETE /api/web/akses-cepat/{id}`

**Field:** `title` (**wajib**), `url` (**wajib**, URL valid), `description` (*opsional*, maks 500), `icon` (*opsional*, default `fas fa-link`), `color_class` (*opsional*, default `bg-blue-500`), `is_active` (boolean, default `true`), `order` (integer >= 0).

### E. Menu Aplikasi Navbar (`/api/web/menu-aplikasi`)
- `GET /api/web/menu-aplikasi` *(opsional `?active_only=1` atau `?is_active=1|0` & `?search=`)*
- `POST /api/web/menu-aplikasi`
- `GET /api/web/menu-aplikasi/{id}` *(ID integer)*
- `PUT` / `PATCH /api/web/menu-aplikasi/{id}`
- `DELETE /api/web/menu-aplikasi/{id}`

**Field:** `name` (**wajib**), `url` (**wajib**, URL valid), `icon` (*opsional*, default `fas fa-th-large`), `icon_color` (*opsional*, default `text-blue-500`), `is_active` (boolean, default `true`), `order` (integer >= 0).

```bash
curl -X POST "https://domain-sekolah.sch.id/api/web/menu-aplikasi" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name": "E-Learning", "url": "https://elearning.domain-sekolah.sch.id", "icon": "fas fa-graduation-cap", "icon_color": "text-blue-500"}'
```

---

## 9. API Halaman Statis/Dinamis & Layanan (Tahap 4)

Semua endpoint memakai header `Authorization: Bearer <POSTING_API_TOKEN>`, `Accept: application/json`, dan rate limit `30 request / menit`.

### A. Halaman Akademik (`/api/web/halaman-akademik`)
- `GET /api/web/halaman-akademik` *(opsional `?active_only=1&kategori=...&search=`)*
- `POST /api/web/halaman-akademik` *(JSON atau `multipart/form-data` jika kirim `file_pdf`)*
- `GET /api/web/halaman-akademik/{id}` *(ID integer)*
- `PUT` / `PATCH` / `POST /api/web/halaman-akademik/{id}` *(gunakan `POST` multipart jika mengganti `file_pdf`)*
- `DELETE /api/web/halaman-akademik/{id}`

**Field:** `judul` (**wajib**), `slug` (*opsional*, dibuat otomatis & unik dari `judul` jika kosong), `kategori` (*opsional*), `deskripsi_singkat` (*opsional*), `konten` (*opsional*, teks polos otomatis diformat ke `<p>`, HTML diterima), `file_pdf` (*opsional*, berkas `.pdf` maks 10 MB), `urutan` (integer >= 0), `is_active` (boolean, default `true`).

### B. Halaman Layanan Publik (`/api/web/halaman-layanan`)
- `GET /api/web/halaman-layanan` *(opsional `?active_only=1&kategori=...&search=`)*
- `POST /api/web/halaman-layanan` *(JSON atau `multipart/form-data` jika kirim `file_pdf`)*
- `GET /api/web/halaman-layanan/{id}` *(ID integer)*
- `PUT` / `PATCH` / `POST /api/web/halaman-layanan/{id}`
- `DELETE /api/web/halaman-layanan/{id}`

**Field:** sama seperti Halaman Akademik, ditambah `biaya` (*opsional*, default `"Gratis (Rp 0)"`) dan `waktu_layanan` (*opsional*, default `"15 - 30 Menit"`).

```bash
curl -X POST "https://domain-sekolah.sch.id/api/web/halaman-layanan" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "judul=Legalisir Ijazah & SKL" \
  -F "kategori=Kesiswaan" \
  -F "deskripsi_singkat=Prosedur pengurusan legalisir ijazah bagi alumni." \
  -F "biaya=Gratis (Rp 0)" \
  -F "waktu_layanan=1 Hari Kerja" \
  -F "konten=Bawa ijazah asli beserta fotokopi rangkap 5 ke loket Tata Usaha." \
  -F "file_pdf=@/path/to/formulir.pdf"
```

### C. FAQ (`/api/web/faq`)
- `GET /api/web/faq` *(opsional `?active_only=1&kategori=...&search=`)*
- `POST /api/web/faq`
- `GET /api/web/faq/{id}` *(UUID)*
- `PUT` / `PATCH /api/web/faq/{id}`
- `DELETE /api/web/faq/{id}`

**Field:** `pertanyaan` (**wajib**, maks 500), `jawaban` (**wajib**, maks 5000), `kategori` (*opsional*, default `"Umum"`), `urutan` (integer >= 0), `is_active` (boolean, default `true`).

### D. Microsite Sekolah (`/api/web/microsite`)
- `GET /api/web/microsite` *(opsional `?active_only=1&kategori=...&search=`)*
- `POST /api/web/microsite`
- `GET /api/web/microsite/{id}` *(ID integer)*
- `PUT` / `PATCH /api/web/microsite/{id}`
- `DELETE /api/web/microsite/{id}`

**Field:** `judul` (**wajib**), `url` (**wajib**, URL valid maks 500), `deskripsi` (*opsional*, maks 1000), `kategori` (*opsional*, default `"Utama"`), `icon` (*opsional*, default `"fas fa-globe"`), `button_text` (*opsional*, default `"Kunjungi Microsite"`), `urutan` (integer >= 0), `is_active` (boolean, default `true`).

### E. Direktori Microsite & Foto Guru (`/api/web/direktori-guru`)
- `GET /api/web/direktori-guru` *(mengembalikan daftar seluruh guru berisi `id`, `nama`, `microsite_url`, `foto_url`; opsional `?search=` & `?has_microsite=1|0`)*
- `PATCH /api/web/direktori-guru/{id}` *(atau `POST` multipart dengan/tanpa `_method=PATCH` untuk upload file)*:
  - `microsite_url` *(opsional, URL valid atau `null` untuk mengosongkan)*
  - `foto` *(opsional, `jpg/jpeg/png/webp`, maks 10 MB — disimpan ke `storage/guru-photos/` format JPEG terkompres `< 1 MB`)*
  - Minimal salah satu field `microsite_url` atau `foto` harus dikirim. Data guru lain tidak berubah.

**Contoh `curl`:**
```bash
# Ambil daftar semua guru (id, nama, microsite_url, foto_url)
curl -X GET "https://domain-sekolah.sch.id/api/web/direktori-guru" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json"

# Isi atau ganti link microsite guru
curl -X PATCH "https://domain-sekolah.sch.id/api/web/direktori-guru/{id}" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"microsite_url": "https://sites.google.com/view/profil-guru"}'

# Upload atau ganti foto guru saja (multipart)
curl -X POST "https://domain-sekolah.sch.id/api/web/direktori-guru/{id}" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "_method=PATCH" \
  -F "foto=@/path/to/foto-guru.jpg"

# Kosongkan link microsite guru
curl -X PATCH "https://domain-sekolah.sch.id/api/web/direktori-guru/{id}" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"microsite_url": null}'
```

### F. Direktori Foto Siswa (`/api/web/direktori-siswa`)
- `GET /api/web/direktori-siswa` *(mengembalikan daftar siswa aktif berisi `id`, `nama`, `kelas`, `foto_url` — tanpa data sensitif; opsional `?search=` & `?kelas=`)*
- `PATCH /api/web/direktori-siswa/{id}` *(atau `POST` multipart dengan/tanpa `_method=PATCH`)*:
  - `foto` *(wajib, `jpg/jpeg/png/webp`, maks 10 MB — disimpan ke `storage/siswa-photos/` format JPEG terkompres `< 1 MB`)*

**Contoh `curl`:**
```bash
# Ambil daftar siswa aktif (opsional ?search=nama)
curl -X GET "https://domain-sekolah.sch.id/api/web/direktori-siswa?search=budi" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json"

# Upload atau ganti foto siswa (multipart)
curl -X POST "https://domain-sekolah.sch.id/api/web/direktori-siswa/{id}" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "_method=PATCH" \
  -F "foto=@/path/to/foto-siswa.jpg"
```

### G. Pencarian Siswa & Guru (`/api/web/cari-siswa`, `/api/web/cari-guru`)
- `GET /api/web/cari-siswa?nisn=...` → mengembalikan 1 objek `{ nama, kelas, nis, nisn }` (`404` bila tidak ditemukan)
- `GET /api/web/cari-siswa?nis=...` → mengembalikan 1 objek `{ nama, kelas, nis, nisn }` (`404` bila tidak ditemukan)
- `GET /api/web/cari-siswa?nama=...` → mengembalikan daftar array `{ nama, kelas, nis, nisn }` (maks 50 hasil)
- `GET /api/web/cari-guru?nip=...` → mengembalikan 1 objek `{ nama, nip, email }` (`404` bila tidak ditemukan)
- `GET /api/web/cari-guru?email=...` → mengembalikan 1 objek `{ nama, nip, email }` (`404` bila tidak ditemukan)
- `GET /api/web/cari-guru?nama=...` → mengembalikan daftar array `{ nama, nip, email }` (maks 50 hasil)
- Tanpa parameter pencarian → mengembalikan `422`. Tidak ada data sensitif lain yang ditampilkan.

```bash
# Cari siswa dari NISN / NIS / Nama
curl -sS -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Accept: application/json" \
  "https://domain-sekolah.sch.id/api/web/cari-siswa?nisn=0012345678"

# Cari guru dari NIP / Email / Nama
curl -sS -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Accept: application/json" \
  "https://domain-sekolah.sch.id/api/web/cari-guru?nip=198001012010011001"
```

### H. Ganti Password Siswa & Guru (`/api/web/ganti-password-siswa`, `/api/web/ganti-password-guru`)
- `POST /api/web/ganti-password-siswa` — body JSON: `{ "nisn": "...", "password_baru": "..." }`
- `POST /api/web/ganti-password-guru` — body JSON: `{ "nip": "...", "password_baru": "..." }`
- Validasi: `password_baru` wajib minimal **8 karakter**, disimpan ter-hash (`bcrypt`), dan **tidak pernah dikembalikan** di respons JSON.
- Respons sukses (`200`):
  - Siswa: `{ "status": "success", "message": "Password login siswa berhasil diperbarui.", "data": { "nama": "...", "nisn": "..." } }`
  - Guru: `{ "status": "success", "message": "Password login guru berhasil diperbarui.", "data": { "nama": "...", "nip": "..." } }`

```bash
# Ganti password siswa
curl -X POST "https://domain-sekolah.sch.id/api/web/ganti-password-siswa" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"nisn": "0012345678", "password_baru": "PasswordBaru123"}'

# Ganti password guru
curl -X POST "https://domain-sekolah.sch.id/api/web/ganti-password-guru" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"nip": "198001012010011001", "password_baru": "PasswordBaru123"}'
```

### I. Tugas Mengajar & Status Wali Kelas Guru (`/api/web/tugas-guru`)
- `GET /api/web/tugas-guru` → mengembalikan daftar seluruh guru beserta mapel/kelas yang diajar dan status wali kelas pada **tahun ajaran aktif**.
- Lookup 1 guru (`404` bila tidak ditemukan): `?nip=...`, `?email=...`, atau `?id=...`.
- Filter daftar (opsional): `?nama=...` / `?search=...`, `?mapel=...` (nama/kode mapel), `?wali_kelas=1|0` (atau `true|false`, `ya|tidak`).
- Field yang dikembalikan (tanpa data sensitif): `id`, `nama`, `nip`, `is_wali_kelas`, `kelas_wali`, `mata_pelajaran`, `mengajar` (dikelompokkan per mapel beserta daftar kelas), dan `ringkasan_mengajar`.

```bash
# Ambil semua guru beserta mapel & status wali kelas
curl -sS -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Accept: application/json" \
  "https://domain-sekolah.sch.id/api/web/tugas-guru"

# Cek 1 guru berdasarkan NIP atau email
curl -sS -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Accept: application/json" \
  "https://domain-sekolah.sch.id/api/web/tugas-guru?nip=198001012010011001"

# Filter hanya wali kelas atau guru mapel tertentu
curl -sS -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Accept: application/json" \
  "https://domain-sekolah.sch.id/api/web/tugas-guru?wali_kelas=1"
```

---

## 10. API Setup Master, Tahun Ajaran & Kenaikan Kelas (`/api/setup/*`)

Semua endpoint memakai header `Authorization: Bearer <POSTING_API_TOKEN>`, `Accept: application/json`, dan rate limit `30 request / menit`.

> **Sakelar Pengaman Admin (`enable_promotion_features`):** Endpoint tulis untuk **Tahun Ajaran** (`POST /api/setup/tahun-ajaran`) dan **Kenaikan Kelas** (`POST /api/setup/naik-kelas`) **otomatis ditolak (`403 Forbidden`)** selama toggle *"Aktifkan Tombol Kenaikan & Kelulusan Kelas"* di `/portal-akademik/pengaturan-akademik` masih **OFF**.

### A. Tahun Ajaran (`/api/setup/tahun-ajaran`)
- `GET /api/setup/tahun-ajaran` — daftar seluruh TA, TA aktif, status `enable_promotion_features`, dan `next_allowed_start_year`.
- `POST /api/setup/tahun-ajaran` — body JSON `{ "start_year": 2027 }`.
  - Wajib `enable_promotion_features = true` (`403` jika mati).
  - `start_year` wajib persis sama dengan `end_year` TA terakhir (berurutan langsung, tidak boleh lompat/mundur).
  - Maksimal hanya 1 TA calon di depan TA aktif.
  - Selalu disimpan dengan status **`arsip`** (aktivasi TA aktif tetap manual oleh Super Admin di `/admin/tahun-ajaran`; tidak ada endpoint edit/hapus TA).

```bash
# Cek daftar Tahun Ajaran & status sakelar kenaikan kelas
curl -sS -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Accept: application/json" \
  "https://domain-sekolah.sch.id/api/setup/tahun-ajaran"

# Tambah 1 Tahun Ajaran berikutnya (wajib sakelar ON; status otomatis arsip)
curl -X POST "https://domain-sekolah.sch.id/api/setup/tahun-ajaran" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"start_year": 2027}'
```

### B. Kenaikan Kelas (`/api/setup/naik-kelas`)
- `GET /api/setup/naik-kelas/kandidat?source_academic_year_id=...&target_academic_year_id=...` — ringkasan per kelas, jumlah siswa tingkat akhir yang belum lulus, dan daftar kandidat siswa.
- `GET /api/setup/naik-kelas/template?source_academic_year_id=...&target_academic_year_id=...` — mengunduh file Excel `.xlsx` **Template Naik Kelas** resmi (Sheet 1 `Template Naik Kelas`: kolom `A=NISN`, `B=Nama Siswa`, `C=Kelas Tingkat 7`, `D=Kelas Tingkat 8`, `E=Kelas Tingkat 9`, `F=Kelas Baru (TA)`; Sheet 2 `Daftar Kelas`).
- `POST /api/setup/naik-kelas` — mendukung **JSON** (`items: [{ nisn, kelas_baru, tinggal_kelas? }]`) maupun **upload file Excel `.xlsx`** (`multipart/form-data` field `file`):
  - Wajib `enable_promotion_features = true` (`403` jika mati) dan TA tujuan berurutan langsung (`target.start_year === source.end_year`).
  - Default **`dry_run = true`** (simulasi aman tanpa menulis ke database). Eksekusi nyata wajib mengirim `dry_run = false` **dan** `confirm = true`.
  - Menolak (`422`) jika siswa tingkat akhir masih aktif belum diluluskan (kecuali dikirim `abaikan_kelas_akhir = true`), jika ada siswa melompat > 1 tingkat, turun tingkat, atau tinggal kelas tanpa `tinggal_kelas = true` (pada mode JSON).
  - Eksekusi nyata dicatat otomatis ke `promotion_logs` & `promotion_log_details`.

```bash
# 1. Unduh template Excel untuk guru
curl -L -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  "https://domain-sekolah.sch.id/api/setup/naik-kelas/template" \
  -o template_naik_kelas.xlsx

# 2. Simulasi (dry-run) upload Excel dari guru
curl -X POST "https://domain-sekolah.sch.id/api/setup/naik-kelas" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "source_academic_year_id=UUID_TA_ASAL" \
  -F "target_academic_year_id=UUID_TA_TUJUAN" \
  -F "dry_run=1" \
  -F "file=@/path/to/template_naik_kelas.xlsx"

# 3. Eksekusi nyata setelah konfirmasi guru
curl -X POST "https://domain-sekolah.sch.id/api/setup/naik-kelas" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Accept: application/json" \
  -F "source_academic_year_id=UUID_TA_ASAL" \
  -F "target_academic_year_id=UUID_TA_TUJUAN" \
  -F "dry_run=0" \
  -F "confirm=1" \
  -F "file=@/path/to/template_naik_kelas.xlsx"
# 4. Alternatif JSON (tanpa Excel) — simulasi lalu eksekusi
curl -X POST "https://domain-sekolah.sch.id/api/setup/naik-kelas" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "source_academic_year_id": "UUID_TA_ASAL",
    "target_academic_year_id": "UUID_TA_TUJUAN",
    "dry_run": true,
    "items": [
      {"nisn": "0011111111", "kelas_baru": "8A"},
      {"nisn": "0022222222", "kelas_baru": "7A", "tinggal_kelas": true}
    ]
  }'
```

### C. Data Master Onboarding (`/api/setup/kelas`, `/api/setup/jabatan`, `/api/setup/mapel`)
- **Master Kelas:** `GET /api/setup/kelas`, `POST /api/setup/kelas` (`name`, `grade_level`, `major?`), `PATCH /api/setup/kelas/{id}`. *(Tanpa `DELETE`; `grade_level` divalidasi sesuai jenjang sekolah).*
- **Master Jabatan:** `GET /api/setup/jabatan`, `POST /api/setup/jabatan` (`nama_jabatan`), `PATCH /api/setup/jabatan/{id}`, `DELETE /api/setup/jabatan/{id}` *(menolak `422` jika jabatan inti sistem atau masih dipakai guru)*.
- **Master Mapel:** `GET /api/setup/mapel`, `POST /api/setup/mapel` (`nama_mapel`, `kode_mapel?`, `kategori?`, `kkm_default?`), `PATCH /api/setup/mapel/{id}`, `DELETE /api/setup/mapel/{id}` *(menolak `422` jika masih dipakai)*.

```bash
# Tambah kelas, jabatan, atau mata pelajaran
curl -X POST "https://domain-sekolah.sch.id/api/setup/kelas" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"name": "7D", "grade_level": 7}'

curl -X POST "https://domain-sekolah.sch.id/api/setup/jabatan" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"nama_jabatan": "Pembina OSIS"}'

curl -X POST "https://domain-sekolah.sch.id/api/setup/mapel" \
  -H "Authorization: Bearer YOUR_POSTING_API_TOKEN" -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"nama_mapel": "Bahasa Jawa", "kode_mapel": "BJW", "kategori": "Muatan Lokal", "kkm_default": 75}'
```

---

## 11. Cara Membuat & Mengganti Token (untuk Admin Server)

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

