# 04 — Hasil Verifikasi Riil WebService Dapodik `2027.b` & Kontrak Bridge Client (PC Windows)

> **Tanggal Verifikasi**: 2026-12-30
> **Sumber Uji Riil**: Dapodik Lokal `versi 2027.b` (`http://localhost:5774/WebService/*`, NPSN `20331747` — SMP NEGERI 3 KEDUNGREJA)
> **Tujuan**: Menyelaraskan implementasi backend Laravel (`Portal-sekolah-sinkron-dapodik`) dengan struktur exact & *edge case* riil Dapodik serta menyepakati kontrak JSON bersama repo Windows Bridge Client (`sinkron-dapodik-web`).
> **Catatan Privasi**: Seluruh data sensitif personal (token WebService, password, NIK, nama GTK/siswa, nomor HP personal) telah dianonimkan/dimasking.

---

## Ringkasan Temuan Kritis (*Edge Case* untuk Backend & Bridge Client)

1. **8 GTK punya 2 baris di `getPengguna` (`multi_pengguna_per_ptk = 8`)**: Satu `ptk_id` bisa memiliki peran ganda (mis. `PTK` + `Wali Kelas` / `Kepala Sekolah` / `Bendahara BOS`). Join `getGtk` + `getPengguna` di `.exe` **wajib deduplikasi per `ptk_id`** (prioritaskan `peran_id_str == "PTK"` atau merge field non-null) agar tidak mengirim GTK ganda.
2. **Format `no_hp` di `getPengguna` sering tanpa awalan `0`/`62`**: 23 dari 48 akun memakai format `82xxxxxxxxx` (11 digit, langsung mulai `8...`), 21 akun `08...`, 1 akun `+62...`, 3 `null`. Normalisasi HP ke `628...` di backend wajib menangani awalan `8...` (bukan hanya `08...` dan `+62...`), serta menganggap `"0"` dan `"-"` (ditemukan di `getPesertaDidik`) sebagai `null`.
3. **Tipe data Dapodik tidak selalu `int`**: `jenis_rombel`, `tingkat_pendidikan_id`, `status_sekolah`, `jenis_ptk_id`, `anak_keberapa`, dan `jam_mengajar_per_minggu` semuanya bertipe **`str`** (`"1"`, `"7"`, `"3"`), sedangkan `bentuk_pendidikan_id` (`6`) dan `mata_pelajaran_id` (`500010000`) bertipe **`int`**.
4. **`getRombonganBelajar` berisi 18 Kelas Reguler + 4 Ekstrakurikuler**: Filter `jenis_rombel == "1"` (cast longgar `(int) === 1`) wajib diterapkan agar 4 rombel Ekstrakurikuler (`jenis_rombel = "51"`, `tingkat_pendidikan_id = "0"`) tidak masuk tabel `classes`.
5. **192 dari 581 siswa (33%) memiliki `nipd` kosong**: Kolom `students.nis` wajib `nullable` dan tidak boleh diasumsikan selalu terisi. Sebaliknya, `nisn` 100% terisi valid 10 digit dan 0 duplikat.
6. **Quark HTTP Error Dapodik `2027.b`**: Saat token/IP ditolak, Dapodik kadang mengembalikan HTTP `200` dengan body berisi raw header `HTTP/1.0 403 Forbidden\r\n...\r\n{"success":false,...}`. Bridge Client `.exe` akan mengekstrak JSON error tersebut dengan aman agar pesan error jelas bagi operator.

---

## 1. `getSekolah` (26 Key Total)

| Key | Nilai Exact | Tipe JSON | Catatan Backend |
| :--- | :--- | :--- | :--- |
| `bentuk_pendidikan_id` | `6` | `int` | Kode SMP = `6` (integer) |
| `bentuk_pendidikan_id_str` | `"SMP"` | `str` | |
| `status_sekolah` | `"1"` | `str` | String `"1"`, bukan integer |
| `status_sekolah_str` | `"Negeri"` | `str` | |
| `kabupaten_kota` | `"Kab. Cilacap"` | `str` | **Sudah ada prefix `"Kab. "`** |
| `kecamatan` | `"Kec. Kedungreja"` | `str` | **Sudah ada prefix `"Kec. "`** |
| `desa_kelurahan` | `"Bojongsari"` | `str` | **Tanpa prefix `"Desa "`** |
| `rt` | `"1"` | `str` | 1 digit, belum zero-padded |
| `rw` | `"9"` | `str` | 1 digit, belum zero-padded |
| `kode_pos` | `"53263"` | `str` | |
| `nomor_telepon` | `"08112610181"` | `str` | Nomor resmi sekolah di Dapodik |
| `email` | `"smpn3kedungeja@gmail.com"` | `str` | Email resmi sekolah di Dapodik |

