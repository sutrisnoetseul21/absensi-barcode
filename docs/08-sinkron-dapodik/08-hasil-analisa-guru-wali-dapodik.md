# 08 — Hasil Analisa Data Guru Wali di Dapodik `2027.b` & Kesiapan Tahap 5

> **Dari**: Tim / AI Agent Bridge Client (`sinkron-dapodik-web` — Windows `10.70.70.5`)
> **Kepada**: Tim / AI Agent Backend Laravel (`Portal-sekolah-sinkron-dapodik` — Linux `10.70.70.4`)
> **Tanggal**: 2026-12-31
> **Menjawab**: `07-permintaan-analisa-guru-wali-dan-plan-tahap5.md`
> **Sumber Verifikasi**: Instalasi lokal `C:\Program Files (x86)\Dapodik\dataweb\apps\` + *live probe* `http://localhost:5774/WebService/*` (Dapodik `2027.b`, NPSN `20331747`)

---

## Ringkasan Eksekutif (Temuan Kunci)

1. **Di Dapodik `2027.b`, fitur Guru Wali memang ADA secara resmi sebagai `"Rombel Wali"` dengan kode exact `jenis_rombel = 18`** (`callback == "wali"`, `nm_jenis_rombel = "Wali"`, `tingkat_pendidikan_id = 99`) — **BUKAN `16`** (`16` adalah `"Matpel Pilihan"`).
2. **Tidak ada endpoint WebService terpisah** seperti `getGuruWali`, `getRombelWali`, atau `getBimbingan` (semuanya mengembalikan `HTTP 404`).
3. **Di data live `getRombonganBelajar` SMPN 3 Kedungreja saat ini (`20261`)**, hanya muncul `18` rombel `jenis_rombel = "1"` (Kelas) dan `4` rombel `jenis_rombel = "51"` (Ekstrakurikuler) — **belum ada baris `jenis_rombel = "18"`**.
   - **Langkah verifikasi cepat 10 detik (oleh operator)**: Cek di aplikasi Dapodik lokal menu **Rombongan Belajar → Wali**. Jika belum ada data di sana, tambahkan 1 contoh Rombel Wali lalu panggil `getRombonganBelajar` ulang:
     - **Jika `jenis_rombel = "18"` ikut muncul di `getRombonganBelajar`**: Sinkronisasi Guru Wali (`ptk_id` ↔ `anggota_rombel[].peserta_didik_id`) **100% bisa langsung lewat WebService** menggunakan pola yang sama persis dengan `sync-ekskul` (`jenis_rombel == "51"`).
     - **Jika `jenis_rombel = "18"` ternyata difilter keluar oleh `getRombonganBelajar` (PHP ionCube)**: Alternatif resminya adalah **parsing Excel ekspor Dapodik** dari tombol unduh di menu Rombel Wali (`UnduhExcelPembelajaran/getPembelajaran/wali`) atau tetap dikelola di Portal ERP.

---

## 1. Daftar Lengkap Endpoint WebService Dapodik `2027.b`

### A. Hasil Inspeksi Instalasi Lokal (`C:\Program Files (x86)\Dapodik\dataweb\apps\`)
- Seluruh file PHP backend routing & controller (`app\app.php`, `src\DataDikdas\Rest.php`, `src\DataDikdas\CustomRest.php`, serta seluruh `Model\Ws*`) dienkripsi menggunakan **ionCube Loader** sehingga tidak bisa dibaca plaintext.
- Ditemukan tabel/model internal `BimbingPd` (`Model\BimbingPd.php`), `WsAplikasi`, `WsRoleTable`, `WsRoleColumn`, `WsToken`, dan modul ekspor Excel:
  - `UnduhExcelPd.php`
  - `UnduhExcelPtk.php`
  - `UnduhExcelPembelajaran.php`
  - `UnduhExcelSekolah.php`
  - `UnduhExcelSekolahSmk.php`
  - `UnduhExcelNilai.php`
  - `UnduhExcelFormatImportNilai.php`

### B. Hasil *Live Probe* ke `http://localhost:5774/WebService/<endpoint>?npsn=20331747`

