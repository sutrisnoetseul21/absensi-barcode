# 03 — Plan Implementasi Backend Laravel (`Portal-sekolah-sinkron-dapodik`)

> **Status**: Final Plan (Tersinkronisasi dengan Hasil Verifikasi Dapodik `2027.b` PC Windows)
> **Target Repo**: `Portal-sekolah-sinkron-dapodik` (Laravel 12 + Filament + MySQL)
> **Referensi**:
> - `docs/08-sinkron-dapodik/01-blueprint-sinkron-dapodik.md`
> - `docs/08-sinkron-dapodik/02-blueprint-testing-wireguard.md`
> - `docs/08-sinkron-dapodik/04-hasil-verifikasi-dapodik-windows.md`
> - `docs/08-sinkron-dapodik/PROMPT_ANALISA_SERVER.md`

---

## 1. Hasil Analisa Codebase Aktual

Sebelum merancang perubahan, seluruh tabel, model, importer, middleware, dan Filament panel eksisting telah diverifikasi:

| Tabel MySQL | Model Laravel | Temuan Penting di Codebase Saat Ini |
| :--- | :--- | :--- |
| `school_settings` | `App\Models\PengaturanSekolah` | Sudah memiliki `school_npsn` (dengan accessor `npsn`), `school_name`, `school_address`, `school_email`, `school_phone`, `school_level`, `school_status`, `academic_year_id_active`. Sudah menerapkan pola enkripsi `encrypted` (contoh: `cbt_api_key`). |
| `academic_years` | `App\Models\TahunAjaran` | UUID PK. `boot()` otomatis mengisi `name = "{start_year}/{end_year}"` dan otomatis menyinkronkan `school_settings.academic_year_id_active` saat `status = 'aktif'`. |
| `teachers` | `App\Models\Guru` | UUID PK, `SoftDeletes`, `nip` nullable unique, `user_id`, `jenis_kelamin`, `no_hp`, `photo_path`, `facebook_url`, `instagram_url`, `microsite_url`. Tidak ada auto-create `TeacherPresensiProfile` di `booted()` (harus dibuat eksplisit di Service). |
| `teacher_presensi_profiles` | `App\Models\TeacherPresensiProfile` | UUID PK, `teacher_id`, `barcode_code`, `barcode_active`. Pola di `GuruImport`: `barcode_code = nip` atau fallback `'2' . mt_rand(100000000, 999999999)`. |
| `students` | `App\Models\Siswa` | UUID PK, `SoftDeletes`, `nisn` unique, `nis` nullable unique. **Sudah lengkap** dengan kolom `gender`, `birth_place`, `birth_date`, `religion`, `address`, `no_hp`, `previous_school`, `admission_date`, `admission_class`, `child_order`, `nama_ayah`, `pekerjaan_ayah`, `nama_ibu`, `pekerjaan_ibu`, `nama_wali`, `pekerjaan_wali`, `no_hp_orang_tua`, `photo_path`, `status`. **`Siswa::booted()` otomatis membuat `StudentPresensiProfile` (`barcode_code = nisn`, `barcode_active = true`)** saat `Siswa::create()`. |
| `student_presensi_profiles` | `App\Models\StudentPresensiProfile` | UUID PK, `student_id`, `barcode_code`, `barcode_active`. |
| `classes` | `App\Models\Kelas` | UUID PK, `SoftDeletes`, `name`, `grade_level` (`tinyInteger`), `major`. |
| `class_academic_year` | `App\Models\KelasAjaran` | UUID PK, unique `(class_id, academic_year_id)`, `teacher_id` (wali kelas, nullable). |
| `student_enrollments` | `App\Models\EnrollmentSiswa` | UUID PK, unique `(student_id, academic_year_id)`, `class_id`, `status` (`aktif|naik|tinggal|pindah|lulus`). |
| `mata_pelajarans` | `App\Models\MataPelajaran` | **Auto-increment integer PK** (bukan UUID), `nama_mapel`, `kode_mapel`, `kategori`, `kkm_default`. *Catatan*: `mata_pelajaran_id` dari Dapodik berupa kode numerik/string (bukan UUID), sehingga `dapodik_id` di tabel ini harus bertipe `string(50)`, bukan `uuid`. |
| `pengajarans` | `App\Models\Pengajaran` | UUID PK, `class_academic_year_id`, `teacher_id`, `mata_pelajaran_id`. Pivot tambahan `teacher_mata_pelajaran` juga digunakan (`Guru::mataPelajarans()`). |
| `users` | `App\Models\User` | UUID PK, Spatie `HasRoles`, `email` unique, `password` (`hashed`), `teacher_id`, `no_hp`, `must_change_password`. Role eksisting: **`wali_kelas`** (untuk guru/portal guru, lihat `GuruImport` & `bootstrap/app.php`) dan **`siswa`** (untuk portal siswa, lihat `SiswaDapodikImport`). |

### Catatan Kritis dari Importer Eksisting (`GuruImport` & `SiswaDapodikImport`)
1. **Role Guru**: Di aplikasi ini, role standar untuk akun guru agar dapat login ke `/portal-guru` adalah **`wali_kelas`** (bukan `guru`). Setelah tambah/update guru, aplikasi memanggil `KelompokGuruWali::syncAllTeachers()`.
2. **Email Sintetis & Password Default**:
   - **Guru**: Jika email dari `getPengguna` (`username`) valid, gunakan email tersebut (cek konflik unique di `users.email`). Jika tidak ada, pakai `UsernameHelper::generateForGuru($name, $nip, $excludeId) . '@' . config('school.email_domain', 'sekolah.sch.id')`. Password default akun baru: `'password'` (mengikuti `GuruImport`, atau bisa diset `must_change_password = true`).
   - **Siswa**: Email sintetis `"{nisn}@siswa.sekolah.local"`, password default = `nisn` (mengikuti `SiswaDapodikImport`).
   - **Proteksi**: Akun `users` yang sudah ada **tidak pernah** ditimpa `password`-nya oleh sync Dapodik.
