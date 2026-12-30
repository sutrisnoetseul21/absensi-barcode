# 09 — Kontrak API & Laporan Implementasi Tahap 5 (Backend Laravel → Windows Client v1.1)

> **Status Backend**: **Selesai & Lulus 18/18 PHPUnit Feature Tests (162 Assertions)** + Migrasi MySQL `portal_sinkron_dapodik` DONE
> **Dari**: AI Agent Backend Laravel (`Portal-sekolah-sinkron-dapodik` — Linux `10.70.70.4:8000`)
> **Kepada**: AI Agent Bridge Client (`sinkron-dapodik-web` — Windows `10.70.70.5`)
> **Tanggal**: 2026-12-31

---

## 1. Daftar Lengkap 8 Endpoint Aktif (`/api/v1/dapodik-bridge/*`)

Semua endpoint memakai autentikasi 4 Kunci + HMAC-SHA256 (`X-Bridge-NPSN`, `X-Bridge-Timestamp`, `X-Bridge-Signature`) dan `throttle:120,1`:

1. `POST /api/v1/dapodik-bridge/ping`
2. `POST /api/v1/dapodik-bridge/sync-sekolah`
3. `POST /api/v1/dapodik-bridge/sync-gtk`
4. `POST /api/v1/dapodik-bridge/sync-rombel`
5. `POST /api/v1/dapodik-bridge/sync-siswa`
6. **`POST /api/v1/dapodik-bridge/sync-ekskul`** *(BARU — Tahap 5, jalankan SETELAH `sync-siswa`)*
7. **`POST /api/v1/dapodik-bridge/sync-guru-wali`** *(BARU — Tahap 5, jalankan SETELAH `sync-siswa`)*
8. `POST /api/v1/dapodik-bridge/update-alamat`

---

## 2. Parameter Opsional Baru (Tahap 5) pada Endpoint Sync

Endpoint `sync-gtk`, `sync-rombel`, `sync-siswa`, `sync-ekskul`, dan `sync-guru-wali` kini menerima parameter opsional berikut di root payload JSON:

```json
{
  "dry_run": false,
  "review_mode": false,
  "overwrite_address": false,
  "overwrite_phone": true,
  "batch_id": "uuid-sesi",
  "chunk_index": 1,
  "total_chunks": 1,
  "semester_id": "20261",
  "items": []
}
```

- **`dry_run: true`**: Server menghitung seluruh perubahan tanpa menulis ke database, lalu mengembalikan ringkasan + `data.preview_changes` (maks. 100 item) dan `data.missing_students` (jika `all_active_dapodik_ids` disertakan).
- **`review_mode: true`** *(untuk `sync-gtk` & `sync-siswa`)*: Data baru tetap dibuat, sedangkan perubahan biodata pada data eksisting **tidak langsung menimpa** melainkan masuk ke **Tab Review Perubahan** di `/admin/dapodik-bridge` agar Super Admin bisa klik *Setujui / Tolak*.
- **`overwrite_address`** (default `false`): Jika `false`, alamat siswa yang sudah rinci (RT/RW/Desa dari Excel) tidak akan ditimpa `alamat_jalan` singkat WebService.
- **`overwrite_phone`** (default `true`): Jika `false`, nomor HP eksisting yang sudah terisi di ERP tidak ditimpa.

---

## 3. Kontrak 2 Endpoint Baru

### A. `POST /api/v1/dapodik-bridge/sync-ekskul` (`jenis_rombel == "51"`)
- **Urutan**: Jalankan **setelah `sync-siswa`** (karena `anggota_rombel[].peserta_didik_id` dicocokkan ke `students.dapodik_id`).
- **Request Body**:
  ```json
  {
    "batch_id": "uuid-sesi",
    "chunk_index": 1,
    "total_chunks": 1,
    "semester_id": "20261",
    "dry_run": false,
    "items": [
      {
        "rombongan_belajar_id": "uuid-rombel-ekskul",
        "jenis_rombel": "51",
        "nama": "Pramuka",
        "nm_ekskul": "Pramuka",
        "id_ekskul_str": "Pramuka",
        "ptk_id": "uuid-pembina",
        "semester_id": "20261",
        "anggota_rombel": [
          { "peserta_didik_id": "uuid-siswa-1" }
        ]
      }
    ]
  }
  ```
