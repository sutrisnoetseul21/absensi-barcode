# Bab 03 — Portal Akademik (`/portal-akademik`)

**Portal Akademik** adalah pusat pengelolaan data pokok Guru & GTK, Siswa, Rombongan Belajar (Kelas), Plotting Pembelajaran (*Guru ↔ Mata Pelajaran ↔ Kelas*), siklus kenaikan/pindah/kelulusan/mutasi siswa, supervisi Jurnal Mengajar (KBM), bimbingan Guru Wali (SI-WALI), serta Ekstrakurikuler.

> [!NOTE]
> **Fokus Tampilan Web (Desktop):** Seluruh panduan Bab 03 berikut disusun berdasarkan tampilan **Web (Laptop/Komputer)** karena pengelolaan tabel guru, siswa, rombel, serta rekap supervisi lebih optimal pada layar lebar.

---

## 1. Dashboard Portal Akademik (`/portal-akademik`)

Halaman utama Portal Akademik merangkum aktivitas akademik aktif sekolah:

- **Hero Banner**: Menampilkan **TA & Semester Aktif** (contoh: `TA 2026/2027 • Semester Ganjil`), status hari efektif/libur sekolah (`Libur: Akhir Pekan`), serta dua tombol cepat **Tambah Siswa** dan **Tambah Guru**.
- **4 Kartu Statistik Utama**: **Siswa Aktif**, **Guru Terdaftar**, **Kelas / Rombel**, dan **Jurnal KBM Hari Ini**.
- **2 Kelompok Menu**:
  1. **Data Master & Operasional Kesiswaan**: *Data Guru* (pop-up), *Data Siswa* (pop-up), *Data Kelas* (pop-up), *Penempatan & Naik Kelas*, *Pindah Kelas*, *Siswa Lulus*, *Siswa Mutasi*, serta pintasan *Portal Setup Awal*.
  2. **Supervisi Pembelajaran, Guru Wali & Ekstrakurikuler**: *Jurnal Mengajar (KBM)* (pop-up 3 menu), *Guru Wali (SI-WALI)* (pop-up 4 menu), dan *Ekstrakurikuler* (pop-up 3 menu).

![Dashboard Portal Akademik - Web](assets/bab-03-portal-akademik/web-01-dashboard.png)

---

## 2. Mengelola Data Guru & Bidang Mata Pelajaran (`/portal-akademik/guru`)

### a. Pop-up Menu Cepat Data Guru

Saat mengklik kartu **Data Guru**, muncul pilihan cepat: **Tambah Guru Baru** (`/portal-akademik/guru/create`) atau **Lihat & Kelola Data Guru** (`/portal-akademik/guru`).

![Pop-up Data Guru - Web](assets/bab-03-portal-akademik/web-02-popup-guru.png)

### b. Formulir Tambah Guru (`/portal-akademik/guru/create`)

1. Unggah **Foto Profil Guru** (opsional) dan isi **Nama Lengkap** beserta gelar.
2. Pilih **Jenis Kelamin**, **NIP** (*jika diisi, NIP sekaligus dipakai sebagai username login*), dan **Nomor WhatsApp** (*format bebas, dinormalisasi otomatis ke `62xxx`*).
3. Tambahkan tautan media sosial / **Link Microsite Guru** bila ada (portofolio/materi digital).
4. Isi **Email Login** & **Password Login** (dapat dikosongkan agar dibuat acak otomatis dan ditampilkan setelah disimpan).
5. **Bidang / Mata Pelajaran yang Diampu**: Pilih satu atau lebih mata pelajaran yang diampu guru. Data ini langsung memprioritaskan nama guru saat plotting Pembelajaran di menu Kelas.
6. Tambahkan **Jabatan Tambahan** bila perlu, lalu klik **Create**. Akun login, barcode presensi, dan kelompok Guru Wali terbentuk otomatis.

![Create Guru - Web](assets/bab-03-portal-akademik/web-03-guru-create.png)

### c. Daftar Guru, Barcode & Ikon Aksi Cepat (`/portal-akademik/guru`)