---

## 2. `getGtk` + Join `getPengguna`

### A. Statistik `getGtk`
- **Total baris**: `39`
- **Unique `ptk_id`**: `39` (**0 duplikat `ptk_id`** di `getGtk`).
- **Distribusi `jenis_ptk_id` (`str`)**:

| `jenis_ptk_id` | Tipe | `jenis_ptk_id_str` | Jumlah |
| :---: | :---: | :--- | :---: |
| `"92"` | `str` | `Guru` | 30 |
| `"93"` | `str` | `Tenaga Kependidikan` | 8 |
| `"91"` | `str` | `Kepala Sekolah` | 1 |

- **Format `nip`**:
  - `36` baris: 18 digit bersih tanpa spasi/tanda baca (`len=18, digits=18, has_space=False`).
  - `3` baris: `null` (honorer/non-ASN).
- **Format `jenis_kelamin`**: `"L"` (`15`), `"P"` (`24`) — tipe `str`.
- **Format `tahun_ajaran_id`**: `"2026"` (`39`) — tipe `str`.

### B. Hasil Uji Join `getGtk` + `getPengguna` via `ptk_id`
- **Total baris `getPengguna`**: `48` (47 punya `ptk_id`, `1` tanpa `ptk_id` yaitu akun `Operator Sekolah`).
- **Distribusi `peran_id_str`**: `PTK` (41), `Wali Kelas` (2), `Operator Sekolah` (1), `Kepala Sekolah` (1), `Wakil Kepala Sekolah` (1), `Bendahara BOS` (1), `Pelaksana PBJ` (1).
- **Hasil match**: **39 dari 39 GTK (100%)** ketemu di `getPengguna` (`0` unmatched).
- **Temuan Multi-Akun per `ptk_id`**: Ada **8 `ptk_id`** yang masing-masing punya **2 baris** di `getPengguna` (karena rangkap peran).
  - **Aturan di `.exe`**: Saat join, `getPengguna` di-dedup per `ptk_id` (prioritaskan baris `peran_id_str == "PTK"`, lalu fallback ke baris lain bila `username`/`no_hp`/`alamat` kosong) dan **field `password` selalu dibuang sebelum dikirim**.
- **Validitas `username`**: **48/48 (100%)** berupa format email valid (`user@domain.tld`).
- **Variasi format `no_hp` di `getPengguna`** *(dimasking)*:
  - `82xxxxxxxxx` (11 digit, **tanpa `0` atau `62`**): `23` akun
  - `08xxxxxxxxxx` (12 digit): `21` akun
  - `null`: `3` akun
  - `+62xxxxxxxxxxx` (14 karakter): `1` akun
- **Variasi format `no_telepon` di `getPengguna`** *(dimasking)*:
  - `null`: `25` akun
  - `08xxxxxxxxxx` (12 digit): `23` akun

---

## 3. `getRombonganBelajar` (termasuk Nested `pembelajaran` & `anggota_rombel`)

### A. Ringkasan Rombel (`22` total)
- **Distribusi `jenis_rombel` (`str`)**:

| `jenis_rombel` | Tipe | `jenis_rombel_str` | Jumlah | Masuk `classes`? |
| :---: | :---: | :--- | :---: | :---: |
| `"1"` | `str` | `Kelas` | 18 | **Ya** |
| `"51"` | `str` | `Ekstrakurikuler` | 4 | **Tidak** (PMR, Pramuka, Futsal, Drumband) |

