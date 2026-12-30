# 01 — Blueprint Integrasi WebService Dapodik → Portal Sekolah ERP (`absensi-barcode`)

> **Ditujukan untuk**: Tim / AI Agent Server Portal Sekolah ERP (`Portal-sekolah-sinkron-dapodik` — Laravel 12 + Filament + MySQL) & Repo Bridge Client (`sinkron-dapodik-web`)
> **Tanggal Analisa**: 2026-12-30
> **Sumber Uji Riil**: Dapodik Lokal `versi 2027.b` (`http://localhost:5774`, SMP NEGERI 3 KEDUNGREJA)

---

## 1. Keputusan Arsitektur: Windows Bridge Client (`.exe`)

Website ERP di VPS/Hosting **tidak dapat mengambil data WebService Dapodik (`localhost:5774`) secara langsung** karena:
1. **Dari Server VPS (PHP)**: Dapodik lokal berjalan di jaringan privat (`127.0.0.1:5774`) di balik NAT/router ISP sekolah tanpa IP publik.
2. **Dari Browser Operator (JavaScript `fetch`)**: Terblokir oleh **CORS Preflight (`Authorization: Bearer`)**, **Private Network Access (PNA)**, dan **Mixed Content (`HTTPS` → `HTTP`)** karena Apache/PHP bawaan Dapodik tidak mengirimkan header opt-in CORS/PNA.

### Alur Arsitektur (`sinkron-dapodik-web` `.exe`)
```text
[Dapodik Lokal :5774]  <--->  [Sinkron Dapodik Bridge .exe (Windows)]  <--->  [Laravel ERP API (HTTPS)]
   (Bearer Token)                (Tarik, Join, Filter, Batch, HMAC)            (/api/v1/dapodik-bridge/*)
```

---

## 2. Model Autentikasi 4 Kunci Wajib (Seperti e-Rapor Bridge)

Agar setiap sekolah terisolasi aman dan tidak bisa saling menimpa data, Bridge Client (`.exe`) wajib menggunakan **4 kredensial** yang disimpan terenkripsi dengan **Windows DPAPI** (`crypt32.dll`):

| No | Kredensial | Fungsi & Sumber |
| :---: | :--- | :--- |
| **1** | **URL Web Portal Sekolah** | Domain Laravel ERP sekolah, mis. `https://portal.sekolah.sch.id` (atau `http://10.70.70.x:8000` saat testing WireGuard). |
| **2** | **NPSN Sekolah** | 8 digit NPSN resmi sekolah, divalidasi di sisi server ERP agar cocok dengan profil sekolah (`school_settings`). |
| **3** | **Bridge Key / School Key** | Kunci rahasia unik per sekolah (format mis. `PRTL-XXXX-XXXX-XXXX-XXXX` atau `HAFLA-XXXX-...`) yang di-generate di Panel Admin Filament ERP, digunakan untuk **tanda tangan HMAC-SHA256** pada setiap request API. |
| **4** | **Token WebService Dapodik** | Bearer Token dari menu *Pengaturan → Web Service* di Dapodik lokal (`IP Address: localhost`), dipakai `.exe` untuk menarik data dari `http://localhost:5774/WebService/...`. |

### Kontrak Header Autentikasi HMAC-SHA256 (Sisi Laravel Middleware)
Setiap request `POST /api/v1/dapodik-bridge/*` wajib menyertakan header:
```http
Content-Type: application/json; charset=utf-8
X-Bridge-NPSN: <NPSN_SEKOLAH>
X-Bridge-Timestamp: <UNIX_TIMESTAMP_DETIK>
X-Bridge-Signature: <HMAC_SHA256_HEX>
```
Rumus signature:
```text
signing_string = "{timestamp}\n{npsn}\n{raw_json_body}"
signature      = HMAC_SHA256(key=BRIDGE_KEY, msg=signing_string).hexdigest()
```
Validasi wajib di Laravel Middleware (`VerifyDapodikBridgeSignature`):
1. Selisih `abs(time() - timestamp) <= 300` detik — jika meleset, balas HTTP `401` dengan `code: "TIMESTAMP_EXPIRED"` **dan sertakan `"server_time": time()`** agar klien `.exe` otomatis melakukan *clock auto-offset* & retry 1x.
2. Verifikasi `hash_equals($expected, $signature)` menggunakan `bridge_api_key` dari `school_settings` / `.env`.
3. Verifikasi `X-Bridge-NPSN` cocok dengan NPSN sekolah di ERP (`NPSN_MISMATCH`).
4. Rate limit ramah batch sync (mis. `120 req/menit/IP`).

---

## 3. Hasil Scan Riil 5 Endpoint WebService Dapodik `2027.b`

Terverifikasi langsung terhadap `GET http://localhost:5774/WebService/<endpoint>?npsn=<NPSN>` (`Authorization: Bearer <token>`, IP `localhost`):