Di tabel daftar guru tersedia tombol **New Guru**, **Generate Barcode Masal**, dan **Import Excel** di pojok kanan atas. Pada setiap baris guru tersedia **ikon aksi cepat** di sebelah kanan:
- 📖 **Kelas Mengajar**: Langsung memilih mapel dan mencentang kelas yang diajar guru tersebut tanpa keluar halaman.
- 👁️ **Detail**, ✏️ **Edit**, 🗑️ **Hapus** *(terproteksi jika masih menjadi Wali Kelas)*, 🔑 **Reset Password**, dan 📲 **Generate/Regenerate Barcode**.

![Daftar Data Guru - Web](assets/bab-03-portal-akademik/web-04-guru-list.png)

---

## 3. Mengelola Data Siswa & Aksi Massal (`/portal-akademik/siswa`)

### a. Pop-up Menu Cepat Data Siswa

Pilihan **Tambah Siswa Baru** atau **Lihat & Kelola Siswa Aktif**.

![Pop-up Data Siswa - Web](assets/bab-03-portal-akademik/web-05-popup-siswa.png)

### b. Daftar Siswa, Import, Cetak Biodata & Aksi Massal (`/portal-akademik/siswa`)

Halaman daftar siswa menampilkan kolom **Foto, NISN, NIS, Nama Siswa, No. HP, Kelas, Barcode,** dan **Email Login**, lengkap dengan 4 tombol utama di kanan atas:
1. **New Siswa**: Menambah siswa baru satu per satu.
2. **Import Siswa + Kelas**: Mengimpor data siswa baru sekaligus menempatkannya ke kelas aktif via Excel.
3. **Cetak Biodata Kelas**: Mengunduh file PDF biodata siswa per rombongan belajar.
4. **Aksi Massal** (menu dropdown):
   - **Upload Foto Massal (ZIP)**
   - **Update Data Siswa (Excel)**
   - **Update No. HP Siswa & Ortu**

![Daftar Data Siswa - Web](assets/bab-03-portal-akademik/web-06-siswa-list.png)

---

## 4. Data Kelas, Wali Kelas & Plotting Pembelajaran (`/portal-akademik/kelas`)

### a. Pop-up Menu Cepat Data Kelas

Pilihan cepat **Tambah Kelas Baru** atau **Lihat & Kelola Kelas**.

![Pop-up Data Kelas - Web](assets/bab-03-portal-akademik/web-07-popup-kelas.png)

### b. Formulir Create Kelas (`/portal-akademik/kelas/create`)

Isi **Nama Kelas** (contoh: `7A`, `X TKJ 1`), pilih **Tingkat**, **Jurusan / Kompetensi Keahlian** (opsional), dan pilih **Wali Kelas (Tahun Ajaran Aktif)**, lalu klik **Create**.

![Create Kelas - Web](assets/bab-03-portal-akademik/web-08-kelas-create.png)

### c. Daftar Kelas, Wali Kelas & Plotting Pembelajaran (`/portal-akademik/kelas`)

Tabel Kelas dikelompokkan otomatis berdasarkan **Jenjang** (`Kelas 7`, `Kelas 8`, `Kelas 9`, dst.):
- Klik badge **Jumlah Siswa** (misal `3 Siswa`) untuk melihat daftar anggota kelas.
- Klik **Wali Kelas** untuk menetapkan atau mengganti wali kelas tahun ajaran aktif.
- Klik **Pembelajaran** pada baris kelas untuk memplot guru tiap mata pelajaran (*dropdown otomatis memprioritaskan `Guru Mapel` di urutan paling atas*).
- Untuk pengisian cepat lintas kelas, klik tombol biru **Plotting Pembelajaran dari Guru** di kanan atas tabel: pilih 1 guru dan mapelnya, lalu centang seluruh kelas ajarnya sekaligus.

![Daftar Data Kelas dan Pembelajaran - Web](assets/bab-03-portal-akademik/web-09-kelas-list.png)

---

## 5. Siklus Kesiswaan: Penempatan, Kenaikan, Pindah Kelas, Lulus & Mutasi

### a. Penempatan & Naik Kelas (`/portal-akademik/enrollment/enrollments`)

Menampilkan daftar kelas pada Tahun Ajaran aktif beserta jumlah siswa masing-masing kelas, dilengkapi tombol **Template Naik Kelas** dan **Naik Kelas Massal**.

![Penempatan dan Naik Kelas - Web](assets/bab-03-portal-akademik/web-10-penempatan-naik-kelas.png)