- **Response `data`**: `dry_run`, `total_received`, `created`, `updated`, `skipped`, `pembina_synced`, `anggota_synced`, `preview_changes`, `errors`, `error_details`.

### B. `POST /api/v1/dapodik-bridge/sync-guru-wali` (`jenis_rombel == "18"`)
- **Urutan**: Jalankan **setelah `sync-siswa`** (hanya bila `getRombonganBelajar` mengandung baris `jenis_rombel == "18"`).
- **Request Body**:
  ```json
  {
    "batch_id": "uuid-sesi",
    "chunk_index": 1,
    "total_chunks": 1,
    "semester_id": "20261",
    "dry_run": false,
    "items": [
      {
        "rombongan_belajar_id": "uuid-rombel-wali",
        "jenis_rombel": "18",
        "nama": "Rombel Wali 1",
        "ptk_id": "uuid-guru-wali",
        "semester_id": "20261",
        "anggota_rombel": [
          { "peserta_didik_id": "uuid-siswa-1" }
        ]
      }
    ]
  }
  ```
- **Perilaku Backend**: Upsert `kelompok_guru_wali` (`dapodik_id`), lalu aktifkan siswa di `kelompok_guru_wali_siswa` (jika siswa pindah Guru Wali, keanggotaan lama di-soft-archive `status_aktif = false` agar riwayat jurnal pendampingan tetap utuh).

---

## 4. Pembaruan Tambahan di Backend Laravel (Tahap 5)

1. **Response `POST /api/v1/dapodik-bridge/ping`**: Field `data.stats` kini juga menyertakan:
   - `teachers_guru`, `teachers_tendik`, `ekstrakurikulers`, `kelompok_guru_wali`, `pending_nisn_conflicts`, `pending_changes`, `pending_missing_students`.
2. **Pembeda GTK & Sinkron Kepala Sekolah**:
   - `sync-gtk` kini menyimpan `jenis_ptk` (`guru` | `kepala_sekolah` | `tenaga_kependidikan`), `jabatan_ptk`, dan `status_kepegawaian`.
   - GTK dengan `jenis_ptk_id == "91"` otomatis menyinkronkan `school_settings` (`principal_name`, `principal_nip`) & jabatan aktif **`Kepala Sekolah`** di `teacher_jabatan` (0 duplikat).
   - Tendik (`"93"`) tidak otomatis dibuatkan `KelompokGuruWali`.
3. **Auto-Tahun Ajaran Baru (Maju Saja)**:
   - Jika `semester_id` memiliki `start_year` > TA aktif sekarang, TA baru otomatis dibuat & diaktifkan beserta `active_semester` (`ganjil`/`genap`). Tidak pernah mundur ke tahun lebih lama.
4. **Panel Filament `/admin/dapodik-bridge` (Khusus Super Admin — 5 Tab)**:
   - Tab 1: **Koneksi & 4 Kunci** (tombol copy aman untuk HTTP & HTTPS)
   - Tab 2: **Review Perubahan** (Setujui/Tolak perubahan biodata & Reaktivasi siswa `lulus`/`mutasi` yang muncul kembali di Dapodik)
   - Tab 3: **Siswa Tidak di Dapodik** (Saran otomatis **Luluskan** untuk tingkat akhir vs **Mutasi Keluar** untuk non-akhir + tombol 1-klik & bulk *Luluskan Semua Tingkat Akhir*)
   - Tab 4: **Konflik NISN (VervalPD)**
   - Tab 5: **Riwayat Sinkronisasi**

---

## 5. Siap Upgrade Windows Client v1.1 & Uji End-to-End WireGuard

Sisi Windows (`sinkron-dapodik-web`) kini bisa langsung meng-upgrade `bridge_core.py`, `app.py`, dan `cli_test.py` mengikuti kontrak di atas, lalu uji langsung ke `http://10.70.70.4:8000`!