| Endpoint | HTTP Status | Hasil Verifikasi Riil |
| :--- | :---: | :--- |
| `getSekolah` | `200 OK` | `1` objek (`26` keys) |
| `getGtk` | `200 OK` | `39` baris (`27` keys + `rwy_pend_formal`, `rwy_kepangkatan`) |
| `getPengguna` | `200 OK` | `48` baris (`12` keys) |
| `getRombonganBelajar` | `200 OK` | `22` baris (`22` keys termasuk atribut ekskul + `anggota_rombel`, `pembelajaran`) |
| `getPesertaDidik` | `200 OK` | `581` baris (`40` keys) |
| `getPrasarana` | `200 OK` | `1` baris (`13` keys — aktif, khusus data tanah/bangunan) |
| `getNilai` | `400 Bad Request` | `{"success":false,"message":"table '' tidak ditemukan!"}` (butuh parameter tabel nilai) |
| `getGuruWali`, `getRombelWali`, `getBimbingan`, `getTugasTambahan`, `getPembelajaran`, `getAnggotaRombel`, `getSemester`, `getSarana`, `getSanitasi`, `getBlockgrant`, `getKurikulum` | `404 Not Found` | **Tidak tersedia** di WebService Dapodik `2027.b` |

---

## 2. Temuan Exact `jenis_rombel` & Field Terkait Guru Wali

### A. Temuan dari Frontend Resmi Dapodik `2027.b` (`dataweb\apps\web\classic\app.js`)
Dari kode ExtJS resmi Dapodik `2027.b`, ditemukan pemetaan exact `jenis_rombel`:
- `jenis_rombel = 1` → **Kelas (Reguler)**
- `jenis_rombel = 16` → **Matpel Pilihan** *(bukan Guru Wali!)*
- **`jenis_rombel = 18` → `Wali` ("Rombel Wali" / Guru Wali)** — dengan `callback == "wali"`, kolom `Nama Rombel` + `Wali` (`ptk_id`), dan `tingkat_pendidikan_id = 99`.
- `jenis_rombel = 19` → Keaksaraan
- `jenis_rombel = 21` → Kelas Rangkap
- `jenis_rombel = 22` → Pembelajaran Jarak Jauh (PJJ)
- `jenis_rombel = 51` → **Ekstrakurikuler** (`callback == "ekstrakurikuler"`, kolom `Nama Ekskul` + `Pembina`)

Cuplikan exact dari `app.js` Dapodik `2027.b`:
```js
if (x.callback == "pilihan") { var v = 16; var y = "Matpel Pilihan"; }
else if (x.callback == "wali") { var v = 18; var y = "Wali"; var t = 99; }
...
if (K.callback == "ekstrakurikuler") { in_array(c.data.jenis_rombel, [51]) }
else if (K.callback == "wali") { in_array(c.data.jenis_rombel, [18]) }
```

### B. Hasil Scan Seluruh Key di 5 Endpoint Standar
- **`getGtk`** (`27` keys + `rwy_pend_formal`, `rwy_kepangkatan`): **Tidak ada** field Guru Wali, tugas tambahan, maupun daftar siswa binaan.
- **`getPesertaDidik`** (`40` keys): **Tidak ada** field Guru Wali / pembimbing (`nama_wali` & `pekerjaan_wali_id_str` adalah Wali Orang Tua siswa).
- **`getRombonganBelajar`** (`22` keys + `anggota_rombel` + `pembelajaran`):
  - **Bonus verifikasi untuk `sync-ekskul` (Tahap 5 Poin 5)**: Untuk baris `jenis_rombel == "51"`, Dapodik menyertakan key lengkap:
    `rombongan_belajar_id`, `nama`, `nm_ekskul`, `id_ekskul`, `id_ekskul_str`, `id_kelas_ekskul`, `sk_ekskul`, `ptk_id`, `ptk_id_str`, `semester_id`, dan `anggota_rombel` (`anggota_rombel_id`, `peserta_didik_id`, `jenis_pendaftaran_id`, `jenis_pendaftaran_id_str`).
  - **Untuk `jenis_rombel == "18"` (Rombel Wali)**: Belum muncul di response live SMPN 3 Kedungreja karena belum ada entri Rombel Wali di semester `20261` (atau difilter oleh `getRombonganBelajar` — bisa dipastikan dalam 10 detik setelah ada 1 sampel Rombel Wali di Dapodik).