- Klik **Kelola Siswa** pada salah satu kelas untuk membuka modal dua panel **Kelola Siswa Rombel**: panel kiri menampilkan **Siswa Kelas Ini**, sementara panel kanan menampilkan **Kandidat Siswa** aktif yang belum memiliki kelas di Tahun Ajaran aktif (atau tombol `+ Siswa Baru`).

![Modal Kelola Siswa Rombel - Web](assets/bab-03-portal-akademik/web-11-kelola-siswa-rombel.png)

- Saat mengklik **Template Naik Kelas**, pilih tahun ajaran asal dan tujuan yang berurutan. Sistem otomatis menampilkan peringatan bila masih ada siswa tingkat akhir (misalnya Kelas 9) yang belum diluluskan agar tidak ikut terbawa ke template kenaikan kelas.

![Modal Unduh Template Naik Kelas - Web](assets/bab-03-portal-akademik/web-12-unduh-template-naik-kelas.png)

### b. Pindah Kelas (`/portal-akademik/pindah-kelas`)

Mencatat perpindahan siswa antar rombel dalam tahun ajaran berjalan (*NISN, Nama Siswa, Tahun Ajaran, Kelas Sebelumnya, Kelas Sesudahnya, Waktu Pindah*).

![Riwayat Pindah Kelas - Web](assets/bab-03-portal-akademik/web-13-pindah-kelas-list.png)

- Klik **Proses Pindah Kelas** untuk memilih siswa aktif, melihat kelas saat ini, menentukan **Pindah Ke Kelas**, serta opsi **Arsipkan Kelompok Guru Wali Lama** agar siswa siap dimasukkan ke kelompok Guru Wali baru.

![Modal Proses Pindah Kelas - Web](assets/bab-03-portal-akademik/web-14-pindah-kelas-modal.png)

### c. Siswa Lulus (`/portal-akademik/siswa-lulus`)

Mengelola kelulusan siswa tingkat akhir melalui tombol **Luluskan Kelas 9** (menyesuaikan jenjang akhir sekolah) dan **Batalkan Kelulusan** apabila terjadi kesalahan proses, sekaligus terhubung dengan data Tracer Alumni (*Melanjutkan, Jenjang, Sekolah/Kampus Lanjutan*).

![Daftar Siswa Lulus - Web](assets/bab-03-portal-akademik/web-15-siswa-lulus.png)

### d. Siswa Mutasi (`/portal-akademik/siswa-mutasi`)

Mencatat siswa keluar/pindah sekolah. Klik **Proses Mutasi**, lalu pilih **Siswa (Aktif)**; sistem akan mengeluarkan siswa dari kelas aktif, menonaktifkan kartunya, dan tetap menyimpan riwayat datanya secara aman.

![Daftar Siswa Mutasi - Web](assets/bab-03-portal-akademik/web-16-siswa-mutasi-list.png)

![Modal Proses Mutasi Siswa - Web](assets/bab-03-portal-akademik/web-17-siswa-mutasi-modal.png)

---

## 6. Supervisi Jurnal Mengajar / KBM

### a. Pop-up Menu Jurnal Mengajar (KBM)

Menawarkan 3 menu supervisi: **Data & Cetak Jurnal**, **Monitoring Guru & Kelas**, dan **Analisa Presensi KBM Siswa**.

![Pop-up Jurnal Mengajar - Web](assets/bab-03-portal-akademik/web-18-popup-jurnal.png)

### b. Data & Cetak Jurnal (`/portal-akademik/jurnal-mengajar`)

Menampilkan seluruh entri jurnal mengajar guru (*Tanggal, Guru Pengampu, Kelas, Mata Pelajaran, Jam Pelajaran, Materi Pokok, Kehadiran*), dilengkapi tombol **Cetak / Export Rekap**, **Presensi KBM Siswa**, dan pintasan **Buka di Portal Guru**.

![Data dan Cetak Jurnal - Web](assets/bab-03-portal-akademik/web-19-jurnal-list.png)

### c. Monitoring Guru & Rekap Kelas (`/portal-akademik/jurnal-monitoring-guru-kelas`)

Memiliki **2 mode tampilan** di bagian atas dengan filter Periode Waktu, Kelas, Status Pengisian, Guru, dan Mapel:
1. **Mode 1 — Monitoring Guru & Realisasi JP**: Tabel kepatuhan pengisian jurnal per guru, jumlah pertemuan, total JP, rata-rata kehadiran, materi terakhir, serta tombol cetak **PDF** dan **Excel**.

