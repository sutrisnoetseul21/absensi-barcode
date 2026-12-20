# Dokumentasi Fitur Presensi Sholat Dhuha

Dokumentasi lengkap implementasi fitur **Presensi Sholat Dhuha** dengan **jadwal mingguan fleksibel** (bisa 1×, 2×, 3× per minggu atau setiap hari kerja), mencakup Tahap 1 hingga Tahap 4.

- **Status**: Selesai & ter-push ke `main`
- **Commit**:
  - Tahap 1 & 2: `b3faca7` — *feat(presensi): add sholat dhuha stage 1 and 2 with weekly schedule checklist*
  - Tahap 3: `960c071` — *feat(presensi): add sholat dhuha stage 3 for portal guru and portal siswa*
  - Tahap 4: `7b36af0` — *feat(presensi): add sholat dhuha stage 4 auto-sync scheduler, wa notifications, and mobile api*
- **Aksen Visual**: `amber` / `orange` (membedakan dari Sholat Dhuhur `teal` dan Kehadiran `brand-primary`)

---

## 1. Gambaran Umum & Aturan Bisnis

| Aspek | Aturan |
| :--- | :--- |
| **Default Status Fitur** | `enable_sholat_dhuha = false` (aman untuk sekolah lama yang belum menggunakan). |
| **Jadwal Mingguan** | Checklist ISO day `1..6` (`1=Senin`, `2=Selasa`, `3=Rabu`, `4=Kamis`, `5=Jumat`, `6=Sabtu`) disimpan sebagai JSON di `school_settings.sholat_dhuha_days`. |
| **Hari Non-Jadwal / Libur** | Hari Minggu, Sabtu pada mode `5_hari`, hari yang tidak dicentang, dan tanggal di `HariLibur` otomatis dianggap **non-jadwal (`L` / `libur`)** dan **tidak dihitung sebagai Alpa/Belum Presensi**. |
| **Filter Agama** | Hanya siswa Muslim (`religion` kosong atau `islam`). Siswa Non-Muslim otomatis berstatus `NM` / `non_muslim` dan tidak dihitung Alpa maupun menerima WA. |
| **Kiosk Scanner** | **Menolak scan** di hari non-jadwal / libur dengan `status: "holiday"` dan pesan ramah tanpa menyimpan record. |
| **Input Manual** | **Tetap diizinkan** di luar jadwal rutin (untuk jadwal pengganti/kegiatan khusus) dengan **banner peringatan kuning**. |
| **Auto-Sync Pagi** | Jam sinkronisasi otomatis dapat diatur di `/portal-presensi/pengaturan` (`sholat_dhuha_sync_time`, default `09:00`). Menyalin `alpa` → `tidak_hadir`, `izin`/`sakit` → `ijin` hanya di hari jadwal aktif. |
| **Isolasi Data** | Menggunakan tabel terpisah `presensi_sholat_dhuha` sehingga **tidak mengubah** data atau alur Sholat Dhuhur. |

---

## 2. Database & Migrasi

| File Migrasi | Perubahan |
| :--- | :--- |
| `database/migrations/2026_12_20_120000_add_sholat_dhuha_settings_to_school_settings_table.php` | Menambah kolom `enable_sholat_dhuha` (`boolean`, default `false`) dan `sholat_dhuha_days` (`json`, nullable) pada `school_settings`. |
| `database/migrations/2026_12_20_120100_create_presensi_sholat_dhuha_table.php` | Membuat tabel `presensi_sholat_dhuha` (UUID, FK `academic_year_id`, `class_id`, `student_id`, `enrollment_id`, `input_by_teacher_id`, `date`, `status` enum `['hadir','ijin','tidak_hadir','libur']`, `keterangan`, unique index `['student_id','date']` bernama `unique_student_date_sholat_dhuha`). |
| `database/migrations/2026_12_20_120200_add_sholat_dhuha_sync_time_to_school_settings_table.php` | Menambah kolom `sholat_dhuha_sync_time` (`time`, nullable, default `'09:00:00'`) pada `school_settings`. |
| `database/migrations/2026_12_20_120300_seed_sholat_dhuha_notification_setting.php` | Menambahkan baris awal `status_presensi = 'sholat_dhuha'` di `presensi_notification_settings` (`is_active = false`, `is_auto_send = false`, `auto_send_time = '09:30:00'`, `recipients = ['ortu']`). |