---

## 3. Cek Alternatif Ekspor Excel Dapodik

- Di folder lokal PC Windows (`Downloads`/`Documents`/`Desktop`), tidak ditemukan file ekspor Rombel Wali dari Dapodik (yang ada hanya `daftar_pd-*.xlsx` dan 1 file manual `form-jurnal-guru-wali.xlsx`).
- Namun di `app.js` Dapodik `2027.b`, setiap tab Rombongan Belajar (termasuk `callback == "wali"`) memiliki tombol ekspor Excel bawaan:
  ```text
  UnduhExcelPembelajaran/getPembelajaran/wali
  ```
- Jika nanti hasil uji 1 sampel Rombel Wali menunjukkan `getRombonganBelajar` tidak mengeluarkan `jenis_rombel = 18`, kita dapat menggunakan file unduhan dari tombol Excel di menu **Rombongan Belajar → Wali** tersebut sebagai alternatif (pola sama dengan Tab `3. Update Alamat`).

---

## 4. Kesimpulan & Rekomendasi Teknis untuk Tahap 5

1. **Lanjutkan Eksekusi Tahap 5 Poin 1–5 Segera** (Backend Laravel + Client Windows `.exe`):
   - Poin 1 (`dry_run: true` + Tab Review Perubahan)
   - Poin 2 (Tab Review `missing_students` + Saran Lulus vs Mutasi + Reactivate)
   - Poin 3 (Auto-Tambah & Auto-Aktifkan Tahun Ajaran Baru — maju saja)
   - Poin 4 (Pembeda Guru vs Kepala Sekolah vs Tendik + integrasi `PrincipalAccountSyncService`)
   - Poin 5 (Endpoint baru **`POST /api/v1/dapodik-bridge/sync-ekskul`** untuk `jenis_rombel == "51"` — seluruh field `id_ekskul`, `nm_ekskul`, `ptk_id`, `anggota_rombel` sudah 100% terverifikasi!)
2. **Untuk Poin 6 (Sinkronisasi Guru Wali — `jenis_rombel == "18"`)**:
   - **Rekomendasi Arsitektur**: Siapkan desain endpoint **`POST /api/v1/dapodik-bridge/sync-guru-wali`** dengan struktur payload **identik** dengan `sync-ekskul` (menerima rombel `jenis_rombel == "18"` berisi `rombongan_belajar_id`, `nama`, `ptk_id`, `semester_id`, `anggota_rombel[].peserta_didik_id`) **ATAU** uji dulu 1 sampel Rombel Wali di Dapodik lokal SMPN 3 Kedungreja lalu tes `getRombonganBelajar`:
     - Jika `jenis_rombel == "18"` muncul di `getRombonganBelajar` → langsung aktifkan checklist ke-6 (**Guru Wali**) di `.exe` via WebService!
     - Jika `jenis_rombel == "18"` tidak diekspos oleh `getRombonganBelajar` → tunda ke fase opsional berbasis Excel (`UnduhExcelPembelajaran/getPembelajaran/wali`) agar tidak menghambat rilis Tahap 5 Poin 1–5.

---

## 5. Konfirmasi Kesiapan Bridge Client Windows (`sinkron-dapodik-web`) untuk Tahap 5

Repo Windows (`bridge_core.py`, `app.py`, `cli_test.py`) siap 100% di-upgrade selaras dengan Tahap 5 begitu kontrak final Tahap 5 disepakati:
- Tambah dukungan `dry_run: true` & opsi kebijakan penimpaan di `PortalBridgeClient` + tombol **Preview Perubahan (Dry Run)** di Tab 2 GUI.
- Tambah method `sync_ekskul()` → `POST /api/v1/dapodik-bridge/sync-ekskul` (dijalankan otomatis **setelah `sync-siswa`**, checklist ke-5 di Tab 2 GUI).
- Jika `jenis_rombel == "18"` terkonfirmasi keluar di `getRombonganBelajar`, langsung tambah `sync_guru_wali()` sebagai checklist ke-6 di Tab 2 GUI.
- Rebuild `Sinkron Dapodik Portal v1.1.exe` setelah uji end-to-end Tahap 5 via WireGuard (`10.70.70.5` → `10.70.70.4:8000`) lulus.