3. **Middleware & Routing**: Laravel 12 memakai `bootstrap/app.php` untuk alias middleware dan `routes/api.php` (sudah punya prefix `/api/v1/...`).
4. **Filament Panels**: Ada 3 panel: `admin` (`/admin`, autodiscover `app/Filament/Pages`), `akademik` (`/portal-akademik`), dan `sistem` (`/portal-sistem`, registrasi eksplisit di `SistemPanelProvider`).

---

## 2. Arsitektur Backend yang Akan Dibangun

```text
Request POST /api/v1/dapodik-bridge/*
   │
   ▼
[Middleware: VerifyDapodikBridgeSignature] + [throttle:120,1]
   ├── Validasi dapodik_bridge_enabled & keberadaan key
   ├── Validasi X-Bridge-NPSN == school_settings.school_npsn (fallback .env)
   ├── Validasi X-Bridge-Timestamp (toleransi ±300 detik; balas server_time jika expired)
   └── Validasi X-Bridge-Signature == HMAC-SHA256("{ts}\n{npsn}\n{raw_body}", bridge_key)
   │
   ▼
[Controller: App\Http\Controllers\Api\DapodikBridgeController]
   ├── ping()
   ├── syncSekolah()
   ├── syncGtk()
   ├── syncRombel()
   ├── syncSiswa()
   └── updateAlamat()
   │
   ▼
[Service Layer: App\Services\DapodikBridge\*]
   ├── DapodikBridgeAuthService       (resolusi NPSN/Key, generate key, verifikasi HMAC)
   ├── DapodikSekolahSyncService      (update school_settings secara aman)
   ├── DapodikGtkSyncService          (upsert Guru + User + TeacherPresensiProfile + KelompokGuruWali)
   ├── DapodikRombelSyncService       (upsert TahunAjaran, Kelas, KelasAjaran, MataPelajaran, Pengajaran)
   ├── DapodikSiswaSyncService        (waterfall matching, VervalPD conflict, Enrollment, missing_students)
   ├── DapodikAlamatSyncService       (lengkapi students.address dari Excel daftar_pd-*.xlsx)
   └── DapodikSyncLoggerService       (catat metrik ke dapodik_sync_logs & update last_sync_at)
   │
   ▼
[Filament Admin UI: App\Filament\Pages\DapodikBridgePage]
   ├── Konfigurasi Bridge (Toggle, NPSN, Generate/Copy Bridge Key, URL Endpoint)
   ├── Riwayat Sinkronisasi (dapodik_sync_logs)
   └── Resolusi Konflik NISN VervalPD (dapodik_nisn_conflicts: Gabung/Update NISN / Abaikan)
```

---

## 3. Rencana Tahapan Implementasi

### Fase 1 — Migrasi Database & Pembaruan Model

1. **Migrasi 1: Tambah kolom `dapodik_id` ke tabel master** (`*_add_dapodik_id_to_master_tables.php`)
   - `teachers`: `uuid('dapodik_id')->nullable()->unique()->after('id')`
   - `students`: `uuid('dapodik_id')->nullable()->unique()->after('id')`
   - `classes`: `uuid('dapodik_id')->nullable()->unique()->after('id')`
   - `mata_pelajarans`: `string('dapodik_id', 50)->nullable()->unique()->after('id')` *(kode integer Kemendikbud seperti `500010000`, disimpan sebagai string)*
   - `pengajarans`: `uuid('dapodik_pembelajaran_id')->nullable()->unique()->after('id')` *(defensif untuk mendukung team-teaching / guru mapel Agama berbeda dalam 1 rombel)*

2. **Migrasi 2: Tambah konfigurasi Bridge ke `school_settings`** (`*_add_dapodik_bridge_to_school_settings_table.php`)
   - `dapodik_bridge_enabled` (`boolean`, default `false`)
   - `dapodik_bridge_key` (`text`, nullable — di-cast `encrypted` di model `PengaturanSekolah`)
   - `dapodik_bridge_last_sync_at` (`timestamp`, nullable)
   - *Catatan*: NPSN langsung memakai kolom `school_npsn` yang sudah ada di `school_settings`.

3. **Migrasi 3: Tabel `dapodik_sync_logs`** (`*_create_dapodik_sync_logs_table.php`)
   - `id` (uuid PK)
   - `endpoint` (string: `ping`, `sync-sekolah`, `sync-gtk`, `sync-rombel`, `sync-siswa`, `update-alamat`)
   - `batch_id` (string, nullable — untuk mengikat beberapa chunk dalam 1 sesi sync dari `.exe`)
   - `chunk_index` (unsignedInteger, nullable), `total_chunks` (unsignedInteger, nullable)
   - `status` (enum/string: `success`, `partial`, `failed`)
   - `total_received`, `created_count`, `updated_count`, `skipped_count`, `conflict_count`, `error_count` (unsignedInteger, default 0)
   - `duration_ms` (unsignedInteger, nullable)
   - `ip_address` (string(45), nullable)
   - `summary` (json, nullable — detail ringkas warning/error)
   - `error_message` (text, nullable)
   - `timestamps`

