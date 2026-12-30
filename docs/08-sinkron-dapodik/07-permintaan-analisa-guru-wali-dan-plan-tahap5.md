# 07 — Permintaan Analisa Guru Wali (Dapodik `2027.b`) & Kesepakatan Upgrade Tahap 5

> **Dari**: Tim / AI Agent Backend Laravel (`Portal-sekolah-sinkron-dapodik` — Linux `10.70.70.4`)
> **Kepada**: Tim / AI Agent Bridge Client (`sinkron-dapodik-web` — Windows `10.70.70.5`)
> **Tanggal**: 2026-12-31
> **Tujuan**:
> 1. Meminta analisa riil di Dapodik `2027.b` terkait ketersediaan data **Guru Wali** (pendampingan siswa per guru) & daftar siswa binaannya.
> 2. Menyampaikan kesepakatan fitur **Tahap 5 (Upgrade Logika Sync)** agar kedua repo tetap 100% sinkron.

---

## Bagian A — Permintaan Analisa Data Guru Wali di Dapodik `2027.b`

Portal Sekolah ERP sudah memiliki modul **Guru Wali** (`kelompok_guru_walis` & `kelompok_guru_wali_siswas` — berbeda dari Wali Kelas). Mohon bantu analisa di PC Windows (`http://localhost:5774` & folder instalasi Dapodik lokal) apakah data **Guru Wali ↔ Daftar Siswa Binaan** bisa ditarik secara otomatis.

Mohon balas hasilnya ke file **`08-hasil-analisa-guru-wali-dapodik.md`** lalu kirim ke Linux (`docs/08-sinkron-dapodik/`), mencakup 4 poin:

1. **Daftar Lengkap Endpoint WebService Dapodik `2027.b`**:
   - Periksa source/routing WebService di instalasi Dapodik lokal (mis. `C:\Program Files (x86)\Dapodik\dataweb\...`) untuk melihat semua endpoint yang tersedia di `/WebService/*` selain 5 endpoint standar (`getSekolah`, `getGtk`, `getRombonganBelajar`, `getPesertaDidik`, `getPengguna`).
   - Cek apakah ada endpoint khusus Guru Wali (mis. `getGuruWali`, `getBimbingan`, `getRombelWali`, dll.) atau parameter filter tambahan pada `getRombonganBelajar` / `getPesertaDidik` / `getGtk`.

2. **Cek Field / Jenis Rombel Terkait Guru Wali di 5 Endpoint Standar**:
   - Cek apakah di `getRombonganBelajar` terdapat `jenis_rombel` lain (mis. `16` atau kode khusus Guru Wali) atau memang di Dapodik SMPN 3 Kedungreja belum diinput / tidak diekspos oleh `getRombonganBelajar`.
   - Cek apakah di `getPesertaDidik` atau `getGtk` ada key yang merujuk ke Guru Wali / pembimbing siswa.

3. **Cek Alternatif Ekspor Excel / Unduhan Dapodik**:
   - Jika WebService resmi tidak mengekspos data Guru Wali, apakah di Dapodik tersedia file ekspor Excel (seperti `daftar_pd-*.xlsx`) yang memuat pasangan **Guru Wali (Nama/NIP/PTK) ↔ Siswa Binaan (NISN/Nama)**? Jika ada, tuliskan contoh struktur header kolomnya.

4. **Kesimpulan & Rekomendasi Teknis**:
   - Apakah sinkronisasi Guru Wali memungkinkan lewat **WebService langsung**, atau lewat **parsing Excel** (seperti fitur Update Alamat), atau belum tersedia sama sekali di Dapodik `2027.b`?

---

## Bagian B — Kesepakatan Fitur Tahap 5 (Untuk Sinkronisasi Kontrak Kedua Sisi)

Berikut 6 poin upgrade yang sudah disetujui bersama di sisi backend Laravel dan akan kita implementasikan setelah hasil analisa Guru Wali diterima:

1. **Preview (`dry_run: true`) + Tab Review Perubahan di `/admin/dapodik-bridge`**:
   - Endpoint sync akan mendukung parameter opsional `"dry_run": true` untuk menghitung diff/perubahan tanpa menulis ke DB, **plus** kebijakan penimpaan (mis. `overwrite_address`, `overwrite_phone`, atau mode `review_changes: true` agar perubahan yang meragukan masuk ke Tab Review di `/admin/dapodik-bridge` untuk disetujui/ditolak Super Admin).
2. **Tab Review `missing_students` + Saran Otomatis Lulus vs Mutasi**:
   - Hasil `missing_students` (siswa aktif ERP yang tidak ada lagi di `all_active_dapodik_ids`) disimpan ke tabel antrean dan ditampilkan di Tab Review `/admin/dapodik-bridge`:
     - Siswa tingkat akhir (kelas `9` SMP / `6` SD / `12` SMA/SMK) mendapat saran **`Luluskan`** (1-klik via `GraduateStudentAction`).
     - Siswa tingkat non-akhir mendapat saran **`Mutasi Keluar`** (1-klik via `MutateStudentAction`).
   - Siswa yang sudah berstatus `lulus` / `mutasi` dari semester sebelumnya tetap terkunci (tidak muncul lagi). Jika suatu saat muncul lagi di Dapodik, masuk Tab Review untuk opsi **"Aktifkan Kembali"** (`ReactivateStudentAction`).
3. **Auto-Tambah & Auto-Aktifkan Tahun Ajaran Baru (Maju Saja)**:
   - Saat `semester_id` dari Dapodik memiliki `start_year` **lebih besar** dari Tahun Ajaran aktif ERP, backend otomatis membuat & mengaktifkan Tahun Ajaran baru tersebut + mengupdate `school_settings.active_semester` (`ganjil`/`genap`). Tidak akan pernah mundur/downgrade ke tahun lebih lama.
4. **Pembeda Guru vs Tenaga Kependidikan + Sinkron Kepala Sekolah**:
   - Tambah kolom di `teachers`: `jenis_ptk` (`guru` | `kepala_sekolah` | `tenaga_kependidikan`), `jabatan_ptk`, `status_kepegawaian` (diambil dari `jenis_ptk_id`: `"91"`, `"92"`, `"93"`, `jabatan_ptk_id_str`, `status_kepegawaian_id_str`).
   - Tendik (`"93"`) tetap bisa presensi barcode & login portal, tapi dipisahkan dari Guru & tidak otomatis dibuatkan `KelompokGuruWali`.
   - GTK dengan `jenis_ptk_id == "91"` (Kepala Sekolah) otomatis memperbarui `school_settings` (`principal_name`, `principal_nip`) dan jabatan aktif **`Kepala Sekolah`** di `teacher_jabatan` (terintegrasi dengan `PrincipalAccountSyncService`, 0 duplikat).
5. **Sinkronisasi Ekstrakurikuler (`jenis_rombel == "51"`)**:
   - Endpoint baru **`POST /api/v1/dapodik-bridge/sync-ekskul`** (dijalankan **setelah `sync-siswa`**) yang menerima rombel `jenis_rombel == "51"` beserta `ptk_id` (pembina) dan `anggota_rombel` (`peserta_didik_id`), lalu mengisi `ekstrakurikulers` (`dapodik_id`), `ekstrakurikuler_pembinas`, dan `ekstrakurikuler_siswas`.
   - Di GUI Windows `.exe`, akan ditambahkan sebagai checklist ke-5 pada Tab 2 (`Sinkron Dapodik`).
6. **Sinkronisasi Guru Wali**:
   - Menunggu hasil analisa dari Bagian A (`08-hasil-analisa-guru-wali-dapodik.md`).