- **Format exact `nama` rombel reguler (18 kelas)**:
  `"Kelas 7A"`, `"Kelas 7B"`, `"Kelas 7C"`, `"Kelas 7D"`, `"Kelas 7E"`, `"Kelas 7F"`, `"Kelas 8A"`..`"Kelas 8F"`, `"Kelas 9A"`..`"Kelas 9F"`. *(Memakai prefix `"Kelas "`)*
- **Nilai & tipe `tingkat_pendidikan_id`**: tipe `str` → `"7"` (6), `"8"` (6), `"9"` (6), `"0"` (4 — Ekstrakurikuler).
- **Nilai & tipe `semester_id`**: tipe `str` → `"20261"` (22/22).
- **Validitas Wali Kelas (`ptk_id`) pada 18 rombel reguler**:
  - `ptk_id` kosong/null: **0**
  - `ptk_id` tidak ada di `getGtk`: **0** (100% cocok dengan `getGtk`).

### B. Skema Exact & Sampel Nested `pembelajaran` (`224` baris total, `0` `ptk_id` di luar `getGtk`)

| Key Exact | Tipe Data Riil | Keterangan |
| :--- | :--- | :--- |
| `pembelajaran_id` | `str` (UUID) | Primary key unik pembelajaran di Dapodik |
| `mata_pelajaran_id` | `int` | Kode integer mapel Kemendikbud (mis. `500010000`) — **bukan UUID** |
| `mata_pelajaran_id_str` | `str` | Nama resmi mata pelajaran |
| `ptk_terdaftar_id` | `str` (UUID) | ID penugasan PTK per tahun ajaran |
| `ptk_id` | `str` (UUID) | **Cocok 100% dengan `getGtk.ptk_id`** |
| `nama_mata_pelajaran` | `str` | Nama mapel di rombel (sama dengan `mata_pelajaran_id_str` pada sampel) |
| `induk_pembelajaran_id` | `null` (224/224) | Nullable UUID (bisa terisi di sekolah dengan sub-mapel) |
| `jam_mengajar_per_minggu` | `str` | String angka (mis. `"0"`, `"3"`) |
| `status_di_kurikulum` | `str` | String kode (mis. `"1"`, `"9"`) |
| `status_di_kurikulum_str` | `str` | Mis. `"Matpel Wajib"`, `"Matpel Lainnya / Tambahan"` |
| `is_sync_to_server` | `bool` | Boolean |

**2 Contoh Objek `pembelajaran` (UUID dianonimkan):**
```json
[
  {
    "pembelajaran_id": "d0fc8a54-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "mata_pelajaran_id": 500050000,
    "mata_pelajaran_id_str": "Bimbingan dan Konseling/Konselor (BP/BK)",
    "ptk_terdaftar_id": "b15d77b4-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "ptk_id": "81a7ff4a-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "nama_mata_pelajaran": "Bimbingan dan Konseling/Konselor (BP/BK)",
    "induk_pembelajaran_id": null,
    "jam_mengajar_per_minggu": "0",
    "status_di_kurikulum": "9",
    "status_di_kurikulum_str": "Matpel Lainnya / Tambahan",
    "is_sync_to_server": true
  },
  {
    "pembelajaran_id": "6d405c10-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "mata_pelajaran_id": 500010000,
    "mata_pelajaran_id_str": "Pendidikan Jasmani, Olahraga, dan Kesehatan",
    "ptk_terdaftar_id": "0c28831b-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "ptk_id": "56da4b86-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "nama_mata_pelajaran": "Pendidikan Jasmani, Olahraga, dan Kesehatan",
    "induk_pembelajaran_id": null,
    "jam_mengajar_per_minggu": "3",
    "status_di_kurikulum": "1",
    "status_di_kurikulum_str": "Matpel Wajib",
    "is_sync_to_server": true
  }
]
```

### C. Skema Exact Nested `anggota_rombel` (`676` baris = `581` reguler + `95` ekskul)
- `anggota_rombel_id` (`str`, UUID)
- `peserta_didik_id` (`str`, UUID)
- `jenis_pendaftaran_id` (`str`)
- `jenis_pendaftaran_id_str` (`str`)
- `is_sync_to_server` (`bool`)

