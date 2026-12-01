# Bab 04 — Portal Presensi & Kiosk (`/portal-presensi`)

**Portal Presensi** adalah pusat kendali operasional kehadiran siswa di sekolah — mencakup pemindaian kartu barcode/QR lewat mesin Kiosk (*Presensi Datang/Pulang*, *Sholat Dhuhur*, dan *Ekstrakurikuler*), input presensi manual, cetak kartu siswa, rekap dan ekspor laporan (PDF/Excel), serta pengaturan jam kerja dan kalender hari libur.

> [!NOTE]
> **Fokus Tampilan Web (Desktop):** Seluruh panduan pada Bab 04 ini difokuskan pada tampilan **Web (Desktop)** agar peninjauan tabel rekap harian/bulanan, pengisian input manual, dan pengelolaan jadwal presensi terbaca lega.

---

## 1. Dashboard Utama Portal Presensi (`/portal-presensi`)

Halaman utama Portal Presensi menampilkan ringkasan real-time seluruh layanan presensi hari ini:

- **Hero Welcome Card**:
  - Menampilkan badge **TA Aktif** dan badge status hari libur (misalnya `Hari Libur: Hari Libur Rutin` pada akhir pekan/tanggal merah).
  - **3 Pintasan Cepat Kiosk**: **Kiosk Presensi Datang**, **Kiosk Sholat Dhuhur**, dan **Kiosk Ekstrakurikuler** (dropdown daftar ekskul aktif).
- **5 Kartu Modul Layanan Presensi**:
  1. **Presensi Kehadiran** — menampilkan jumlah & persentase *Sudah Presensi*, *Terlambat*, dan *Belum Hadir*, beserta tombol **Buka Dashboard Kehadiran**, **Input Manual**, dan **Rekap dan Cetak Laporan**.
  2. **Presensi Sholat Dhuhur** — menampilkan *Hadir Sholat*, *Ijin / Haid*, *Belum Absen*, serta tombol akses cepat Sholat Dhuhur.
  3. **Presensi Ekstrakurikuler** — menampilkan *Total Anggota*, *Sesi Hari Ini*, *Hadir Hari Ini*, serta tombol ke Dashboard/Input/Laporan Ekskul.
  4. **Cetak Kartu Presensi** — mencetak kartu barcode/QR siswa per kelas atau perorangan.
  5. **Pengaturan & Hari Libur** — menampilkan ringkasan *Hari Kerja* (`5 Hari Kerja`), *Jam Masuk* (`07:00 WIB`), dan status *Absen Pulang* (`Aktif`/`Nonaktif`).

![Dashboard Utama Portal Presensi - Web](assets/bab-04-portal-presensi/web-01-dashboard.png)

---

## 2. Layar Mesin Kiosk Scanner Barcode / QR

Ketiga tombol di Hero Banner langsung membuka tab layar penuh **Kiosk Scanner** yang bisa dihubungkan dengan alat scan barcode USB maupun kamera webcam/HP:

### a. Kiosk Presensi Datang & Pulang (`/portal-presensi/scan`)

Menampilkan mode scan (`Mode Barcode/QR`), profil siswa yang baru memindai kartu beserta jam masuk/pulang, dan panel kanan **Baru Saja Presensi**. Saat sekolah berada pada hari libur rutin/nasional, Kiosk otomatis menampilkan status **Hari Ini Libur — Sistem Presensi Digital Dinonaktifkan** agar siswa tidak dapat melakukan scan di hari libur.

![Kiosk Scanner Presensi Datang - Web](assets/bab-04-portal-presensi/web-02-kiosk-scan-datang.png)

### b. Kiosk Sholat Dhuhur (`/portal-presensi/scan-sholat-dhuhur`)

Kiosk khusus pencatatan ibadah Sholat Dhuhur berjamaah beserta riwayat scan dan total jamaah hari ini. Sama seperti Kiosk gerbang, pada hari Minggu atau hari libur sholat, sistem otomatis menampilkan peringatan **Hari Ini Libur Sholat Dhuhur**.

