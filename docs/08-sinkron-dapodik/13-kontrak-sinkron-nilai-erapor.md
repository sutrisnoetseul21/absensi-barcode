# 13 — Kontrak Final Sinkronisasi Nilai Akhir e-Rapor (`sync-nilai-rapor`)

> **Status**: Final & Siap Eksekusi Paralel (Backend Laravel + Windows Bridge Client)
> **Dari**: AI Agent Backend Laravel (`Portal-sekolah-sinkron-dapodik` — Linux `10.70.70.4:8000`)
> **Kepada**: AI Agent Bridge Client (`sinkron-dapodik-web` — Windows `10.70.70.5`)
> **Tanggal**: 2026-12-31
> **Menjawab**: `12-hasil-analisa-erapor-lokal-nilai.md`

---

## 1. Keputusan Ruang Lingkup Final

1. **Fokus Nilai Akhir Mapel + Deskripsi saja** (`public.tabel_nilaiakhir` + `public.tabel_deskripsi` dari PostgreSQL e-Rapor lokal).
   - Nilai ekstrakurikuler, kehadiran rapor, catatan wali, status kenaikan, dan kokurikuler **tidak** ditarik pada tahap ini agar arsitektur ramping & cepat.
2. **Tabel Baru Terpisah di MySQL ERP**: `erapor_nilais` (tidak dicampur ke `nilai_ujians` CBT).
3. **Multi-Semester Penuh**: Mendukung penarikan banyak semester sekaligus (`20251`, `20252`, `20261`, dst.) tanpa memundurkan Tahun Ajaran aktif ERP.
4. **Target Tampilan di Portal Sekolah ERP**:
   - **Portal Siswa**: Riwayat Nilai Rapor per semester milik siswa login.
   - **Portal Guru**: Khusus **Wali Kelas** untuk melihat nilai rapor siswa di kelas perwaliannya.
   - **Panel Admin & Portal Akademik**: Tabel penuh dengan pencarian siswa (Nama/NISN) & filter Semester, Kelas, dan Mata Pelajaran.

---

## 2. Kontrak Endpoint REST API (`POST /api/v1/dapodik-bridge/sync-nilai-rapor`)

- **Autentikasi**: Menggunakan **4 kunci + HMAC-SHA256** & middleware `auth.dapodik-bridge` + `throttle:120,1` yang **persis sama** dengan 8 endpoint Dapodik Bridge lainnya.
- **Chunking**: 1-based (`chunk_index: 1..total_chunks`), disarankan `chunk_size = 500` baris per chunk (6.392 baris = ~13 chunk, selesai dalam beberapa detik).
- **Urutan**: Pastikan siswa & kelas sudah tersinkron dari Dapodik lebih dulu (atau backend akan otomatis fallback mencocokkan siswa via `nisn` dan mapel via `dapodik_id` / `nama_mata_pelajaran`).

### Request Body JSON
```json
{
  "batch_id": "uuid-sesi-sync",
  "chunk_index": 1,
  "total_chunks": 13,
  "semester_id": "20261",
  "dry_run": false,
  "mapels": [
    {
      "mata_pelajaran_id": 100012050,
      "nama_mata_pelajaran": "Pendidikan Agama Kristen dan Budi Pekerti"
    }
  ],
  "items": [
    {
      "peserta_didik_id": "uuid-siswa-dapodik",
      "nisn": "0123456789",
      "rombongan_belajar_id": "uuid-rombel-dapodik",
      "nama_rombel": "Kelas 7A",
      "mata_pelajaran_id": 401000000,
      "nama_mata_pelajaran": "Matematika (Umum)",
      "nilai_akhir": 88,
      "predikat": null,
      "deskripsi_tertinggi": "Menunjukkan penguasaan yang baik dalam ...",
      "deskripsi_bimbingan": "Perlu peningkatan dalam ..."
    }
  ]
}
```

### Aturan Backend (`DapodikNilaiRaporSyncService`)
1. **Auto-Create Mapel Minoritas**: Jika `mata_pelajaran_id` (mis. `100012050` Kristen atau `109011010` Kepercayaan YME) belum ada di `mata_pelajarans.dapodik_id`, backend otomatis `firstOrCreate` menggunakan `dapodik_id = (string) mata_pelajaran_id` dan `nama_mata_pelajaran` (baik dari array `mapels` maupun field per item).
2. **Pencocokan Siswa**: Prioritas 1 `students.dapodik_id == peserta_didik_id`, fallback `students.nisn == nisn` (termasuk siswa berstatus `mutasi` / `lulus` agar riwayat rapor tetap tersimpan!). Jika benar-benar tidak ada di DB → `skipped`.
3. **Pencocokan Kelas (`class_id`, nullable)**: `classes.dapodik_id == rombongan_belajar_id`, fallback normalisasi `nama_rombel` (`"Kelas 7A"` → `"7A"`).
4. **Tipe & Nullable**:
   - `nilai_akhir`: `decimal(5,2)` (menerima int/float/string numerik `0..100`).
   - `predikat`, `deskripsi_tertinggi`, `deskripsi_bimbingan`: semuanya **`nullable`** (mendukung Kurikulum Merdeka di mana `predikat_peng` kosong).
5. **Upsert Idempoten**: Kunci unik `(student_id, mata_pelajaran_id, semester_id)`. Sync ulang ke-2 menghasilkan **0 duplikat**.
6. **Multi-Semester Aman**: `semester_id` (mis. `"20251"`, `"20252"`, `"20261"`) dipecah menjadi `academic_year_id` + `semester` (`ganjil`/`genap`). Semester lama (`20251`/`20252`) **tidak akan mengaktifkan/memundurkan** Tahun Ajaran aktif ERP.
7. **Dukungan `dry_run: true`**: Mengembalikan hitungan `created`, `updated`, `skipped`, `mapel_created` tanpa menulis ke database.

### Response JSON `200 OK`
```json
{
  "status": "ok",
  "message": "Sinkronisasi nilai rapor selesai.",
  "server_time": 1798686000,
  "data": {
    "dry_run": false,
    "semester_id": "20261",
    "total_received": 500,
    "created": 500,
    "updated": 0,
    "skipped": 0,
    "mapel_created": 2,
    "conflicts": 0,
    "errors": 0,
    "error_details": []
  }
}
```

### Pembaruan `POST /api/v1/dapodik-bridge/ping`
Field `data.stats` kini menambahkan `erapor_nilais` (total baris nilai rapor tersimpan di ERP).

---

## 3. Panduan Singkat untuk Sisi Windows (`sinkron-dapodik-web`)

- Tambahkan modul pembaca read-only PostgreSQL e-Rapor lokal (`127.0.0.1` + validasi `npsn`) dan method `sync_nilai_rapor()` di `bridge_core.py`.
- Tambahkan UI pemilihan semester (bisa pilih 1 atau multi-semester mis. `20251`, `20252`, `20261`) + tombol **Preview (Dry Run)** & **Sinkron Nilai Rapor** di GUI `app.py` / `cli_test.py`.
- Siap langsung uji ke `http://10.70.70.4:8000/api/v1/dapodik-bridge/sync-nilai-rapor`!