4. **Migrasi 4: Tabel `dapodik_nisn_conflicts`** (`*_create_dapodik_nisn_conflicts_table.php`)
   - `id` (uuid PK)
   - `student_id` (foreignUuid → `students.id`, cascadeOnDelete)
   - `dapodik_id` (uuid, nullable — `peserta_didik_id` dari Dapodik)
   - `current_nisn` (string(30))
   - `incoming_nisn` (string(30))
   - `incoming_nis` (string(30), nullable)
   - `incoming_name` (string(255))
   - `match_reason` (string(50): `nis_match` | `name_birth_date_match`)
   - `payload` (json — snapshot payload siswa dari Dapodik agar bisa langsung diterapkan saat admin klik Gabung)
   - `status` (string(20), default `pending`: `pending`, `merged`, `ignored`)
   - `resolved_by` (foreignUuid nullable → `users.id`, nullOnDelete)
   - `resolved_at` (timestamp, nullable)
   - `timestamps`
   - Unique/index pada `['student_id', 'incoming_nisn', 'status']` agar sync berulang tidak menumpuk duplikat konflik yang sama.

5. **Update Model**:
   - Tambah `'dapodik_id'` ke `$fillable` pada `Guru`, `Siswa`, `Kelas`, `MataPelajaran`, serta `'dapodik_pembelajaran_id'` ke `$fillable` pada `Pengajaran`.
   - Tambah `'dapodik_bridge_enabled'`, `'dapodik_bridge_key'`, `'dapodik_bridge_last_sync_at'` ke `$fillable` dan `$casts` (`boolean`, `encrypted`, `datetime`) pada `PengaturanSekolah`.
   - Buat model baru `App\Models\DapodikSyncLog` dan `App\Models\DapodikNisnConflict`.

---

### Fase 2 — Config, Autentikasi 4 Kunci (HMAC-SHA256), & Middleware

1. **File Config**: `config/dapodik_bridge.php`
   ```php
   return [
       'fallback_npsn'       => env('DAPODIK_BRIDGE_NPSN'),
       'fallback_key'        => env('DAPODIK_BRIDGE_KEY'),
       'allow_env_fallback'  => env('DAPODIK_BRIDGE_ALLOW_ENV_FALLBACK', false),
       'timestamp_tolerance' => (int) env('DAPODIK_BRIDGE_TIMESTAMP_TOLERANCE', 300),
       'rate_limit_per_min'  => (int) env('DAPODIK_BRIDGE_RATE_LIMIT', 120),
       'key_prefix'          => 'PRTL',
   ];
   ```
   - Di produksi: `school_settings` (`school_npsn` + `dapodik_bridge_key` terenkripsi) adalah sumber kebenaran utama.
   - Saat testing WireGuard lokal: cukup isi di `school_settings` lewat Filament, atau aktifkan `DAPODIK_BRIDGE_ALLOW_ENV_FALLBACK=true` bersama `DAPODIK_BRIDGE_NPSN` & `DAPODIK_BRIDGE_KEY` di `.env` (sesuai `02-blueprint-testing-wireguard.md`).

2. **Middleware `App\Http\Middleware\VerifyDapodikBridgeSignature`**:
   - Didaftarkan di `bootstrap/app.php` sebagai alias `'auth.dapodik-bridge'`.
   - Urutan validasi:
     1. Ambil konfigurasi aktif (DB `school_settings` → fallback `.env` bila diizinkan). Jika bridge nonaktif atau key/npsn belum diset → `503` `{ "status": "error", "code": "BRIDGE_NOT_CONFIGURED", "message": "..." }`.
     2. Pastikan 3 header ada & tidak kosong: `X-Bridge-NPSN`, `X-Bridge-Timestamp`, `X-Bridge-Signature` → jika kurang, `400` `MISSING_HEADERS`.
     3. Pastikan `X-Bridge-Timestamp` numerik dan `abs(time() - (int) $ts) <= 300`. Jika meleset → `401`:
        ```json
        {
          "status": "error",
          "code": "TIMESTAMP_EXPIRED",
          "message": "Selisih waktu client dan server melebihi 300 detik.",
          "server_time": 1798636800
        }
        ```
        *(Klien `.exe` menggunakan `server_time` untuk auto-offset jam & retry 1x).*
     4. Validasi `X-Bridge-NPSN` cocok dengan NPSN sekolah → jika tidak cocok, `403` `NPSN_MISMATCH`.
     5. Hitung:
        ```php
        $rawBody = $request->getContent();
        $signingString = "{$timestamp}\n{$npsn}\n{$rawBody}";
        $expected = hash_hmac('sha256', $signingString, $bridgeKey);
        ```
        Cocokkan dengan `hash_equals($expected, strtolower($signature))`. Jika gagal → `401` `INVALID_SIGNATURE`.

3. **Route Group di `routes/api.php`**:
   ```php
   Route::prefix('dapodik-bridge')
       ->middleware(['auth.dapodik-bridge', 'throttle:120,1'])
       ->group(function () {
           Route::post('/ping', [DapodikBridgeController::class, 'ping']);
           Route::post('/sync-sekolah', [DapodikBridgeController::class, 'syncSekolah']);
           Route::post('/sync-gtk', [DapodikBridgeController::class, 'syncGtk']);
           Route::post('/sync-rombel', [DapodikBridgeController::class, 'syncRombel']);
           Route::post('/sync-siswa', [DapodikBridgeController::class, 'syncSiswa']);
           Route::post('/update-alamat', [DapodikBridgeController::class, 'updateAlamat']);
       });
   ```