![Kiosk Scanner Sholat Dhuhur - Web](assets/bab-04-portal-presensi/web-03-kiosk-sholat-dhuhur.png)

### c. Kiosk Ekstrakurikuler (`/portal-presensi/scan-ekstrakurikuler/{slug}`)

Kiosk dinamis per cabang ekstrakurikuler (misal *Sepak Bola* atau *Pramuka*). Pembina dapat mengisi **Judul / Materi Kegiatan Hari Ini (opsional)** lalu klik **Simpan Materi**, memindai kartu dengan scanner USB atau menekan **Gunakan Kamera HP/Webcam**. Scanner ini otomatis memvalidasi keanggotaan sehingga **hanya anggota aktif ekskul terkait** yang dapat tercatat hadir.

![Kiosk Scanner Ekstrakurikuler - Web](assets/bab-04-portal-presensi/web-04-kiosk-ekskul.png)

---

## 3. Modul Presensi Kehadiran (Gerbang / Harian)

### a. Dashboard Presensi Kehadiran (`/portal-presensi/kehadiran`)

Pusat monitoring kehadiran harian dengan filter tanggal dan Tahun Ajaran serta tombol **Cetak Rekap Kelas (PDF)**, **Export Excel**, **Rekap Harian**, **MBG (PDF)**, dan **MBG (Excel)** (plus opsi *Sertakan Absen Pulang*).
- **5 Kartu Statistik**: *Hadir Tepat Waktu*, *Terlambat*, *Izin & Sakit*, *Tanpa Keterangan (Alpa)*, dan *Belum Presensi*.
- **4 Tab Data**: *Rekap Per Kelas*, *Belum Presensi*, *Siswa Terlambat*, dan *Semua Siswa*, lengkap dengan tombol **Lihat Siswa >** per kelas.

![Dashboard Presensi Kehadiran - Web](assets/bab-04-portal-presensi/web-05-kehadiran-dashboard.png)

### b. Input Presensi Manual (`/portal-presensi/input-manual`)

Digunakan untuk mengisi atau mengoreksi kehadiran siswa tanpa scan kartu:
1. Pilih **Tahun Ajaran**, **Kelas**, dan **Tanggal Presensi**, lalu klik **Proses Data**.
2. Di atas tabel tampil informasi aturan sekolah aktif (contoh: `Jam Masuk: 07:00 WIB • Toleransi Telat: 0 mnt`).
3. Pilih **Status Datang** dan **Status Pulang** per siswa (atau gunakan **-- Set Massal --** di header kolom), lalu klik **Simpan Presensi**.

![Input Presensi Manual - Web](assets/bab-04-portal-presensi/web-06-kehadiran-input-manual.png)

### c. Rekap & Cetak Laporan Presensi (`/portal-presensi/cetak-laporan`)

Menampilkan pratinjau matriks kehadiran (*H = Hadir, T = Terlambat, P = Pulang, I = Izin, S = Sakit, A = Alpa, L = Libur*) per siswa dengan pilihan:
- **Jenis Laporan**: *Bulanan*, *Semester*, *Tahunan*, atau *Sekolah*.
- **Mode Tampilan**: *H / P*, *Datang / Pulang*, *Waktu Kehadiran*, dan centang *Sertakan Absen Pulang*.
- Tombol **Download Excel** dan **Download PDF**.

![Rekap dan Cetak Laporan Presensi - Web](assets/bab-04-portal-presensi/web-07-kehadiran-rekap-laporan.png)

---

## 4. Modul Presensi Sholat Dhuhur (`/portal-presensi/sholat-dhuhur/*`)

### a. Dashboard Sholat Dhuhur & Kirim WA Orang Tua (`/portal-presensi/sholat-dhuhur`)

