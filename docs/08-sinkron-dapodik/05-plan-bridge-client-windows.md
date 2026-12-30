# 05 — Plan & Rancangan Windows Bridge Client (`sinkron-dapodik-web`)

> **Status**: Terimplementasi (Siap Uji End-to-End via WireGuard & Build `.exe`)
> **Target Repo**: `sinkron-dapodik-web` (Python 3.12 + CustomTkinter + PyInstaller `.exe`)
> **Referensi Kontrak**:
> - `01-blueprint-sinkron-dapodik.md`
> - `02-blueprint-testing-wireguard.md`
> - `03-plan-implementasi-backend-laravel.md`
> - `04-hasil-verifikasi-dapodik-windows.md`

---

## 1. Tujuan & Prinsip Keamanan Client (`.exe`)

Aplikasi desktop Windows (`Sinkron Dapodik Portal v1.0.exe`) bertindak sebagai jembatan aman satu arah dari **WebService Dapodik lokal** menuju **Portal Sekolah ERP Laravel 12 (`/api/v1/dapodik-bridge/*`)**:

1. **URL Dapodik Dipatenkan ke `http://localhost:5774`**:
   - Baik di UI (`app.py`) maupun di layer klien (`bridge_core.py` → `DapodikLocalClient`), alamat WebService Dapodik **dikunci keras ke `http://localhost:5774`** (tidak bisa diubah ke IP komputer lain).
   - Tujuannya mencegah penyalahgunaan `.exe` untuk menarik/mencuri data Dapodik dari IP komputer lain di jaringan.
2. **4 Kredensial Terenkripsi Windows DPAPI (`%APPDATA%\SinkronDapodikPortal\config.json`)**:
   - **URL Portal Sekolah / Alamat IP WireGuard** (otomatis `http://` untuk IP/localhost seperti `10.70.70.x:8000`, dan `https://` untuk domain produksi seperti `https://portal.sekolah.sch.id`).
   - **NPSN Sekolah** (8 digit).
   - **Bridge Key** (`PRTL-XXXX-...`, di-generate di Panel Admin Filament Laravel — tidak di-hardcode di `.exe`, disimpan terenkripsi DPAPI).
   - **Token WebService Dapodik Lokal** (`IP Address: localhost`, disimpan terenkripsi DPAPI).
3. **Autentikasi HMAC-SHA256 + Auto-Offset Jam**:
   - Header wajib setiap request: `X-Bridge-NPSN`, `X-Bridge-Timestamp` (Unix UTC detik), `X-Bridge-Signature` (`HMAC_SHA256(BRIDGE_KEY, "{ts}\n{npsn}\n{raw_json_body}").hexdigest()`, hex lowercase).
   - Jika server merespons `401 TIMESTAMP_EXPIRED` + `server_time`, client otomatis menghitung selisih jam (`clock_offset`) dan retry 1x.
4. **Sanitasi Data Sebelum Keluar dari PC Operator**:
   - Join `getGtk` + `getPengguna` via `ptk_id` di sisi `.exe`, dedup peran ganda (prioritas `peran_id_str == "PTK"`, merge field non-null), dan **WAJIB membuang field `password`**.
   - Penanganan *quark* Dapodik `2027.b` yang kadang mengirim `HTTP/1.0 403 Forbidden` di dalam body HTTP `200`.

---

## 2. Arsitektur 4 Tab Bersih di GUI (`app.py`)

Berbeda dengan referensi `Hafla eRapor v3.0` (5 Tab), Tab *Backup & Restore PostgreSQL* dihapus karena Portal Sekolah ERP tidak memakai PostgreSQL e-Rapor lokal.

| Tab | Fungsi Utama | Pengaman / Logika Alur |
| :--- | :--- | :--- |
| **1. Koneksi** | Input URL/IP Portal Sekolah, NPSN, dan Bridge Key + tombol **Simpan & Tes Koneksi Portal**. | **Tab 2 & Tab 3 dikunci (`disabled`)** sampai `POST /api/v1/dapodik-bridge/ping` sukses (`HTTP 200`). Menampilkan profil sekolah, TA aktif, statistik DB, dan jumlah konflik NISN pending. |
| **2. Sinkron Dapodik** | URL Dapodik **terkunci `http://localhost:5774`**, input Token WS + tombol **Simpan & Tes WebService Dapodik**, **4 checklist entitas selektif**, tombol cepat (**Pilih Semua** / **Hanya Guru & Pembelajaran**), progress bar, dan ringkasan hasil. | Tombol **Tarik & Sinkron** tetap **terkunci** sampai Tes WebService (`getSekolah`) berhasil. Operator bebas memilih sebagian entitas (mis. hanya **GTK + Rombel & Pembelajaran** bila siswa/sekolah sudah sinkron). |
| **3. Update Alamat** | *(Opsional)* Parsing file Excel `daftar_pd-*.xlsx` (termasuk kolom `P: Kode Pos`) + preview Mode 1 (Jalan) / Mode 2 (Dusun) + tombol kirim ke `/update-alamat`. | Melengkapi RT, RW, Dusun, Desa/Kelurahan, Kecamatan, dan Kode Pos yang tidak tersedia di WebService `getPesertaDidik`. |
| **4. Log** | Catatan aktivitas real-time bertimestamp + tombol **Simpan Log (.txt)** dan **Bersihkan Log**. | Memudahkan audit operator & troubleshooting jika terjadi kendala jaringan atau konflik NISN. |