### A. `getSekolah` (1 objek — 25/26 field terisi)
* **Terisi**: `sekolah_id`, `nama`, `nss`, `npsn`, `bentuk_pendidikan_id`, `bentuk_pendidikan_id_str`, `status_sekolah`, `status_sekolah_str`, `alamat_jalan`, `rt`, `rw`, `kode_wilayah`, `kode_pos`, `nomor_telepon`, `email`, `website`, `is_sks`, `lintang`, `bujur`, `dusun`, `desa_kelurahan`, `kecamatan`, `kabupaten_kota`, `provinsi`, `is_sync_to_server`.
* **Kosong**: `nomor_fax`.

### B. `getGtk` (39 baris — 27/27 field terisi + 2 nested array)
* **Terisi**: `tahun_ajaran_id`, `ptk_terdaftar_id`, `ptk_id`, `ptk_induk`, `tanggal_surat_tugas`, `nama`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `agama_id`, `agama_id_str`, `nuptk`, `nik`, `jenis_ptk_id`, `jenis_ptk_id_str`, `jabatan_ptk_id`, `jabatan_ptk_id_str`, `status_kepegawaian_id`, `status_kepegawaian_id_str`, `nip`, `pendidikan_terakhir`, `bidang_studi_terakhir`, `pangkat_golongan_terakhir`, `rwy_pend_formal` (16 keys), `rwy_kepangkatan` (8 keys), `is_sync_to_server_ptk_terdaftar`, `is_sync_to_server_ptk`.
* **Tidak ada di `getGtk`**: Alamat GTK, No. HP, Email GTK, dan Foto *(solusi: join dengan `getPengguna` lewat `ptk_id` di `.exe`)*.

### C. `getRombonganBelajar` (22 rombel — 17/17 field terisi + 2 nested array)
* **Terisi**: `rombongan_belajar_id`, `nama`, `tingkat_pendidikan_id`, `tingkat_pendidikan_id_str`, `semester_id`, `jenis_rombel`, `jenis_rombel_str`, `kurikulum_id`, `kurikulum_id_str`, `id_ruang`, `id_ruang_str`, `moving_class`, `ptk_id`, `ptk_id_str`, `is_sync_to_server`, `anggota_rombel` (5 keys), `pembelajaran` (11 keys: `mata_pelajaran_id`, `nama_mata_pelajaran`, `ptk_id`, `jam_mengajar_per_minggu`, dll).

### D. `getPesertaDidik` (581 siswa — 40/40 field terisi)
* **Terisi**: `registrasi_id`, `jenis_pendaftaran_id`, `jenis_pendaftaran_id_str`, `nipd`, `tanggal_masuk_sekolah`, `sekolah_asal`, `peserta_didik_id`, `nama`, `nisn`, `jenis_kelamin`, `nik`, `tempat_lahir`, `tanggal_lahir`, `agama_id`, `agama_id_str`, `alamat_jalan`, `nomor_telepon_rumah`, `nomor_telepon_seluler`, `nama_ayah`, `pekerjaan_ayah_id`, `pekerjaan_ayah_id_str`, `nama_ibu`, `pekerjaan_ibu_id`, `pekerjaan_ibu_id_str`, `nama_wali`, `pekerjaan_wali_id`, `pekerjaan_wali_id_str`, `anak_keberapa`, `tinggi_badan`, `berat_badan`, `email`, `semester_id`, `is_sync_to_server`, `anggota_rombel_id`, `rombongan_belajar_id`, `tingkat_pendidikan_id`, `nama_rombel`, `kurikulum_id`, `kurikulum_id_str`, `kebutuhan_khusus`.
* **Tidak ada di `getPesertaDidik`**: `rt`, `rw`, `dusun`, `desa_kelurahan`, `kecamatan`, `kode_pos` (hanya `alamat_jalan` singkat), alamat ortu, NIK ortu, No. KK, No. KIP/KPS, dan foto.

### E. `getPengguna` (48 akun — 11/12 field terisi)
* **Terisi**: `pengguna_id`, `sekolah_id`, `username` (email), `nama`, `peran_id_str`, `password` *(hash!)*, `alamat`, `no_telepon`, `no_hp`, `ptk_id`, `is_sync_to_server`.
* **Aturan Keamanan Wajib**: Field `password` **WAJIB dibuang di sisi `.exe`** sebelum dikirim ke server ERP.

---

## 4. Peta Pemetaan Dapodik `2027.b` → Skema Database ERP (MySQL, UUID v4)

> **Catatan Database**: Portal Sekolah ERP **tetap memakai MySQL** (tidak perlu migrasi ke PostgreSQL) karena pertukaran data berupa JSON REST API dan kolom UUID `char(36)` sudah kompatibel 100%.