![Monitoring Jurnal Guru dan Realisasi JP - Web](assets/bab-03-portal-akademik/web-20-jurnal-monitoring-guru.png)

2. **Mode 2 — Rekap KBM per Kelas (Tampilan Mapel)**: Menampilkan kartu ringkasan tiap mata pelajaran di kelas terpilih beserta opsi **Cetak PDF** & **Unduh Excel** per mapel.

![Rekap KBM per Kelas Tampilan Mapel - Web](assets/bab-03-portal-akademik/web-21-jurnal-rekap-mapel.png)

### d. Analisa Presensi KBM & Deteksi Siswa Bolos (`/portal-akademik/jurnal-analisa-presensi-siswa`)

Menghitung persentase kehadiran tiap siswa per mata pelajaran (*Pertemuan, Hadir, Sakit, Izin, Alpa, Tidak Ikut/Bolos, % KBM*) serta rincian sesi jam pelajaran yang tidak diikuti siswa.

![Analisa Presensi KBM Siswa - Web](assets/bab-03-portal-akademik/web-22-jurnal-analisa-kbm.png)

---

## 7. Supervisi Guru Wali (SI-WALI)

### a. Pop-up Menu Guru Wali (SI-WALI)

Menyediakan 4 menu: **Kelompok Guru Wali**, **Monitoring Guru Wali**, **Analisa Bimbingan Siswa**, dan **Log Guru Wali**.

![Pop-up Guru Wali SI-WALI - Web](assets/bab-03-portal-akademik/web-23-popup-guru-wali.png)

### b. Kelompok Guru Wali (`/portal-akademik/guru-wali/kelompok`)

Menampilkan daftar kelompok tiap Guru Wali beserta jumlah **Siswa Aktif**, **Siswa Arsip**, dan **Status Tugas**, dengan dua aksi di kanan setiap baris:
- **Kelola Anggota**: Modal dua panel untuk melihat **Anggota Kelompok** dan menambahkan **Kandidat Siswa** yang belum memiliki kelompok aktif.
- **Edit**: Halaman **Edit Kelompok Guru Wali** untuk mengubah nama kelompok, mematikan/menyalakan **Status Penugasan Aktif**, serta meninjau tab *Anggota Aktif*, *Riwayat / Arsip*, dan *Semua*.

![Daftar Kelompok Guru Wali - Web](assets/bab-03-portal-akademik/web-24-guru-wali-kelompok-list.png)

![Modal Kelola Anggota Kelompok Guru Wali - Web](assets/bab-03-portal-akademik/web-25-guru-wali-kelola-anggota.png)

![Edit Kelompok Guru Wali - Web](assets/bab-03-portal-akademik/web-26-guru-wali-edit.png)

### c. Monitoring Guru Wali (`/portal-akademik/guru-wali/monitoring`)

Memiliki **2 tab mode**:
1. **Monitoring Kepatuhan Guru Wali**: Mengacu pada indikator pendampingan minimal **1x per bulan** per siswa binaan (*Siswa Binaan, Sudah Dibimbing, Belum Dibimbing, Cakupan %, Total Sesi Ind/Kel, Konsultasi, Rujukan BK*) lengkap dengan tombol **Detail**, **PDF**, dan **Excel**.
2. **Monitoring Anggota per Kelompok**: Rincian per siswa binaan dalam satu kelompok (*Sesi Periode Ini, Pilar Dominan, Status Sesi, Pendampingan Terakhir*) serta tombol **PDF Laporan Kelompok**, **PDF Individual Massal**, **Excel Rekap**, dan **PDF Siswa**.

![Monitoring Kepatuhan Guru Wali - Web](assets/bab-03-portal-akademik/web-27-guru-wali-monitoring-kepatuhan.png)

![Monitoring Anggota per Kelompok - Web](assets/bab-03-portal-akademik/web-28-guru-wali-monitoring-anggota.png)

### d. Analisa Bimbingan Guru Wali & Konsultasi Siswa (`/portal-akademik/guru-wali/analisa`)

