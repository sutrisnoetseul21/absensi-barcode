# 📖 Rencana & Daftar Isi Buku Panduan Pengguna

Folder ini berisi **Buku Panduan Operasional Pengguna** (*User Guide*) untuk aplikasi **Smart School ERP & Presensi Barcode**. Selain format Markdown per bab, tersedia juga versi web HTML interaktif dengan pengalih tampilan **Mode Web (Desktop)** dan **Mode HP (Mobile)**.

- 🌐 **Buka Versi Web HTML Interaktif**: [`index.html`](index.html)
- 🖼️ **Folder Aset Screenshot**: [`assets/`](assets/) *(dikelompokkan per bab: `bab-00-pendahuluan/`, `bab-01-portal-setup/`, dst.)*

> **Alur Pembelajaran Disarankan**: Ikuti berurutan mulai dari **Bab 1 (`/portal-setup`)** karena portal operasional lain terkunci hingga identitas sekolah, tahun ajaran aktif, kelas, jabatan, dan mata pelajaran selesai disiapkan.

---

## 🗺️ Rencana Susunan Bab Buku Panduan

| Bab | File Panduan | Folder Aset Foto | URL Portal / Fokus | Target Pembaca | Status |
| :---: | :--- | :--- | :--- | :--- | :---: |
| **00** | [`00-pendahuluan-login-dan-pilih-portal.md`](00-pendahuluan-login-dan-pilih-portal.md) | `assets/bab-00-pendahuluan/` | `/login`, `/pilih-portal` | Semua Pengguna | ✅ Ditulis |
| **01** | [`01-portal-setup.md`](01-portal-setup.md) | `assets/bab-01-portal-setup/` | `/portal-setup` *(Titik Mulai)* | Super Admin, Operator Awal | ✅ Ditulis |
| **02** | [`02-portal-sistem.md`](02-portal-sistem.md) | `assets/bab-02-portal-sistem/` | `/portal-sistem` | Super Admin, Admin Sistem/IT | ✅ Ditulis |
| **03** | [`03-portal-akademik.md`](03-portal-akademik.md) | `assets/bab-03-portal-akademik/` | `/portal-akademik` | Kurikulum, Tata Usaha, Kepsek | ✅ Ditulis |
| **04** | `04-portal-presensi.md` | `assets/bab-04-portal-presensi/` | `/portal-presensi` & Kiosk | Petugas Presensi / Piket | 📝 Rencana |
| **05** | `05-portal-guru.md` | `assets/bab-05-portal-guru/` | `/portal-guru` | Guru Mapel, Wali Kelas, Guru Wali, Pembina, BK | 📝 Rencana |
| **06** | `06-portal-siswa.md` | `assets/bab-06-portal-siswa/` | `/portal-siswa` | Siswa & Orang Tua | 📝 Rencana |
| **07** | `07-portal-perpustakaan.md` | `assets/bab-07-portal-perpustakaan/` | `/portal-perpustakaan` | Pustakawan / Petugas Perpus | 📝 Rencana |
| **08** | `08-portal-web-dan-publik.md` | `assets/bab-08-portal-web-dan-publik/` | `/portal-web` & `/` | Admin Humas / Website, PPID | 📝 Rencana |
| **09** | `09-lampiran-checklist-dan-faq.md` | `assets/bab-09-lampiran/` | Operasional & Kendala Umum | Semua Admin & Operator | 📝 Rencana |

---

## 📋 Daftar File Screenshot per Folder (Bab 00 – Bab 03)

Setiap langkah menyediakan pasangan screenshot **`web-*.png`** (Desktop `1440×900`) dan **`hp-*.png`** (Mobile `390×844`):

- `docs/buku-panduan/assets/bab-00-pendahuluan/`
  - `web-01-login.png` & `hp-01-login.png` — Halaman Login (`/login`)
  - `web-02-pilih-portal.png`, `hp-02-pilih-portal.png`, & `hp-02-pilih-portal-2.png` — Hub Pilih Portal Lengkap (`/pilih-portal`)
  - `web-03-pilih-portal-terbatas.png` — Contoh Hub Pilih Portal untuk akun dengan tugas terbatas (Guru + Petugas Perpustakaan)