### D. Cek Duplikat `mata_pelajaran_id` dalam 1 Rombel Reguler
- Pada data SMPN 3 Kedungreja: **0 rombel** yang memiliki `mata_pelajaran_id` ganda dalam 1 rombel reguler.
- *Rekomendasi defensif*: Di backend, untuk mendukung sekolah lain yang memiliki *team teaching* atau guru mapel Agama berbeda dalam 1 kelas, sebaiknya kunci unik `pengajarans` memakai `(class_academic_year_id, mata_pelajaran_id, teacher_id)` atau menyimpan `dapodik_pembelajaran_id` (`pembelajaran_id`).

---

## 4. `getPesertaDidik` (`581` baris)

### A. Cek Duplikat `peserta_didik_id`
- **Total baris**: `581`
- **Unique `peserta_didik_id`**: `581` (**0 duplikat!**).
- Di Dapodik `2027.b`, `getPesertaDidik` hanya mengembalikan 1 baris per siswa aktif pada rombel reguler/induknya (siswa yang ikut ekstrakurikuler **tidak** digandakan di `getPesertaDidik`).

### B. Statistik Kelengkapan & Format Field Penting

| Field | Hasil Verifikasi Riil (`581` siswa) |
| :--- | :--- |
| `nisn` | **0 kosong**, **0 < 10 digit**, **0 non-digit**, **0 duplikat antar siswa** (100% bersih) |
| `nipd` | **192 kosong (33,0%)**, **0 duplikat** pada 389 yang terisi → **`students.nis` wajib nullable** |
| `tanggal_lahir` | **581/581** format exact `YYYY-MM-DD` (`0` invalid/null) |
| `tanggal_masuk_sekolah` | **581/581** format exact `YYYY-MM-DD` (`0` invalid/null) |
| `agama_id_str` | `"Islam"` (`573`), **`"lainnya"` (`4` — huruf kecil!)**, `"Kristen"` (`3`), `"Kepercayaan kpd Tuhan YME"` (`1`) |
| `anak_keberapa` | Tipe **`str`** (581/581): `'1'` (315), `'2'` (175), `'3'` (55), `'4'` (19), `'5'` (9), `'6'` (4), **`'0'` (3)**, `'7'` (1) |
| `nomor_telepon_seluler` | `08...` (11–14 digit): `494`; `62...` (11–14 digit): `25`; `""` (empty): `37`; `null`: `20`; **placeholder kotor**: `"0"` (`4`), `"-"` (`1`) |
| `rombongan_belajar_id` | **0 kosong**, **0 tidak ada di `getRombonganBelajar`**, **0 menunjuk ke rombel non-reguler** (100% valid ke 18 rombel reguler) |

### C. Cek Placeholder Data Orang Tua / Wali
- `nama_ayah`: `575` terisi, `4` string kosong `""`, `2` `null`.
- `nama_ibu`: `581/581` terisi.
- `nama_wali`: `283` `null`, `255` string kosong `""`, `43` terisi.
- `pekerjaan_ayah_id_str` (nilai khusus/placeholder): `"Tidak bekerja"` (`12`), `"Sudah Meninggal"` (`9`), `"Lainnya"` (`6`), `""` (`1`), `"Tidak dapat diterapkan"` (`1`). Nilai normal terbanyak: `"Petani"` (`195`), `"Buruh"` (`139`), `"Wiraswasta"` (`126`), `"Karyawan Swasta"` (`44`), `"Pedagang Kecil"` (`25`), `"Aparatur Sipil Negara"` (`10`), `"PNS/TNI/Polri"` (`4`).
- `pekerjaan_ibu_id_str`: `"Tidak bekerja"` (`174`), `"Petani"` (`161`), `"Buruh"` (`78`), `"Wiraswasta"` (`64`), `"Lainnya"` (`34`), dll. (`0` empty/null).
- `pekerjaan_wali_id_str`: `""` (`476`), `"Tidak bekerja"` (`47`), sisanya terisi pekerjaan (`58`).

---

## 5. File Ekspor Excel `daftar_pd-*.xlsx` (untuk Endpoint `update-alamat`)