---

### Fase 3 — Kontrak Endpoint API & Service Layer (5 Pengaman Wajib)

> **Catatan Standar Response & Kontrak Tipe Data (Sesuai Verifikasi `04-hasil-verifikasi-dapodik-windows.md`)**:
> - Semua endpoint mengembalikan JSON konsisten dengan `status` (`"ok"` | `"error"`), `message`, `server_time`, dan `data`.
> - **`chunk_index`** disepakati **1-based** (`1` sampai `total_chunks`).
> - **Toleransi tipe JSON `int|string`**: Field kode/angka dari Dapodik (`jenis_rombel`, `tingkat_pendidikan_id`, `status_sekolah`, `jenis_ptk_id`, `anak_keberapa`, `jam_mengajar_per_minggu`, `mata_pelajaran_id`) dapat diterima baik sebagai `string` maupun `integer` lalu di-cast aman di backend.
> - **Normalisasi Nomor HP Terpusat (`DapodikNormalizer`)**: Menangani `08...`, `+628...`, `628...`, **dan `8...` (tanpa awalan `0`/`62` yang muncul di 23/48 akun `getPengguna`)** menjadi format `628...`; nilai kotor seperti `"0"`, `"-"`, atau `< 9` digit dianggap `null`.
> - **Normalisasi Alamat Anti-Prefix Dobel**: Karena Dapodik sudah menyertakan prefix `"Kab. "` dan `"Kec. "`, helper alamat mengecek prefix sebelum menambahkan `"Kec. "`/`"Kab. "`, melakukan zero-padding RT/RW (`"1"` → `"01"`), dan merapikan `desa_kelurahan`.

#### 1. `POST /api/v1/dapodik-bridge/ping`
- **Request Body**: `{}` (atau opsional `{"client_version": "1.0.0", "dapodik_version": "2027.b"}`)
- **Response `200`**:
  ```json
  {
    "status": "ok",
    "message": "Koneksi Dapodik Bridge valid.",
    "server_time": 1798636800,
    "data": {
      "school_name": "SMP NEGERI 3 KEDUNGREJA",
      "npsn": "20331747",
      "active_academic_year": {
        "id": "uuid",
        "name": "2026/2027",
        "start_year": 2026,
        "end_year": 2027
      },
      "active_semester": "ganjil",
      "stats": {
        "teachers": 39,
        "classes": 22,
        "students_active": 581,
        "mata_pelajarans": 14,
        "pending_nisn_conflicts": 0
      },
      "last_sync_at": "2026-12-30T20:00:00+07:00"
    }
  }
  ```

#### 2. `POST /api/v1/dapodik-bridge/sync-sekolah`
- **Request Body**: Field dari `getSekolah` (`nama`, `npsn`, `bentuk_pendidikan_id_str`, `status_sekolah_str`, `alamat_jalan`, `rt`, `rw`, `dusun`, `desa_kelurahan`, `kecamatan`, `kabupaten_kota`, `provinsi`, `kode_pos`, `nomor_telepon`, `email`).
- **Logika & Pengaman**:
  - Update `school_name`, `school_npsn` (hanya jika kosong/sama), `school_address` (digabung rapi dengan anti-prefix dobel untuk `Kab.`/`Kec.` dan zero-padding `RT`/`RW`: `alamat_jalan, RT 01/RW 09, Dusun, Desa/Kel, Kec. ..., Kab. ..., Kode Pos`), `school_email` (jika valid), `school_phone` (jika terisi), `kota` (dari `kabupaten_kota` dibersihkan/disimpan jika belum diisi), `school_level` (map `bentuk_pendidikan_id_str` seperti `"SMP"` / `"SD"` / `"SMA"` / `"SMK"`), `school_status` (map `status_sekolah_str` `"Negeri"`/`"Swasta"` atau `"1"`/`"2"` → `'negeri'`/`'swasta'`).
  - **TIDAK menyentuh**: `school_logo_path`, `district_logo_path`, `principal_signature_path`, `hero_image_path`, `login_background_path`, pengaturan tema, maintenance, WA, presensi, CBT, dan `dapodik_bridge_key`.
  - Hapus cache `public_pengaturan_sekolah`.

#### 3. `POST /api/v1/dapodik-bridge/sync-gtk` *(batch `chunk_size=100`)*
- **Request Body**:
  ```json
  {
    "batch_id": "uuid-sesi-sync",
    "chunk_index": 1,
    "total_chunks": 1,
    "tahun_ajaran_id": "2026",
    "items": [
      {
        "ptk_id": "uuid-dapodik",
        "nama": "Nama Guru, S.Pd.",
        "nip": "198001012005011001",
        "jenis_kelamin": "L",
        "jenis_ptk_id": 3,
        "jenis_ptk_id_str": "Guru Mapel",
        "jabatan_ptk_id_str": "Guru Ahli Pertama",
        "status_kepegawaian_id_str": "PNS",
        "email": "guru@sekolah.sch.id",
        "no_hp": "08123456789"
      }
    ]
  }
  ```
