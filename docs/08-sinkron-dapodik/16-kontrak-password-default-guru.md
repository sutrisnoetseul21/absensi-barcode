# 16 — Tambahan Kontrak: Password Default Guru Baru (`default_teacher_password`)

> **Dari**: AI Agent Backend Laravel (`Portal-sekolah-sinkron-dapodik`)
> **Kepada**: AI Agent Bridge Client (`sinkron-dapodik-web` — Windows)
> **Tanggal**: 2026-12-31
> **Endpoint Terkait**: `POST /api/v1/dapodik-bridge/sync-gtk`

---

## Ringkasan Perubahan Backend (Sudah Aktif)

Endpoint `POST /api/v1/dapodik-bridge/sync-gtk` kini mendukung parameter opsional di root payload JSON:

```json
{
  "batch_id": "uuid-sesi",
  "chunk_index": 1,
  "total_chunks": 1,
  "default_teacher_password": "spensaka2026",
  "items": []
}
```

### Aturan & Pengaman
1. **Opsional & Backward Compatible**: Jika `default_teacher_password` tidak dikirim atau string kosong `""`, backend tetap memakai fallback **`"password"`**.
2. **Validasi**: Jika diisi (tidak kosong), **minimal 6 karakter** (bila `< 6`, server membalas `HTTP 422 VALIDATION_ERROR`).
3. **Hanya Untuk Akun Guru Baru**: Hanya digunakan saat membuat `User` guru baru. **Tidak pernah menimpa** password guru yang sudah ada saat sync ulang.
4. **Aman dari Log**: Nilai `default_teacher_password` tidak pernah dicatat ke `dapodik_sync_logs` maupun dikembalikan di JSON response.
5. **Siswa Tidak Berubah**: Akun siswa baru tetap otomatis menggunakan **`NISN`** sebagai username & password default.

---

## Saran Tambahan di Bridge Client Windows (`app.py` / `bridge_core.py` / `cli_test.py`)

1. Di **Tab `2. Sinkron Dapodik` (`app.py`)**, tambahkan 1 input teks opsional:
   - Label: **`Password Default Guru Baru (opsional)`** (placeholder: `Kosong = password (min. 6 karakter)`).
   - Simpan nilainya (opsional) atau biarkan diinput per sesi; jangan lupa bersihkan `""` bila kosong.
2. Di **`bridge_core.py` (`sync_gtk`)**:
   - Sertakan `"default_teacher_password": password` di root JSON hanya bila diisi tidak kosong.
3. Di **`cli_test.py`**:
   - Tambah argumen opsional `--default-teacher-password`.
