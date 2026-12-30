# Prompt Siap Pakai — Analisa & Implementasi Sisi Server (`Portal-sekolah-sinkron-dapodik`)

> Salin prompt di bawah ini saat membuka folder `~/Documents/projek-laravel/Portal-sekolah-sinkron-dapodik` bersama AI Agent di server Linux.

---

```text
Saya sedang mengembangkan fitur integrasi Sinkronisasi WebService Dapodik Lokal (Windows Bridge Client `.exe`) ke Portal Sekolah ERP Laravel 12 ini.

Tolong baca 2 dokumen blueprint yang sudah disiapkan di folder:
1. `docs/08-sinkron-dapodik/01-blueprint-sinkron-dapodik.md`
2. `docs/08-sinkron-dapodik/02-blueprint-testing-wireguard.md`

Lalu kerjakan tahap ANALISA & RENCANA IMPLEMENTASI terlebih dahulu (jangan langsung ubah kode sebelum rencana disetujui):

1. **Verifikasi Skema Database MySQL & Service Layer Saat Ini**:
   - Cek struktur aktual tabel & Model: `school_settings`, `academic_years`, `teachers`, `classes`, `class_academic_year`, `students`, `student_enrollments`, `mata_pelajarans`, `pengajarans`, `users`, `student_presensi_profiles`, dan `teacher_presensi_profiles`.
   - Cek apakah sudah ada Service/Action eksisting (seperti `ImportSiswaBaruAction` / `GuruImport`) yang bisa dipakai ulang agar siswa/guru baru otomatis mendapat akun `users`, role Spatie, dan profil barcode presensi.

2. **Rancangan Migrasi & Autentikasi 4 Kunci (HMAC-SHA256)**:
   - Rancang migrasi penambahan kolom `dapodik_id` (`uuid`, nullable, unique) pada `teachers`, `students`, `classes`, dan `mata_pelajarans`.
   - Rancang penyimpanan `bridge_npsn` dan `bridge_api_key` (Bridge Key unik per sekolah, mirip School Key e-Rapor) di `school_settings` + halaman/section pengaturannya di Panel Admin Filament (termasuk tombol Generate Key).
   - Rancang middleware `VerifyDapodikBridgeSignature` untuk memvalidasi header `X-Bridge-NPSN`, `X-Bridge-Timestamp` (±300 detik, balas `server_time` jika `TIMESTAMP_EXPIRED`), dan `X-Bridge-Signature` (HMAC-SHA256).

3. **Rancangan 6 Endpoint API & 5 Pengaman Wajib**:
   - `POST /api/v1/dapodik-bridge/ping`
   - `POST /api/v1/dapodik-bridge/sync-sekolah`
   - `POST /api/v1/dapodik-bridge/sync-gtk` (terima data hasil join `getGtk` + `getPengguna` tanpa `password`, anti-duplikat guru honorer tanpa NIP)
   - `POST /api/v1/dapodik-bridge/sync-rombel` (filter `jenis_rombel == 1`, isi `classes`, `class_academic_year`, `mata_pelajarans`, `pengajarans`)
   - `POST /api/v1/dapodik-bridge/sync-siswa` (waterfall matching `dapodik_id` → `nisn` → deteksi kandidat duplikat `nis` / `nama+birth_date` ke `nisn_conflicts` untuk kasus perubahan NISN VervalPD, jangan timpa `address` lengkap, `photo_path`, `no_hp_orang_tua`, `users.password`)
   - `POST /api/v1/dapodik-bridge/update-alamat` (pelengkap alamat RT/RW/Dusun/Desa/Kecamatan dari Excel `daftar_pd-*.xlsx`)

4. **Persiapan Testing Lokal via WireGuard (`10.70.70.0/24`)**:
   - Pastikan konfigurasi siap diuji dari PC Windows lokal (`10.70.70.5`) ke PC testing ini (`10.70.70.x:8000`) menggunakan database testing terpisah.

Berikan laporan hasil analisa + daftar file yang akan dibuat/diubah untuk saya setujui sebelum mulai coding.
```