- **Logika & Pengaman**:
  - **Sanitasi keamanan**: Abaikan field `password` jika secara tidak sengaja masih terbawa dari payload client.
  - **Pencocokan berjenjang (Anti-Duplikat Guru Honorer tanpa NIP)**:
    1. Cari `Guru::withTrashed()->where('dapodik_id', $ptkId)`.
    2. Jika tidak ketemu & NIP terisi (digit only) → cari `Guru::withTrashed()->where('nip', $nip)` (lalu ikat `dapodik_id = $ptkId`).
    3. Jika masih tidak ketemu → cari `Guru::withTrashed()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($nama))])` yang `dapodik_id`-nya masih `null` (lalu ikat `dapodik_id = $ptkId`).
    4. Jika tidak ketemu → buat `Guru` baru dengan `dapodik_id = $ptkId`.
    - *Catatan SoftDelete*: Jika record ketemu dalam kondisi `trashed()`, jangan paksa restore diam-diam — catat di `skipped` dengan alasan `soft_deleted` (atau opsional restore bila flag eksplisit).
  - **Normalisasi `no_hp`**: Format ke `628...` via `DapodikNormalizer::normalizePhone()` (tangani `8...`, `08...`, `+628...`, `628...`; nilai `"0"`/`"-"` → `null`). Jangan timpa `no_hp` eksisting dengan `null`/kosong.
  - **Proteksi Kolom Non-Dapodik**: Jangan menimpa `photo_path`, `facebook_url`, `instagram_url`, `microsite_url`, dan `users.password`.
  - **Akun `users` + Role + Barcode**:
    - Buat/tautkan `User` (email dari `getPengguna` jika valid & belum dipakai user lain, jika tidak pakai `UsernameHelper::generateForGuru(...)`).
    - Assign role **`wali_kelas`** (pastikan role dibuat via `Role::firstOrCreate`).
    - Pastikan `TeacherPresensiProfile` ada (`barcode_code = nip` atau `'2' . mt_rand(100000000, 999999999)`, `barcode_active = true`).
  - Panggil `KelompokGuruWali::syncAllTeachers()` pada chunk terakhir (`chunk_index === total_chunks`).

#### 4. `POST /api/v1/dapodik-bridge/sync-rombel` *(batch `chunk_size=30`)*
- **Request Body**:
  ```json
  {
    "batch_id": "uuid-sesi-sync",
    "chunk_index": 1,
    "total_chunks": 1,
    "semester_id": "20261",
    "items": [
      {
        "rombongan_belajar_id": "uuid-rombel",
        "nama": "7A",
        "tingkat_pendidikan_id": 7,
        "jenis_rombel": 1,
        "semester_id": "20261",
        "ptk_id": "uuid-wali-kelas",
        "pembelajaran": [
          {
            "pembelajaran_id": "uuid-pembelajaran",
            "mata_pelajaran_id": 500010000,
            "mata_pelajaran_id_str": "Pendidikan Jasmani, Olahraga, dan Kesehatan",
            "nama_mata_pelajaran": "Pendidikan Jasmani, Olahraga, dan Kesehatan",
            "ptk_id": "uuid-guru-mapel",
            "jam_mengajar_per_minggu": "3"
          }
        ]
      }
    ]
  }
  ```
- **Logika & Pengaman**:
  - **Filter Wajib**: Hanya proses item dengan `(int) jenis_rombel === 1` (rombel reguler). Selain itu (ekskul, kelas teori, dll.) masuk hitungan `skipped`.
  - **Tahun Ajaran & Semester**:
    - Ekstrak `start_year = (int) substr($semesterId, 0, 4)`, `end_year = $startYear + 1`, semester digit ke-5 (`1` → `ganjil`, `2` → `genap`).
    - Cari `TahunAjaran` dengan `start_year` & `end_year` tersebut (buat jika belum ada; aktifkan bila belum ada TA aktif). Jangan menimpa TA aktif sekolah jika sedang berbeda tanpa diminta — gunakan TA yang cocok untuk `class_academic_year`.
  - **Upsert `classes`**:
    - Pencocokan: (1) `dapodik_id = rombongan_belajar_id`, (2) fallback nama ternormalisasi (hapus prefix `"Kelas "` + spasi + angka romawi `VII`→`7`/`VIII`→`8`/`IX`→`9`, mis. `"Kelas 7A"` dari Dapodik otomatis cocok dengan `"7A"` eksisting di ERP yang `dapodik_id`-nya masih `null`), lalu simpan `dapodik_id`.
    - Untuk kelas baru, simpan nama bersih (mis. strip prefix `"Kelas "` jika sesuai pola ERP, atau pertahankan nama eksisting saat update agar tidak mengubah tampilan kelas yang sudah mapan). Isi `grade_level` (`(int) tingkat_pendidikan_id`).
  - **Upsert `class_academic_year`**:
    - Resolve `teacher_id` dari `teachers.dapodik_id = ptk_id`.
    - `KelasAjaran::updateOrCreate(['class_id' => $kelas->id, 'academic_year_id' => $ta->id], ['teacher_id' => $waliId])` (jika `$waliId` null, jangan hapus wali kelas eksisting yang mungkin di-assign manual).
  - **Upsert `mata_pelajarans` & `pengajarans`**:
    - Nama mapel diambil dari `nama_mata_pelajaran` (fallback `mata_pelajaran_id_str`). Cari `MataPelajaran` via `dapodik_id = (string) mata_pelajaran_id` → fallback `LOWER(TRIM(nama_mapel))` → buat baru (`kode_mapel` auto-singkatan unik, `kategori = 'Umum'`).
    - Untuk tiap baris `pembelajaran` yang `ptk_id`-nya ter-resolve ke `Guru`:
      - Jika `pembelajaran_id` tersedia: match via `dapodik_pembelajaran_id` → fallback `(class_academic_year_id, mata_pelajaran_id, teacher_id)`, lalu simpan `dapodik_pembelajaran_id`. Mendukung aman kasus *team teaching* / guru Agama berbeda dalam 1 rombel.
      - `Guru::mataPelajarans()->syncWithoutDetaching([$mapel->id])`.