---

## 3. Model, Service & Action Inti

- **`app/Models/PengaturanSekolah.php`**
  - Fillable/cast: `enable_sholat_dhuha`, `sholat_dhuha_days`, `sholat_dhuha_sync_time`.
  - Helper: `sholatDhuhaDayOptions()`, `getSholatDhuhaDaysNormalized()`, `getSholatDhuhaDayLabels()`.
- **`app/Models/PresensiSholatDhuha.php`**
  - Relasi: `siswa`, `student`, `kelas`, `tahunAjaran`, `enrollment`, `guru`.
  - Scope: `tanggal`, `kelas`, `tahunAjaran`, `hadir`, `ijin`, `tidakHadir`.
- **`app/Models/PresensiNotificationSetting.php`**
  - Template default baru untuk `'sholat_dhuha'`.
- **`app/Services/PresensiSholatDhuhaService.php`**
  - `isEnabled()`, `getScheduledDays()`, `getScheduledDayLabels()`
  - `isHariSholatDhuha(Carbon $date, ?string $classId = null): bool`
  - `getHolidayDescription(Carbon $date, ?string $classId = null): ?string`
  - `getMonthlyMatrixData(...)`, `getSemesterYearlyData(...)`, `syncAllClassesFromMorning(...)`, `getDailySchoolSummaryData(...)`
- **`app/Actions/ProcessScanSholatDhuhaAction.php`**
  - Lock cache terpisah: `scan_lock_dhuha:{barcode}` (3 detik).
  - Status hasil: `success`, `already_scanned`, `non_muslim`, `holiday`, `not_found`, `duplicate_request`.
  - Mencatat log ke tabel `scan_logs` menggunakan kolom `barcode_code`, `scan_time`, `status = 'dhuha_' . $status`.
- **`app/Services/UnattendedSholatDhuhaNotificationService.php`**
  - Mengirim job `SendWhatsAppNotificationJob` hanya untuk siswa Muslim yang belum presensi (`hadir`/`ijin`) di hari jadwal aktif, dengan deduplikasi harian (`WhatsAppNotificationLog`, `related_type = 'presensi_sholat_dhuha'`).

---

## 4. Halaman Web, Route & Navigasi

Semua route mengembalikan **`403`** dan link sidebar otomatis tersembunyi saat `enable_sholat_dhuha = false`.

| Method | URI | Name | Komponen / Handler |
| :--- | :--- | :--- | :--- |
| `GET` | `/portal-presensi/sholat-dhuha` | `portal-presensi.sholat-dhuha.dashboard` | `DashboardSholatDhuha` |
| `GET` | `/portal-presensi/sholat-dhuha/input-manual` | `portal-presensi.sholat-dhuha.input-manual` | `InputManualSholatDhuha` |
| `GET` | `/portal-presensi/sholat-dhuha/laporan` | `portal-presensi.sholat-dhuha.laporan` | `LaporanSholatDhuha` |
| `GET` | `/portal-presensi/scan-sholat-dhuha` | `kiosk.scan-sholat-dhuha` | `AttendanceKioskSholatDhuha` |
| `POST` | `/portal-presensi/scan-sholat-dhuha` | `kiosk.process-sholat-dhuha` | `ProcessScanSholatDhuhaAction` (`throttle:60,1`) |
| `GET` | `/portal-guru/sholat-dhuha` | `portal-guru.sholat-dhuha` | `WaliKelasSholatDhuha` |
| `GET` | `/portal-siswa/sholat-dhuha` | `portal-siswa.sholat-dhuha` | `SiswaSholatDhuha` |