- `docs/buku-panduan/assets/bab-01-portal-setup/`
  - `web-01-dashboard.png`, `hp-01-dashboard.png`, & `hp-01-sidebar.png` — Dashboard Checklist Setup & Sidebar HP (`/portal-setup`)
  - `web-02-setup-dasar-sekolah-1.png`, `web-02-setup-dasar-sekolah-2.png`, `hp-02-setup-dasar-sekolah-1.png`, `hp-02-setup-dasar-sekolah-2.png`, & `hp-02-setup-dasar-sekolah-3.png` — Tab 1 Identitas & Jenjang (`/portal-setup/dasar`)
  - `web-03-setup-dasar-tahun-ajaran.png`, `hp-03-setup-dasar-tahun-ajaran-1.png`, & `hp-03-setup-dasar-tahun-ajaran-2.png` — Tab 2 Tahun Ajaran (`/portal-setup/dasar?tab=tahun-ajaran`)
  - `web-04-setup-dasar-kelas.png` & `hp-04-setup-dasar-kelas.png` — Tab 3 Master Kelas (`/portal-setup/dasar?tab=kelas`)
  - `web-05-master-jabatan.png` & `hp-05-master-jabatan.png` — Master Jabatan (`/portal-setup/jabatan`)
  - `web-06-master-mapel.png`, `hp-06-master-mapel-1.png`, & `hp-06-master-mapel-2.png` — Master Mata Pelajaran (`/portal-setup/mapel`)
- `docs/buku-panduan/assets/bab-02-portal-sistem/` *(Fokus Tampilan Web — 31 tangkapan layar)*
  - `web-01-dashboard.png` — Dashboard Portal Sistem (`/portal-sistem`)
  - `web-02-popup-users.png`, `web-03-users-create.png`, `web-04-users-list.png` — Pop-up, Tambah User & Daftar Manajemen User/Akses (`/portal-sistem/users`)
  - `web-05-maintenance-1.png` .. `web-05-maintenance-3.png` — Mode Maintenance Portal, Pengaduan, Alumni & Siaran Global (`/portal-sistem/maintenance-portal`)
  - `web-06-pesan-massal-android.png` — Broadcast Pesan Massal Android FCM (`/portal-sistem/pesan-massal-android`)
  - `web-07-tema.png` — Pengaturan Tema Sistem & Website (`/portal-sistem/theme-settings-page`)
  - `web-08-koneksi-wa.png` — Pengaturan Koneksi Gateway WhatsApp (`/portal-sistem/koneksi-wa`)
  - `web-09-pengaturan-spikap.png`, `web-10-layanan-publik-1.png`..`2.png`, `web-11-tracer-alumni.png` — Pengaturan Modul SPIKAP, Layanan Publik (`/pengaduan`) & Tracer Alumni (`/alumni`)
  - `web-12-wa-presensi-1-hadir-telat.png` .. `web-12-wa-presensi-8-rekap-sekolah.png` — Notifikasi WA Presensi Harian (7 Tab: Kehadiran, Belum Hadir, Sholat Dhuhur, Ekskul, Ijin Online, Laporan Wali Kelas, Rekap Kepsek)
  - `web-13-wa-jurnal-1.png`, `web-13-wa-jurnal-2.png` — Notifikasi WA & FCM Android Jurnal Mengajar (`/portal-sistem/wa-jurnal-mengajar`)
  - `web-14-wa-spikap-1.png` .. `web-14-wa-spikap-3.png` — Notifikasi WA SPIKAP (`/portal-sistem/wa-spikap`)
  - `web-15-wa-guru-wali-1.png`, `web-15-wa-guru-wali-2.png` — Notifikasi WA Janjian Guru Wali (`/portal-sistem/wa-guru-wali`)
  - `web-16-wa-pelayanan-publik-1.png`, `web-16-wa-pelayanan-publik-2.png` — Notifikasi WA Pelayanan Publik (`/portal-sistem/wa-pelayanan-publik`)
- `docs/buku-panduan/assets/bab-03-portal-akademik/` *(Fokus Tampilan Web — 36 tangkapan layar)*
  - `web-01-dashboard.png` — Dashboard Portal Akademik (`/portal-akademik`)
  - `web-02-popup-guru.png`, `web-03-guru-create.png`, `web-04-guru-list.png` — Pop-up, Create & Daftar Data Guru (`/portal-akademik/guru`)
  - `web-05-popup-siswa.png`, `web-06-siswa-list.png` — Pop-up & Daftar Data Siswa + Aksi Massal (`/portal-akademik/siswa`)
  - `web-07-popup-kelas.png`, `web-08-kelas-create.png`, `web-09-kelas-list.png` — Pop-up, Create & Daftar Data Kelas / Plotting Pembelajaran (`/portal-akademik/kelas`)
  - `web-10-penempatan-naik-kelas.png` .. `web-17-siswa-mutasi-modal.png` — Penempatan & Naik Kelas, Kelola Siswa Rombel, Unduh Template, Pindah Kelas, Siswa Lulus & Siswa Mutasi
  - `web-18-popup-jurnal.png` .. `web-22-jurnal-analisa-kbm.png` — Jurnal Mengajar (Pop-up, Data & Cetak, Monitoring Guru/JP, Rekap Mapel Kelas, Analisa Presensi KBM)
  - `web-23-popup-guru-wali.png` .. `web-30-guru-wali-log.png` — Guru Wali SI-WALI (Pop-up, Kelompok, Kelola Anggota, Edit, Monitoring Kepatuhan & Anggota, Analisa 4 Pilar, Log)
  - `web-31-popup-ekskul.png` .. `web-36-ekskul-monitoring.png` — Ekstrakurikuler (Pop-up, Create, Data Ekskul, Kelola Anggota, Kiosk Scanner Barcode, Monitoring Kehadiran)