#### 5. `POST /api/v1/dapodik-bridge/sync-siswa` *(batch `chunk_size=150`)*
- **Request Body**:
  ```json
  {
    "batch_id": "uuid-sesi-sync",
    "chunk_index": 1,
    "total_chunks": 4,
    "semester_id": "20261",
    "all_active_dapodik_ids": ["uuid-1", "uuid-2"],
    "items": [
      {
        "peserta_didik_id": "uuid-siswa",
        "nisn": "0123456789",
        "nipd": "24001",
        "nama": "Ahmad Fauzi",
        "jenis_kelamin": "L",
        "tempat_lahir": "Cilacap",
        "tanggal_lahir": "2012-05-14",
        "agama_id_str": "Islam",
        "alamat_jalan": "Jl. Raya Kedungreja",
        "nomor_telepon_seluler": "08561234567",
        "sekolah_asal": "SDN 1 Kedungreja",
        "tanggal_masuk_sekolah": "2025-07-14",
        "anak_keberapa": 1,
        "nama_ayah": "...",
        "pekerjaan_ayah_id_str": "...",
        "nama_ibu": "...",
        "pekerjaan_ibu_id_str": "...",
        "nama_wali": "...",
        "pekerjaan_wali_id_str": "...",
        "rombongan_belajar_id": "uuid-rombel",
        "nama_rombel": "7A",
        "tingkat_pendidikan_id": 7
      }
    ]
  }
  ```
  *Catatan desain multi-batch*: Pada chunk terakhir (`chunk_index === total_chunks`), client boleh menyertakan `all_active_dapodik_ids` (daftar seluruh `peserta_didik_id` aktif dari Dapodik). Dengan begitu, server bisa menghitung `missing_students` secara akurat tanpa salah deteksi akibat pemecahan chunk!
- **Logika Waterfall Matching & Penanganan VervalPD (Anti-Data Ganda)**:
  1. **Prioritas 1 — Match by `dapodik_id`**:
     - Ketemu `Siswa` dengan `dapodik_id == peserta_didik_id`.
     - Jika `incoming_nisn` berbeda dari `$siswa->nisn` (kasus **VervalPD**):
       - Cek apakah `incoming_nisn` sudah dipakai siswa lain (jika ya → catat konflik & skip agar tidak error unique constraint).
       - Jika aman → **otomatis update `$siswa->nisn = $incomingNisn`**, update `student_presensi_profiles.barcode_code = $incomingNisn` (bila barcode lama == NISN lama), dan update `users.email` bila masih berformat sintetis `"{nisn_lama}@siswa.sekolah.local"`. Catat event perubahan NISN di log & response (`nisn_updated`).
  2. **Prioritas 2 — Match by `nisn`**:
     - Ketemu `Siswa` dengan `nisn == incoming_nisn` (data lama sebelum ada `dapodik_id`).
     - Ikat `$siswa->dapodik_id = $pesertaDidikId` dan lakukan update aman.
  3. **Prioritas 3 — Deteksi Kandidat Duplikat VervalPD (Data lama belum punya `dapodik_id`, NISN sudah berubah)**:
     - Cari `Siswa` (aktif, `dapodik_id IS NULL`) yang:
       - `nis == nipd` (jika `nipd` tidak kosong), **ATAU**
       - `LOWER(TRIM(name)) == LOWER(TRIM(nama))` **DAN** `birth_date == tanggal_lahir` (jika `tanggal_lahir` terisi).
     - Jika ketemu kandidat dengan NISN berbeda:
       - **JANGAN INSERT BARU!**
       - Simpan/update baris di tabel `dapodik_nisn_conflicts` (`status = 'pending'`) dan kembalikan di array `nisn_conflicts` pada response JSON.
  4. **Prioritas 4 — Siswa Benar-Benar Baru**:
     - Buat `User` (`email = "{nisn}@siswa.sekolah.local"`, `password = Hash::make($nisn)`, role `siswa`).
     - Buat `Siswa` (`status = 'aktif'`, `dapodik_id = $pesertaDidikId`, semua field biodata & ortu) → `Siswa::booted()` otomatis membuat `StudentPresensiProfile`.
- **Proteksi Data Non-Dapodik pada Update**:
  - **`address`**: Hanya diisi jika `students.address` masih kosong/pendek, **JANGAN ditimpa** jika sudah mengandung informasi lebih lengkap (mis. mengandung `RT` / `RW` / `Desa` / `Kelurahan` atau panjang alamat eksisting lebih lengkap dari `alamat_jalan` singkat WebService).
  - **Kolom yang TIDAK PERNAH ditimpa**: `no_hp_orang_tua`, `photo_path`, `status` (jika sudah `lulus`/`mutasi`, jangan otomatis balikkan jadi `aktif` tanpa aksi admin), dan `users.password`.
  - **Normalisasi Field Biodata**:
    - `nipd` (`nis`): 33% siswa di Dapodik punya `nipd` kosong → normalisasi string kosong/`"-"` menjadi `null` (tidak error unique constraint).
    - `anak_keberapa` (`child_order`): cast integer; nilai `"0"` atau `<= 0` → `null`.
    - `agama_id_str` (`religion`): normalisasi kapitalisasi (`"lainnya"` → `"Lainnya"`, pertahankan `"Kepercayaan kpd Tuhan YME"`).
    - `no_hp` siswa: normalisasi via `DapodikNormalizer::normalizePhone()` (nilai `"0"`/`"-"` → `null`), jangan timpa `no_hp` eksisting dengan `null`.
    - Data orang tua/wali (`nama_ayah`, `nama_ibu`, `nama_wali`, `pekerjaan_*`): string kosong/`"-"` → `null`.
