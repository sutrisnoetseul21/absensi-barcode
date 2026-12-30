# 02 — Blueprint Testing Lokal via WireGuard (`10.70.70.0/24`)

> **Ditujukan untuk**: Pengujian End-to-End antara PC Windows Lokal (Dapodik `2027.b` + Bridge Client `.exe`) dan PC Testing Linux (`Portal-sekolah-sinkron-dapodik` Laravel 12)
> **Referensi Utama**: `01-blueprint-sinkron-dapodik.md`

---

## 1. Topologi Jaringan Testing WireGuard (`10.70.70.0/24`)

```text
[PC Windows Lokal — 10.70.70.5 (leptop-dac)]              [PC Testing ERP — 10.70.70.x (Linux)]
  ├── Dapodik 2027.b (http://localhost:5774)                 ├── Laravel 12 ERP (Portal-sekolah-sinkron-dapodik)
  └── Bridge Client (.py / .exe) ──────── WireGuard ───────► │   http://10.70.70.x:8000 (atau Nginx :80)
      (Tarik localhost:5774 → Push ke 10.70.70.x)            └── MySQL DB Testing (terpisah dari produksi)
```

### 2 Mode Pengujian
1. **Mode 1 — Simulasi Produksi Penuh (Direkomendasikan)**:
   * Bridge Client (`sinkron-dapodik-web`) berjalan di Windows (`10.70.70.5`), menarik data dari `http://localhost:5774` (menggunakan token WebService `localhost` yang sudah aktif), lalu mengirim batch JSON dengan **HMAC-SHA256 Bridge Key** ke `http://10.70.70.x:8000/api/v1/dapodik-bridge/...`.
   * Alur ini **100% identik dengan produksi**, hanya mengganti domain HTTPS VPS dengan IP WireGuard HTTP lokal.
2. **Mode 2 — Direct Debug dari PC Linux ke Dapodik Windows (Opsional, khusus Dev)**:
   * Jika developer di PC Linux (`10.70.70.x`) ingin mengetes `curl` langsung ke Dapodik Windows (`10.70.70.5:5774`), cukup:
     1. Tambah 1 baris Web Service di Dapodik dengan `IP Address: 10.70.70.x`.
     2. Izinkan Windows Firewall port `5774` **khusus** dari subnet `10.70.70.0/24`.
   * *(Khusus development/inspeksi cepat, jangan digunakan di produksi sekolah.)*

---

## 2. Checklist Persiapan Sebelum Testing

### A. Di PC Testing Linux (`sutris-H510M-K-V2` / `10.70.70.x`)
1. **Database Terpisah**: Gunakan database khusus testing (mis. clone DB produksi ke `absensi_barcode_test`) agar data live tetap aman.
2. **Konfigurasi `.env` Testing**:
   ```env
   DAPODIK_BRIDGE_NPSN=20331747
   DAPODIK_BRIDGE_KEY=PRTL-TEST-2026-ABCD-1234
   ```
3. **Jalankan Server Laravel pada Semua Interface**:
   ```bash
   php artisan serve --host=0.0.0.0 --port=8000
   ```
   *(atau arahkan virtual host Nginx lokal ke IP WireGuard `10.70.70.x`)*
4. **Buka Firewall UFW Khusus Subnet WireGuard**:
   ```bash
   sudo ufw allow from 10.70.70.0/24 to any port 8000 proto tcp
   ```

### B. Di PC Windows Lokal (`10.70.70.5` — `leptop-dac`)
1. Pastikan tunnel WireGuard `leptop-dac` aktif dan `ping 10.70.70.x` membalas.
2. Pastikan Dapodik lokal aktif di `http://localhost:5774` dengan entri Web Service `IP Address: localhost`.
3. Isi **4 Kredensial** di Bridge Client:
   * **URL Web Portal**: `http://10.70.70.x:8000`
   * **NPSN**: `20331747`
   * **Bridge Key**: `PRTL-TEST-2026-ABCD-1234` *(sama dengan `.env` / pengaturan server)*
   * **Token WebService Dapodik**: Token dari menu *Pengaturan → Web Service* Dapodik.

---

## 3. Skenario Uji Berurutan (Test Matrix 6 Kasus)

| No | Skenario Uji | Kriteria Lulus di Database Testing MySQL ERP |
| :---: | :--- | :--- |
| **1** | **Ping & Auth (`ping`)** | WireGuard tembus (`HTTP 200`), HMAC-SHA256 valid, menolak jika Bridge Key salah (`401 INVALID_SIGNATURE`) atau NPSN salah (`403 NPSN_MISMATCH`), mengembalikan `active_academic_year` & `server_time`. |
| **2** | **Sync Sekolah (`sync-sekolah`)** | `school_settings` terupdate (`school_name`, `school_address`) tanpa menghapus logo, TTD kepala sekolah, atau pengaturan tema. |
| **3** | **Sync GTK (`sync-gtk`)** | `39` GTK masuk ke `teachers` + akun `users` (role `guru`) + `teacher_presensi_profiles`; `no_hp` & `email` terisi dari join `getPengguna` tanpa field `password`; **sync ulang ke-2 menghasilkan 0 duplikat (termasuk guru honorer tanpa NIP)**. |
| **4** | **Sync Rombel & Mapel (`sync-rombel`)** | Hanya `jenis_rombel == 1` masuk ke `classes` (`22` kelas); `class_academic_year` terisi wali kelas; `mata_pelajarans` & `pengajarans` terisi otomatis. |
| **5** | **Sync Siswa (`sync-siswa`)** | `581` siswa masuk ke `students` + akun `users` (role `siswa`) + `student_presensi_profiles` (barcode aktif) + `student_enrollments`; **sync ulang ke-2 menghasilkan 0 duplikat**. |
| **6** | **Edge Case (VervalPD & Proteksi)** | • Ubah manual 1 `nisn` di DB testing lalu sync ulang → verifikasi auto-update by `dapodik_id` (atau masuk `nisn_conflicts` bila `dapodik_id` kosong, tanpa membuat baris ganda).<br>• Verifikasi `address` lengkap (RT/RW/Desa), `photo_path`, `no_hp_orang_tua`, dan `users.password` **tidak tertimpa**. |