Memantau kepatuhan sholat berjamaah hari terpilih (*Hadir Berjamaah*, *Ijin / Halangan*, *Tidak Hadir / Alpa*, dan *Belum Absen Sholat*), dilengkapi tombol **Sinkron Pagi** (menyesuaikan siswa yang hadir di sekolah), **Rekap Kelas (PDF)**, **Export Excel**, dan **Rekap Harian**.

![Dashboard Presensi Sholat Dhuhur Rekap Per Kelas - Web](assets/bab-04-portal-presensi/web-08-dhuhur-dashboard-kelas.png)

- Pada tab **Belum Absen** (maupun **Semua Siswa**), petugas dapat langsung menekan **Input** atau **WA Ortu** pada baris siswa.

![Dashboard Sholat Dhuhur Tab Belum Absen - Web](assets/bab-04-portal-presensi/web-09-dhuhur-dashboard-belum-absen.png)

- Mengklik **WA Ortu** memunculkan modal **Kirim Pesan WhatsApp Sholat Dhuhur** berisi nomor HP orang tua dan draf pesan siap edit, lalu pilih **Buka di WA (Web / HP)** atau **Kirim Sekarang (via Gateway)**.

![Modal Kirim Pesan WA Sholat Dhuhur - Web](assets/bab-04-portal-presensi/web-10-dhuhur-modal-wa-ortu.png)

### b. Input Manual & Laporan Sholat Dhuhur

- **Input Manual Sholat Dhuhur (`/portal-presensi/sholat-dhuhur/input-manual`)**: Pilih TA, Kelas, dan Tanggal Sholat Dhuhur, lalu gunakan **Sinkron Presensi Pagi** atau **Set Massal...**, isi status & keterangan (misal haid/halangan), lalu klik **Simpan Presensi Sholat Dhuhur**.

![Input Manual Sholat Dhuhur - Web](assets/bab-04-portal-presensi/web-11-dhuhur-input-manual.png)

- **Rekap dan Cetak Laporan Sholat Dhuhur (`/portal-presensi/sholat-dhuhur/laporan`)**: Pilih jenis laporan (*Bulanan, Semester, Tahunan, Sekolah*), pratinjau matriks `H / I / A` per siswa, lalu klik **Download CSV / Excel** atau **Download PDF**.

![Rekap dan Cetak Laporan Sholat Dhuhur - Web](assets/bab-04-portal-presensi/web-12-dhuhur-laporan.png)

---

## 5. Modul Presensi Ekstrakurikuler (`/portal-presensi/ekstrakurikuler/*`)

### a. Dashboard Ekstrakurikuler (`/portal-presensi/ekstrakurikuler`)

Menampilkan ringkasan *Ekskul Aktif*, *Sesi Terbuka*, *Hadir*, dan *Belum Absen / Alpa* serta kartu masing-masing ekskul dengan 4 tombol langsung: **Buka Kiosk**, **Salin Link**, **Input Manual**, dan **Laporan**.

![Dashboard Presensi Ekstrakurikuler - Web](assets/bab-04-portal-presensi/web-13-ekskul-dashboard.png)

### b. Input Manual & Rekap Laporan Ekstrakurikuler

- **Input Manual Ekstrakurikuler (`/portal-presensi/ekstrakurikuler/input-manual`)**: Pilih ekskul dan tanggal pertemuan, isi *Judul / Materi Kegiatan*, lalu tentukan kehadiran anggota (tersedia tombol cepat *Belum Diisi = Hadir / Izin / Alpa* serta tombol *WA Ortu*) dan klik **Simpan Presensi Ekstrakurikuler**.

![Input Manual Presensi Ekstrakurikuler - Web](assets/bab-04-portal-presensi/web-14-ekskul-input-manual.png)

- **Rekap & Cetak Laporan Ekstrakurikuler (`/portal-presensi/ekstrakurikuler/laporan`)**: Memilih ekskul untuk melihat matriks kehadiran lintas pertemuan (`KE-1`, `KE-2`, `KE-3`, dst.), ringkasan `H / I / S / A`, `% Hadir`, serta ekspor **Export Excel (.xlsx)** dan **Cetak Laporan (PDF)**.