- **Enrollment Rombel (`student_enrollments`)**:
  - Resolve `class_id` dari `classes.dapodik_id = rombongan_belajar_id` (fallback normalisasi nama kelas `nama_rombel`, mis. `"Kelas 7A"` → `"7A"`).
  - `EnrollmentSiswa::updateOrCreate(['student_id' => $siswa->id, 'academic_year_id' => $ta->id], ['class_id' => $classId, 'status' => 'aktif'])`.
- **Anti-Hard-Delete & `missing_students`**:
  - Server **tidak pernah menghapus** siswa yang tidak ada di payload.
  - Jika `all_active_dapodik_ids` dikirim (pada chunk terakhir), server mencari siswa dengan `status = 'aktif'` di tahun ajaran aktif yang `dapodik_id`-nya tidak masuk daftar (atau belum punya `dapodik_id`), lalu mengembalikannya di `data.missing_students` (id, nisn, nis, name, class_name) untuk diverifikasi admin sebagai `lulus` / `mutasi`.

#### 6. `POST /api/v1/dapodik-bridge/update-alamat` *(Opsional dari Excel `daftar_pd-*.xlsx`)*
- **Request Body**:
  ```json
  {
    "items": [
      {
        "nisn": "0123456789",
        "alamat": "Jl. Raya Kedungreja",
        "rt": "02",
        "rw": "05",
        "dusun": "Ciklapa",
        "desa_kelurahan": "Kedungreja",
        "kecamatan": "Kedungreja",
        "kode_pos": "53263"
      }
    ]
  }
  ```
- **Logika**: Cocokkan siswa via `dapodik_id` (jika ada) atau `nisn`, rakit string alamat lengkap (`"{alamat}, RT {rt}/RW {rw}, Dusun {dusun}, Desa/Kel. {desa_kelurahan}, Kec. {kecamatan} {kode_pos}"`), dan perbarui `students.address`.

---

### Fase 4 — Panel Admin Filament (`DapodikBridgePage`)

Menambahkan halaman khusus **Integrasi Dapodik Bridge** di Panel Admin (`/admin`, grup `Pengaturan Sistem`, akses khusus Super Admin — serta opsional tautan di Panel Sistem):

1. **Tab 1 — Koneksi & 4 Kunci Bridge**:
   - Toggle **Aktifkan Dapodik Bridge API** (`dapodik_bridge_enabled`).
   - Info Read-Only (dengan tombol Salin/Copy):
     - **URL Web Portal Sekolah**: `config('app.url')`
     - **NPSN Sekolah**: dari `school_settings.school_npsn` (dengan peringatan jika belum diisi di Pengaturan Sekolah).
   - **Bridge Key (`PRTL-XXXX-XXXX-XXXX-XXXX`)**:
     - Disimpan terenkripsi (`encrypted` cast), ditampilkan masked/revealable + tombol Copy.
     - Action **Generate / Regenerate Bridge Key** (dengan modal konfirmasi bahwa key lama langsung tidak berlaku).
   - Ringkasan status: Waktu sinkronisasi terakhir & jumlah konflik NISN pending.

2. **Tab 2 — Konflik NISN (VervalPD)**:
   - Daftar baris `dapodik_nisn_conflicts` berstatus `pending`, menampilkan: Nama Siswa, NIS, NISN Lama (ERP) vs NISN Baru (Dapodik), Alasan Kecocokan (`NIS Sama` / `Nama + Tgl Lahir Sama`).
   - 2 Tombol Aksi per baris:
     - **Gabung & Update NISN**: Menjalankan transaksi DB → update `students.nisn`, `students.dapodik_id`, biodata aman, `student_presensi_profiles.barcode_code` (jika sebelumnya == NISN lama), dan `users.email` (jika sintetis lama), lalu tandai `merged`.
     - **Abaikan**: Tandai `ignored` (tidak memunculkan konflik yang sama lagi).

3. **Tab 3 — Riwayat Sinkronisasi (`dapodik_sync_logs`)**:
   - Tabel log 50 sinkronisasi terakhir: waktu, endpoint, status badge (`success`/`partial`/`failed`), jumlah received/created/updated/skipped/conflict, durasi (ms), IP asal.

---

### Fase 5 — Verifikasi Otomatis (PHPUnit) & Persiapan Testing WireGuard