### Integrasi Pengaturan & UI
- **`/portal-presensi/pengaturan`** (`PengaturanPresensi.php` & blade) — toggle aktif, checklist hari Senin–Sabtu (minimal 1 hari saat aktif), dan input jam sinkron otomatis (WIB).
- **Filament Presensi** (`PengaturanPresensiPage.php`) — field disinkronkan (`Toggle`, `CheckboxList`, `TimePicker`).
- **`/portal-presensi/setting-notifikasi`** (tab **Sholat**) — kartu konfigurasi notifikasi WA Sholat Dhuha (aktif, kirim otomatis, jam cutoff WIB, template pesan).
- **Sidebar & Hub** (`portal.blade.php`, `PortalPresensiHome.php`) — accordion **Presensi Sholat Dhuha** + kartu ringkasan harian + shortcut **Kiosk Sholat Dhuha**, serta link menu di sidebar Portal Guru dan Portal Siswa.

---

## 5. Export Excel & Template PDF

- **Excel (`maatwebsite/excel`)**:
  - `app/Exports/RekapSholatDhuhaHarianExport.php`
  - `app/Exports/Sheets/RekapSholatDhuhaKelasSheet.php`
  - `app/Exports/Sheets/RekapSholatDhuhaBelumSheet.php`
  - `app/Exports/Sheets/RekapSholatDhuhaDetailSheet.php`
  - Blade: `resources/views/exports/rekap-sholat-dhuha-{kelas,belum,detail}.blade.php`
- **PDF (`barryvdh/laravel-dompdf`)**:
  - `resources/views/pdf/laporan-sholat-dhuha-matrix.blade.php`
  - `resources/views/pdf/laporan-sholat-dhuha-range.blade.php`
  - `resources/views/pdf/laporan-sholat-dhuha-rekap-harian.blade.php`
  - `resources/views/pdf/laporan-sholat-dhuha-rekap-per-kelas.blade.php`

---

## 6. Scheduler / Artisan Commands

Terdaftar di `routes/console.php` (berjalan tiap menit dengan `withoutOverlapping()->runInBackground()`):

| Command | Opsi | Fungsi |
| :--- | :--- | :--- |
| `presensi:sync-sholat-dhuha` | `--force`, `--date=Y-m-d` | Sinkron otomatis Alpa/Izin/Sakit dari presensi pagi sesuai `sholat_dhuha_sync_time` dan hari jadwal aktif. Guard cache: `sholat_dhuha_auto_sync_{Y-m-d}`. |
| `presensi:send-sholat-dhuha-notification` | `--force` | Kirim pengingat WA otomatis ke orang tua siswa Muslim yang belum presensi dalam window 1 jam sejak `auto_send_time`. |

Contoh uji manual di CLI server:
```bash
php artisan presensi:sync-sholat-dhuha --force
php artisan presensi:sync-sholat-dhuha --force --date=2026-12-21
php artisan presensi:send-sholat-dhuha-notification --force
```

---

## 7. Mobile API (`/api/v1/...`)

### Publik
- `GET /api/v1/school-info`
  - Menambahkan field di `data.fitur_aktif`:
    - `sholat_dhuha` (`bool`)
    - `sholat_dhuha_days` (`int[]`, contoh `[1, 4]`)
    - `sholat_dhuha_day_labels` (`string[]`, contoh `["Senin", "Kamis"]`)
    - `sholat_dhuha_sync_time` (`string`, contoh `"09:00"`)