Ditemukan file ekspor asli Dapodik `daftar_pd-*.xlsx` di PC Windows ini. Struktur header exact berada pada **Baris 5** (Baris 6 adalah sub-header Data Ayah/Ibu/Wali, baris data siswa mulai di **Baris 7**):

| Kolom Excel | Header Exact (Baris 5) | Catatan Nilai Riil |
| :---: | :--- | :--- |
| `A` | `No` | Nomor urut integer (`1`, `2`, ...) |
| `B` | `Nama` | Nama lengkap siswa |
| `C` | `NIPD` | Bisa kosong |
| `E` | `NISN` | 10 digit string/angka |
| `J` | `Alamat` | Alamat jalan (mis. `"Jl.Mawar No.26 A"`) |
| `K` | `RT` | Angka string (mis. `"2"`) |
| `L` | `RW` | Angka string (mis. `"5"`) |
| `M` | `Dusun` | Nama dusun |
| `N` | `Kelurahan` | Nama desa/kelurahan (tanpa prefix `"Desa"`) |
| `O` | `Kecamatan` | **Sudah ada prefix `"Kec. "`** (mis. `"Kec. Adipala"`) |
| `P` | `Kode Pos` | 5 digit (mis. `"53240"`) |

> **Catatan Parser Client**: Modul referensi `reference_erapor/bridge_core.py` sudah mendukung auto-detect header kolom `A..O` dan pembersihan prefix `"Kec."`/`"Desa"` serta zero-padding RT/RW. Pada adaptasi `bridge_core.py` Portal Sekolah, kolom `P` (`Kode Pos`) akan ikut diparsing dan dikirim di payload `update-alamat`.

---

## 6. Kesepakatan Kontrak Bridge Client (`sinkron-dapodik-web`) & WireGuard

1. **Stack & Status Repo `sinkron-dapodik-web`**:
   - **Stack**: Python `3.12` (64-bit) + `customtkinter` + `requests` + `openpyxl` + `certifi` + `pillow` + `pyinstaller` (`--onefile --windowed` → 1 file `.exe` Windows).
   - **Status**: Saat ini baru berisi kode referensi e-Rapor di `reference_erapor/` (`bridge_core.py`, `app.py`, `cli_test.py`) dan belum ada file `bridge_core.py`/`app.py` Portal Sekolah di root.
   - **Kesepakatan Schema JSON**: Repo `sinkron-dapodik-web` **siap 100% mengikuti kontrak JSON final dari `03-plan-implementasi-backend-laravel.md`**, termasuk:
     - Metadata chunking: `batch_id` (UUID per sesi sinkronisasi), `chunk_index` (0-based atau 1-based sesuai spesifikasi backend), `total_chunks`.
     - Field `all_active_dapodik_ids` pada chunk terakhir `sync-siswa` untuk deteksi `missing_students` tanpa hard-delete.
     - Join `getGtk` + `getPengguna` di sisi `.exe` (dedup per `ptk_id`, **wajib buang `password`**).

2. **Konfirmasi Autentikasi HMAC-SHA256 & Timestamp**:
   - **`X-Bridge-Timestamp`**: Unix timestamp integer detik **UTC** (`str(int(time.time()) + self.clock_offset)`). Jika server merespons `401` dengan `code: "TIMESTAMP_EXPIRED"` dan `"server_time": <int>`, client otomatis menghitung `clock_offset` dan melakukan retry 1x.
   - **`X-Bridge-NPSN`**: String 8 digit NPSN sekolah.
   - **`signing_string`**: Exact UTF-8 raw JSON body tanpa spasi ekstra (`json.dumps(payload, ensure_ascii=False, separators=(",", ":"))`) dengan format:
     ```text
     {timestamp}\n{npsn}\n{raw_json_body}
     ```
   - **`X-Bridge-Signature`**: `HMAC_SHA256(key=BRIDGE_KEY_UTF8, msg=signing_string_UTF8).hexdigest()` (**64 karakter hex lowercase**).
   - **WireGuard Testing**: Siap uji dari PC Windows (`10.70.70.5`) ke server Laravel testing Linux (`10.70.70.x:8000`) menggunakan `cli_test.py` maupun GUI `.exe`.