### 4 Checklist Entitas di Tab 2 (Sinkronisasi Selektif)
1. **`[x] 1. Profil Sekolah (getSekolah)`** → `POST /api/v1/dapodik-bridge/sync-sekolah`
2. **`[x] 2. Guru & Tendik + Kontak (getGtk + getPengguna, tanpa password)`** → `POST /api/v1/dapodik-bridge/sync-gtk` (`chunk_size=100`, `chunk_index` 1-based, `batch_id`, `tahun_ajaran_id`)
3. **`[x] 3. Rombel Reguler, Wali Kelas, Mapel & Pembelajaran (getRombonganBelajar)`** → `POST /api/v1/dapodik-bridge/sync-rombel` (`chunk_size=30`, `chunk_index` 1-based, `batch_id`, `semester_id`, menyertakan nested `pembelajaran` dengan `pembelajaran_id`, `mata_pelajaran_id`, `nama_mata_pelajaran`, `ptk_id`, `jam_mengajar_per_minggu`)
4. **`[x] 4. Peserta Didik & Enrollment Rombel (getPesertaDidik + VervalPD)`** → `POST /api/v1/dapodik-bridge/sync-siswa` (`chunk_size=150`, `chunk_index` 1-based, `batch_id`, `semester_id`, plus **`all_active_dapodik_ids`** pada chunk terakhir untuk deteksi `missing_students` tanpa hard-delete)

---

## 3. Daftar File di Repo `sinkron-dapodik-web`

| File | Peran |
| :--- | :--- |
| `bridge_core.py` | Modul inti: `DapodikLocalClient` (terkunci `localhost:5774` + join GTK/Pengguna tanpa `password`), `PortalBridgeClient` (HMAC-SHA256 + 6 endpoint + chunking 1-based), `parse_daftar_pd_xlsx` (termasuk `Kode Pos`), dan `ConfigManager` (Windows DPAPI). |
| `app.py` | GUI desktop CustomTkinter 4 Tab DPI-safe (`760x480` min) dengan branding Hafla (`logo hafla.jpg`, `logo_hafla.ico`). |
| `cli_test.py` | CLI test runner untuk uji cepat via terminal/SSH/WireGuard (`--check-dapodik`, `--test-dapodik-ws`, `--ping`, `--sync-dapodik`, `--parse`, `--update-alamat`). |
| `build_windows.bat` | Skrip build PyInstaller `--onefile --windowed` → `dist\Sinkron Dapodik Portal v1.0.exe` (menyertakan `customtkinter`, `certifi`, ikon, dan logo). |

---

## 4. Alur Uji End-to-End via WireGuard (`10.70.70.5` → `10.70.70.x:8000`)

1. **Uji WebService Lokal di Windows**:
   ```powershell
   python cli_test.py --test-dapodik-ws --npsn 20331747 --dapo-token <TOKEN_WS>
   ```
2. **Uji Ping & Auth HMAC-SHA256 ke Laravel Testing**:
   ```powershell
   python cli_test.py --ping --url http://10.70.70.x:8000 --npsn 20331747 --key PRTL-TEST-...
   ```
3. **Uji Sinkronisasi Penuh (4 Entitas)**:
   ```powershell
   python cli_test.py --sync-dapodik --url http://10.70.70.x:8000 --npsn 20331747 --key PRTL-TEST-... --dapo-token <TOKEN_WS>
   ```
4. **Uji GUI & Build `.exe` Final**:
   - Jalankan `python app.py` untuk verifikasi visual 4 Tab.
   - Jalankan `build_windows.bat` → hasil `dist\Sinkron Dapodik Portal v1.0.exe` + scan Windows Defender.