- `docs/buku-panduan/assets/bab-04-portal-presensi/` *(Fokus Tampilan Web — 19 tangkapan layar)*
  - `web-01-dashboard.png` — Dashboard Utama Portal Presensi (`/portal-presensi`)
  - `web-02-kiosk-scan-datang.png`, `web-03-kiosk-sholat-dhuhur.png`, `web-04-kiosk-ekskul.png` — Kiosk Scanner Datang, Sholat Dhuhur & Ekstrakurikuler
  - `web-05-kehadiran-dashboard.png`, `web-06-kehadiran-input-manual.png`, `web-07-kehadiran-rekap-laporan.png` — Modul Kehadiran (Dashboard, Input Manual, Rekap & Cetak Laporan)
  - `web-08-dhuhur-dashboard-kelas.png` .. `web-12-dhuhur-laporan.png` — Modul Sholat Dhuhur (Dashboard Kelas/Belum Absen, Modal WA Ortu, Input Manual, Laporan)
  - `web-13-ekskul-dashboard.png`, `web-14-ekskul-input-manual.png`, `web-15-ekskul-laporan.png` — Modul Presensi Ekstrakurikuler (Dashboard, Input Manual, Laporan Matriks)
  - `web-16-cetak-kartu.png` — Cetak Kartu Barcode Siswa (`/portal-presensi/cetak-kartu`)
  - `web-17-pengaturan-1-waktu.png` .. `web-19-pengaturan-3-hari-kerja-libur.png` — Pengaturan Presensi, Otomatisasi Alpa, Hari Kerja & Hari Libur (`/portal-presensi/pengaturan`)

---

## 📋 Rincian Rencana Materi Setiap Bab

### Bab 00 — Pendahuluan, Login & Hub Pilih Portal *(Selesai)*
- Gambaran portal sesuai hak akses, cara login (`/login`), layar `/pilih-portal`, status terkunci sebelum setup.

### Bab 01 — Portal Setup & Instalasi Awal (`/portal-setup`) *(Selesai)*
- Checklist kesiapan 5 langkah, Inisialisasi Core Seeder, Setup Dasar 3 Tab, Master Jabatan, Master Mata Pelajaran, dan keamanan Gembok Edit Super Admin.

### Bab 02 — Portal Sistem (`/portal-sistem`) *(Selesai — Fokus Web)*
- Manajemen akun admin/staf, reset password, hak akses portal, koneksi & notifikasi WA modular, layanan publik, tracer alumni, SPIKAP, maintenance, dan tema.

### Bab 03 — Portal Akademik (`/portal-akademik`) *(Selesai — Fokus Web)*
- Data Guru (bidang mapel & *Kelas Mengajar*), Data Siswa (import & cetak biodata), Kelas & Pembelajaran (*Plotting dari Guru*), Enrollment/Kenaikan/Kelulusan/Mutasi, Supervisi Jurnal Mengajar, SI-WALI, dan Ekstrakurikuler.

### Bab 04 — Portal Presensi & Kiosk (`/portal-presensi`) *(Selesai — Fokus Web)*
- Cetak kartu barcode, kiosk scanner gerbang/dhuhur/ekskul, dashboard & input manual kehadiran, sholat dhuhur, ekstrakurikuler, rekap & cetak laporan PDF/Excel, pengaturan jam kerja, auto alpa, serta kalender hari libur.

### Bab 05 — Portal Guru (`/portal-guru`)
- Dashboard & pop-up menu, presensi kelas, verifikasi ijin, Jurnal Mengajar KBM, SI-WALI, Sholat Dhuhur, Ekstrakurikuler, BK, dan SPIKAP.

### Bab 06 — Portal Siswa (`/portal-siswa`)
- Kartu digital, pantau presensi & jurnal, pengajuan ijin, konsultasi Guru Wali, aduan SPIKAP, perpustakaan, dan Tracer Study Alumni.

### Bab 07 — Portal Perpustakaan (`/portal-perpustakaan`)
- Katalog buku & DDC, eksemplar barcode, import SLiMS, kiosk pengunjung & sirkulasi mandiri, peminjaman paket kelas, dan denda.

### Bab 08 — Portal Web & Website Sekolah (`/portal-web` & `/`)
- Publikasi berita/artikel/pengumuman/prestasi/galeri, setup halaman beranda, pengaduan masyarakat (`/pengaduan`), halaman layanan, FAQ, dan direktori alumni (`/alumni`).

### Bab 09 — Lampiran Checklist Siap Operasional & FAQ
- Checklist urutan kerja peluncuran sistem dan panduan troubleshooting kendala harian.