### Guru (`App\Http\Controllers\Api\Mobile\GuruSholatDhuhaController`)
| Method | Endpoint | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/api/v1/guru/sholat-dhuha/dashboard` | Ringkasan harian, matriks bulanan, daftar kelas binaan & jadwal. |
| `GET` | `/api/v1/guru/sholat-dhuha/manual-input` | Daftar siswa & status eksisting untuk input manual per kelas/tanggal (`is_non_scheduled` & `notice`). |
| `POST` | `/api/v1/guru/sholat-dhuha/manual-input` | Simpan presensi manual (mendukung `haid`, tetap diizinkan di luar jadwal rutin). |
| `POST` | `/api/v1/guru/sholat-dhuha/sync-morning` | Sinkron status Alpa/Izin/Sakit dari presensi pagi. |
| `POST` | `/api/v1/guru/sholat-dhuha/send-wa` | Kirim WA langsung via gateway ke orang tua siswa. |
| `GET` | `/api/v1/guru/sholat-dhuha/export` | Export laporan (`type=rekap_harian_pdf\|rekap_kelas_pdf\|excel`). |

### Siswa (`SiswaDashboardController::sholatDhuhaDashboard`)
| Method | Endpoint | Fungsi |
| :--- | :--- | :--- |
| `GET` | `/api/v1/siswa/sholat-dhuha/dashboard` | Kalender bulanan, statistik (`total_hadir`, `total_ijin`, `total_tidak_hadir`, `total_libur`, `effective_days`, `attendance_percentage`), aktivitas terbaru, dan status `is_non_muslim`. |

---

## 8. Pengujian Otomatis

| File Test | Cakupan |
| :--- | :--- |
| `tests/Feature/Presensi/PresensiSholatDhuhaStage1Test.php` | Pengaturan Livewire & Filament, validasi checklist hari, `PresensiSholatDhuhaService` (jadwal, libur, `5_hari`/`6_hari`, sync pagi, matriks). |
| `tests/Feature/Presensi/PresensiSholatDhuhaStage2Test.php` | Guard `403`, sidebar/hub visibility, `ProcessScanSholatDhuhaAction` (termasuk `scan_logs`), Dashboard, Input Manual di luar jadwal, Laporan PDF/Excel/CSV. |
| `tests/Feature/Presensi/PresensiSholatDhuhaStage3Test.php` | Guard `403` & sidebar Portal Guru/Siswa, `WaliKelasSholatDhuha` (input & PDF), `SiswaSholatDhuha` (jadwal & info Non-Muslim). |
| `tests/Feature/Presensi/PresensiSholatDhuhaStage4Test.php` | Simpan `sholat_dhuha_sync_time`, `SettingNotifikasi`, `presensi:sync-sholat-dhuha`, `UnattendedSholatDhuhaNotificationService` & command WA, serta Mobile API `school-info`, Guru, dan Siswa. |

Perintah verifikasi:
```bash
php artisan test tests/Feature/Presensi/PresensiSholatDhuhaStage1Test.php \
  tests/Feature/Presensi/PresensiSholatDhuhaStage2Test.php \
  tests/Feature/Presensi/PresensiSholatDhuhaStage3Test.php \
  tests/Feature/Presensi/PresensiSholatDhuhaStage4Test.php
```
Hasil terakhir: **17 passed (155 assertions)**.

---

## 9. Langkah Deploy & Aktivasi di Server

```bash
git pull origin main
php artisan migrate --force
php artisan optimize:clear
php artisan view:cache
```

1. Buka **`/portal-presensi/pengaturan`** → aktifkan **Presensi Sholat Dhuha**, centang hari pelaksanaan (Senin–Sabtu), dan atur **Jam Sinkronisasi Otomatis (WIB)** → simpan.
2. *(Opsional)* Buka **`/portal-presensi/setting-notifikasi`** (tab **Sholat**) → aktifkan **Notifikasi Sholat Dhuha**, pilih mode kirim otomatis & jam cutoff WIB jika ingin pengingat WA otomatis.
3. Pastikan cron Laravel scheduler (`php artisan schedule:run` setiap menit) aktif di server agar sinkron otomatis & WA otomatis berjalan.

---

## 10. Catatan Temuan Teknis
- Pada saat pengujian Tahap 2 ditemukan bahwa `App\Models\LogScan` memakai kolom `barcode_code` dan `scan_time` (bukan `barcode` dan `scanned_at`). `ProcessScanSholatDhuhaAction` sudah menggunakan kolom yang benar. File Sholat Dhuhur (`ProcessScanSholatDhuhurAction`) sengaja tidak diubah agar tetap di luar scope perubahan ini.