1. **Automated Feature Tests** (`tests/Feature/Api/DapodikBridgeTest.php`):
   - **Auth & Security**:
     - Menolak request tanpa header (`400 MISSING_HEADERS`)
     - Menolak Bridge Key salah (`401 INVALID_SIGNATURE`)
     - Menolak NPSN tidak cocok (`403 NPSN_MISMATCH`)
     - Menolak timestamp selisih > 300 detik (`401 TIMESTAMP_EXPIRED` + mengembalikan `server_time`)
     - Menerima request valid dengan HMAC-SHA256 (`200 OK`)
   - **Sync Sekolah**: Update `school_name`, `school_address`, dll. tanpa menghapus `school_logo_path` & `principal_signature_path`.
   - **Sync GTK**: Membuat `Guru` + `User` (role `wali_kelas`) + `TeacherPresensiProfile`; sync ulang ke-2 menghasilkan **0 duplikat** termasuk guru honorer tanpa NIP; field `password` dari payload diabaikan; `microsite_url` & `photo_path` tidak tertimpa.
   - **Sync Rombel**: Hanya `jenis_rombel == 1` masuk `classes`; `class_academic_year` terisi wali kelas; `mata_pelajarans` & `pengajarans` terisi otomatis; sync ulang ke-2 idempoten.
   - **Sync Siswa**: Membuat `Siswa` + `User` (role `siswa`) + `StudentPresensiProfile` + `EnrollmentSiswa`; sync ulang ke-2 menghasilkan **0 duplikat**.
   - **Edge Cases (VervalPD & Proteksi)**:
     - Siswa yang sudah punya `dapodik_id` lalu NISN berubah → otomatis update `nisn`, `barcode_code`, dan email sintetis tanpa membuat duplikat.
     - Siswa lama tanpa `dapodik_id` lalu NISN berubah (tapi `nis` atau `nama+birth_date` sama) → **tidak insert ganda**, masuk ke `dapodik_nisn_conflicts` & response `nisn_conflicts`, lalu uji aksi resolusi **Gabung & Update NISN**.
     - Verifikasi `address` lengkap (RT/RW/Desa), `photo_path`, `no_hp_orang_tua`, dan `users.password` **tidak tertimpa**.
     - Verifikasi `missing_students` dikembalikan tanpa menghapus data siswa.
   - **Update Alamat**: Melengkapi `students.address` dari payload Excel.

2. **Kesiapan Uji Lokal via WireGuard (`10.70.70.0/24`)**:
   - Menambahkan variabel contoh `DAPODIK_BRIDGE_*` ke `.env.example`.
   - Menyiapkan panduan singkat 1-baris untuk clone DB testing MySQL, menyalakan `php artisan serve --host=0.0.0.0 --port=8000`, dan UFW whitelist `10.70.70.0/24`.

---

## 4. Daftar File yang Akan Dibuat / Diubah

### File Baru
- `config/dapodik_bridge.php`
- `database/migrations/2026_12_30_210000_add_dapodik_id_to_master_tables.php`
- `database/migrations/2026_12_30_210100_add_dapodik_bridge_to_school_settings_table.php`
- `database/migrations/2026_12_30_210200_create_dapodik_sync_logs_table.php`
- `database/migrations/2026_12_30_210300_create_dapodik_nisn_conflicts_table.php`
- `app/Models/DapodikSyncLog.php`
- `app/Models/DapodikNisnConflict.php`
- `app/Http/Middleware/VerifyDapodikBridgeSignature.php`
- `app/Http/Controllers/Api/DapodikBridgeController.php`
- `app/Services/DapodikBridge/DapodikNormalizer.php`
- `app/Services/DapodikBridge/DapodikBridgeAuthService.php`
- `app/Services/DapodikBridge/DapodikSekolahSyncService.php`
- `app/Services/DapodikBridge/DapodikGtkSyncService.php`
- `app/Services/DapodikBridge/DapodikRombelSyncService.php`
- `app/Services/DapodikBridge/DapodikSiswaSyncService.php`
- `app/Services/DapodikBridge/DapodikAlamatSyncService.php`
- `app/Services/DapodikBridge/DapodikConflictResolverService.php`
- `app/Services/DapodikBridge/DapodikSyncLoggerService.php`
- `app/Filament/Pages/DapodikBridgePage.php`
- `resources/views/filament/pages/dapodik-bridge.blade.php`
- `tests/Feature/Api/DapodikBridgeTest.php`

### File yang Diubah
- `bootstrap/app.php` (registrasi alias middleware `'auth.dapodik-bridge'`)
- `routes/api.php` (registrasi 6 endpoint `/api/v1/dapodik-bridge/*`)
- `app/Models/PengaturanSekolah.php` (`$fillable` & `$casts` untuk kolom bridge)
- `app/Models/Guru.php` (tambah `'dapodik_id'` di `$fillable`)
- `app/Models/Siswa.php` (tambah `'dapodik_id'` di `$fillable`)
- `app/Models/Kelas.php` (tambah `'dapodik_id'` di `$fillable`)
- `app/Models/MataPelajaran.php` (tambah `'dapodik_id'` di `$fillable`)
- `app/Models/Pengajaran.php` (tambah `'dapodik_pembelajaran_id'` di `$fillable`)
- `.env.example` (dokumentasi variabel opsional `DAPODIK_BRIDGE_*`)

---

## 5. Poin Konfirmasi Sebelum Eksekusi

Mohon konfirmasi 3 hal singkat sebelum saya mulai menulis kode:
1. **Filter GTK di `sync-gtk`**: Apakah semua baris `getGtk` (termasuk TU/Tendik/Operator) dimasukkan ke tabel `teachers`, atau hanya jenis PTK tertentu (atau semuanya masuk dulu agar seragam dengan data GTK Dapodik)?
2. **Konflik NISN & Log di Filament**: Apakah sudah oke jika kita langsung buat halaman **`DapodikBridgePage`** lengkap (Pengaturan 4 Kunci + Tab Konflik NISN VervalPD + Tab Riwayat Log) sekaligus pada tahap ini?
3. **Database Lokal Saat Ini**: Saat kita nanti menjalankan `php artisan migrate`, apakah langsung dijalankan di DB saat ini atau Bapak mau clone ke DB testing dulu?