| Tabel ERP (MySQL) | Sumber Dapodik | Pemetaan Kolom & Transformasi |
| :--- | :--- | :--- |
| **`school_settings`** | `getSekolah` | `nama` → `school_name`; gabung `alamat_jalan + RT/RW + desa + kec + kab` → `school_address` |
| **`academic_years`** | `getRombonganBelajar` / `getGtk` | `tahun_ajaran_id = "2026"` → `start_year=2026`, `end_year=2027`, `name="2026/2027"` *(semester `20261` & `20262` masuk 1 tahun ajaran)* |
| **`teachers`** (+ `users`, `teacher_presensi_profiles`) | `getGtk` + join `getPengguna` (`ptk_id`) | `ptk_id` → `dapodik_id`; `nama` → `name`; `nip` → `nip` *(nullable)*; `jenis_kelamin` → `jenis_kelamin`; `no_hp` (dari `getPengguna`, format `628...`) → `no_hp`; `username` → `users.email` |
| **`classes`** | `getRombonganBelajar` *(filter `jenis_rombel == 1`)* | `rombongan_belajar_id` → `dapodik_id`; `nama` → `name`; `tingkat_pendidikan_id` → `grade_level` |
| **`class_academic_year`** | `getRombonganBelajar` | `(class_id, academic_year_id)` → `teacher_id` (wali kelas via `ptk_id`) |
| **`students`** (+ `users`, `student_presensi_profiles`) | `getPesertaDidik` | `peserta_didik_id` → `dapodik_id`; `nisn` → `nisn`; `nipd` → `nis`; `nama` → `name`; `jenis_kelamin` → `gender`; `tempat_lahir` → `birth_place`; `tanggal_lahir` → `birth_date`; `alamat_jalan` → `address` *(jika belum lengkap)*; `nomor_telepon_seluler` → `no_hp` (`628...`) |
| **`student_enrollments`** | `getPesertaDidik` / `anggota_rombel` | `(student_id, academic_year_id)` → `class_id`, `status='aktif'` |
| **`mata_pelajarans`** | `getRombonganBelajar` → `pembelajaran` | `mata_pelajaran_id` → `kode_mapel`; `nama_mata_pelajaran` → `nama_mapel` |
| **`pengajarans`** | `getRombonganBelajar` → `pembelajaran` | `(class_academic_year_id, teacher_id [via ptk_id], mata_pelajaran_id)` |

---

## 5. 5 Pengaman Wajib di Sisi Server Laravel ERP

1. **Tambah Kolom `dapodik_id` (`uuid`, `nullable`, `unique`)** pada `teachers`, `students`, `classes`, dan `mata_pelajarans` (mencegah duplikasi guru honorer tanpa NIP & variasi penamaan kelas `7A` vs `VII A`).
2. **Gunakan Service Layer ERP (Bukan Raw SQL Upsert)** agar siswa/guru baru otomatis dibuatkan akun **`users`** + Role Spatie (`siswa`/`guru`) + profil barcode **`student_presensi_profiles` / `teacher_presensi_profiles`**.
3. **Proteksi Data Non-Dapodik**: Jangan menimpa `students.address` jika sudah lengkap (RT/RW/Desa dari Excel `daftar_pd-*.xlsx`), `students.no_hp_orang_tua`, `photo_path`, `teachers.microsite_url`, dan `users.password`.
4. **Filter `jenis_rombel == 1` & Anti-Hard-Delete**: Hanya rombel reguler masuk `classes`. Siswa yang tidak muncul lagi di Dapodik **jangan dihapus** (terikat riwayat presensi/CBT/perpus) — kembalikan sebagai `missing_students` untuk verifikasi `lulus`/`mutasi`.
5. **Penanganan Perubahan NISN (VervalPD — Anti-Data Ganda)**:
   * **Sudah punya `dapodik_id`**: Karena `peserta_didik_id` tidak berubah saat VervalPD, server otomatis **update `students.nisn` pada record yang sama** (tidak membuat duplikat & tidak perlu hapus manual).
   * **Data lama belum punya `dapodik_id`**: Pencocokan berjenjang: (1) `dapodik_id` → (2) `nisn` → (3) deteksi kandidat duplikat via **`nis` (NIPD) sama** atau **`LOWER(name)` + `birth_date` sama** dengan NISN berbeda → masukkan ke `nisn_conflicts` agar admin klik **Gabung/Update NISN** (tidak langsung insert ganda).
   * Validasi *unique* `nisn` dan catat di log bila username/barcode siswa terdampak perubahan NISN.

---

## 6. Usulan Kontrak Endpoint REST API Laravel

* `POST /api/v1/dapodik-bridge/ping` → Verifikasi 4 kunci, kembalikan `school_name`, `npsn`, `active_academic_year`, `server_time`, dan statistik DB.
* `POST /api/v1/dapodik-bridge/sync-sekolah` → Update `school_settings`.
* `POST /api/v1/dapodik-bridge/sync-gtk` *(batch `chunk_size=100`)* → Upsert `teachers` + `users` + `teacher_presensi_profiles`.
* `POST /api/v1/dapodik-bridge/sync-rombel` *(batch `chunk_size=30`)* → Upsert `classes`, `class_academic_year`, `mata_pelajarans`, `pengajarans`.
* `POST /api/v1/dapodik-bridge/sync-siswa` *(batch `chunk_size=150`)* → Upsert `students` + `users` + `student_presensi_profiles` + `student_enrollments` + deteksi `nisn_conflicts`.
* `POST /api/v1/dapodik-bridge/update-alamat` *(opsional, dari Excel `daftar_pd-*.xlsx`)* → Lengkapi `students.address` (RT/RW/Dusun/Desa/Kecamatan).