Merangkum **Peta Isu 4 Pilar** (*Akademik, Karakter & Kedisiplinan, Minat & Bakat / Ekskul, Sosial & Psikologis*), **Sentimen Catatan Jurnal** (*Positif, Netral, Negatif*), serta statistik **Konsultasi Portal Siswa & Refleksi** (*Lega, Biasa, Masih Bingung*) berikut tombol **Linimasa** dan **PDF** per siswa.

![Analisa Bimbingan Guru Wali - Web](assets/bab-03-portal-akademik/web-29-guru-wali-analisa.png)

### e. Log Guru Wali (`/portal-akademik/guru-wali/jurnal`)

Daftar kronologis seluruh sesi bimbingan yang diinput guru (*Individual* maupun *Kelompok Kecil*) lengkap dengan filter, **Cetak / Export Rekap**, dan tombol **Buka di Portal Guru**.

![Log Guru Wali - Web](assets/bab-03-portal-akademik/web-30-guru-wali-log.png)

---

## 8. Ekstrakurikuler & Kiosk Scanner (`/portal-akademik/ekstrakurikuler/*`)

### a. Pop-up Menu Ekstrakurikuler

Memuat 3 pilihan cepat: **Tambah Ekstrakurikuler Baru**, **Data & Anggota Ekskul**, dan **Monitoring Ekstrakurikuler**.

![Pop-up Ekstrakurikuler - Web](assets/bab-03-portal-akademik/web-31-popup-ekskul.png)

### b. Membuat & Mengelola Data Ekstrakurikuler

1. Pada form **Create Ekstrakurikuler** (`/portal-akademik/ekstrakurikuler/data/create`), **Tahun Ajaran** otomatis terpilih ke tahun aktif; isi **Nama Ekstrakurikuler** (misal *Pramuka, Futsal, PMR*), pilih satu atau lebih **Guru Pembina**, tambahkan **Keterangan** bila perlu, dan aktifkan **Status Aktif**.

![Create Ekstrakurikuler - Web](assets/bab-03-portal-akademik/web-32-ekskul-create.png)

2. Pada tabel **Data Ekstrakurikuler** (`/portal-akademik/ekstrakurikuler/data`), setiap baris langsung menampilkan **Nama Ekstrakurikuler, Guru Pembina, Tahun Ajaran, Anggota Aktif, Status**, serta tombol aksi **Buka Scanner**, **Kelola Anggota**, **Edit**, dan **Delete**.

![Daftar Data Ekstrakurikuler - Web](assets/bab-03-portal-akademik/web-33-ekskul-list.png)

3. Klik **Kelola Anggota** untuk memilih siswa dari daftar **Siswa Tersedia** (kiri) ke **Anggota Ekstrakurikuler** (kanan) beserta **Tanggal Gabung**.

![Modal Kelola Anggota Ekstrakurikuler - Web](assets/bab-03-portal-akademik/web-34-ekskul-kelola-anggota.png)

4. Klik **Buka Scanner** untuk meluncurkan halaman **Kiosk Scanner Barcode** khusus ekskul tersebut di tab baru. Pembina cukup mengisi **Judul / Materi Kegiatan Hari Ini** (opsional), lalu memindai kartu anggota (*dengan scanner USB atau klik **Gunakan Kamera HP/Webcam***). Hanya anggota aktif ekskul terkait yang bisa tercatat pada scanner tersebut.

![Kiosk Scanner Barcode Ekstrakurikuler - Web](assets/bab-03-portal-akademik/web-35-ekskul-kiosk-scanner.png)

### c. Monitoring Ekstrakurikuler (`/portal-akademik/ekstrakurikuler/monitoring`)

Menampilkan 4 kartu ringkasan (*Total Ekstrakurikuler, Total Keanggotaan Aktif, Pertemuan Terlaksana, Rata-Rata Kehadiran*) serta tabel rekap per ekskul (*Pembina, Anggota, Pertemuan, Pertemuan Terakhir, Rincian H/I/S/A, % Hadir*) lengkap dengan tombol **Detail**, **Excel**, dan **PDF**.

![Monitoring Ekstrakurikuler - Web](assets/bab-03-portal-akademik/web-36-ekskul-monitoring.png)

---

## 9. Navigasi
- Sebelumnya: **[Bab 02: Portal Sistem (`/portal-sistem`)](02-portal-sistem.md)**
- Versi Web HTML: **[Buka Buku Panduan HTML (`index.html`)](index.html#bab-03)**