![Rekap dan Cetak Laporan Ekstrakurikuler - Web](assets/bab-04-portal-presensi/web-15-ekskul-laporan.png)

---

## 6. Cetak Kartu Siswa (`/portal-presensi/cetak-kartu`)

Untuk mencetak kartu fisik barcode/QR siswa:
1. Pilih **Tahun Ajaran** dan **Kelas**, lalu klik **Tampilkan Data**.
2. Tabel menampilkan NISN/NIS, Nama Siswa, serta kode & status **Barcode Aktif**.
3. Klik **Cetak** pada baris siswa tertentu untuk cetak satuan, atau klik **Cetak Semua Kelas Ini** untuk mencetak satu rombel sekaligus.

![Cetak Kartu Siswa - Web](assets/bab-04-portal-presensi/web-16-cetak-kartu.png)

---

## 7. Pengaturan Presensi, Jam Kerja & Hari Libur (`/portal-presensi/pengaturan`)

### a. Tab 1 — Pengaturan Presensi (Waktu Kehadiran, Fitur & Otomatisasi Alpa)

1. **Waktu Kehadiran & Fitur Presensi**:
   - Atur **Jam Masuk (Check-in)** (`07:00 WIB`), **Batas Toleransi Terlambat (Menit)**, **Batas Jam Absen Datang (Kiosk)** (`09:00 WIB`), dan **Mode Kios Scanner Barcode** (*Gunakan NISN Default* atau *NIS*).
   - Aktifkan/nonaktifkan modul sesuai kebijakan sekolah: **Presensi Pulang (Check-out)** beserta *Jam Mulai Absen Pulang*, **Presensi Sholat Dhuhur**, **Presensi Sholat pada Hari Jumat**, **Rekapitulasi Presensi KBM di Portal Siswa**, dan **Presensi Ekstrakurikuler**.

![Pengaturan Presensi Bagian 1 - Web](assets/bab-04-portal-presensi/web-17-pengaturan-1-waktu.png)

2. **Otomatisasi Alpa**: Aktifkan opsi **Aktifkan Otomatisasi Alpa** bila ingin sistem otomatis menandai Alpa siswa yang belum hadir melewati jam tertentu (kecuali hari libur). Catatan: konfigurasi gateway WhatsApp dan template notifikasi sudah dipusatkan di **Portal Sistem**. Klik **Simpan Pengaturan Presensi** setelah selesai.

![Pengaturan Presensi Bagian 2 Otomatisasi Alpa - Web](assets/bab-04-portal-presensi/web-18-pengaturan-2-auto-alpa.png)

### b. Tab 2 — Hari Libur & Hari Kerja

- **Pengaturan Hari Kerja Sekolah**: Pilih pola mingguan sekolah (**5 Hari Sekolah: Senin–Jumat** atau **6 Hari Sekolah: Senin–Sabtu**), tentukan **Tanggal Mulai Berlaku**, lalu klik **Simpan Pengaturan Hari Kerja**.
- **Data Hari Libur**: Kelola daftar hari libur nasional, cuti bersama, dan libur khusus per kelas menggunakan tombol **Impor Libur Nasional 2026**, **+ Tambah Hari Libur**, serta aksi **Edit**, **Hapus**, dan **Force Libur** di setiap baris.

![Pengaturan Hari Libur dan Hari Kerja - Web](assets/bab-04-portal-presensi/web-19-pengaturan-3-hari-kerja-libur.png)

---

## 8. Navigasi
- Sebelumnya: **[Bab 03: Portal Akademik (`/portal-akademik`)](03-portal-akademik.md)**
- Versi Web HTML: **[Buka Buku Panduan HTML (`index.html`)](index.html#bab-04)**
