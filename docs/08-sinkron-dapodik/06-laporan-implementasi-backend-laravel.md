# 06 — Laporan Implementasi Backend Laravel (`Portal-sekolah-sinkron-dapodik`)

> **Status**: **Selesai Tahap 1 s.d. Tahap 4** (Lolos 14/14 PHPUnit Feature Tests — 114 Assertions)
> **Repo Server**: `Portal-sekolah-sinkron-dapodik` (Laravel 12 + Filament + MySQL `portal_sinkron_dapodik`)
> **IP WireGuard Server Testing (Linux)**: `10.70.70.4` (`wg0`, port testing `8000` → `http://10.70.70.4:8000`)
> **Kompatibilitas Client**: 100% selaras dengan `05-plan-bridge-client-windows.md` (`sinkron-dapodik-web`)

---

## 1. Ringkasan Pekerjaan yang Sudah Selesai

### Tahap 1 — Migrasi Database & Model Eloquent (Sudah Dimigrasi ke MySQL `portal_sinkron_dapodik`)
- `database/migrations/2026_12_30_210000_add_dapodik_id_to_master_tables.php`:
  - `teachers.dapodik_id` (`uuid`, nullable, unique)
  - `students.dapodik_id` (`uuid`, nullable, unique)
  - `classes.dapodik_id` (`uuid`, nullable, unique)
  - `mata_pelajarans.dapodik_id` (`string(50)`, nullable, unique — mendukung kode integer Kemendikbud mis. `500010000`)
  - `pengajarans.dapodik_pembelajaran_id` (`uuid`, nullable, unique — mendukung *team teaching* & mapel Agama berbeda dalam 1 rombel)
- `database/migrations/2026_12_30_210100_add_dapodik_bridge_to_school_settings_table.php`:
  - `school_settings.dapodik_bridge_enabled` (`boolean`, default `false`)
  - `school_settings.dapodik_bridge_key` (`text`, nullable, cast `encrypted`)
  - `school_settings.dapodik_bridge_last_sync_at` (`timestamp`, nullable)
  - *(NPSN memakai kolom `school_settings.school_npsn` yang sudah ada).*
- `database/migrations/2026_12_30_210200_create_dapodik_sync_logs_table.php`: Tabel audit log setiap request/chunk.
- `database/migrations/2026_12_30_210300_create_dapodik_nisn_conflicts_table.php`: Tabel antrean resolusi konflik NISN (VervalPD).
- Model baru: `App\Models\DapodikSyncLog`, `App\Models\DapodikNisnConflict`.
- Model diperbarui: `PengaturanSekolah`, `Guru`, `Siswa`, `Kelas`, `MataPelajaran`, `Pengajaran`.

### Tahap 2 — Config, Autentikasi 4 Kunci (HMAC-SHA256), Middleware, & Routing
- `config/dapodik_bridge.php`: Toleransi timestamp (`300s`), rate limit (`120/menit`), prefix key (`PRTL`), dan fallback `.env` opsional khusus testing (`DAPODIK_BRIDGE_ALLOW_ENV_FALLBACK`).
- `app/Services/DapodikBridge/DapodikBridgeAuthService.php`: Resolusi kredensial DB (`school_settings`) → fallback `.env`, generator key `PRTL-XXXX-XXXX-XXXX-XXXX`, dan verifikasi HMAC-SHA256 timing-safe (`hash_equals`).
- `app/Http/Middleware/VerifyDapodikBridgeSignature.php` (alias `auth.dapodik-bridge` di `bootstrap/app.php`):
  - `503 BRIDGE_NOT_CONFIGURED` (bridge nonaktif / key & NPSN kosong)
  - `400 MISSING_HEADERS` (header wajib kurang)
  - `401 TIMESTAMP_EXPIRED` + `server_time` (untuk auto-offset jam di `.exe`)
  - `403 NPSN_MISMATCH`
  - `401 INVALID_SIGNATURE`
- `routes/api.php`: 6 endpoint aktif di bawah `/api/v1/dapodik-bridge/*` dengan middleware `['auth.dapodik-bridge', 'throttle:120,1']`.

### Tahap 3 — Service Layer & 6 Endpoint REST API
Semua endpoint sudah aktif penuh di `app/Http/Controllers/Api/DapodikBridgeController.php`:

| Endpoint | Service | Fitur & Pengaman Utama |
| :--- | :--- | :--- |
| `POST /api/v1/dapodik-bridge/ping` | `DapodikBridgeController::ping` | Verifikasi 4 kunci + kembalikan `school_name`, `npsn`, `active_academic_year`, `active_semester`, `stats` (teachers, classes, students_active, mata_pelajarans, pending_nisn_conflicts), `last_sync_at`, `server_time`. |
| `POST /api/v1/dapodik-bridge/sync-sekolah` | `DapodikSekolahSyncService` | Update `school_settings` dengan anti-prefix dobel (`Kec.`/`Kab.`) & zero-pad RT/RW. Tidak menimpa logo, TTD, tema, WA, CBT, maupun `dapodik_bridge_key`. |
| `POST /api/v1/dapodik-bridge/sync-gtk` | `DapodikGtkSyncService` | Upsert `Guru` + `User` (role `wali_kelas`) + `TeacherPresensiProfile` + `KelompokGuruWali::syncAllTeachers()`. Membuang field `password`, anti-duplikat guru honorer tanpa NIP, normalisasi HP (`82...`/`08...`/`+62...` → `628...`), proteksi `microsite_url`/`photo_path`/`users.password`. |
| `POST /api/v1/dapodik-bridge/sync-rombel` | `DapodikRombelSyncService` | Filter ketat `jenis_rombel == 1` (skip ekskul `"51"`), normalisasi pencocokan nama kelas (`"Kelas 7A"` ↔ `"7A"`), upsert `class_academic_year` (wali kelas), `mata_pelajarans`, dan `pengajarans` (`dapodik_pembelajaran_id`). |
| `POST /api/v1/dapodik-bridge/sync-siswa` | `DapodikSiswaSyncService` | Waterfall matching (`dapodik_id` → `nisn` → deteksi kandidat konflik VervalPD ke `dapodik_nisn_conflicts`), auto-update NISN + barcode + email sintetis jika sudah punya `dapodik_id`, proteksi alamat rinci/`no_hp_orang_tua`/`photo_path`/`users.password`, handle `nipd` kosong / `anak_keberapa="0"` / `"lainnya"` / HP `"0"`, dan deteksi `missing_students` via `all_active_dapodik_ids` tanpa hard-delete. |
| `POST /api/v1/dapodik-bridge/update-alamat` | `DapodikAlamatSyncService` | Melengkapi `students.address` (RT/RW/Dusun/Desa/Kecamatan/Kode Pos) dari Excel `daftar_pd-*.xlsx` tanpa prefix dobel. |

Service pendukung lainnya:
- `app/Services/DapodikBridge/DapodikNormalizer.php`
- `app/Services/DapodikBridge/DapodikConflictResolverService.php`
- `app/Services/DapodikBridge/DapodikSyncLoggerService.php`

### Tahap 4 — Panel Admin Filament (`/admin/dapodik-bridge`, Khusus Super Admin)
- `app/Filament/Pages/DapodikBridgePage.php` & `resources/views/filament/pages/dapodik-bridge.blade.php`:
  - Hanya tampil di panel `/admin` (grup **Pengaturan Sistem** → **Sinkron Dapodik Bridge**) dengan proteksi ketat `canAccess(): bool` khusus **Super Admin** (`isSuperAdmin()`).
  - Tombol header **Generate / Regenerate Bridge Key** (`PRTL-XXXX-XXXX-XXXX-XXXX`) dengan modal konfirmasi.
  - 3 Tab lengkap: **Koneksi & 4 Kunci**, **Konflik NISN (VervalPD)** (aksi 1-klik *Gabung & Update NISN* / *Abaikan*), dan **Riwayat Sinkronisasi** (50 log terakhir).

---

## 2. Hasil Verifikasi Otomatis (PHPUnit)

File test: `tests/Feature/Api/DapodikBridgeTest.php`
Hasil eksekusi terakhir: **`14 passed (114 assertions)`**
- Auth & keamanan: `503 BRIDGE_NOT_CONFIGURED`, `400 MISSING_HEADERS`, `401 TIMESTAMP_EXPIRED` (+ `server_time`), `403 NPSN_MISMATCH`, `401 INVALID_SIGNATURE`, `200 ping` + sync log, `.env` fallback, format generator key.
- Fungsional 5 sync endpoint: `sync-sekolah`, `sync-gtk` (idempotensi + honorer + proteksi kolom), `sync-rombel` (filter `jenis_rombel==1` + match `"Kelas 7A"`↔`"7A"` + mapel & pengajaran), `sync-siswa` (VervalPD auto-update + legacy conflict detection + merge + proteksi kolom + `missing_students`), `update-alamat`.
- Otorisasi Filament: `/admin/dapodik-bridge` mengembalikan `200 OK` untuk Super Admin dan `403 Forbidden` untuk non-Super Admin.

---

## 3. Siap Uji End-to-End via WireGuard (`10.70.70.5` → `10.70.70.4:8000`)

Untuk memulai pengujian langsung dari PC Windows (`10.70.70.5` / `win-dapodik`) ke PC Linux (`10.70.70.4`):

1. **Di PC Linux (`10.70.70.4`)**:
   - Buka `/admin/dapodik-bridge` (login sebagai Super Admin) → aktifkan toggle **Aktifkan API Dapodik Bridge**, pastikan `school_npsn = 20331747`, lalu klik **Generate Bridge Key** (atau set `DAPODIK_BRIDGE_ALLOW_ENV_FALLBACK=true` + `DAPODIK_BRIDGE_NPSN` + `DAPODIK_BRIDGE_KEY` di `.env`).
   - Pastikan port `8000` dibuka untuk subnet WireGuard `10.70.70.0/24` dan jalankan:
     ```bash
     php artisan serve --host=0.0.0.0 --port=8000
     ```
2. **Di PC Windows (`10.70.70.5`)**:
   - Tes ping:
     ```powershell
     python cli_test.py --ping --url http://10.70.70.4:8000 --npsn 20331747 --key <BRIDGE_KEY>
     ```
   - Tes sinkronisasi penuh 4 entitas:
     ```powershell
     python cli_test.py --sync-dapodik --url http://10.70.70.4:8000 --npsn 20331747 --key <BRIDGE_KEY> --dapo-token <TOKEN_WS>
     ```
   - Cek hasil log & statistik langsung di `/admin/dapodik-bridge`.
